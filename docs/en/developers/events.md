---
id: events
title: Events
sidebar_position: 9
---

> Version 1.5.0 is planned and unreleased. See the [API release policy](../developer-guide.md).

Evo events implement the observer pattern. Register listeners for the events below to customize sCommerce behavior in your project.

## Manager interface

### sCommerceManagerAddTabEvent

```php
Event::listen('evolution.sCommerceManagerAddTabEvent', function($params) {
    dd($params);
});
```

## Product manipulation

### sCommerceAfterProductSave

```php
Event::listen('evolution.sCommerceAfterProductSave', function($params) {
    dd($params);
});
```

### sCommerceAfterProductDuplicate

```php
Event::listen('evolution.sCommerceAfterProductDuplicate', function($params) {
    dd($params);
});
```

## Register a listener

Register the plugin in the project before the event fires. The product save event provides `product` and `text`. For cart changes use `sCommerce.onAddedToCart` and `sCommerce.onRemovedFromCart` in the browser. Listen for `sCommerce.OrderCreated` and `sCommerce.OrderUpdated` on the server to handle orders.

```php
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;

Event::listen('evolution.sCommerceAfterProductSave', static function (array $params) {
    Log::info('Product saved', ['product_id' => $params['product']->id]);
});
```

## Cart pricing

`sPriceResolver` determines prices for the product model, catalog, cart and checkout. When installed, `sPricing` receives the current user’s context and can supply a personal price or a price based on a cumulative discount. The shared cache contains only user-neutral product data. Applying the customer’s price during the request keeps it private to that customer.

When `sPricing` is unavailable or has no applicable price, sCommerce uses the
historical retail price resolver:

- `price_special` is used when it is greater than `0` and lower than `price_regular`;
- otherwise `price_regular` is used.

The server controls wholesale pricing. Client requests cannot override the price used for cart or checkout totals.

### Session price mode

Use the `sCart` facade to switch the current customer session to wholesale pricing:

```php
use Seiger\sCommerce\Facades\sCart;

sCart::setPriceMode('wholesale');
```

Reset the session back to default retail pricing:

```php
sCart::clearPriceMode();
```

Wholesale prices use the same rule as retail prices:

- `price_opt_special` is used when it is greater than `0` and lower than `price_opt_regular`;
- otherwise `price_opt_regular` is used.

### Prices with or without VAT

Since 1.4.0, the storefront can display prices with VAT (gross) or without VAT (net). Product prices include VAT in storage. Changing the display mode leaves the amount charged in the cart and at checkout unchanged.

Settings (**Settings → Product**):

- **Prices without VAT** (`product.vat_display_on`, off by default) switches the feature on. While it is off, the settings below are hidden, prices are always shown with VAT, the display keys equal the charged prices and `scommerce/vat-display` answers `404`;
- **VAT rate, %** (`product.vat_rate`, default `0`): the rate included in product prices. With `0`, the net price equals the gross price;
- **Storefront prices by default** (`product.vat_display`, `gross` or `net`, default `gross`): the default for visitors who have not chosen, e.g. `net` for a B2B shop. It affects only the storefront;
- **Without VAT** in **Presentation of the list of products** (`products.show_field_price_net`, on by default): a manager product list column with the price without VAT and the included retail excise (`sProduct::priceNetTo()`), shown while prices without VAT are on.

The **Measured quantities** section on the same page sets defaults for products sold by measure and the rounding rule for each unit.

The net price is `round(gross / (1 + rate / 100), 2)`. Templates read these values:

| Where | Keys |
|---|---|
| `sProduct` (product pages) | `$product->displayPrice`, `displayPriceAsFloat`, `displayOldPrice`, `priceNet`, `priceNetAsFloat`, `priceGross`, `priceGrossAsFloat`, `oldPriceNet`, `vatRate`; `$product->vatPricing()` returns all keys at once |
| `sCommerce::productCards()` (listings) | `displayPrice`, `displayOldPrice`, `priceNet`, `priceGross`, their `AsFloat` variants, `vatRate`, `vatDisplay` |
| `sCart::getMiniCart()` items | the same keys plus `sumNet`, `sumNetAsFloat`, `displaySum`, `displaySumAsFloat` |
| `sCart::getMiniCart()` totals | `totalSumNet`, `totalSumNetFormatted`, `totalSumDisplay`, `totalSumDisplayFormatted`, `vatDisplay` |

The existing `price`, `priceAsFloat`, `sum` and `totalSum` keys keep the charged prices. Display values are not stored in order lines.

Switch the current visitor on the server:

```php
use Seiger\sCommerce\Facades\sCart;

sCart::setVatDisplay('net');   // or 'gross'
sCart::getVatDisplay();        // 'net'
sCart::clearVatDisplay();      // back to the shop default
```

A storefront toggle can post `mode=gross|net` to `scommerce/vat-display` (route `sCommerce.vatDisplay`). It answers with `vatDisplay` and the updated `miniCart`.

#### sCommerce.ResolveProductVatRate

