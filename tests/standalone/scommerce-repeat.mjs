import assert from 'node:assert/strict';
import fs from 'node:fs';
import vm from 'node:vm';

const confirmScript = fs.readFileSync(new URL('../../views/scripts/orderRepeatConfirm.blade.php', import.meta.url), 'utf8')
    .replace(/<\/?script>/g, '')
    .replaceAll("@js(__('sCommerce::order.repeat_confirm'))", '"Repeat #:number?"')
    .replace(/@js\(__\('([^']+)'\)\)/g, '"$1"');
for (const fromMenu of [false, true]) {
    const menu = fromMenu ? {open: true} : null;
    const destinations = [];
    let click, prompt;
    const button = {
        dataset: {repeatUrl: '/manager/?get=order&i=0&repeat_from=31', repeatNumber: '3166'},
        closest: () => menu,
        addEventListener(name, handler) { assert.equal(name, 'click'); click = handler; },
    };
    const window = {
        location: {assign: url => destinations.push(url)},
        alertify: {confirm(title, content, ok, cancel) {
            prompt = {message: content.textContent, ok, cancel};
            return {set: options => assert.equal(options.defaultFocus, 'cancel')};
        }},
    };
    vm.runInNewContext(confirmScript, {window, document: {querySelectorAll: () => [button], createElement: () => ({})}});
    click();
    assert.equal(prompt.message, 'Repeat #3166?');
    if (menu) assert.equal(menu.open, false);
    prompt.cancel();
    assert.deepEqual(destinations, [], 'Cancel leaves the current page open');
    click();
    prompt.ok();
    assert.deepEqual(destinations, [button.dataset.repeatUrl], 'Confirm opens the draft using the internal source ID');
    window.alertify = null;
    window.confirm = () => false;
    click();
    assert.equal(destinations.length, 1, 'Native confirmation can also be cancelled');
    window.confirm = () => true;
    click();
    assert.equal(destinations.length, 2);
}

const source = fs.readFileSync(new URL('../../views/scripts/orderRepeat.blade.php', import.meta.url), 'utf8')
    .replace(/const fallback = @js\([^\n]+\);/, 'const fallback = "Save failed";');
function setup(fetch) {
    let handler;
    const state = {requests: [], destinations: [], errors: [], warnings: []};
    const feedback = {hidden: true, textContent: ''};
    const attrs = new Map();
    const form = {
        action: 'https://shop.test/manager/?a=112&_token=stale&get=orderRepeatSave',
        querySelector: () => feedback,
        setAttribute: (key, value) => attrs.set(key, value),
        removeAttribute: key => attrs.delete(key),
    };
    class FormData {
        constructor() { this.values = new Map([['_token', 'form-token'], ['repeat_token', 'same-draft']]); }
        get(key) { return this.values.get(key); }
        set(key, value) { this.values.set(key, value); }
    }
    const context = {
        $: () => ({on: (name, fn) => { assert.equal(name, 'submit'); handler = fn; }}),
        FormData, URL, documentDirty: true,
        document: {
            querySelector: () => ({content: 'fresh-token'}),
            createElement: () => ({textContent: '', get innerHTML() { return this.textContent.replaceAll('<', '&lt;').replaceAll('>', '&gt;'); }}),
        },
        window: {
            location: {href: 'https://shop.test/manager/', origin: 'https://shop.test', assign: url => state.destinations.push(url)},
            alertify: {error: text => state.errors.push(text), warning: text => state.warnings.push(text)},
        },
        fetch: async (url, options) => { state.requests.push({url, options}); return fetch(); },
    };
    vm.createContext(context);
    vm.runInContext(source, context);
    const submit = () => handler.call(form, {preventDefault() {}});
    return {state, context, submit, feedback, attrs};
}
let resolve;
const pending = new Promise(done => { resolve = done; });
const success = setup(() => pending);
const first = success.submit();
await success.submit();
assert.equal(success.state.requests.length, 1, 'Concurrent submit blocked');
assert.equal(success.state.requests[0].options.body.get('_token'), 'fresh-token');
assert.equal(success.state.requests[0].options.body.get('repeat_token'), 'same-draft');
assert.equal(new URL(success.state.requests[0].url).searchParams.has('_token'), false);
resolve({ok: true, json: async () => ({success: true, url: '?a=112&get=order&i=50'})});
await first;
assert.equal(success.state.destinations.length, 1);
assert.equal(success.context.documentDirty, false);
for (const response of [
    {ok: false, json: async () => ({message: '<img src=x onerror=alert(1)>'})},
    {ok: true, json: async () => { throw new Error('Invalid JSON'); }},
    {ok: true, json: async () => ({success: true, url: 'https://other.test/'})},
]) {
    const failure = setup(async () => response);
    await failure.submit();
    assert.equal(failure.state.destinations.length, 0);
    assert.equal(failure.feedback.hidden, false);
    assert.equal(failure.context.documentDirty, true);
    assert.equal(failure.attrs.has('aria-busy'), false);
    assert.equal(failure.state.errors[0].includes('<img'), false);
    await failure.submit();
    assert.equal(failure.state.requests.length, 2, 'Retry enabled after failure');
}
console.log('Repeat UI checks passed: confirm and cancel, CSRF, duplicate submit, redirect, errors, safe Alertify and retry');
