// Actual quantity of a cut or weighed line, saved on its own and reloaded.
$(document).on('click', '.product-actual-save', async function() {
    const box = this.closest('.product-actual');
    const body = new FormData();
    body.set('_token', document.querySelector('meta[name="csrf-token"]')?.content || $('#form [name="_token"]').val() || '');
    body.set('order', box.dataset.order);
    body.set('nonce', box.dataset.nonce);
    body.set('line_key', box.dataset.lineKey);
    body.set('amount', String(box.querySelector('.product-actual-amount').value).replace(',', '.'));
    body.set('over_tolerance', box.querySelector('.product-actual-over')?.checked ? '1' : '0');
    this.disabled = true;
    try {
        const response = await fetch(box.dataset.url, {method: 'POST', body, headers: {'X-Requested-With': 'XMLHttpRequest'}});
        const data = await response.json();
        if (response.ok && data.success) {
            alertify.success(data.message);
            window.setTimeout(function () { window.location.reload(); }, 800);
            return;
        }
        alertify.error(String(data.message || ''));
    } catch (error) {
        alertify.error(@json(__('sCommerce::global.bulk_status_error')));
    }
    this.disabled = false;
});
