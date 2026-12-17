# Dynamic pricing

`sPriceResolver` is the single source for `price`, `oldPrice`, `priceAsFloat` and `oldPriceAsFloat` in product models, storefront, cart and checkout.

When sPricing is available, it receives the current-user context. If it is not installed or cannot return an applicable price, sCommerce keeps the historical `price_special` / `price_regular` rule. Existing stores therefore remain compatible.

Cached product or page data stay user-neutral. The resolver applies the current user's price during the request, preventing a shared cache from leaking one customer's price to another.


## Restore manager tabs safely

`sCommerce::moduleUrl()` returns the module path without a CSRF token. For absolute links in email use `\Seiger\sCommerce\Services\ManagerUrl::base(true)`. The web server must route `<manager>/modules/<id>` to `<manager>/index.php`.

After upgrading, open the module from the menu and replace bookmarks containing `a=112`. When restoring a tab, sCommerce removes the manager's `_token` from its URL. Reopen third-party tabs manually because the manager does not replay POST requests.

Built-in views use GET. Third-party pages and writes require POST with `_token` in the body or the `X-CSRF-TOKEN` header. Use `sCommerce::tabRender()` for custom tabs. Check user permissions in the handler and redirect to a built-in view after saving.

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

## Product search and relevance scores

`sProduct::search()` binds search phrases and words in both `points` and WHERE expressions. Search fields are fixed: SKU, title, long title, intro and content of the selected translation. Query grammar quotes column identifiers, including hyphenated table prefixes. User values never become SQL syntax.

A full normalized phrase match contributes 10 points per field; each matching word adds 1 point per field. `focused` requires the phrase in one field; `all_words` requires all words, potentially across fields; `blurred` and unknown mode values match any word. Repeated words retain their weights. Pagination follows ranking.

`%` and `_` retain their existing LIKE wildcard meaning. An absent `search` adds no score; a present empty or markup-only value adds empty-phrase scores without word filtering. Nonempty short words remain supported by the model. Case/accent comparisons depend on database collation.

Manager and storefront APIs share this scope while retaining their own publication policy and secondary sorting. A project controller can apply different length gates or AJAX conditions. Dedicated regression matrix: `tests/standalone/scommerce-product-search.php`; commands and limits are in `tests/standalone/README.product-search.md`.

## Attribute search

`sAttribute::lang($locale)->search()` searches `pagetitle`, `longtitle`, `introtext` and `content` in the selected translation, with base fallback. Correlated column identifiers use query grammar quoting, including hyphenated table prefixes; locale and search patterns remain bound values.

After existing markup/punctuation normalization, only words longer than two Unicode characters remain. Any retained word may match any field; each word contributes one point per matching field, including repeated words. There is no full-phrase bonus or product search mode. `%` and `_` retain LIKE wildcard meaning inside retained words; aliases are excluded. Absent search adds no score; a present value without retained words adds zero points without filtering.

The manager retains its secondary sorting, pagination and visibility of unpublished attributes; explicit `active()` excludes them. Dedicated model/translation/manager checks and limits: `tests/standalone/README.attribute-search.md`.

## CSV language queries

CSV locale selection uses bindings in WHERE and CASE ordering. Existing alias sources prefer `en` before the configured language; SEO reads prefer `base` before the default locale. Imported default-language SEO maps to base and may reuse a legacy default-locale row. Explicit SEO targets remain bound values. Resource/type/domain filters stay in place.

Existing config normalization and indexed-header parsers retain their behavior; SQL bindings do not validate locale syntax. Global language settings belong to CMS/sLang; CSV imports do not write `s_lang_default`. Model/query, config and header fixtures, PHP 8.4/8.5/8.6 commands and test limits: `tests/standalone/README.csv-languages.md`.

## Checkout retries

During transition, `process-order` and `quick-order` accept an optional `Idempotency-Key` header or `idempotency_key` form/JSON field. Run the checkout-submissions migration before enabling keys. One random key identifies one purchase; reuse it for retries and use a new key for a new intent. Unkeyed callers retain legacy behavior without durable duplicate protection. `callApi` accepts the key as its fifth argument; `createCheckoutKey()` generates a UUID.

Keyed execution reserves a unique session/actor/site receipt in the database and links the order in its save transaction. Replays return the saved result and current customer-safe order without another gateway invocation or notifications. Pending/ambiguous attempts require reconciliation; they never expire or restart automatically. A provider failure replays the same failure and saved order. CSRF still applies. Notification/event delivery remains best effort. Keys refer to the original attempt even if session data changes.

Deployment, key lifecycle, HTTP status handling and PHP 8.4/8.5/8.6/concurrency test boundaries: `tests/standalone/README.checkout-submissions.md`.

## Delivery input

Partial delivery updates use the currently selected method's rules even when a later request omits the method. A method switch clears its previous address and quote. Only explicitly validated scalar/null address leaves persist; array containers do not whitelist unknown children. Scoped wildcards and explicit legacy root address fields are supported, while inactive method branches and root-wide delivery wildcards are excluded. Quotes, tracking, shipment IDs, status and provider state remain server-owned independently of extension rules.

