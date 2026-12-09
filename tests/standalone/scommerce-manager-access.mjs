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
for (const action of ['orderDelete', 'productDelete', 'attributeDelete', 'reviewDelete', 'productDuplicate']) {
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