Return another rate for a product, for example a reduced rate. The payload contains `product`, `optionId` and `rate` (the shop rate). The first numeric response from `0` to `100` is used; return `null` to keep the shop rate.

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.ResolveProductVatRate', function (array $payload) {
    return str_starts_with((string) $payload['product']->sku, 'BOOK-') ? 10 : null;
});
```

#### sCommerce.ResolveVatDisplay

Override the display mode, for example to show net prices to logged-in business customers. The payload contains `mode` (the session choice or the shop default). The first `gross` or `net` response is used.

```php
Event::listen('sCommerce.ResolveVatDisplay', function (array $payload) {
    $userId = (int) evo()->getLoginUserID('web');
    return $userId && in_array($userId, config('shop.business_customers', []), true) ? 'net' : null;
});
```

`sCommerce::supportsIntegration('vat-display')` reports support.

#### Retail excise

Some goods (for example alcohol, tobacco and fuel) carry a retail excise that is charged on the price with VAT and printed separately on the receipt. The stored price includes it, so the charged price does not change.

- **Retail excise** (`product.retail_excise_on`, off by default) switches the feature on. While it is off, no excise is calculated or stored and its rate setting is hidden.
- **Retail excise rate, %** (`product.retail_excise_rate`, default `0`) sets a shop-wide rate. Usually it stays `0`, and a `sCommerce.ResolveProductRetailExciseRate` listener returns the rate for the affected products. Its payload contains `product`, `optionId` and `rate`; the first numeric response from `0` to `100` is used.
- For a stored price P and an excise rate r, the excise is `round(P × r / (100 + r), 2)`. The price without VAT then also excludes the excise: `round((P − excise) / (1 + VAT / 100), 2)`. For example, with VAT 23 % and excise 5 %, a price of 129.15 contains an excise of 6.15 and a price without VAT of 100.00.
- Display keys: `retailExciseRate`, `retailExciseAmount` and `retailExciseAmountAsFloat` on products, listing cards and cart items; `sumRetailExcise` and `sumRetailExciseAsFloat` on cart items; `totalRetailExcise` and `totalRetailExciseFormatted` in the mini-cart.
- Order lines of such products store `retail_excise_rate` and `retail_excise_amount` (the excise included in the line total) for the receipt. The amount is recalculated when a manager edits the lines or saves a repeat order. The manager order page and the print document show it as **Including retail excise**.

```php
Event::listen('sCommerce.ResolveProductRetailExciseRate', function (array $payload) {
    return in_array($payload['product']->sku, ['BEER-05', 'WINE-07'], true) ? 5 : null;
});
```

`sCommerce::supportsIntegration('retail-excise')` reports support.

### sCommerce.ResolveProductDeposit

Returns the returnable container deposit per unit of a product, for example a bottle deposit. It is dispatched only while **Returnable container deposits** is on. The payload contains `product`, `optionId`, `currency` and `deposit` (the product's **Container deposit** converted to `currency`). The first non-negative numeric response is used; return `null` to keep it. See [Returnable container deposits](payments/index.md#returnable-container-deposits).

```php
Event::listen('sCommerce.ResolveProductDeposit', function (array $payload) {
    return str_starts_with((string) $payload['product']->sku, 'WATER-19') ? 250 : null;
});
```

### sCommerce.CheckoutValidationRules

`getValidationRules(array $data, string $context = 'default')` combines the built-in rules with delivery and plugin rules. Standard checkout validates customer, delivery and payment fields. Quick checkout validates quantity, phone and email. A disabled delivery or payment feature requires no corresponding method. Both rule sets validate the product array and require positive integer quantities.

The Laravel event supplies `data`, `rules` by reference and `context` (`default` for standard checkout and `quick` for quick orders). Edit `rules` in place. The event ignores return values, and later listeners see earlier changes. A switch selects the initial rules. Other contexts start with standard checkout rules and remain available to plugins.

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.CheckoutValidationRules', function (array $params): void {
    if ($params['context'] === 'default') $params['rules']['user.email'] = 'nullable|email';
    $params['rules']['products'][] = function ($field, $items, $fail) {
        // Project checks; call $fail('Message') to reject.
    };
});
```

`setOrderData()` validates only the fields submitted for a partial update. Before saving or taking payment, `processOrder()` applies the full set of rules to the order prepared on the server, even when called directly. Quick checkout runs the validator and this event once, after building the product lines on the server. Quantities retain their submitted types in the input and in the lines until validation succeeds. Only then does sCommerce convert them to integers and calculate the single-product total and container deposit. It ignores `products` supplied in the request and uses the actual product or cart contents. Partial forms without products skip the product rule. The package includes no project-specific minimum attribute or separate policy class.

The planned 1.5.0 release adds the following checks before saving an order.

- `processOrder()` rechecks the lines saved by `initCheckout()` against current prices, publication status, stock and currency. If anything has changed, it saves the updated lines and returns `error_code` `cart_changed` with the new `products` and `cost`. The customer must confirm again. Insufficient stock returns `out_of_stock`, including for quick orders.
- The delivery cost is recalculated on every `setOrderData()` and again in `processOrder()`, and
  converted from the method's cost currency into the order currency. A failed attempt leaves the
  checkout data as it was, so a retry never adds the delivery twice.
