import assert from 'node:assert/strict';
import fs from 'node:fs';
import vm from 'node:vm';
const calls = [];
let pending = false;
const code = fs.readFileSync(new URL('../../views/scripts/global.blade.php', import.meta.url), 'utf8').replace(/<\/?script>/g, '').replaceAll('@json(csrf_token())', '"fixture-csrf"');
const context = {FormData: class {}, crypto: {randomUUID: () => 'fixture-key-123456789'}, document: {querySelector: () => null}, console: {error() {}},
    fetch: async (url, options) => { calls.push({url, ...options}); return {ok: !pending, status: pending ? 409 : 200, json: async () => ({success: !pending, error_code: pending ? 'checkout_submission_pending' : null})}; }};
vm.createContext(context); vm.runInContext(code, context);
const key = context.createCheckoutKey();
await context.callApi('/scommerce/process-order', {}, 'POST', 'json', key);
await context.callApi('/scommerce/process-order', {}, 'POST', 'json', key);
assert.equal(calls[0].headers['Idempotency-Key'], key);
assert.equal(calls[1].headers['Idempotency-Key'], key);
assert.equal(calls[0].headers['X-CSRF-TOKEN'], 'fixture-csrf');
await context.callApi('/scommerce/process-order', {});
assert.equal(calls[2].headers['Idempotency-Key'], undefined);
assert.equal(calls[2].credentials, 'same-origin');
pending = true;
assert.equal((await context.callApi('/scommerce/process-order', {}, 'POST', 'json', key)).error_code, 'checkout_submission_pending');
assert.equal(calls.length, 4); // No automatic retry or replacement key.
console.log('Passed 7 optional checkout key/CSRF/pending helper checks.');
