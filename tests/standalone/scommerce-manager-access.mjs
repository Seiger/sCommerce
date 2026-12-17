// Exercise the actual manager mutation helper with a minimal DOM; no browser/site requests.
import {readFileSync} from 'node:fs';
import {strict as assert} from 'node:assert';
import vm from 'node:vm';
const source = readFileSync(new URL('../../views/index.blade.php', import.meta.url), 'utf8');
const match = source.match(/function submitManagerAction\(href\) \{[\s\S]*?\n        \}/);
assert.ok(match, 'Actual explicit POST helper is present');
const forms = [];
const context = {
    URL,
    window: {location: {href: 'https://shop.test/manager/index.php?a=112', origin: 'https://shop.test'}},
    document: {
        body: {append(form) { forms.push(form); }},
        createElement(tag) { return {tag, children: [], append(item) { this.children.push(item); }, submit() { this.submitted = true; }}; },
    },
};
vm.createContext(context);
vm.runInContext(match[0].replace('@json(csrf_token())', JSON.stringify('manager-body-token')), context);
let checks = 1;
for (const action of ['orderDelete', 'productDelete', 'attributeDelete', 'reviewDelete', 'productDuplicate', 'thirdParty']) {
    context.submitManagerAction(`/manager/index.php?a=112&id=9&get=${action}&i=42&_token=url-token`);
    const form = forms.at(-1);
    assert.equal(form.method, 'post');
    assert.equal(new URL(form.action).searchParams.get('get'), action);
    assert.equal(new URL(form.action).searchParams.get('i'), '42');
    assert.equal(new URL(form.action).searchParams.has('_token'), false);
    assert.equal(form.children.length, 1);
    assert.equal(form.children[0].name, '_token');
    assert.equal(form.children[0].value, 'manager-body-token');
    assert.equal(form.submitted, true);
    checks += 8;
}
const count = forms.length;
context.submitManagerAction('https://other.test/?get=productDelete');
assert.equal(forms.length, count); checks++;
assert.ok(source.includes("submitManagerAction(_this.attr('data-href'))")); checks++;
assert.ok(source.includes('submitManagerAction(href)')); checks++;
const payment = readFileSync(new URL('../../views/paymentTab.blade.php', import.meta.url), 'utf8');
assert.ok(payment.includes("fetch(url, {method: 'POST'")); checks++;
assert.ok(payment.includes("'X-CSRF-TOKEN': @json(csrf_token())")); checks++;
console.log(`Passed ${checks} manager mutation JavaScript checks (actual helper, isolated DOM).`);

// Run the adapter against the checked-out Evo implementation, including its private restore() in resume().
if (process.env.EVO_MANAGER_TAB_STATE) {
    const core = readFileSync(process.env.EVO_MANAGER_TAB_STATE, 'utf8');
    const adapter = readFileSync(new URL('../../views/scripts/managerTabs.blade.php', import.meta.url), 'utf8');
    for (const path of ['/manager/', '/shop/admin/']) {
        const origin = 'https://shop.test';
        const base = origin + path;
        const options = {origin, base, token: 'current-token'};
        const document = {baseURI: base, querySelectorAll: () => []};
        const window = {};
        const sandbox = vm.createContext({URL, document, window});
        vm.runInContext(core, sandbox);
        const modulePath = path + 'modules/commerce';
        const home = modulePath + '?id=commerce';
        const args = [home, 'Commerce', 'legacy'];
        vm.runInContext(adapter.replace(/<\/?script>/g, '').replace(/@json\([^\n]*?\)(?=, document\.baseURI|;)/g, () => JSON.stringify(args.shift())), sandbox);
        const state = window.evoManagerTabState;
        const page = home + '&get=products&page=3';
        const stored = state.remember(page + '&_token=old-token', options);
        const resumed = state.resume(stored, options, document);
        assert.equal(resumed.url, page);
        assert.equal(resumed.title, 'Commerce');
        assert.equal(state.restore(base + '#' + page, options), page);
        assert.equal(state.restore('modules/commerce', options), modulePath);
        assert.equal(state.restore('modules/commerce/', options), modulePath + '/');
        assert.equal(state.restore('?a=112&id=legacy&get=products&page=3', options), page);
        assert.equal(state.restore('https://other.test' + home, options), '');
        assert.equal(state.restore('?a=112&id=other', options), '?a=112&id=other&_token=current-token');
        const history = '#' + state.storage(resumed.url, options);
        assert.equal(history, '#' + page);
        assert.doesNotMatch(JSON.stringify({stored, resumed, history}), /_token|current-token|old-token/);
    }
    console.log('Passed Evo tab history and restore checks for root and subdirectory installs.');
}
