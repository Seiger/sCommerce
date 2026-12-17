# Delivery Methods

> Version 1.5.0 is planned and unreleased. See the [API release policy](../developer-guide.md).

Each delivery method can use its own Blade template to display the fields it needs at checkout.

## Overview

Since version 1.x, sCommerce has supported custom Blade widgets for the following tasks.

- Customize checkout forms for each delivery method
- Create project-specific delivery implementations
- Integrate third-party delivery service widgets (Nova Poshta, UPS, etc.)
- Maintain consistent styling across delivery methods

## Template Resolution

sCommerce checks the following directories in order.

1. **Project templates** (highest priority)
   ```
   views/delivery/{delivery-name}.blade.php
   ```

2. **sCommercePro templates**
   ```
   core/custom/packages/seiger/views/sCommercePro/Delivery/{delivery-name}.blade.php
   ```

3. **Default sCommerce templates** (lowest priority)
   ```
   core/vendor/seiger/scommerce/views/delivery/{delivery-name}.blade.php
   ```

To override a delivery template, copy it to the project’s template directory.

## Available Variables

All delivery widget templates receive the following variables:

### `$delivery`
Array containing delivery method information:
- `$delivery['name']` - Unique delivery identifier (e.g., `courier`, `pickup`)
- `$delivery['title']` - Localized delivery method title
- `$delivery['description']` - Localized delivery method description

### `$checkout`
Array with current checkout data:
- `$checkout['user']` - User information
- `$checkout['user']['address']` - Address data (city, street, building, room, etc.)
- `$checkout['cart']` - Shopping cart data
- Other checkout-related information

### `$settings`
This array contains the delivery settings from the manager.
- Custom settings vary by delivery method
- Example for courier: `$settings['cities']`, `$settings['info']`
- Example for pickup: `$settings['locations']`

## Create a custom delivery widget

### Step 1: Create Delivery Class

Create a new delivery method class that extends `BaseDeliveryMethod`:

```php
<?php namespace App\Delivery;

use Seiger\sCommerce\Delivery\BaseDeliveryMethod;

class CustomDelivery extends BaseDeliveryMethod
{
    public function getName(): string
    {
        return 'custom';
    }

    public function getType(): string
    {
        return "<b>Custom Delivery</b> (custom)";
    }

    public function getValidationRules(): array
    {
        return [
            'delivery.custom.address' => 'required|string|max:255',
            'delivery.custom.phone' => 'required|string',
        ];
    }

    public function calculateCost(array $order): float
    {
        return 50.00; // In the currency returned by getCostCurrency() for this method’s settings
    }

    public function defineFields(): array
    {
        return [
            // Admin panel settings fields
        ];
    }

    public function prepareSettings(array $data): string
    {
        return json_encode($data, JSON_UNESCAPED_UNICODE);
    }
}
```

### Step 2: Create Widget Template

Create a Blade template for your delivery widget:

**File:** `views/delivery/custom.blade.php`

```blade
{{--
    Custom Delivery Widget

    Available variables: $delivery, $checkout, $settings
--}}

<label class="form-label">
    <input
        type="text"
        name="delivery[{{$delivery['name']}}][address]"
        value="{{old('delivery.'.$delivery['name'].'.address', '')}}"
        placeholder="Enter delivery address"
        required
    />
    <span>Delivery Address</span>
</label>

<label class="form-label">
    <input
        type="tel"
        name="delivery[{{$delivery['name']}}][phone]"
        placeholder="Phone number"
        required
    />
    <span>Contact Phone</span>
</label>
```

### Step 3: Register Delivery Method

sCommerce registers the delivery method automatically when you add it to the database with the correct class name.

## Examples

### Courier Delivery

Default template location: `core/vendor/seiger/scommerce/views/delivery/courier.blade.php`

Features:
- City field with quick selection
- Street, building, apartment fields
- Choice of recipient (the customer or someone else)

To customize, copy to: `views/delivery/courier.blade.php`

### Pickup Delivery

Default template location: `core/vendor/seiger/scommerce/views/delivery/pickup.blade.php`

Features:
- Radio buttons for pickup location selection
- Displays all configured pickup addresses

To customize, copy to: `views/delivery/pickup.blade.php`

## Field Naming Convention

Use this pattern for input names.

```html
name="delivery[{{$delivery['name']}}][field_name]"
```

This structure lets sCommerce perform the following tasks.

- Validate the submitted values.
- Store the data in the order.
- Support multiple delivery methods.

## Using Widgets in Checkout

Render the widget in your checkout view.

