<script>
(() => {
    const question = @js(__('sCommerce::order.repeat_confirm'));
    document.querySelectorAll('[data-repeat-url]').forEach(button => {
        button.addEventListener('click', () => {
            const menu = button.closest('.scom-order-actions-menu');
            if (menu) menu.open = false;
            const message = question.replace(':number', button.dataset.repeatNumber);
            const openDraft = () => window.location.assign(button.dataset.repeatUrl);
            if (typeof window.alertify?.confirm !== 'function') {
                if (window.confirm(message)) openDraft();
                return;
            }
            const content = document.createElement('div');
            content.textContent = message;
            window.alertify.confirm(@js(__('sCommerce::global.repeat_order')), content, openDraft, () => {}).set({
                labels: {ok: @js(__('sCommerce::order.open_draft')), cancel: @js(__('global.cancel'))},
                defaultFocus: 'cancel', transition: 'zoom', movable: false, closableByDimmer: false, pinnable: false
            });
        });
    });
})();
</script>