- Customers cannot add unpublished products to the cart or order them. A quick order without `productId` uses the cart. A supplied value that is not an integer is treated as an unknown product. Quantities for products sold by the piece are capped at 1,000,000. A negative price from a listener never reduces the total.
- The `scommerce/process-order` and `scommerce/quick-order` routes return the order as
  `sOrder::toCustomerArray()` (no manager notes, history or `meta`) and allow `orders.rate_limit`
  orders per IP address in 10 minutes (default 10, 0 = no limit, **Settings → Cart and orders**);
  above it they answer `429` with `error_code` `rate_limited`.

These three events use the exact names documented on this page, without the `evolution.` prefix. The previous price-event names `evolution.sCommerceResolveProductPriceMode` and `evolution.sCommerceResolveProductPrice` are no longer dispatched; update project listeners and sPricing together with sCommerce.

### sCommerce.ResolveProductPriceMode

Dispatched by `sCart` when adding a product or reading the mini-cart, and by `sCheckout` when resolving a product price for a quick order. The first non-empty string response is used: `wholesale` and `opt` normalize to `wholesale`; any other string normalizes to `auto` (case-insensitive, surrounding whitespace ignored). Return `null` to keep the session mode unless another listener overrides it. This event does not change the session.

Use this event to override the session price mode for a specific product.

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.ResolveProductPriceMode', function(array $payload) {
    $product = $payload['product'];

    if ((int)$product->id === 123) {
        return 'wholesale';
    }

    return null;
});
```

The payload contains:

- `product`: current product model;
- `optionId`: cart option ID;
- `priceMode`: resolved session mode before product-level overrides.

### sCommerce.ResolveProductPrice

Dispatched by `sPriceResolver::resolve()` after resolving the base/promotional price. The payload contains `product` (product object), `optionId` (option ID, default `0`), `priceMode` (`auto` or `wholesale`), `currency` (display currency code), and `pricing` (the initial array with `priceMode`, `priceAsFloat`, `oldPriceAsFloat`, `price`, `oldPrice`). Amounts must be returned in the display currency.

sCommerce uses the first number or array returned by a listener. It does not merge responses. A numeric response sets the current price and resets the old price to `0`. An array replaces only the supplied supported keys. Return `null` to leave the price unchanged and allow another listener to provide it. All listeners are dispatched before their responses are inspected. `sPricing` listens to this event and returns `priceAsFloat` and `oldPriceAsFloat`; consider registration order when adding another price provider.

Use this event when a project needs to set a fully custom price for a specific product.

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.ResolveProductPrice', function(array $payload) {
    $product = $payload['product'];

    if ((int)$product->id === 123) {
        return [
            'priceAsFloat' => 77.50,
            'oldPriceAsFloat' => 100.00,
        ];
    }

    return null;
});
```

The listener can return either a numeric price or an array with any of these keys:

- `priceMode`
- `price`
- `priceAsFloat`
- `oldPrice`
- `oldPriceAsFloat`

If formatted `price` or `oldPrice` values are omitted, sCommerce formats them from the numeric values.

## Order domain events

Since 1.3.15, sCommerce dispatches typed order events from the `sOrder` model. They cover storefront checkout, quick orders, payment pages and callbacks, the manager order form, bulk actions, repeat orders and any other code that saves orders through Eloquent. Use them instead of `evolution.sCommerceAfterOrderSave` in new code.

Like the pricing events, these names have no `evolution.` prefix. Each listener receives one associative array.

| Event | Dispatched when | Additional keys |
|---|---|---|
| `sCommerce.OrderCreated` | An order was created | none |
| `sCommerce.OrderUpdated` | Order columns changed | `changes` |
| `sCommerce.OrderStatusChanged` | `status` changed | `oldStatus`, `newStatus`, `oldStatusKey`, `newStatusKey` |
| `sCommerce.OrderPaymentStatusChanged` | `payment_status` changed | `oldPaymentStatus`, `newPaymentStatus`, `oldPaymentStatusKey`, `newPaymentStatusKey` |
| `sCommerce.OrderCancelled` | `status` became `ORDER_STATUS_CANCELED` | `previousStatus` |
| `sCommerce.OrderDeleted` | An order was soft-deleted or force-deleted | `forced` (`false` for a soft delete) |

Every payload contains:

- `event`: the event object (`Seiger\sCommerce\Events\Order*`);
- `order`: a detached `sOrder` copy of the committed row captured when the change was recorded. Use it only to read data. Do not save it, and re-read the order when you need its current state;
- `orderId`, `orderUuid`, `reference`, `status`, `paymentStatus`, `cost`, `currency`, `isQuick`, `siteKey` (the order `domain`);
- `environment`: `live`, or `test` for orders of a [trusted test checkout](#trusted-checkout-context);
- `source`, `actorId`, `correlationId`, `causationId`, `integrationActor`: the context of the change (see below);
- `eventId` (UUID v4) and `occurredAt` (UTC, for example `2026-10-20T08:15:30.123Z`).

`changes` maps every changed column to `['old' => ..., 'new' => ...]`, with JSON columns decoded. `updated_at` is never included. Status keys are untranslated machine names derived from the constants, for example `canceled`, `ready_for_shipment`, `paid` or `authorized`. You can get them with `sOrder::orderStatusKey()` and `sOrder::paymentStatusKey()`. A payment status change updates the order’s view of the payment. It does not prove that funds were captured.

New orders receive a UUID in `s_orders.uuid` when the column exists. Existing orders are not backfilled and may keep `NULL`. The local order `id` remains the stable key for integrations; `uuid` and `reference` are additional identifiers.

### Delivery rules

- Events are dispatched only after the database transaction commits. Rolled-back changes never produce events.
- Inside an event scope, events are buffered until the outermost scope ends. They are then merged for each order: `OrderCreated` absorbs later updates and carries the final snapshot. Several `OrderUpdated`, `OrderStatusChanged` or `OrderPaymentStatusChanged` events become one event from the first old value to the last new value. A value that returns to its original value is dropped. `OrderCancelled` and `OrderDeleted` are never merged.
- For each order, events run in sequence — creation, update, status change, payment status change, cancellation and deletion. sCommerce processes orders in the sequence in which they first changed.
- A listener exception is logged to the `scommerce` channel and does not turn a successful checkout or manager action into an error. Later events are still dispatched. Other listeners of the failing event are not called after the exception.
- Do not return `false` from a listener: Laravel stops calling the remaining listeners of that event.
- Direct `DB::table('s_orders')->update()` queries bypass model events.
- Events run in the same PHP process. There is no durable outbox. Integrations that cannot afford to lose changes need their own persistent storage and periodic reconciliation.

### Event scope

`Seiger\sCommerce\Events\EventScope` tells listeners who made the change. sCommerce uses these `source` values: `storefront`, `storefront_quick`, `storefront_pay`, `payment_callback`, `manager`, `manager_bulk_status`, `manager_bulk_menu`, `manager_repeat`, `manager_payment_action`, `manager_container_return`, `manager_shipment`, `offline_settlement` and `system` (the default when no scope is open).

Code that writes orders on behalf of an integration should open its own scope. Listeners can then ignore changes caused by their own writes:

```php
use Seiger\sCommerce\Events\EventScope;

EventScope::run('erp', 0, function () use ($order) {
    $order->status = \Seiger\sCommerce\Models\sOrder::ORDER_STATUS_SHIPPED;
    $order->save();
}, correlationId: $flowId, causationId: $remoteEventId, integrationActor: 'erp-sync');
```

`correlationId` and `causationId` are opaque strings of up to 64 characters. Nested scopes inherit the actor, correlation, causation and integration actor when they are not specified. `EventScope::run()` always closes the scope; when you use `EventScope::begin()`, call `end()` in a `finally` block.

### Example listener

Place listeners in `core/custom/packages/main/plugins/sCommerceEvents.php` when the main service provider loads that directory:

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.OrderStatusChanged', function (array $payload) {
    if ($payload['integrationActor'] === 'erp-sync') {
        return; // Ignore the echo of our own write.
    }

    if ($payload['newStatusKey'] === 'canceled') {
        // Notify an external system about $payload['orderId'] / $payload['orderUuid'].
    }
});
```

### Detecting support

Detect the feature instead of comparing package versions:

```php
use Seiger\sCommerce\sCommerce;

$supported = class_exists(sCommerce::class)
    && defined(sCommerce::class . '::INTEGRATION_EVENTS_VERSION')
    && sCommerce::supportsIntegration('order-events');
```

`sCommerce::INTEGRATION_EVENTS_VERSION` (currently `1`) changes only when payloads change incompatibly. `sCommerce::integrationFeatures()` lists the available feature keys, for example `line-identity`, `fulfilment-modes`, `line-tax-data` and `checkout-context`.

## Payment ledger events

Since 1.3.15, every write to the payment ledger (`s_order_payments`) dispatches an event regardless of which code wrote the entry. Like order events, payment events run only after commit, carry the event scope context and never run for rolled-back writes. Payment events are never merged.

| Event | Dispatched when | Additional keys |
|---|---|---|
| `sCommerce.PaymentRecorded` | A ledger row was created | none |
| `sCommerce.PaymentStatusChanged` | The `status` of a ledger row changed | `oldStatus`, `newStatus` |

Every payload contains:

- `event` and `payment` (a detached `sOrderPayment` copy for reading only);
- `paymentId`, `orderId`, `orderUuid`, `sequence`, `kind`, `status`, `provider`, `providerRef`, `parentProviderRef`, `metadata`;
- `amount` and `amountMinor` (integer minor units, for example cents), and `currency`;
- the context keys `source`, `actorId`, `correlationId`, `causationId`, `integrationActor`, `eventId` and `occurredAt`.

A status change that also changes the order's payment status is followed by `sCommerce.OrderPaymentStatusChanged`. `sCommerce::supportsIntegration('payment-ledger-api')` reports support. See [Recording payments](payments/index.md#recording-payments-ledger-api) for the API that writes the ledger.

## Payment schedule event

### sCommerce.ResolvePaymentSchedule

Dispatched once for every new order (checkout and quick order) before it is first saved. A listener can split the order cost into a deposit and a final payment:

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.ResolvePaymentSchedule', function (array $payload) {
    // $payload['order'] is the unsaved sOrder; $payload['schedule'] is passed by reference.
    $payload['schedule'] = [
        ['kind' => 'deposit', 'amount' => 30, 'due' => 'checkout'],
        ['kind' => 'final', 'amount' => $payload['order']->cost - 30, 'due' => 'manual'],
    ];
});
```