```blade
@foreach($deliveries as $delivery)
    <div data-delivery="{{$delivery['name']}}">

        {{-- Info message from settings --}}
        @if(isset($delivery['info']) && trim($delivery['info']))
            <div class="message-info">
                {!! nl2br(e($delivery['info'])) !!}
            </div>
        @endif

        {{-- Delivery widget --}}
        {!! $delivery['widget'] !!}

    </div>
@endforeach
```

`$delivery['widget']` already contains the HTML rendered by the delivery template.

## Advanced Usage

### Adding JavaScript

Use the `@push('scripts')` directive to include the widget’s JavaScript.

```blade
<div id="delivery-{{$delivery['name']}}">
    {{-- Your form fields --}}
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Your JavaScript code
    console.log('Delivery widget initialized');
});
</script>
@endpush
```

### Conditional Fields with Alpine.js

```blade
<div x-data="{ showAdvanced: false }">
    <label>
        <input type="checkbox" x-model="showAdvanced">
        Show advanced options
    </label>

    <div x-show="showAdvanced" x-transition>
        {{-- Additional fields --}}
    </div>
</div>
```

### API Integration

For third-party delivery services:

```blade
<div id="delivery-api-widget-{{$delivery['name']}}"></div>

@push('scripts')
<script src="https://api.delivery-service.com/widget.js"></script>
<script>
DeliveryServiceWidget.init({
    container: '#delivery-api-widget-{{$delivery['name']}}',
    apiKey: '{{$settings['api_key'] ?? ''}}',
    onSelect: function(data) {
        // Handle delivery selection
    }
});
</script>
@endpush
```

## Best Practices

1. **Always validate input** - Define validation rules in `getValidationRules()`
2. **Use translation keys** - Make widgets multilingual with `__('key')`
3. **Preserve user input** — Use `old()` to restore submitted values.
4. **Handle errors gracefully** - Check if settings exist before using them
5. **Keep widgets focused** — Use one widget per delivery method.
6. **Document your code** - Add comments explaining complex logic
7. **Test across browsers** - Ensure compatibility with target browsers

## Troubleshooting

### Widget not displaying

1. Check that the template exists in one of the search paths.
2. Verify that the delivery class implements `DeliveryMethodInterface`.
3. Check `storage/logs/scommerce.log` for rendering errors.

### Validation errors

1. Ensure field names match validation rules
2. Check `getValidationRules()` method in delivery class
3. Verify all required fields are present in the widget

### Styling issues

1. Check if your project's CSS classes match the widget's HTML
2. Consider creating a custom template in `views/delivery/`
3. Use browser developer tools to inspect applied styles

## Migration from Hardcoded Forms

If your delivery form is embedded in `checkout.blade.php`, migrate it as follows.

1. Create widget template: `views/delivery/{name}.blade.php`
2. Copy form HTML from checkout to the widget template
3. Replace hardcoded values with template variables
4. Update input names to use `delivery[{{$delivery['name']}}][field]` format
5. Test the entire checkout process.
6. Remove the original form from checkout.blade.php.

## Shipments and tracking (API + events)

Since 1.4.0, an order can have shipments: parcels or deliveries with a carrier, a tracking number and the shipped quantities. Managers add them on the order screen (**Shipments** block, **Add tracking**). ERPs and carrier integrations write them through `Seiger\sCommerce\Services\OrderShipments` and never write `s_orders` directly. Run the sCommerce migrations to create the `s_order_shipments` table.

### Writing shipments

```php
use Seiger\sCommerce\Events\EventScope;
use Seiger\sCommerce\Services\OrderShipments;
use Seiger\sCommerce\Shipping\ShipmentData;

$shipments = new OrderShipments();

EventScope::run('erp', 0, fn () => $shipments->upsert($order, new ShipmentData(
    status: 'shipped',
    carrier: 'packeta',
    service: 'pickup_point',
    trackingNumber: 'Z123456789',
    trackingUrl: 'https://tracking.packeta.com/Z123456789',
    items: [['line' => 0, 'quantity' => 2], ['line_key' => '7:0', 'quantity' => 1]],
    source: 'erp',
    externalRef: 'SH-2026-0042',
)), integrationActor: 'erp-sync');

// Later updates from the same system:
$shipment = $shipments->findByExternalRef('erp', 'SH-2026-0042');
$shipments->setStatus($shipment, 'delivered', new DateTimeImmutable('2026-10-21 10:15', new DateTimeZone('UTC')));
```