Final checkout validates delivery after authoritative cart refresh and recalculates its cost before saving. Pickup accepts a legacy address string or the shipped widget's configured location index. The manager escapes labels/values and displays nested legacy values as escaped text. No migration is required. Method-specific address formats and custom quote logic remain the provider's responsibility.

Fixtures, PHP 8.4/8.5/8.6 commands, compatibility rules and verification limits: `tests/standalone/README.delivery-input.md`.

## Local language files

Module registration uses the personal manager language from the session, or the global language from the generated cache when the personal value is absent. `LanguageFile` accepts a single locale identifier and a readable file whose canonical path stays inside the language directory; invalid or missing locales use `en`. The cache is read as text. Google Merchant Feed applies the same check to country files. CMS translation namespaces and project overrides are unchanged. Regression coverage and limits: `tests/standalone/README.language-files.md`.

## Payments manager diagnostics

Manager payment discovery and list failures skip the affected candidate or row while other methods continue. Diagnostics use warning-level records in the existing `scommerce` channel with only the stage, configured class name and exception type; exception messages, objects/traces, credentials, settings and request data are omitted. A logger failure does not stop other methods. Saved configurations and the pagination query are preserved; discovery still scans the Composer classmap. Tests and limits: `tests/standalone/README.payment-manager-diagnostics.md`.

## Automatic method discovery

Payment and delivery discovery reads PHP declarations from the existing optimized Composer classmap without executing unrelated files. Namespace imports, aliases and indirect class/interface inheritance identify candidates; runtime Reflection then confirms the interface and rejects abstract classes. Third-party methods remain automatic, with no new registry. Saved configurations and instance identifiers are preserved; an unavailable delivery SDK no longer interrupts other list rows. Runtime-only aliases/declarations require an already-loaded class because their ancestry cannot be inferred safely. PHP tokenizer is required. Tests and limits: `tests/standalone/README.method-discovery.md`.

## Order placement messages

Standard and quick checkout return the existing `sCommerce::order.success` key translated from `lang/<locale>/order.php` in all six package locales. Current/configured fallback translations and namespace/JSON project overrides take priority; English is used when no usable message is available, even if the CMS has no fallback. This does not change global translation settings or claim payment completion. Legacy successful replay responses containing the raw key are translated without changing the receipt or repeating side effects; human-readable snapshots and failure responses are retained. No migration is needed. Tests and limits: `tests/standalone/README.order-messages.md`.

## Payment-instance filters in Orders

Orders options, selection and SQL use the complete payment `key` from `getIdentifier()` (name plus identifier for BasePaymentMethod), so instances sharing a name remain separate. Provider settings cannot override `key` in `getPayments()` or `getPayment()`. New URLs use `payment_method[]=card_A&payment_method[]=card_B` to preserve opaque values; legacy scalar keys and built-in CSV URLs such as `payment_method=cash,bank_invoice` still work. A base name does not select arbitrary instances. Changing/resetting the menu preserves other filters and resets pagination. Stored keys keep their existing format; no migration is needed. Tests and limits: `tests/standalone/README.order-payment-filter.md`.


## Manager product thumbnails

Both Top products dashboard branches and the products list use `ManagerProductImage::url()`. Local covers and remote raster images retain sGallery resizing and placeholders. HTTP(S) SVG URLs remain external img sources, including their query parameters, to avoid the malformed site-prefixed URL reproduced with sGallery 1.5.2. Blade escapes the URL attribute. No migration is required. Root/subdirectory, real gallery/GD and PHP 8.4/8.5/8.6 checks and limits: `tests/standalone/README.manager-product-images.md`.


## API release markers

The last tagged release checked on 10 December 2026 is **1.4.2** (`242cf995`). Version **1.5.0 is planned and unreleased**. A remaining `@since 1.5.0` identifies an API declaration absent from all 38 checked release tags. References to 1.5.0 behavior in this documentation describe the development version.

`@since` records the first release containing the API declaration, rather than its latest implementation change. For example, typed order/payment events and webhook interfaces first shipped in **1.3.15**; stock, shipments, measured quantities, checkout context and cart-line splitting shipped in **1.4.0**; the optional gallery policy adapter shipped in **1.4.2**. Later fixes do not change those introduction versions.

The team schedules removal three minor releases after deprecation is announced. `@todo [remove@1.5] Remove in sCommerce v1.5` is an agreed removal target. Explicit `@deprecated` versions and removal targets are preserved. The first appearance of an annotation in Git does not establish the agreed deprecation announcement date.

CSV uploads require **sTask 2.3.3 or newer**, which contains `TaskUploadStorage` and the upload receipt integration; 2.3.2 does not contain this service. Composer enforces `^2.3.3`. The gallery file/builder APIs exist in **sGallery 1.5.0**; gallery policy registration is guarded when its optional access service is unavailable. Declaration-level tag/commit evidence, corrected versions and the remaining planned markers are recorded in [version-history.json](https://github.com/Seiger/sCommerce/blob/1.x/docs/version-history.json).