Without listeners the schedule stays empty and the full cost is charged as before. See [Payment schedules](payments/index.md#payment-schedules-deposit-and-final-payment) for the item format and how payment methods receive `payment_request`.

## Order lines, fulfilment and taxes

Since 1.4.0, every new order passes these hooks before it is first saved, in this order: `sCommerce.ResolveCheckoutContext`, `sCommerce.ResolveOrderTaxes`, `sCommerce.BeforeOrderCreate`, `sCommerce.ResolvePaymentSchedule`. `sCommerce.OrderCreated` follows after commit.

### sCommerce.ResolveLineIdentity

Dispatched by `OrderLineIdentity::resolve()` for every new order line: cart lines, the single-product quick order, the manager product search, and manager or repeat-order lines that have no identity yet. The payload contains `product`, `optionId` (cart option ID, `0` = none) and `identity`, passed by reference.

Listeners may change `sku` (the effective SKU, for example a variant SKU) and `gtin` only. sCommerce restores `line_key`, `product_id`, `option_id` and `product_sku` afterwards, so they cannot be spoofed. See [Order line snapshot](integration.md#order-line-snapshot) for all keys.

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.ResolveLineIdentity', function (array $payload) {
    if ($payload['optionId'] === 3) {
        $payload['identity']['sku'] = $payload['product']->sku . '-RED';
    }
});
```

### sCommerce.ResolveProductFulfilment

Dispatched by `sProduct::fulfilment($optionId)`. The payload contains `product`, `optionId` and `fulfilment` (`['shipping' => bool, 'inventory' => bool]`). By default, products of the **Virtual** and **Service** types are neither shipped nor counted against inventory; all other products are. Enable these types in the product settings (**Available types**) to select them on a product.

The first array returned by a listener overrides the defaults only for the keys it contains. Return `null` to keep the defaults.

```php
Event::listen('sCommerce.ResolveProductFulfilment', function (array $payload) {
    if ($payload['product']->sku === 'GIFT-CARD') {
        return ['shipping' => false];
    }
    return null;
});
```

The result is stored on each cart and order line as `requires_shipping` and `tracks_inventory`:

- The cart applies stock limits only to lines that track inventory. Customers can order a service even when its stock is `0`.
- with `basic.deliveries_on`, checkout requires a delivery method only when at least one line requires shipping. Otherwise the `delivery.method` rule is removed before `sCommerce.CheckoutValidationRules`, no delivery cost is added, and the order stores `delivery_info = {"method": "", "required": false, "cost": 0}`;
- `sCheckout::requiresDelivery()` reports the decision, and `initCheckout()` returns it as `requiresDelivery`, so a template can hide the delivery step.

Orders created before 1.4.0 lack these flags. sCommerce treats their lines as requiring shipping and inventory tracking.

### sCommerce.ResolveOrderTaxes

Dispatched once for every new order (checkout and quick order) before it is first saved. sCommerce never computes taxes: a listener supplies them. The payload contains `order` (the unsaved `sOrder`), `lines` and `totals` (both passed by reference) and `source` (`storefront` or `storefront_quick`).

Listeners may set these optional keys on each line of `lines`:

| Key | Type |
|---|---|
| `tax_rate` | float, percent |
| `tax_code` | string, up to 32 characters |
| `unit_price_net` | float, unit price without tax |
| `unit_price_gross` | float, unit price with tax |
| `tax_amount` | float, tax of the whole line |
| `prices_include_tax` | bool |
| `retail_excise_amount` | float, retail excise included in the line total |

`totals` is stored in the `s_orders.totals` column. Supported keys: `subtotal_net`, `subtotal_gross`, `shipping_net`, `shipping_gross`, `shipping_tax_rate`, `discount_gross`, `tax_total`, `grand_total`, `retail_excise_total` (floats) and `prices_include_tax` (bool). sCommerce sets `retail_excise_amount` on lines with a retail excise before this event, so listeners see it and may replace it.

Values of the wrong type, other keys, added lines and changes to prices or quantities are ignored. The order `cost` is never changed; when `totals.grand_total` differs from it by more than `0.01`, a warning is logged to the `scommerce` channel. Without listeners, `totals` stays `NULL` and the lines are unchanged.

```php
Event::listen('sCommerce.ResolveOrderTaxes', function (array $payload) {
    foreach ($payload['lines'] as &$line) {
        $line['tax_rate'] = 23;
        $line['unit_price_gross'] = (float) $line['priceAsFloat'];
        $line['unit_price_net'] = round($line['unit_price_gross'] / 1.23, 2);
        $line['prices_include_tax'] = true;
    }
    unset($line);
    $payload['totals'] = ['grand_total' => (float) $payload['order']->cost, 'prices_include_tax' => true];
});
```

### sCommerce.BeforeOrderCreate

Dispatched right before a new checkout or quick order is first saved. The payload contains `order` (the unsaved `sOrder`), `data` (the checkout data, without client environment flags) and `source`. Listeners may set order attributes. Store project fields, such as a booking date or the address of a job, in the JSON column `s_orders.meta`; the manager order page shows `meta` read-only.

```php
Event::listen('sCommerce.BeforeOrderCreate', function (array $payload) {
    $meta = $payload['order']->meta ?? [];
    $meta['booking'] = ['date' => $payload['data']['booking_date'] ?? '', 'slot' => '09:00-11:00'];
    $payload['order']->meta = $meta;
});
```

`meta.integration` is reserved for the checkout context (see below); listeners cannot change it.

## Trusted checkout context

The storefront stays live while trusted users, such as QA staff, place test orders. All other visitors can continue placing real orders. The server determines the environment for each new order and ignores any attempt by the customer to select it.

### sCommerce.ResolveCheckoutContext

Dispatched by storefront checkout (`processOrder()`) and quick orders before validation of the payment method, before the order is saved and before any payment or email. The payload contains `data` (the checkout data), `source` and `context`, passed by reference. The default context is `['environment' => 'live', 'actorId' => <logged-in web or manager user id, 0 for guests>]`.

A listener that has checked the user's entitlement on the server may set:

- `environment`: `live` or `test`;
- `reference`: an opaque string or array of up to 2 KB, for example the sandbox connection to use;
- `testRecipients` lists the email addresses that receive test order notifications.
- `refusal` contains the message to show the customer when checkout must stop, for example if the selected payment method cannot isolate test payments. Checkout stops before creating an order, taking payment or sending email.

sCommerce then validates the context: any other environment is refused rather than treated as live, guests cannot get `test`, and `actorId` and `source` always come from the request. Keys that a client could use to claim an environment (`environment`, `test`, `is_test`, `test_mode`, `sandbox`, `livemode`, `checkout_context`, `meta`, `integration` and their camelCase forms) are removed from the data before listeners and payment methods see it.

```php
use Illuminate\Support\Facades\Event;