| Method | Purpose |
|---|---|
| `upsert(sOrder $order, ShipmentData $data)` | Creates a shipment, or updates the one with the same `(source, externalRef)`. Idempotent: repeating the same data changes nothing. Without `externalRef` every call creates a shipment |
| `update(sOrderShipment $shipment, ShipmentData $data)` | Applies data to a known shipment with the same rules |
| `setStatus(sOrderShipment $shipment, string $status, ?DateTimeImmutable $at = null, array $metadata = [])` | Moves a shipment to another status |
| `findByExternalRef(string $source, string $externalRef)` | Finds the shipment written by a source system |
| `OrderShipments::coverage(sOrder $order)` | `fullyShipped`, `fullyDelivered` and `anySent` of the order |
| `project(int $orderId)` | Rebuilds `delivery_info.tracking` and the order status from the stored shipments, for example in a reconciliation job |

`ShipmentData` fields: `status`, `carrier`, `service`, `trackingNumber`, `trackingUrl`, `items`, `source`, `externalRef`, `metadata`, `shippedAt`, `deliveredAt`. When a shipment already exists, `null` keeps the stored carrier, service, tracking, items and dates, and `metadata` is merged.

Rules:

- **Statuses** move forward along `pending → ready → shipped → in_transit → delivered`. `failed`, `returned` and `canceled` end any unfinished shipment. A move back or a change of a finished shipment is ignored and logged as a warning to the `scommerce` channel.
- Reaching `shipped`, `in_transit` or `delivered` without a date sets `shipped_at` to now; `delivered` also sets `delivered_at`.
- **Items** refer to order lines by `line` (the index in `s_orders.products`) and/or `line_key`. `product_id` and `sku` are optional and checked against the line. Quantities are positive integers; the same line listed twice is summed. Lines with `requires_shipping = false` (services) cannot be shipped. `items = null` ships the whole order and cannot be combined with other active shipments of the order.
- The shipped quantities of active shipments (all except `failed`, `returned` and `canceled`) cannot exceed the ordered quantities.
- Lines of products sold by measure are shipped in base units (grams, millimeters, milliliters). When an actual quantity is set, it replaces the ordered quantity for coverage. Use the line's `line_weight` (grams for the whole line) instead of `weight × quantity`; see [Measured quantities](measured-quantities.md#order-lines).
- Canceling a sent parcel is a correction: its quantities are released, `metadata.voided_after` records the previous status, a warning is logged, and the order status is not moved back.
- Invalid data raises `InvalidArgumentException`. A reference belonging to another order, quantities above the ordered amount or quantities overlapping another shipment for this order raise `Seiger\sCommerce\Shipping\ShipmentConflictException`.
- Writes lock the order row. A concurrent insert of the same reference is detected and applied to the existing shipment.

