# Dynamic pricing

`sPriceResolver` is the single source for `price`, `oldPrice`, `priceAsFloat` and `oldPriceAsFloat` in product models, storefront, cart and checkout.

When sPricing is available, the resolver passes it the current user’s context. If sPricing is missing or returns no applicable price, sCommerce falls back to the original `price_special` / `price_regular` rule for compatibility with existing stores.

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

After updating the package files, run the package migrations (`php artisan migrate` in the CMS core directory). Only the administrator role (ID 1) receives these six permissions automatically. Assign the required permissions to other roles explicitly, then sign out of the manager and back in to refresh the session. Module access alone does not grant write permissions.

Every built-in action requires `exec_module` and a verified manager session. Module users can still view saved orders, the catalog and reviews. The save, create, duplicate and delete buttons reflect the permissions for each action. Configuration tabs and credential forms require the corresponding management permission. Deleting orders and changing global settings still require `settings`. Financial actions use the existing capture, refund, cancel and record permissions. Changing payment status manually requires `scommerce_payment_record`. Changes affecting refunds or authorizations also require the corresponding refund or capture permission. Clearing or rejecting a payment requires cancel permission. sCommerce checks both the previous and the new status to prevent the loss of protected payment data.

Send changes as actual POST requests with the CSRF token in the request body or the `X-CSRF-TOKEN` header. A token in the query string alone is insufficient. Convert custom delete and duplicate links to POST and include the token in custom form bodies. The built-in interface already does this. Payment connection checks also use POST. Viewing the payment or delivery list no longer registers methods. Click **Register available methods** to run registration as a separate action with its own permission check.

The default product gallery policy requires `scommerce_catalog_edit` for writes in addition to the existing CMS document and file permissions. Custom gallery policies must enforce their own checks. CMS ModuleAccess controls access to the module. Third-party manager tabs and handlers must check both permissions and CSRF tokens. Editing the package checkout does not run site migrations or update installed copies.

## Saving order details and linking copies

The [order details form](./user-guide.md) submits `orderSave`, which requires `scommerce_orders_edit`. In custom forms, send only the changes the manager applied in `details[delivery]`, `details[fields]` and `details[payment]`. The last group also requires `scommerce_payment_record`. Sending a nonempty `details` array together with a top-level `payment_status` field returns 422.

For a manual adjustment, send `total` in the target currency and `amount_reason` in `details[payment]`. For a status change, send `status` and `status_reason`. Each reason must contain text. A manual status change creates no entry in the [payment ledger](./developers/payments/index.md).

Confirming a repeat opens a draft. Only `orderRepeatSave` creates the copy. Its first history entry stores the original ID in `repeated_from`. When the original is opened, `OrderDetails::copyEvents()` uses this field to find saved copies, including older ones. Displaying these links requires no writes to the original order’s history.

## Saving manager reviews

`ReviewActionController` checks the POST method, CSRF token and `scommerce_reviews_edit` permission before passing the request body to `ReviewWriter`. Only the following fields are writable — `product`, `parent`, `rating`, `published`, `name`, `title`, `message`, `pros`, `cons` and `image`. Unknown keys and new database columns do not become writable automatically. The handler ignores `user`, `lang`, `created_at`, `updated_at` and `id` in the payload. A validated `i` identifies the target review. If a positive ID does not exist, the request returns 404 without creating a review.

The rating must be an integer from 1 to 5 and visibility must be 0 or 1. The author name, title, pros and cons each accept up to 255 UTF-8 characters. The review body retains the MEDIUMTEXT limit. Use `product=0` for a review without a product. A positive product ID must exist. Use `parent=0` for a standalone review. A review can have at most 100 ancestors. They must belong to the same product and language, and the chain must contain no cycles. Before deleting or moving a review separately from its replies, reassign the replies.

