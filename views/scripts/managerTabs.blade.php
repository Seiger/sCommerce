<script>
(() => {
    const state = window.evoManagerTabState;
    if (!state || !state.restore || !state.resume) return;
    const moduleUrl = new URL(@json(\Seiger\sCommerce\Services\ManagerUrl::base()), document.baseURI);
    const title = @json(__('sCommerce::global.title'));
    const legacyId = @json(md5(__('sCommerce::global.title')));
    const clean = (url, options) => {
        if (!url) return url;
        const base = new URL(options.base, options.origin);
        const target = new URL(url, base);
        if (target.origin !== moduleUrl.origin) return url;
        if ((target.pathname === base.pathname || target.pathname === base.pathname + 'index.php')
            && target.searchParams.get('a') === '112' && target.searchParams.get('id') === legacyId) {
            target.pathname = moduleUrl.pathname;
            target.searchParams.delete('a');
            target.searchParams.set('id', moduleUrl.searchParams.get('id'));
        }
        if (target.pathname !== moduleUrl.pathname && target.pathname !== moduleUrl.pathname + '/') return url;
        target.searchParams.delete('_token');
        return target.pathname + target.search + target.hash;
    };
    const {restore, resume} = state;
    state.restore = (url, options) => clean(restore(url, options), options);
    state.resume = (saved, options, ...args) => {
        const tab = resume(saved, options, ...args);
        if (tab) {
            const url = clean(tab.url, options);
            if (url !== tab.url && tab.title === 'blank') tab.title = state.title(title);
            tab.url = url;
        }
        return tab;
    };
})();
</script>