Open an [event scope](events.md#event-scope) with your own `source` and `integrationActor` so that your listeners can ignore the echo of your own writes.

### Tracking in templates

After every change, the order's `delivery_info['tracking']` holds a list of shipments with a tracking number or URL (canceled shipments are left out):

```php
[
    ['carrier' => 'packeta', 'number' => 'Z123456789', 'url' => 'https://tracking.packeta.com/Z123456789', 'status' => 'shipped', 'updated_at' => '2026-10-20 14:03:11'],
]
```

Order templates and notification e-mails can show it without new code. Other `delivery_info` keys are kept.

```blade
@foreach($order->delivery_info['tracking'] ?? [] as $parcel)
    <a href="{{$parcel['url']}}">{{$parcel['number']}}</a> ({{$parcel['status']}})
@endforeach
```

### Order status from shipments

Off by default. Turn on **Order status from shipments** in *Settings → Orders* (`shipping.sync_order_status = 1`) when sCommerce should set the order status:

- sCommerce sets **Delivered** when delivered parcels cover the full quantity of every product that requires shipping. Otherwise, it sets **Shipped** once sent parcels cover those quantities (`shipped`, `in_transit` or `delivered`).
- Only lines that require shipping count. Shipments cannot change a service-only order to shipped or delivered.
- **Partial shipments** (`shipping.partial_policy`) control when the order becomes **Shipped**. The default, `on_complete`, waits for all parcels. With `on_first`, the first parcel sent is enough. **Delivered** always requires the full quantities. This prevents a single delivered parcel from triggering early settlement of a cash-on-delivery order.
- The status never moves back and is never changed from **Completed** or a later status (canceled, on hold, returns, failed). The change is recorded in the order history by the system user and dispatches the usual order events, so offline settlement on **Delivered** works as for a manual status change.

Leave this option off if an ERP or another integration sets the order status. Only one component should control it.

### Events

Every change dispatches `sCommerce.ShipmentUpdated` after commit. See [Events](events.md#shipment-events).

## Calculated checkout delivery quotes

In the planned 1.5.0 release, `sCheckout::getDeliveries()` and `sCheckout::getDelivery($name)` include the following fields.

| Field | Meaning |
| --- | --- |
| `cost` | Fresh server-calculated delivery amount, converted into the checkout currency and rounded to two decimal places. |
| `currency` | Uppercase currency code of that amount, from the current checkout snapshot. |

```php
$delivery = sCheckout::getDelivery('courier');
// Example: 150 UAH configured on the method, checkout in EUR at 0.025:
// $delivery['cost'] === 3.75; $delivery['currency'] === 'EUR';
```

Display the amount and currency together. Converting the rate again on the storefront would apply the conversion twice. The optional `getCostCurrency()` method supplies the original currency. For `BaseDeliveryMethod`, this is the currency stored on the method record. Older methods that implement only the interface use the store’s main currency. Negative values, infinity and NaN count as zero whether they occur before or after conversion. Provider exceptions propagate to the caller. An unavailable quote does not qualify for free delivery.

The list includes the widget HTML. The single-method response omits it. Other provider settings remain at the top level and cannot override `name`, `title`, `description`, `widget`, `cost` or `currency`.

Previewing a quote leaves the selected method, checkout and session unchanged. The selected method uses the current validated address fields. A different method starts with its own empty delivery data, just as it would after a real switch. It never inherits the previous address. A provider may return a base rate for an incomplete address, but invalid submitted fields are rejected. Methods must support previews with incomplete addresses without creating shipments. If the cart requires no shipping, the quote is zero and sCommerce skips carrier pricing.

After changing the address, call `setOrderData()` and request the list or a single quote again. These are methods on the checkout facade. No new HTTP routes are required. The `set-order-data` response still includes the delivery cost calculated on the server and the checkout currency at the top level. At final submission, sCommerce refreshes the cart from server data, validates the full address and recalculates delivery. A change to the cart or currency may require a retry after `cart_changed` to avoid charging an outdated quote.

For metadata-only lookups, use `sCheckout::getDeliveries(false)`: it omits `cost`/`currency` and makes no carrier pricing call. The manager order list, printing and CSV export use this mode. Shipment creation, courier field formats and tracking APIs are unchanged.

## Courier address contract

In the planned 1.5.0 release, the built-in Courier widget and validator use the same field names under `delivery.courier`.

| Fields | Accepted values |
| --- | --- |
| `country`, `state`, `city`, `street` | Optional Unicode text, up to 255 characters; empty string and null are accepted. |
| `build`, `room` | Optional text up to 32 characters, e.g. `101`, `12B`, `10/2`. Old JSON integers remain accepted and retain their type. |
| `zip` | Optional string up to 10 characters. Send postal codes such as `01001` as strings, including in JSON. |
| `receiver` | Optional `self` or `other`. Omitted values remain compatible with older forms. |
| `first_name`, `last_name`, `phone` | Required at final submit when `receiver=other`; otherwise optional. Names allow 255 characters, phone 32, including common display separators. |
| `middle_name` | Optional Unicode text up to 255 characters. |

The built-in widget marks city and street as `required` in HTML. The server keeps those fields optional for older integrations. You can impose stricter address requirements through the checkout validation event. In a multi-step form, customers may select another recipient before entering their contact details. Final submission requires complete details for that recipient. The widget restores the selection and submitted contacts. Selecting `self` neither displays nor requires another recipient’s details.

Scheduling values have these exact formats:

| Field | New format | Accepted legacy format |
| --- | --- | --- |
| `date` | `YYYY-MM-DD` | `YYYY-MM-DD HH:mm` |
| `time` | `HH:mm` | `YYYY-MM-DD HH:mm` |
| `datetime` | `YYYY-MM-DDTHH:mm` | `YYYY-MM-DD HH:mm` |

These values represent local dates and times. sCommerce stores them without converting time zones, inferring offsets, combining fields or changing the format. Empty values and null are allowed. Invalid dates or times, free text and time zone offsets are rejected.

The widget prefers explicit Courier fields, including empty/null values, then legacy `recipient_region`, `recipient_city`, `recipient_street`, `recipient_build`, `recipient_room`, `recipient_zip`, then `user.address`. Legacy keys retain their names in stored orders. Profile `country/state/city/street/build/room/zip` fields remain supported. Courier city pricing follows the same canonical/legacy/profile precedence; explicitly clearing the delivery city suppresses the profile fallback.

Every input in the built-in widget has a validation rule, including country, state, postal code, recipient and phone. Validation messages from the setter use the corresponding bracketed field names, such as `delivery[courier][time]` and `user[address][zip]`. Accepted fields pass through the existing delivery filter into the session and the saved order. Rejected values leave checkout unchanged. Existing orders are unchanged. If your project overrides the widget, update the override to restore the new fields and the selected recipient.

## See Also

- [Payment Methods](payments/methods.md)
- [Events](events.md)
- [Settings](settings.md)
