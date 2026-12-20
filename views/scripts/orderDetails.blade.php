const one = (selector, parent = root) => parent.querySelector(selector);
const all = (selector, parent = root) => Array.from(parent.querySelectorAll(selector));
const fill = (selector, value, parent = root) => all(selector, parent).forEach(el => { el.textContent = value; });
const errorLabel = @js(__('sCommerce::order.invalid'));
const token = form.querySelector('[name="_token"]').value;
const roundMoney = amount => Math.sign(amount) * Math.round((Math.abs(amount) * 100) * (1 + Number.EPSILON)) / 100;
const originalFormat = @js($currencyInfo);
const formatOf = code => orderCurrencies[code]?.format ?? originalFormat;
const exchangeRate = code => orderCurrencies[code]?.rate ?? 1;
const exchange = (amount, code = displayCurrency) => roundMoney(amount * exchangeRate(code));
const paidIn = code => orderCurrencies[code]?.paid ?? exchange(startingPaid, code);
const currencyUnit = code => formatOf(code).symbol.trim() || code;
function money(value, code = displayCurrency) {
    const {exp, thousands, decimals, show, position, symbol} = formatOf(code);
    const [whole, cents] = Math.abs(roundMoney(value)).toFixed(Number(exp)).split('.');
    const digits = whole.replace(/\B(?=(\d{3})+(?!\d))/g, () => thousands) + (cents ? decimals + cents : '');
    const display = Number(show) && symbol.trim() ? (position === 'after' ? digits + symbol : symbol + digits) : digits + ' ' + code;
    return (value < 0 ? '−' : '') + display;
}
let hideFeedback;
function feedback(message) {
    const el = one('.so-feedback');
    el.textContent = message;
    el.hidden = false;
    clearTimeout(hideFeedback);
    hideFeedback = setTimeout(() => { el.hidden = true; }, 3600);
}
async function requestData(url, data, signal) {
    const response = await fetch(url, {
        method:data ? 'POST' : 'GET', signal,
        body:data ? new URLSearchParams({...data, _token:token}) : undefined,
        headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'}
    });
    if (!response.ok) throw new Error(errorLabel);
    return response.json();
}
root.addEventListener('click', async event => {
    const button = event.target.closest('[data-copy]');
    if (!button) return;
    try {
        await navigator.clipboard.writeText(button.dataset.copy);
        feedback(@js(__('sCommerce::order.copied')));
    } catch (_) { window.prompt(@js(__('sCommerce::order.copy')), button.dataset.copy); }
});
one('[data-print]')?.addEventListener('click', async () => {
    const popup = window.open('', '_blank');
    if (!popup) return feedback(errorLabel);
    try {
        popup.opener = null;
        const result = await requestData(moduleUrl + '&get=ordersBulkMenu', {action:'print','ids[]':String(orderId)});
        if (!result.success || !result.html || popup.closed) throw new Error();
        popup.document.open();
        popup.document.write(result.html);
        popup.document.close();
        popup.focus();
    } catch (_) { popup.close(); feedback(errorLabel); }
});
