const inputOf = (scope, name) => scope.elements.namedItem(name);
const valueOf = (scope, name) => inputOf(scope, name).value.trim();
const customer = one('[data-dialog="customer"]');
const delivery = one('[data-dialog="delivery"]');
const payment = one('[data-dialog="payment"]');
const fieldsEditor = one('[data-dialog="fields"]');
let customFields = @js((object)$fields);
const confirmed = one('[data-confirmed]');
const saved = new Map();
function stage(group, data) {
    all('[data-group]', confirmed).filter(el => el.dataset.group === group).forEach(el => el.remove());
    function append(name, value) {
        if (value !== null && typeof value === 'object') {
            for (const [key, child] of Object.entries(value)) append(name + '[' + key + ']', child);
            return;
        }
        const input = document.createElement('input');
        input.type = 'hidden';
        input.dataset.group = group;
        input.name = name;
        input.value = value;
        confirmed.append(input);
    }
    append(group, data);
    markChange();
}
function remember(scope) {
    saved.set(scope, Array.from(scope.elements).map(el => [el, el.value, el.checked]));
}
function restore(scope) {
    for (const [el, value, checked] of saved.get(scope) || []) {
        if (el.type === 'checkbox') el.checked = checked;
        else if (el.matches('input,select')) el.value = value;
    }
}
// The native order field remains the only submitted value. Browsing badges does not edit it.
const statusSelect = one('.so-status select:enabled', form);
if (statusSelect) {
    const picker = statusSelect.parentElement;
    const trigger = one('[role="combobox"]', picker);
    const list = one('[role="listbox"]', picker);
    const options = all('[role="option"]', list);
    let active = null;
    let search = '';
    let lastKey = 0;

    function syncStatus() {
        const selected = options.find(option => option.dataset.status === statusSelect.value);
        if (!selected) return;
        options.forEach(option => option.setAttribute('aria-selected', String(option === selected)));
        trigger.replaceChildren(one('.scom-orders-status', selected).cloneNode(true));
    }
    function highlight(option) {
        active?.classList.remove('is-active');
        active = option;
        active.classList.add('is-active');
        trigger.setAttribute('aria-activedescendant', active.id);
        active.scrollIntoView({block:'nearest'});
    }
    function closeList() {
        list.hidden = true;
        trigger.setAttribute('aria-expanded', 'false');
        trigger.removeAttribute('aria-activedescendant');
        search = '';
    }
    function openList() {
        const rect = trigger.getBoundingClientRect();
        const below = window.innerHeight - rect.bottom;
        list.hidden = false;
        const above = below < list.scrollHeight + 12 && rect.top > below;
        list.classList.toggle('is-above', above);
        list.style.setProperty('--status-space', Math.max(64, (above ? rect.top : below) - 12) + 'px');
        trigger.setAttribute('aria-expanded', 'true');
        highlight(options[statusSelect.selectedIndex] || options[0]);
    }
    function choose(option) {
        closeList();
        trigger.focus({preventScroll:true});
        if (statusSelect.value === option.dataset.status) return;
        statusSelect.value = option.dataset.status;
        statusSelect.dispatchEvent(new Event('change', {bubbles:true}));
    }
    trigger.addEventListener('click', () => list.hidden ? openList() : closeList());
    list.addEventListener('click', event => {
        const option = event.target.closest('[role="option"]');
        if (option) choose(option);
    });
    const closeOutside = event => {
        if (!list.hidden && !picker.contains(event.target)) closeList();
    };
    document.addEventListener('pointerdown', closeOutside);
    document.addEventListener('focusin', closeOutside);
    trigger.addEventListener('keydown', event => {
        if (event.key === 'Tab') return closeList();
        if (event.altKey || event.ctrlKey || event.metaKey) return;
        const key = event.key;
        if (key === 'Escape' && list.hidden) return;
        if (!['ArrowDown','ArrowUp','Home','End','Enter',' ','Escape'].includes(key) && key.length !== 1) return;
        event.preventDefault();
        event.stopPropagation();
        if (key === 'Escape') return closeList();
        if (key === 'Enter' || key === ' ') return list.hidden ? openList() : choose(active);
        if (list.hidden) openList();
        const index = options.indexOf(active);
        if (key === 'ArrowDown') return highlight(options[index + 1] || active);
        if (key === 'ArrowUp') return highlight(options[index - 1] || active);
        if (key === 'Home') return highlight(options[0]);
        if (key === 'End') return highlight(options[options.length - 1]);
        const letter = key.toLocaleLowerCase();
        search = (event.timeStamp - lastKey < 700 ? search : '') + letter;
        lastKey = event.timeStamp;
        const match = options.find(option => option.textContent.trim().toLocaleLowerCase().startsWith(search));
        if (match) highlight(match);
    });
    statusSelect.addEventListener('change', () => {
        syncStatus();
        recalculate();
        markChange();
    });
    syncStatus();
    statusSelect.hidden = true;
    trigger.hidden = false;
}
const lookups = new Map();
function stopLookup(box) {
    const last = lookups.get(box);
    if (last) {
        clearTimeout(last.timer);
        last.controller.abort();
        lookups.delete(box);
    }
    box.replaceChildren();
    box.hidden = true;
}
function runLookup(input, box, active, fetchItems, title, select, cover) {
    stopLookup(box);
    if (!active) return;
    const controller = new AbortController();
    const timer = setTimeout(async () => {
        try {
            const items = await fetchItems(controller.signal);
            if (controller.signal.aborted) return;
            box.hidden = false;
            if (!items.length) {
                box.textContent = @js(__('sCommerce::global.no_data_found'));
                return;
            }
            if (box.hasAttribute('data-matches')) {
                const count = document.createElement('div');
                count.className = 'so-match-count';
                count.setAttribute('role', 'status');
                count.textContent = @js(__('sCommerce::order.matches')).replace(':count', items.length);
                box.append(count);
            }
            items.slice(0, 40).forEach(item => {
                const button = document.createElement('button');
                button.type = 'button';
                if (cover && safeUrl(cover(item))) {
                    const img = document.createElement('img');
                    img.src = safeUrl(cover(item));
                    img.width = img.height = 40;
                    img.alt = '';
                    button.append(img);
                }
                button.append(title(item));
                button.addEventListener('click', event => {
                    event.preventDefault();
                    stopLookup(box);
                    select(item);
                });
                box.append(button);
            });
        } catch (_) {
            if (!controller.signal.aborted) {
                box.hidden = false;
                box.textContent = errorLabel;
            }
        }
    }, 270);
    lookups.set(box, {timer, controller});
}
const nameParts = ['first_name', 'middle_name', 'last_name'];
function customerResult(match) {
    const name = document.createElement('strong');
    name.textContent = match.name || '—';
    const identity = document.createElement('span');
    identity.append(name, ' (ID: ' + match.id + ')');
    const result = document.createDocumentFragment();
    result.append(identity, [match.phone, match.email].filter(Boolean).join(' · '));
    return result;
}
function splitName(name) {
    const parts = name.trim().split(/\s+/);
    inputOf(customer, 'first_name').value = parts.shift() || '';
    inputOf(customer, 'last_name').value = parts.pop() || '';
    inputOf(customer, 'middle_name').value = parts.join(' ');
}
function toggleRecipient() {
    one('[data-recipient-inputs]').hidden = !inputOf(customer, 'different').checked;
}
inputOf(customer, 'different').addEventListener('change', toggleRecipient);
one('[data-split]').addEventListener('click', event => {
    const group = one('.so-parts');
    group.hidden = !group.hidden;
    event.currentTarget.setAttribute('aria-expanded', String(!group.hidden));
    if (!group.hidden) inputOf(customer, 'first_name').focus();
});
customer.addEventListener('input', event => {
    const input = event.target;
    if (input.name === 'fullname') splitName(input.value);
    if (nameParts.includes(input.name)) {
        inputOf(customer, 'fullname').value = nameParts.map(key => valueOf(customer, key)).filter(Boolean).join(' ');
    }
    if (!['fullname','phone','email'].includes(input.name)) return;
    const search = input.value.trim();
    const box = one('[data-matches]');
    box.style.top = (input.offsetTop + input.offsetHeight + 3) + 'px';
    runLookup(input, box, search.length >= 3, async signal => {
        return (await requestData(moduleUrl + '&get=orderSearchCustomers', {search}, signal)).matches || [];
    }, customerResult, match => {
        inputOf(customer, 'fullname').value = match.name || '';
        splitName(match.name || '');
        for (const key of ['phone','email']) inputOf(customer, key).value = match[key] || '';
    });
});
function applyCustomer() {
    const data = Object.fromEntries(new FormData(customer));
    delete data.fullname;
    delete data.different;
    if (!inputOf(customer, 'different').checked) data.recipient_person = data.recipient_phone = '';
    stage('user_info', data);
    fill('[data-name]', nameParts.map(key => data[key].trim()).filter(Boolean).join(' ') || '—');
    for (const key of ['phone','email','recipient_phone','recipient_person']) fill('[data-contact="' + key + '"]', data[key] || '—');
    one('[data-recipient]').hidden = !(data.recipient_person || data.recipient_phone);
}
function showAmountHint(box, amount, code = displayCurrency) {
    const text = one('[data-amount-template]', box);
    text.textContent = text.dataset.amountTemplate.replace(':amount', () => money(amount, code));
}
const endpoints = @js($orderDeliveryLookups ?? []);
function showDelivery() {
    const lists = endpoints[valueOf(delivery, 'method')];
    inputOf(delivery, 'city').closest('label').classList.toggle('so-choice', !!lists?.cities);
    inputOf(delivery, 'warehouse').closest('label').classList.toggle('so-choice', !!lists?.warehouses);
    all('[data-payer]', delivery).forEach(box => {
        box.hidden = box.dataset.payer !== valueOf(delivery, 'payer');
        if (!box.hidden) showAmountHint(box, Number(valueOf(delivery, 'cost')));
    });
}
if (delivery) {
    inputOf(delivery, 'payer').addEventListener('change', showDelivery);
    inputOf(delivery, 'cost').addEventListener('input', showDelivery);
    for (const key of ['city','warehouse']) {
        const input = inputOf(delivery, key);
        const box = one('[data-places="' + key + '"]');
        const list = key === 'city' ? 'cities' : 'warehouses';
        input.addEventListener('input', () => {
            inputOf(delivery, key + '_ref').value = '';
            if (key === 'city') {
                stopLookup(one('[data-places="warehouse"]'));
                inputOf(delivery, 'warehouse').value = inputOf(delivery, 'warehouse_ref').value = '';
            }
            const city = valueOf(delivery, 'city_ref');
            const query = new URLSearchParams({search:input.value.trim(), city});
            const url = endpoints[valueOf(delivery, 'method')]?.[list];
            runLookup(input, box, url && input.value.trim().length > 0 && (key === 'city' || !!city), async signal => {
                return (await requestData(url + '?' + query, null, signal))[list] || [];
            }, result => result.Description, result => {
                input.value = result.Description;
                inputOf(delivery, key + '_ref').value = result.Ref || '';
            });
        });
    }
    inputOf(delivery, 'method').addEventListener('change', () => {
        showDelivery();
        all('[data-places]', delivery).forEach(stopLookup);
        for (const key of ['city','city_ref','warehouse','warehouse_ref']) inputOf(delivery, key).value = '';
    });
}
function applyDelivery() {
    const data = Object.fromEntries(new FormData(delivery));
    shippingRate = exchangeRate(displayCurrency);
    Object.assign(shipping, data);
    stage('details[delivery]', data);
    fill('[data-ship="method"]', inputOf(delivery, 'method').selectedOptions[0].textContent);
    for (const key of ['city','warehouse','tracking']) fill('[data-ship="' + key + '"]', data[key] || '—');
    fill('[data-ship="cost"]', money(Number(data.cost)));
    const copy = one('[data-tracking-row] [data-copy]');
    copy.dataset.copy = data.tracking;
    copy.hidden = !data.tracking;
    one('[data-tracking-row]').hidden = !data.tracking && @js((bool)$tracking);
    one('[data-ttn-warning]').hidden = !data.tracking && !@js((bool)$tracking);
    recalculate();
}
let draftTotal;
function showPayment(event) {
    const code = valueOf(payment, 'currency');
    const rate = exchangeRate(code);
    const paid = paidIn(code);
    const before = beforeAdjustment(code);
    const amount = inputOf(payment, 'total');
    if (event?.target === amount) draftTotal = Number(amount.value) / rate;
    if (event?.target === inputOf(payment, 'currency')) {
        amount.value = (draftTotal == null ? before : exchange(draftTotal, code)).toFixed(2);
    }
    const hint = one('[data-exchange-rate]', payment);
    hint.hidden = code === orderCurrency;
    hint.textContent = '1 ' + orderCurrency + ' = ' + rate + ' ' + code;
    fill('[data-currency-unit]', currencyUnit(code), payment);
    fill('[data-paid]', money(paid, code), payment);
    const adjust = inputOf(payment, 'adjust').checked;
    const manual = inputOf(payment, 'manual').checked;
    const first = one('[data-adjustment]');
    const second = one('[data-manual]');
    first.disabled = first.hidden = !adjust;
    second.disabled = second.hidden = !manual;
    const after = adjust ? Number(valueOf(payment, 'total')) : before;
    fill('[data-original]', money(before, code));
    fill('[data-balance]', money(balanceDue(after, code), code));
    fill('[data-difference]', money(roundMoney(after - before), code));
    const warning = one('[data-conflict]');
    warning.hidden = valueOf(payment, 'status') !== warning.dataset.paid || after <= paid;
    if (!warning.hidden) showAmountHint(warning, roundMoney(after - paid), code);
    one('[type="submit"]', payment).disabled = !payment.checkValidity();
}
payment?.addEventListener('input', showPayment);
function applyPayment() {
    const data = Object.fromEntries(new FormData(payment));
    data.source_currency = orderCurrency;
    data.rate = exchangeRate(data.currency);
    if (data.currency !== displayCurrency) {
        displayCurrency = data.currency;
        fill('[data-order-currency]', orderCurrencies[displayCurrency].label);
        fill('[data-paid]', money(paidIn(displayCurrency)), form);
        fill('[data-ship="cost"]', money(shippingAmount(displayCurrency)));
        const cost = one('[name="details[delivery][cost]"]');
        if (cost) cost.value = shippingAmount(displayCurrency).toFixed(2);
        rows().forEach((row, i) => renderLine(row, orderProducts[i]));
    }
    adjustment = data.adjust ? roundMoney(Number(data.total) - beforeAdjustment(displayCurrency)) : 0;
    stage('details[payment]', data);
    fill('[data-method]', inputOf(payment, 'method').selectedOptions[0].textContent);
    const status = inputOf(payment, 'status');
    if (!data.manual) status.value = @js((string)$item->payment_status);
    const label = one('[data-payment-status]');
    label.className = 'so-link scom-orders-payment scom-orders-payment--' + status.selectedOptions[0].dataset.tone;
    fill('span', status.selectedOptions[0].textContent, label);
    recalculate();
}
function newField(key = '', value = '') {
    const row = one('[data-field-template]').content.firstElementChild.cloneNode(true);
    one('[data-key]', row).value = key;
    one('[data-value]', row).value = value;
    one('[data-remove-field]', row).onclick = () => row.remove();
    one('[data-field-list]').append(row);
}
one('[data-add-field]')?.addEventListener('click', () => newField());
function applyFields() {
    const entries = all('.so-field', fieldsEditor).map(row => [one('[data-key]', row).value.trim(), one('[data-value]', row).value.trim()]);
    if (entries.length > 50 || new Set(entries.map(pair => pair[0])).size !== entries.length) {
        window.alert(errorLabel);
        return false;
    }
    customFields = Object.fromEntries(entries);
    const target = one('[data-fields]');
    target.replaceChildren();
    entries.forEach(([key, value]) => {
        const row = document.createElement('div');
        row.className = 'so-row';
        [key, value].forEach(text => {
            const span = document.createElement('span');
            span.textContent = text;
            row.append(span);
        });
        target.append(row);
    });
    stage('details[fields]', entries.map(([name, value]) => ({name, value})));
    stage('details', {fields_confirmed:'1'});
}
all('dialog').forEach(dialog => {
    const scope = one('form', dialog);
    const kind = scope.dataset.dialog;
    remember(scope);
    all('[data-open="' + kind + '"]').forEach(button => button.addEventListener('click', () => {
        restore(scope);
        if (kind === 'customer') {
            toggleRecipient();
            const numbers = all('.so-delivery [data-copy]').map(button => button.dataset.copy).filter(Boolean);
            fill('[data-ttn-numbers]', numbers.length ? '№' + [...new Set(numbers)].join(', №') + '.' : '', customer);
            one('.so-parts').hidden = true;
            one('[data-split]').setAttribute('aria-expanded', 'false');
        }
        if (kind === 'delivery') {
            fill('[data-currency-unit]', currencyUnit(displayCurrency), delivery);
            inputOf(delivery, 'cost').value = shippingAmount(displayCurrency).toFixed(2);
            showDelivery();
        }
        if (kind === 'fields') {
            one('[data-field-list]').replaceChildren();
            Object.entries(customFields).forEach(([key, value]) => newField(key, value));
            if (!Object.keys(customFields).length) newField();
        }
        if (kind === 'payment') {
            draftTotal = adjustment ? total / exchangeRate(displayCurrency) : null;
            inputOf(payment, 'total').value = total.toFixed(2);
            if (button.hasAttribute('data-payment-status')) inputOf(payment, 'manual').checked = true;
            showPayment();
        }
        dialog.showModal();
    }));
    one('[data-cancel]', scope).onclick = () => dialog.close();
    dialog.addEventListener('close', () => all('.so-results', dialog).forEach(stopLookup));
    dialog.addEventListener('click', event => {
        if (event.target === dialog) dialog.close();
        for (const box of all('.so-lookup .so-results', dialog)) {
            if (!box.contains(event.target) && !event.target.matches('input')) stopLookup(box);
        }
    });
    scope.addEventListener('submit', event => {
        event.preventDefault();
        if (kind === 'products') return;
        const apply = {customer:applyCustomer, payment:applyPayment, delivery:applyDelivery, fields:applyFields}[kind];
        if (apply() === false) return;
        remember(scope);
        dialog.close();
    });
});
const note = one('[name="note"]');
let pending = '';
const preview = one('[data-note-preview]');
function resizeNote() {
    note.style.height = '';
    if (note.value) note.style.height = (note.scrollHeight + note.offsetHeight - note.clientHeight) + 'px';
}
one('[data-edit-note]').addEventListener('click', () => {
    note.value = [pending, note.value.trim()].filter(Boolean).join('\n\n');
    pending = '';
    preview.hidden = true;
    resizeNote();
    note.focus();
});
note.addEventListener('input', () => {
    resizeNote();
    markChange();
});
one('[data-add-note]').addEventListener('click', () => {
    if (note.value.trim()) {
        const combined = [pending, note.value.trim()].filter(Boolean).join('\n\n');
        if (combined.length > note.maxLength) return feedback(errorLabel);
        pending = combined;
        note.value = '';
        resizeNote();
        preview.hidden = false;
        fill('[data-pending-text]', pending, preview);
        markChange();
        feedback(@js(__('sCommerce::order.save_hint')));
    }
    note.focus();
});
form.addEventListener('submit', event => {
    if (pending) {
        note.value = [pending, note.value.trim()].filter(Boolean).join('\n\n');
        pending = '';
        preview.hidden = true;
    }
    if (note.value.length > note.maxLength) {
        event.preventDefault();
        event.stopImmediatePropagation();
        return feedback(errorLabel);
    }
    window.documentDirty = false;
});
form.addEventListener('click', event => {
    if (window.documentDirty && event.target.closest('[data-shipment-save],.product-actual-save,[data-payment-action],[data-print]')) {
        event.preventDefault();
        event.stopImmediatePropagation();
        feedback(@js(__('sCommerce::order.save_hint')));
    }
}, true);
