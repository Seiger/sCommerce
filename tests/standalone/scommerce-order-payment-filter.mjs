// Actual filter navigation block from Orders Blade, with a minimal DOM boundary.
import assert from 'node:assert/strict';
import fs from 'node:fs';
import vm from 'node:vm';
const source = fs.readFileSync(process.env.SCOMMERCE_PAYMENT_FILTER_VIEW || new URL('../../views/ordersTab.blade.php', import.meta.url), 'utf8');
const start = source.indexOf("    document.querySelectorAll('.scom-orders-choice-menu')");
assert(start >= 0);
const script = source.slice(start, source.indexOf('</script>', start));
let checks = 0;
function run(values, reset = false, query = 'payment_method=cash&payment_method[]=old&payment_method[0]=older&payment_status=0&status=2&page=4&search=Needle&date_from=2026-12-01') {
    const handlers = {};
    const button = name => ({addEventListener: (type, callback) => { handlers[name] = callback; }});
    const menu = {
        dataset: {filterParams: 'payment_status,payment_method'},
        querySelector: selector => selector === '[data-filter-apply]' ? button('apply') : selector === '[data-filter-reset]' ? button('reset') : null,
        querySelectorAll: selector => {
            const param = /data-filter-param="([^"]+)"/.exec(selector)?.[1];
            return param ? (values[param] || []).map(value => ({value})) : [];
        }
    };
    let target;
    const window = {location: {href: 'https://shop.test/manager/?get=orders&_token=old-token&' + query, assign: url => { target = new URL(url); }}};
    vm.runInNewContext(script, {URL, Array, document: {querySelectorAll: () => [menu]}, window});
    handlers[reset ? 'reset' : 'apply']();
    assert.equal(target.searchParams.has('_token'), false);
    return target;
}
const opaque = 'card,Case&"Київ _A ';
let url = run({payment_method: ['cash', opaque], payment_status: ['3', '6']});
assert.deepEqual(url.searchParams.getAll('payment_method[]'), ['cash', opaque]); checks++;
assert.equal(url.searchParams.has('payment_method'), false); assert.equal(url.searchParams.has('payment_method[0]'), false); checks++;
assert.equal(url.searchParams.get('payment_status'), '3,6'); checks++;
assert.equal(url.searchParams.get('status'), '2'); assert.equal(url.searchParams.get('search'), 'Needle'); assert.equal(url.searchParams.get('date_from'), '2026-12-01'); checks++;
assert.equal(url.searchParams.has('page'), false); checks++;
url = run({payment_method: ['card_A']});
assert.deepEqual(url.searchParams.getAll('payment_method[]'), ['card_A']); checks++;
url = run({payment_method: ['cash']}, true);
assert(!Array.from(url.searchParams.keys()).some(key => key === 'payment_method' || key.startsWith('payment_method[') || key === 'payment_status')); checks++;
assert.equal(url.searchParams.get('status'), '2'); assert.equal(url.searchParams.has('page'), false); checks++;
url = run({payment_method: []});
assert(!Array.from(url.searchParams.keys()).some(key => key.startsWith('payment_method'))); checks++;
console.log(`Passed ${checks} order payment filter navigation checks (actual Blade JavaScript; no browser/network).`);
