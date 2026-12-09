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

## Project overrides

Project-specific endpoints can still be registered through `core/custom/composer.json` under `extra.sapi.route_providers`. sApi discovery gives custom descriptors priority over vendor descriptors for the same `{version}/{endpoint}` key.
