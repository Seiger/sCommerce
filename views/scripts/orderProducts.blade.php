const body = one('#order-products-table tbody');
const rows = () => all('tr[data-product-index]', body);
const shippingCost = value => value.payer === 'order' ? Number(value.cost) : 0;
const productsTotal = () => roundMoney(orderProducts.reduce((total, product) => total + lineSum(product), 0));
const depositOf = product => roundMoney((Number(product.deposit_unit) || 0) *
    Math.max(product.deposit_returned_quantity || 0, product.quantity - (product.exchange_quantity || 0)));
const deposits = () => roundMoney(orderProducts.reduce((total, product) => total + depositOf(product), 0));
const initialProducts = productsTotal() + deposits();
const initialShipping = shippingCost(shipping);
const discount = Number(one('[data-discount]').dataset.discount);
let shippingRate = 1;
const shippingAmount = code => roundMoney(Number(shipping.cost) * exchangeRate(code) / shippingRate);
// Keep the submitted products in the stored currency. Convert once on the server after line edits.
function previewLine(product) {
    if (displayCurrency === orderCurrency) return product;
    const converted = {...product};
    const rate = exchangeRate(displayCurrency);
    converted.priceNumber = Math.round(Number(sCommerceMeasured.numericPrice(product)) * rate * 1e5) / 1e5;
    converted.deposit_unit = Math.round((product.deposit_unit || 0) * rate * 1e5) / 1e5;
    return converted;
}
function renderLine(row, product) {
    const preview = previewLine(product);
    const price = one('.so-col-price span', row);
    price.textContent = (price.dataset.unitPrice || '{price}').replace('{price}', () => money(sCommerceMeasured.numericPrice(preview)));
    const discount = exchange(Number(product.discount_amount || 0));
    fill('.so-col-discount span', discount ? money(discount) : money(0).replace(/0[.,]0+/, '0'), row);
    fill('[data-line-deposit]', money(depositOf(preview)), row);
    fill('.product-sum', money(lineSum(preview)), row);
}
function beforeAdjustment(code) {
    const base = Math.max(0, roundMoney(startingTotal - initialProducts + productsTotal() + deposits()));
    return Math.max(0, roundMoney(exchange(base, code) - exchange(initialShipping, code) +
        (shipping.payer === 'order' ? shippingAmount(code) : 0)));
}
let adjustment = 0;
let total = startingTotal;
const markChange = () => { window.documentDirty = true; };
const closedStatuses = @js($closedStatuses);
function balanceDue(value, code = displayCurrency) {
    const status = one('select[name="status"]');
    if (closedStatuses.includes(status?.disabled ? @js((int)$item->status) : Number(status?.value))) return 0;
    return Math.max(0, roundMoney(value - paidIn(code)));
}
function recalculate() {
    const lines = orderProducts.map(previewLine);
    const goods = roundMoney(lines.reduce((sum, line) => sum + lineSum(line), 0));
    const deposit = roundMoney(lines.reduce((sum, line) => sum + depositOf(line), 0));
    const included = shipping.payer === 'order' ? shippingAmount(displayCurrency) : 0;
    total = Math.max(0, roundMoney(beforeAdjustment(displayCurrency) + adjustment));
    const other = roundMoney(total - goods - deposit - included + exchange(discount));
    fill('[data-products-total]', money(goods));
    fill('[data-deposit]', money(deposit));
    one('[data-deposit-row]').hidden = !deposit;
    fill('[data-shipping-total]', money(included));
    fill('[data-discount]', money(-exchange(discount)));
    const excise = one('[data-excise]');
    if (excise) excise.textContent = money(exchange(Number(excise.dataset.excise)));
    fill('[data-other]', money(other));
    one('[data-other-row]').hidden = !other;
    fill('[data-total]', money(total));
    fill('[data-due]', money(balanceDue(total)));
    const paymentMethod = one('[name="details[payment][method]"]');
    if (one('[data-link-row]')) {
        one('[data-link-row]').hidden = displayCurrency !== orderCurrency || total !== startingTotal || !balanceDue(total) ||
            (paymentMethod && paymentMethod.value !== @js($paymentKey));
    }
    if (one('[name="details[payment][total]"]')) one('[name="details[payment][total]"]').value = total.toFixed(2);
}
function syncProducts() {
    one('#products-data').value = JSON.stringify(orderProducts);
    one('.so-empty').hidden = orderProducts.length > 0;
    recalculate();
    markChange();
}
function changeLine(row) {
    const product = orderProducts[Number(row.dataset.productIndex)];
    const input = one('.so-qty input', row);
    const factor = Number(input.dataset.factor);
    const quantity = parseAmount(input.value.replace(',', '.'), factor);
    if (!quantity || !input.value || !input.validity.valid) {
        input.value = sCommerceMeasured.toUnits(product.quantity, factor);
        return;
    }
    product.quantity = quantity;
    const exchange = one('.product-exchange', row);
    if (exchange) {
        exchange.max = Math.max(0, quantity - (product.deposit_returned_quantity || 0));
        product.exchange_quantity = Math.min(Number(exchange.max), Math.max(0, parseInt(exchange.value, 10) || 0));
        exchange.value = product.exchange_quantity;
    }
    renderLine(row, product);
    syncProducts();
}
body.addEventListener('change', event => {
    if (event.target.matches('.so-qty input,.product-exchange')) changeLine(event.target.closest('tr'));
});
body.addEventListener('click', event => {
    const button = event.target.closest('button[data-step],button.remove-product');
    if (!button) return;
    const row = button.closest('tr');
    if (button.hasAttribute('data-step')) {
        const input = one('.so-qty input', row);
        input.stepUp(Number(button.dataset.step));
        changeLine(row);
    } else if (window.confirm(@js(__('sCommerce::global.confirm_delete')))) {
        orderProducts.splice(Number(row.dataset.productIndex), 1);
        row.remove();
        rows().forEach((item, index) => { item.dataset.productIndex = index; });
        syncProducts();
    }
});
function safeUrl(value) {
    if (!value) return '';
    try {
        const url = new URL(value, location.href);
        return ['http:', 'https:'].includes(url.protocol) ? url.href : '';
    } catch (_) { return ''; }
}
function addProduct(result) {
    const {inventory, line_key, ...product} = result;
    const row = one('tr', one('[data-new-line]').content).cloneNode(true);
    row.dataset.productIndex = orderProducts.length;
    product.quantity = Number(product.quantity_min) || 1;
    const name = one('[data-product-name]', row);
    name.textContent = product.title || '—';
    if (safeUrl(product.link)) name.href = safeUrl(product.link);
    if (safeUrl(product.coverSrc)) one('img', row).src = safeUrl(product.coverSrc);
    if (showSku) fill('[data-sku]', product.sku || '', row);
    const factor = Math.max(1, Math.round((product.factor || 1) / (product.price_per || 1)));
    const input = one('.so-qty input', row);
    input.dataset.factor = factor;
    input.value = input.min = sCommerceMeasured.toUnits(product.quantity, factor);
    input.step = sCommerceMeasured.toUnits(product.quantity_step || 1, factor);
    const unit = product.price_unit || @js(__('sCommerce::global.pcs'));
    if (product.measure) fill('[data-unit]', unit, row);
    fill('.so-col-stock span', inventory == null ? '—' : sCommerceMeasured.toUnits(inventory, factor) + ' ' + unit, row);
    renderLine(row, product);
    orderProducts.push(product);
    body.append(row);
    syncProducts();
}
one('[data-dialog="products"]').addEventListener('submit', event => event.preventDefault());
const picker = one('#so-products');
const search = one('[name="search"]', picker);
search.addEventListener('input', () => {
    const query = search.value.trim();
    runLookup(search, one('[data-products-found]'), query.length >= 2, async signal => {
        const url = new URL(moduleUrl, location.href);
        url.searchParams.set('get', 'orderSearchProducts');
        url.searchParams.set('search', query);
        url.searchParams.set('currency', orderCurrency);
        return (await requestData(url, null, signal)).products || [];
    }, product => [product.title, [product.sku, money(exchange(product.priceNumber))].filter(Boolean).join(' · ')].join('\n'), product => {
        addProduct(product);
        picker.close();
    }, product => product.coverSrc);
});