Event::listen('sCommerce.ResolveCheckoutContext', function (array $payload) {
    $userId = $payload['context']['actorId'];
    if ($userId > 0 && in_array($userId, config('shop.test_users', []), true)) {
        $payload['context']['environment'] = 'test';
        $payload['context']['reference'] = ['connection' => 'stripe-sandbox'];
        $payload['context']['testRecipients'] = ['qa@example.com'];
    }
});
```

The resolved context is stored once in `s_orders.meta.integration` and never changes afterwards, whatever later writes, logouts or role changes happen. Read it with `CheckoutContext::of($order)`; orders without a stored context are `live`.

- Payment methods receive it as `checkout_context` in `processPayment()`, from checkout and from pay links that send `order`, whoever opens the link. Choose sandbox or live credentials from it, never from the current user.
- A test order sends its order e-mails only to `testRecipients` (none when empty), never to the shop or the customer.
- Test orders are excluded from offline settlement, dashboard metrics and the regular order list. To view them, follow the **Test orders** link in the order list. Each test order carries a **TEST** badge.
- `sOrder::live()` and `sOrder::test()` scope queries, and `$order->isTest()` checks one order. Order events carry `environment`.
- A ledger entry whose `metadata.environment` differs from the order's environment is rejected (see [Recording payments](payments/index.md#metadata)).

Test contexts need the `s_orders.meta` column; run the sCommerce migrations. Without it, test checkouts are refused and live checkouts continue. `sCommerce::supportsIntegration('checkout-context')` reports support.

## Shipment events

### sCommerce.ShipmentUpdated

Since 1.4.0, sCommerce dispatches `sCommerce.ShipmentUpdated` when a shipment is created or its status, tracking number, tracking URL, carrier, service, items or dates change. Shipment events run after commit with the event scope context and are never merged. Writing identical data again triggers no event.

The payload contains:

- `event` and `shipment` (a detached `sOrderShipment` copy for reading only);
- `shipmentId`, `shipmentUuid`, `sequence`, `orderId`, `orderUuid`, `environment` (`live` or `test`, from the order);
- `created` (bool), `oldStatus` (`null` when created) and `newStatus`;
- `carrier`, `service`, `trackingNumber`, `trackingUrl`, `items`, `shippedAt`, `deliveredAt` (UTC, for example `2026-10-21T08:00:00Z`), `metadata`;
- `fullyShipped` and `fullyDelivered` indicate whether sent and delivered parcels, respectively, currently cover the full quantity of every product that requires shipping.
- `shipmentSource` and `externalRef` identify the system that recorded the shipment and the shipment ID in that system.
- the context keys `source`, `actorId`, `correlationId`, `causationId`, `integrationActor`, `eventId` and `occurredAt`. `source` is the event scope, as for every other event; it is not the shipment's `shipmentSource`.

The shipment event is dispatched before the order events it causes, for example `sCommerce.OrderStatusChanged` to *Shipped*. See [Shipments and tracking](deliveries.md#shipments-and-tracking-api--events) for the API. `sCommerce::supportsIntegration('shipments')` reports support.

## Stock events

### sCommerce.ResolveProductStock

Since 1.4.0, the cart calls `Seiger\sCommerce\Services\StockResolver::available()` to determine how many units it can add. The resolver first asks the registered stock provider, then accepts the first integer returned by a `sCommerce.ResolveProductStock` listener. A listener can return `null` to defer to the next one. If nobody supplies a quantity, the resolver uses local stock. The payload contains `product`, `modificationId` (always `0` because a cart option ID does not identify a modification), `quantity` (the local `s_products.inventory` value) and `context` (`optionId` and the requested `quantity`).

```php
Event::listen('sCommerce.ResolveProductStock', function (array $payload) {
    return $payload['product']->sku === 'GIFT-CARD' ? 1000 : null;
});
```

### Stock provider

A package can make an external system, for example an ERP, the stock source by binding `Seiger\sCommerce\Interfaces\StockProviderInterface` in its service provider: `app()->bind(StockProviderInterface::class, ErpStock::class)`. At most one provider is used.

- `available(sProduct $product, int $modificationId = 0, array $context = []): ?int` returns the quantity, or `null` to use the listeners and then the local inventory.
- When you enable stock deductions for orders (see [Configuration](../configuration.md#stock)), sCommerce calls `commit(sOrder $order): bool` and `release(sOrder $order): bool`. Return `true` if the provider handled the order so that sCommerce leaves local stock unchanged. The system that deducted the stock also restores it. For local deductions, sCommerce restores stock without contacting the provider.
- Both methods may run again after a failure or a crash, so they must be idempotent per order, for example keyed by the order UUID.

### Writing stock

`Seiger\sCommerce\Services\StockWriter::set($productOrId, $quantity, 0, 'erp', $availability)` sets the stock level for one product and optionally its availability (`0` out of stock, `1` in stock, `2` available to order). Each GROUP variant has its own product record. Pass the product for that variant. The method rejects a nonzero `modificationId` because rows in `s_product_modifications` have no identity of their own. A write that changes nothing triggers no event. The core does not cache stock levels, so it clears no cache. Listeners for `sCommerce.ProductStockChanged` can clear their own caches.

### sCommerce.ProductStockChanged

Since 1.4.0, any change to `s_products.inventory` or `s_products.availability` triggers `sCommerce.ProductStockChanged`. This applies to the product form, CSV imports, `StockWriter` and stock deductions for orders. As with order events, sCommerce dispatches the event only after commit and includes the event scope context. For each product in a scope, sCommerce combines changes from the original values to the final values. If those values match, it discards the event.

The payload contains `event`, `productId`, `modificationId` (always `0`), `sku`, `oldQuantity`, `newQuantity`, `oldAvailability`, `newAvailability`, `stockSource` (the writer: `manager`, `import`, `order`, the source passed to `StockWriter`, or the event scope source for other model saves) and the context keys `source`, `actorId`, `correlationId`, `causationId`, `integrationActor`, `eventId` and `occurredAt`. Stock reductions and returns of orders run in the event scope source `inventory`.

For products sold by weight, length, volume or count, all stock quantities (inventory, events, commits and the provider's `available()`) are base units: grams, millimeters, milliliters or items. See [Measured quantities](measured-quantities.md#stock-and-shipments).

### Stock follows order edits

Since 1.4.0, editing an order in the manager adjusts locally deducted stock in the same request. For products sold by the piece or by measure, `StockCommitter::adjust($order)` deducts or restores the difference for changed, added and removed lines. Changes to actual quantities have the same effect. If stock cannot cover an increase, the edit fails. When a stock provider handled the original deduction, sCommerce leaves local stock alone and sends the provider `sCommerce.OrderUpdated`. A later release restores exactly the adjusted quantities. Before 1.4.0, manager edits left the original stock deduction unchanged.

`sCommerce::supportsIntegration('stock-provider')` reports support.

## Split cart lines

### sCommerce.SplitCartLine

Since 1.4.0, a listener can sell one cart entry (a product with an option and a quantity) as several order lines with different prices. sCommerce itself has no stock lots; this event lets a lot package or an ERP adapter apply its own rules. Typical cases:

- Excise goods with a price fixed per lot: the units of the older lot are sold at its price before the next lot opens.
- Perishables: units of a lot close to its expiry date and time are sold first at a markdown price, the rest of the same entry at the regular price.
- Goods that must come from one batch, such as tiles of one shade: the listener names the batch on the line.

The cart, the checkout and the single-product quick order dispatch the event for every entry after its price is resolved. The payload contains `product`, `optionId`, `quantity` (base units for products sold by measure), `currency` and `pricing` (the resolved price of the entry, see [sCommerce.ResolveProductPrice](#scommerceresolveproductprice)). The first listener that returns an array decides; return `null` to leave the entry as one line.

The response is a list of parts whose quantities add up to the entry quantity:

| Key | Required | Meaning |
|---|---|---|
| `key` | yes | Unique within the entry: 1 to 40 letters, digits, `.`, `_` or `-`, for example `lot-11` |
| `quantity` | yes | Positive integer |
| `priceAsFloat` | no | Unit price in `currency`; without it the part has the price of the entry |
| `oldPriceAsFloat` | no | Crossed-out price of a markdown; only together with `priceAsFloat`, default none |
| `label` | no | Text up to 255 characters for the customer and the manager, for example `Best before 27.10 18:00` |
| `allocation` | no | JSON-encodable array stored on the order line as it is, for example the lot IDs and quantities |

An invalid response raises `UnexpectedValueException`. For example, sCommerce rejects quantities that do not add up, duplicate keys and negative prices. This stops the sale before a faulty listener can charge the wrong price.

```php
use Illuminate\Support\Facades\Event;
use Seiger\sCommerce\Cart\CartLineParts;