New reviews use `user=0`, server timestamps and the `base` locale. New replies inherit the validated parent’s language. Existing reviews retain their author, language and creation date. The form displays the date as read-only. You can keep the existing `image` value or clear it. New paths and URLs are rejected. Clearing the reference leaves the file intact.

Validation runs before any write. A single transaction locks the affected products and reviews, saves or deletes the review and updates its contribution to the vote totals. Editing text or saving the same review again does not add votes. If the model, a listener or the aggregate update fails, both changes roll back. During normal CMS operation, the cache reflects the change after commit. No new migration or Composer dependency is required. Custom manager forms must follow the same list of allowed fields.

## Product search and relevance scores

`sProduct::search()` binds search phrases and words in both `points` and WHERE expressions. Search fields are fixed: SKU, title, long title, intro and content of the selected translation. Query grammar quotes column identifiers, including hyphenated table prefixes. User values never become SQL syntax.

A match for the entire normalized phrase scores 10 points per field. Each matching word adds 1 point per field, including repeated words. `focused` requires the phrase in one field. `all_words` requires all words, which may appear in different fields. `blurred` and unknown modes accept any matching word. Pagination applies after ranking.

`%` and `_` retain their existing LIKE wildcard meaning. An absent `search` adds no score; a present empty or markup-only value adds empty-phrase scores without word filtering. Nonempty short words remain supported by the model. Case/accent comparisons depend on database collation.

The manager and the public API use this scope but keep their own visibility rules and secondary sort order. Site controllers can impose different minimum lengths or AJAX conditions. Run `tests/standalone/scommerce-product-search.php` for the regression matrix. See `tests/standalone/README.product-search.md` for instructions and coverage limits.

## Attribute search

`sAttribute::lang($locale)->search()` searches `pagetitle`, `longtitle`, `introtext` and `content` in the selected translation, with base fallback. Correlated column identifiers use query grammar quoting, including hyphenated table prefixes; locale and search patterns remain bound values.

After existing markup/punctuation normalization, only words longer than two Unicode characters remain. Any retained word may match any field; each word contributes one point per matching field, including repeated words. There is no full-phrase bonus or product search mode. `%` and `_` retain LIKE wildcard meaning inside retained words; aliases are excluded. Absent search adds no score; a present value without retained words adds zero points without filtering.

The manager retains its secondary sorting, pagination and visibility of unpublished attributes; explicit `active()` excludes them. Dedicated model/translation/manager checks and limits: `tests/standalone/README.attribute-search.md`.

## CSV language queries

CSV locale selection uses bindings in WHERE and CASE ordering. Existing alias sources prefer `en` before the configured language; SEO reads prefer `base` before the default locale. Imported default-language SEO maps to base and may reuse a legacy default-locale row. Explicit SEO targets remain bound values. Resource/type/domain filters stay in place.

Existing config normalization and indexed-header parsers retain their behavior; SQL bindings do not validate locale syntax. Global language settings belong to CMS/sLang; CSV imports do not write `s_lang_default`. Model/query, config and header fixtures, PHP 8.4/8.5/8.6 commands and test limits: `tests/standalone/README.csv-languages.md`.

## Checkout retries

During the transition, `process-order` and `quick-order` accept an optional `Idempotency-Key` header or `idempotency_key` field in the form or JSON body. Run the checkout submissions migration before enabling keys. Generate one random key per purchase. Reuse it for retries and generate a new one for the next purchase. Requests without a key keep the previous behavior and lack persistent protection against duplicates. Pass the key as the fifth argument to `callApi`. Use `createCheckoutKey()` to generate a UUID.

A request with a key reserves a unique database record scoped to the session, user and site. sCommerce links the order to this record in the same transaction that saves the order. Retries return the saved result and the current customer-visible order data without calling the gateway or sending notifications again. Incomplete attempts and attempts with an uncertain outcome require reconciliation. They do not restart automatically. If the provider failed, the retry returns the same error and saved order. CSRF protection still applies. Event and notification delivery remains best effort. The key always refers to the original attempt, even if session data changes.

