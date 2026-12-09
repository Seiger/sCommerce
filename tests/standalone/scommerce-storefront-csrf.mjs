import assert from 'node:assert/strict';
import fs from 'node:fs';
import vm from 'node:vm';

// Execute the shipped scripts with a fake browser/fetch; no HTTP or live page is used.
const read = name => fs.readFileSync(new URL(`../../views/scripts/${name}.blade.php`, import.meta.url), 'utf8');
const renderedToken = 'server-rendered-session-token';
const render = source => source.replace(/^@use.*$/gm, '').replace(/<\/?script>/g, '')
    .replaceAll('@json(csrf_token())', JSON.stringify(renderedToken))
    .replace('@json(sWishlist::getWishlist())', '[]')
    .replace(/\{\{route\('([^']+)'\)\}\}/g, (_, name) => `/route/${name}`);
let metaToken = null;
let responseOk = true;
const requests = [];
const events = [];
const clicks = [];
// Minimal FormData fixture also supports the Node 16 used by this workspace.
class FormData {
    constructor() { this.fields = new Map(); }
    append(key, value) { this.fields.set(key, String(value)); }
    get(key) { return this.fields.get(key) ?? null; }
}
const context = {
    FormData, console: {error() {}, warn() {}},
    document: {
        querySelector() { return metaToken === null ? null : {getAttribute: () => metaToken}; },
        querySelectorAll() { return []; },
        addEventListener(name, handler) { if (name === 'click') clicks.push(handler); },
    },
    fetch: async (url, options) => {
        requests.push({url, ...options});
        return {ok: responseOk, status: responseOk ? 200 : 403, json: async () => ({success: 1, products: []}), text: async () => 'text'};
    },
};
context.window = context;
vm.createContext(context);
for (const name of ['global', 'cart', 'wishlist']) vm.runInContext(render(read(name)), context);
context.sCommerce.trigger = (name, data) => events.push({name, data});
const event = () => ({target: {disabled: false}, preventDefault() {}});
const settle = async () => { for (let i = 0; i < 4; i++) await new Promise(setImmediate); };

for (const token of [null, 'meta-session-token']) {
    metaToken = token;
    for (const [fn, args, trigger] of [
        ['addToCart', [12, 2, 'buy'], 'AddedToCart'],
        ['fastOrder', [12, [{name: 'email', value: 'customer@fixture.test'}]], 'FastOrder'],
        ['removeFromCart', [12], 'RemovedFromCart'],
    ]) {
        const e = event();
        responseOk = true;
        const before = events.length;
        context[fn](e, ...args);
        await settle();
        const sent = requests.at(-1);
        assert.equal(sent.headers['X-CSRF-TOKEN'], token || renderedToken);
        assert.equal(sent.credentials, 'same-origin');
        assert.ok(sent.body instanceof FormData);
        assert.equal(sent.body.get('productId'), '12');
        assert.equal(events.length, before + 1);
        assert.equal(events.at(-1).name, trigger);
        assert.equal(e.target.disabled, false);

        responseOk = false;
        const successEvents = events.length;
        const count = requests.length;
        context[fn](e, ...args);
        await settle();
        assert.equal(requests.length, count + 1, 'A rejected operation is never retried automatically');
        assert.equal(events.length, successEvents, 'HTTP refusals do not emit success events');
        assert.equal(e.target.disabled, false, 'Refusal releases the button');
    }

    for (const body of [new FormData(), {product: 12}]) {
        responseOk = true;
        assert.equal((await context.callApi('/fixture', body)).success, 1);
        const sent = requests.at(-1);
        assert.equal(sent.headers['X-CSRF-TOKEN'], token || renderedToken);
        assert.equal(sent.credentials, 'same-origin');
        if (!(body instanceof FormData)) {
            assert.equal(sent.headers['Content-Type'], 'application/json');
            assert.deepEqual(JSON.parse(sent.body), body);
        }
    }

    // The wishlist uses callApi; a 403 returns null and must release the button without
    // throwing a TypeError, changing wishlist classes, or firing a success event.
    const target = {disabled: false, dataset: {scWishlist: '12'}};
    target.closest = () => target;
    const before = events.length;
    responseOk = false;
    await clicks.at(-1)({target, preventDefault() {}});
    assert.equal(target.disabled, false);
    assert.equal(events.length, before);
    assert.equal(requests.at(-1).headers['X-CSRF-TOKEN'], token || renderedToken);
}
console.log('Storefront CSRF UI checks passed: token transport, JSON/FormData and refused-operation handling.');
