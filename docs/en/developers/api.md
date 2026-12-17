---
id: api
title: API integration
sidebar_position: 7
---

## sCommerce API package

sCommerce no longer registers `sApi` route providers itself. Data exchange endpoints for categories, products, orders, payments, statuses, and currency rates are provided by the separate `seiger/scommerce-api` package.

Install `seiger/sapi` and `seiger/scommerce-api` in the project when API integration is required. The `scommerce-api` package owns the `extra.sapi.route_providers` metadata, so it can expose `/api/v1/*` endpoints without conflicting with the storefront package.

## Storefront session requests

POST requests to `scommerce/add-to-cart`, `remove-from-cart`, `set-order-data`,
`process-order`, `pay-order/{method?}`, `quick-order`, `wishlist`, `vat-display`
and `container-exchange` require the current Evo session CSRF token. This applies
to guests and logged-in customers, with and without friendly URL suffixes.
These are session-backed storefront endpoints; the separate `/api/v1/*` integration
routes retain their own authentication.

Send `csrf_token()` in a form/JSON body as `_token`, or in `X-CSRF-TOKEN`, together
with the session cookie. A supplied body token takes precedence over the header.
Query parameters, cookies containing only a token, and `X-Requested-With` do not
authorize the operation. Invalid or missing tokens return JSON HTTP `403` with
`success: false` and `error_code: csrf_token_mismatch` before the handler runs.
Reload the page after token rotation; do not automatically replay failed operations.

```blade
<meta name="csrf-token" content="{{ csrf_token() }}">
<form method="post" action="{{ route('sCommerce.processOrder') }}">
    @csrf
    <button type="submit">Place order</button>
</form>
```

```javascript
fetch('/scommerce/set-order-data', {
    method: 'POST',
    credentials: 'same-origin',
    headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
    },
    body: JSON.stringify({email: 'customer@example.com'})
});
```

Package cart scripts and `callApi()` send the meta token or fall back to the token
rendered into their Blade view. Render token-bearing HTML/scripts per session;
exclude these fragments from shared page/CDN caches. Custom checkout forms and
scripts must send the token too. Provider `payment-callback/*` routes are outside
this browser middleware; callback authentication remains the payment method's job.

### Language of storefront requests

With **sLang**, the language comes from the URL prefix (`/en/...`), but the `scommerce/*`
routes have no prefix. These routes therefore take the language of the page that sent the
request: first from the `X-sCommerce-Locale` header, otherwise from the language prefix of a
same-host `Referer`. The value must be one of sLang's front-end languages; anything else is
ignored and the default language is used. The order `lang`, product titles in cart responses
and generated links then follow that language.

Browsers send a same-origin `Referer` with the path by default. If your site sets a
`Referrer-Policy` that removes the path (`no-referrer`, `origin`, `strict-origin`), send the
header from custom scripts rendered by Blade:

```blade
<script>
    const headers = {'X-sCommerce-Locale': @json(evo()->getLocale())};
</script>
```

Without sLang the header is ignored.

## CSV uploads

CSV import uses sTask 2.3.3 or newer. New CSV uploads go to `storage/uploads`.
`storage/stask/uploads` is deprecated for uploads but remains an approved source
for explicitly registered legacy files. Other workers migrate independently.

The upload response includes `upload_id`; pass it to the worker's `import` action.
The ID belongs to the authenticated manager, worker and one admitted task.
Paths and `filename` options cannot authorize import. Run/upload endpoints require
manager authentication and `stask` permission. Unregistered old files must be
uploaded again or adopted by trusted server code through `TaskUploadStorage::register()`.

```php
$task = $worker->createTask('import', ['upload_id' => $uploadResponse['upload_id']]);
```

Receipts expire after seven days. Use a regular CSV inside one of the two approved
roots. The worker rejects symlinks and altered file contents.
The worker parses the verified open stream. Update both sTask and sCommerce together.

sTask accepts uploads up to 100 MiB. Split files larger than 50 MiB or with more
than 1,000,000 data records before importing into sCommerce. Repeat the header in each file. The header does not count towards the record limit. Quoted line breaks
stay within a record. Options are checked before queueing and again at execution.

- Both actions accept a single printable ASCII character or tab for `delimiter`
  (default `;`), one visible ASCII character for `enclosure` (default `"`), and
  a backslash (default) or an empty string for `escape`. Use distinct characters.
- For `import`, supply `upload_id`. Set `batch_size` to an integer from 1 to 1000
  (default 100). Keep `use_temp_table` disabled.
- For `export`, `add_bom` defaults to true. Boolean options accept `true`, `false`,
  `1`, `0` or their string equivalents.

## Project overrides

Project-specific endpoints can still be registered through `core/custom/composer.json` under `extra.sapi.route_providers`. sApi discovery gives custom descriptors priority over vendor descriptors for the same `{version}/{endpoint}` key.

## Paying a saved order again

`POST /scommerce/pay-order/{method?}` requires a session CSRF token and `order`,
the opaque identifier of a saved order. A numeric primary ID is not a substitute.
Orders with `user_id > 0` require their web owner; a guest order's opaque identifier is its
capability. Missing, deleted, ambiguous or foreign orders return `404` before
the payment method is called.

The method comes from `payment_info.method`. A conflicting URL method or body
`payment_method` returns `409`, including another configured instance. The method
receives saved order data and server-built `order`, `payment`, `payment_method`
and `checkout_context`. Client fields `cost`, `products`, `currency`, owner, customer fields,
`payment_info`, `payment_request` and test/live flags cannot replace them;
arbitrary request fields are not forwarded to `processPayment()`.

Received, refunded, disputed and pending-verification payments do not start a new
collection. A full-cost method cannot collect again against received or reserved
funds. Only `InstallmentPaymentMethodInterface` methods may collect an exact ledger
balance or due installment. Legacy partial/authorized payments without a known
amount require reconciliation. Nothing due returns `409`; unsupported schedules
return `422`. The HTTP response preserves rejection codes and gateway `503`.
Failed responses expose only error fields, excluding internal bindings and URLs.

Gateways own row locking, revalidation and attempt reuse. Persist a reservation
before external creation or use documented provider idempotency. `payOrder()`
does not wrap the bank request in a transaction that could roll back the durable
reservation. Offline results `true` and `false` are normalized to result arrays.