Deployment, key lifecycle, HTTP status handling and PHP 8.4/8.5/8.6/concurrency test boundaries: `tests/standalone/README.checkout-submissions.md`.

## Delivery input

Partial address updates use the selected delivery method’s rules even when the request omits the method name. Switching methods clears the previous address and quote. Only explicitly validated scalar or null address values are stored. Validating an array does not authorize unknown child fields. Rules can use scoped wildcards and explicitly declared legacy address fields at the root. Inactive method branches and wildcards covering the entire delivery object are excluded. The server controls the price, tracking data, shipment ID, status and provider state regardless of additional rules.

Before creating an order, sCommerce refreshes the cart on the server, validates delivery and recalculates its cost before saving. Pickup accepts a legacy address string or the index of a configured location from the built-in widget. The manager escapes field names and values and displays nested legacy data as text. No migration is required. The provider remains responsible for its address format and pricing rules.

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

The filter options, selected values and SQL query on the Orders tab use the complete payment `key` from `getIdentifier()` (name plus identifier for BasePaymentMethod), so instances sharing a name remain separate. Provider settings cannot override `key` in `getPayments()` or `getPayment()`. New URLs use `payment_method[]=card_A&payment_method[]=card_B` to preserve opaque values; legacy scalar keys and built-in CSV URLs such as `payment_method=cash,bank_invoice` still work. A base name does not select arbitrary instances. Changing/resetting the menu preserves other filters and resets pagination. Stored keys keep their existing format; no migration is needed. Tests and limits: `tests/standalone/README.order-payment-filter.md`.

## Manager product thumbnails

Both variants of the Top products dashboard block and the products list use `ManagerProductImage::url()`. The list uses the default sGallery dimensions (240×120). The dashboard requests 128×112. A placeholder appears when a cover is missing.

With sGallery 1.8.1 and no `spatie/image`, the browser receives the original image. To generate thumbnails, enable GD and EXIF and install `spatie/image` 3.x in your project. With sGallery 1.9.0, GD alone can resize local PNGs. In 1.9.0 the browser loads remote raster images directly. In 1.8.1 with `spatie/image` the server processes them.

For remote SVGs, sCommerce preserves the full HTTP(S) URL, including query parameters. This prevents sGallery 1.5.2 from prepending the site URL to the remote URL. Blade escapes the `src` attribute value. No migration is required. See `tests/standalone/README.manager-product-images.md` for the root and subdirectory checks on PHP 8.4, 8.5 and 8.6 and their limitations.

## API release markers

As of 17 December 2026, the latest release is **1.4.2** (`242cf995`). **Version 1.5.0 is planned and has not yet been released**. The registry lists 112 API declarations marked `@since 1.5.0`. None appears in any of the 38 release tags checked. Descriptions of 1.5.0 behavior refer to the development version.

`@since` records the first release containing the API declaration. Later implementation changes do not reset that version. For example, typed order/payment events and webhook interfaces first shipped in **1.3.15**; stock, shipments, measured quantities, checkout context and cart-line splitting shipped in **1.4.0**; the optional gallery policy adapter shipped in **1.4.2**.

The team schedules removal three minor releases after deprecation is announced. `@todo [remove@1.5] Remove in sCommerce v1.5` is an agreed removal target. Explicit `@deprecated` versions and removal targets are preserved. The first appearance of an annotation in Git does not establish the agreed deprecation announcement date.

CSV uploads require **sTask 2.3.3 or newer**, which contains `TaskUploadStorage` and the upload receipt integration; 2.3.2 does not contain this service. Composer enforces `^2.3.3`. The gallery file/builder APIs exist in **sGallery 1.5.0**; sCommerce skips gallery policy registration if the optional access service is unavailable. Declaration-level tag/commit evidence, corrected versions and the remaining planned markers are recorded in [version-history.json](https://github.com/Seiger/sCommerce/blob/1.x/docs/version-history.json).
