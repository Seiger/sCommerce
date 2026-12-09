# Optional checkout replay protection

Run the new `2026_12_09_000000_create_checkout_submissions_table.php` migration
before enabling keyed clients. Deploy `CheckoutSubmission`, checkout, routes,
locale messages and the script helper together. Unkeyed callers keep the legacy
flow during this transition and have no durable duplicate-submit guarantee.

Send a 16–128-character `Idempotency-Key` header (letters, digits, `.`, `_`, `:`,
`-`) or a form/JSON `idempotency_key`. The first character must be alphanumeric.
Header takes precedence. Generate one random key per purchase intent and retain
it through double clicks, transport timeouts and provider errors. A new purchase
or corrected input needs a new key. Store the pending key in the client if retries
must survive a page reload. The server never guesses whether two identical buys
are the same intent.

```js
const key = createCheckoutKey(); // crypto.randomUUID(); secure browser context
// Keep this key for every retry of this purchase, including after a lost response.
const result = await callApi('/scommerce/process-order', {}, 'POST', 'json', key);
// quick-order uses the same fifth parameter; keep its submitted data unchanged.
```

The optional fifth argument adds the header. Keyed JSON 409 responses are returned
to the caller, including pending/reconciliation results; the helper never retries
automatically. Custom forms/scripts must manage their own intent key. Existing
four-argument calls and forms without keys retain their previous behavior.

The key is scoped to the trusted session, authenticated actor and site. Raw keys
and session IDs are not stored. Route kind and a canonical input hash detect
incompatible reuse (409). For normal checkout the input hash covers HTTP input,
not mutable server session data: an existing key always refers to the original
attempt even if the session/cart is now empty or changed. Creating an edited
checkout with a prior key therefore replays the original attempt; use a new key.
CSRF remains mandatory on HTTP replays. Customer order projection and guest
payment-view receipts apply to both creator and replay responses.

One unique DB reservation is committed before execution. Order creation and its
receipt link share a transaction, while provider calls run outside it. Keyed
checkout must not be called inside an existing outer transaction. Receipt/order
reads use the primary connection. Duplicates return the saved response and fresh
order without new payment, delivery calculation, notification or creation events.
Replays do not consume the order quota. A new keyed reservation consumes one slot,
including validation failure, so unsuccessful new keys cannot accumulate unlimited
receipts under an enabled limiter. Unkeyed quota behavior is unchanged.

Pending, crashed or uncertain reservations never take over or expire automatically.
A crash after order save returns that order with reconciliation required (409).
After a provider error, the same key replays its original failed result; inspect
the saved order and use its existing payment flow under the gateway's retry policy.
A checkout key guarantees at most one core execution, not exactly-once external
payment delivery. Mail/domain events remain best effort; interruption can lose
them, and replay deliberately does not resend them.

Do not delete receipts or roll back this migration while keyed retries are still
possible: deleting history removes its protection. Missing schema/identity and
unavailable DB refuse keyed execution (503); malformed explicit keys are 422.
There is no silent fallback for an explicit key.

```sh
export SCOMMERCE_TEST_AUTOLOAD=/path/to/site/core/vendor/autoload.php
php tests/standalone/scommerce-checkout-submissions.php
php tests/standalone/scommerce-checkout-submissions-http.php
# Explicit multi-process fixture, excluded from the default CI script loop:
php tests/standalone/scommerce-checkout-submissions-concurrency.php
node tests/standalone/scommerce-checkout-submissions.mjs
```

Use PHP 8.4, 8.5 and 8.6 with mbstring/SQLite (pcntl for concurrency, bcmath for
measured-quantity regressions). Keep E_ALL/deprecations visible and distinguish
dependency failures from a clean strict pass. The race fixture uses independent
processes/connections and an owned temporary SQLite file; no real gateway, mail,
site database, browser or production service is used. The web-bootstrap middleware
is inert in the HTTP fixture; actual routes, package CSRF and order projection run.
This is not a live MySQL/server/session-concurrency certification.