Event::listen(CartLineParts::EVENT, function (array $payload) {
    $lots = MyLots::sellable($payload['product']->id); // oldest first, each with id, quantity, price, markdown
    if ($lots === []) {
        return null;
    }
    $parts = [];
    $left = $payload['quantity'];
    foreach ($lots as $lot) {
        $units = min($left, $lot->quantity);
        if ($units > 0) {
            $parts[] = array_filter([
                'key' => 'lot-' . $lot->id,
                'quantity' => $units,
                'priceAsFloat' => $lot->markdown ?? $lot->price,
                'oldPriceAsFloat' => $lot->markdown !== null ? $payload['pricing']['priceAsFloat'] : null,
                'label' => $lot->markdown !== null ? 'Best before ' . $lot->expiresAt->format('d.m H:i') : null,
                'allocation' => ['lots' => [['id' => $lot->id, 'quantity' => $units]]],
            ], static fn ($value) => $value !== null);
            $left -= $units;
        }
    }

    return $parts;
});
```

Each part becomes one cart and order line:

- Its `line_key` is `{productId}:{optionId}:{key}`, for example `5:0:lot-11`.
- Its price, sum, VAT and deposit keys are calculated for the part. Declared container exchanges fill the parts in order.
- It carries `part_key`, `part_label` (when given) and `allocation` (when given). Order emails, the manager order screen and the print form show `part_label` under the product title.
- In the cart, `cart_quantity` is the quantity of the entire entry. A quantity control on a split line must submit this total because `sCart::addProduct()` changes the entire entry. Orders do not store `cart_quantity`.

Checkout recalculates prices before saving the order. If the split has changed, for example because a lot sold out, the line keys or prices will differ. The customer receives `cart_changed` with the updated lines and total.

Apply the same lot rules consistently in the following places.

- **Stock.** Return the quantity available for sale through `sCommerce.ResolveProductStock` or a stock provider.
- **Catalog price.** Return the price of the first unit through `sCommerce.ResolveProductPrice` for product cards.
- **Committing stock.** A provider implementing `StockProviderInterface` reads `allocation` from each order line and deducts stock by lot. sCommerce does not interpret the allocation. Local stock deductions still combine all parts of the same product.

The server manages part keys. When a manager saves an order, each existing line retains the `part_key`, `part_label` and `allocation` stored under its `line_key`. Lines added in the manager have none of these fields. Editing a split line’s quantity leaves its allocation unchanged. The stock provider receives `sCommerce.OrderUpdated`. Repeat orders retain the saved prices and labels but discard `allocation`.

`sCommerce::supportsIntegration('line-parts')` reports support.

## Additional manager and frontend events

Use the evolution. prefix for manager events registered with Laravel Event. Use the exact sCommerce.* names without this prefix for pricing events. In the browser, use the callbacks below. The response fields depend on the operation.

- `evolution.sCommerceManagerTabsEvent`
- `evolution.sCommerceManagerSettingsSaveEvent`
- `evolution.sCommerceAfterProductContentSave`
- `evolution.sCommerceAfterOrderSave`: legacy and manager-only. It fires after successful saves in the manager order form, bulk status changes, bulk "mark as paid" and repeat orders, with the saved order as `item`. It does not fire for storefront orders; use the order domain events above.

```javascript
sCommerce.onAddedToCart = (data) => console.log(data);
sCommerce.onRemovedFromCart = (data) => console.log(data);
sCommerce.onUpdatedCart = (data) => console.log(data);
sCommerce.onFastOrder = (data) => console.log(data);
sCommerce.onWishlist = (data) => console.log(data);
```

## sCommerce.ResolveCurrencies

Extend, replace or filter the shared currency directory without editing `config/currencies.php`.
On a cache miss, sCommerce loads the ISO directory, calls each listener in registration order,
applies project `sCommerce.currencies.<alpha>` settings and caches the full list
for approximately one month. Each listener receives `['currencies' => Collection]` containing the previous
listener's result and may return a replacement Collection or null. The optional `getCurrencies($where)`
filter runs after caching.

Example listener implementation that adds a custom currency:

```php
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Event;
// Register in the project service provider before the first currency lookup.
Event::listen('sCommerce.ResolveCurrencies', static function (array $payload): Collection {
    return $payload['currencies']->concat([[
        'name' => 'Euro Walraven',
        'alpha' => 'EUR_WAL',
        'numeric' => null,
        'symbol' => '€',
        'position' => 'before',
        'show' => 1,
        'thousands' => '&nbsp;',
        'decimals' => '.',
        'exp' => 2,
        'country' => [],
    ]]);
});
```

Settings also apply to custom rows: for example `currencies.EUR_WAL.symbol` can override the listener's symbol.
Listeners run only when rebuilding the shared cache and must not depend on users, sessions or requests.
Do not clear the cache on every request or inside the listener. Register listeners before any currency lookup.
After updating listener data, project settings or listener code, use the system cache cleanup.
The next request rebuilds the directory; an already-loaded instance keeps its in-memory list until the request ends.

This hook extends the directory only. API payload validation, sPricing storage and conversion must separately
support custom codes before importing prices in them. Clear the existing currency cache after installing this hook
so a previously cached list does not bypass listeners.
