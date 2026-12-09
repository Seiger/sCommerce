# Dynamic pricing

`sPriceResolver` is the single source for `price`, `oldPrice`, `priceAsFloat` and `oldPriceAsFloat` in product models, storefront, cart and checkout.

When sPricing is available, it receives the current-user context. If it is not installed or cannot return an applicable price, sCommerce keeps the historical `price_special` / `price_regular` rule. Existing stores therefore remain compatible.

Cached product or page data stay user-neutral. The resolver applies the current user's price during the request, preventing a shared cache from leaking one customer's price to another.


## Manager action permissions

| Permission | Actions |
| --- | --- |
| `scommerce_orders_edit` | Order edits, status changes, repeat orders, shipments and actual quantities |
| `scommerce_catalog_edit` | Products, attributes, content, sorting, duplication and catalog deletion |
| `scommerce_reviews_edit` | Review editing and deletion |
| `scommerce_payments_manage` | Payment settings, credentials, connection checks and method registration |
| `scommerce_deliveries_manage` | Delivery settings, prices and method registration |
| `scommerce_currencies_manage` | Currency exchange rates |

Run the package migrations (`php artisan migrate` in the CMS core) before enabling this version. The new migration grants these six permissions only to administrator role 1. Assign the required permissions to other roles explicitly, then sign out and back into the manager to refresh session permissions. No fallback grants all module users write access.

`exec_module` and a validated manager session are required for every built-in action. Existing order/catalog/review views stay readable by module users; save, create, duplicate and delete controls follow their action grant. Configuration tabs and credential forms require the corresponding management permission. Order deletion and global settings still require `settings`. Existing capture/refund/cancel/record permissions govern financial actions. Manual payment-status overrides in the order form require `scommerce_payment_record`, plus refund/capture permissions for affected refund/authorization states and cancel permission when clearing or failing payment; checking both old and new states prevents erasing protected evidence.

Mutations require a physical POST and a matching CSRF token in the body or `X-CSRF-TOKEN` header. A query-only token is insufficient. Update custom delete/duplicate links to POST and add body tokens to custom forms. The built-in UI already does this. Payment connection checks also use POST. Reading the payment/delivery list no longer registers methods: use **Register available methods** to run explicit authorized registration.

The default product gallery policy additionally requires `scommerce_catalog_edit` for writes, alongside the existing CMS document/file permissions. Custom gallery policies retain their own responsibility. CMS ModuleAccess remains required; external manager tabs/handlers must enforce their own permissions and CSRF. No site database or installed project is migrated by editing the package checkout.


## Saving manager reviews

`ReviewActionController` checks POST, CSRF and `scommerce_reviews_edit`, then passes the request body to `ReviewWriter`. Allowed fields: `product`, `parent`, `rating`, `published`, `name`, `title`, `message`, `pros`, `cons`, `image`. Unknown keys and future database columns do not become writable automatically. Payload `user`, `lang`, `created_at`, `updated_at` and `id` are ignored; a validated `i` selects the target. A missing positive ID returns 404 instead of creating another review.

Rating is an integer 1–5 and publication is 0/1. Name, title, pros and cons are UTF-8 strings up to 255 characters; the message retains the MEDIUMTEXT limit. `product=0` supports a review without a product; positive IDs must exist. `parent=0` is a standalone review. Ancestors must be acyclic, share the product and locale, and not exceed 100 levels. A review with replies cannot be deleted or moved separately; update the reply links first.

New reviews use `user=0`, server timestamps and locale `base`; a new reply inherits its validated parent's locale. Existing authors, locales and creation dates are retained. The form date is read-only. `image` may keep its current value or become empty; arbitrary new paths and URLs are refused. Clearing the reference does not delete the file.

Validation precedes writes. Review save/delete and its vote contribution run in one transaction with product/review locks. Text edits and repeated saves do not add votes. Model, listener or aggregate failures roll back both parts. Visible cache data is invalidated after commit in the normal CMS bootstrap. No new migration or Composer dependency is required; custom manager forms must follow the same field contract.
