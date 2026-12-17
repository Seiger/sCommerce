# Measured quantities

Since 1.4.0, you can sell products by weight, length, volume or count. Examples include cable by the meter, paint by the liter, sand by the kilogram and ad impressions by the thousand. sCommerce stores each quantity as a whole number of **base units**.

| Measure | Base unit | Price units | Price basis |
|---|---|---|---|
| `weight` | gram (`g`) | `kg`, `g` | 1, 10, 100 or 1000 price units, at most 1 kg |
| `length` | millimeter (`mm`) | `m`, `cm`, `mm` | 1, 10, 100 or 1000 price units, at most 1 m |
| `volume` | milliliter (`ml`) | `l`, `ml` | 1, 10, 100 or 1000 price units, at most 1 l |
| `count` | item | — | per 1, 1,000 or 1,000,000 items |

The `factor` is the number of base units covered by the price. Multiply the number of base units per price unit by the price basis. The factor is 1000 for `€1.20 / m`, 100 for `€2.49 / 100 g` and 1000 for `€2.50 / 1,000` impressions. The line total in cents is `round_half_up(price × quantity ÷ factor)`. sCommerce uses integer arithmetic and the unrounded price (`price_regular` has five decimal places). It never rounds the unit price to cents before calculating the line total.

Products sold by the piece, existing orders and themes that submit integer quantities continue to work as before. Run the sCommerce migrations to add the product columns.

## Products

Use **Sold by** on the product form to set the measure, price unit, price basis, rounding rule, step, minimum and tolerance. Empty fields inherit the site defaults. Enter stock in the base unit shown beside the quantity field, such as **Quantity, mm**.

| Column on `s_products` | Meaning |
|---|---|
| `measure` | `0` piece, `1` weight, `2` length, `3` volume, `4` count |
| `price_unit` | unit code the price refers to (`kg`, `m`, …); `NULL` = site default |
| `price_per` | price basis in price units (`100` for a price per 100 g); `NULL` = site default |
| `quantity_step` | orderable step in base units (`10` = cut to the centimeter); `NULL` = site default |
| `quantity_min` | minimum order in base units, at least one step; `NULL` = site default |
| `quantity_tolerance` | allowed overrun of an actual quantity in basis points (`500` = 5 %); `NULL` = site default |
| `quantity_rounding` | storefront rounding to the step: `up`, `nearest` or `down`; `NULL` = site setting of the price unit |

You cannot change the measure of a product that has stock or appears in an order. Doing so would change the meaning of the stored integers. Measured products cannot carry a returnable container deposit. Physical attributes describe **one price unit**, for example the weight in grams of one meter of cable. Products sold by `count` are usually services without shipping or stock tracking. If you track stock for these products, the maximum quantity is 2,000,000,000.

The CSV import and export have the columns `measure` (`piece`, `weight`, `length`, `volume`, `count`), `price_unit`, `price_per`, `quantity_step`, `quantity_min`, `quantity_tolerance` and `quantity_rounding`. Missing columns leave existing product values unchanged. An invalid value causes the row to fail.

## Settings

In the product settings, open **Measured quantities**. For each measure, set the default price unit, price basis, step, minimum, maximum (in base units), tolerance and number of decimal places for input (`product.measures`). Use **Rounding to the step per unit** (`product.quantity_rounding`) to set the rounding rule. The default is `up` for length and volume to avoid supplying too little, and `nearest` for weight. Units with no setting round up. Invalid entries leave previous values in place. Changing the defaults never alters saved order lines.

## Storefront

The signature of `sCart::addProduct()` is unchanged. For measured products, `amount` in the price unit (`2.53` meters, always with a `.` decimal separator) takes precedence over `quantity` in base units. The minimum is the default. sCommerce raises smaller quantities to the minimum, rounds to the product’s step using its rounding rule and applies two limits. The quantity cannot exceed either the maximum or the available stock rounded **down** to a full step. If sCommerce adjusts the quantity, the response includes `quantityAdjusted: true` and a message explaining the change.

```blade
{{-- Amount input in the price unit; piece products get the usual quantity input. --}}
<div>
    {!! sCommerce::quantityInput($product) !!}
    <button type="button" data-sc-buy="{{$product->id}}">Buy</button>
</div>
<span>{{ sCommerce::unitPrice($product) }}</span> {{-- €2.49 / 100 g --}}

{{-- In the cart: --}}
{!! sCommerce::quantityInput($product, ['data-sc-quantity' => $product->id, 'value' => $amount]) !!}
```

`quantityInput()` renders `<input type="number" name="amount">` with `min`, `step` and `max` in the price unit and `data-sc-measure`, `data-sc-factor` (base units per price unit), `data-sc-step`, `data-sc-min` (base units), `data-sc-decimals` and `data-sc-unit`. The supplied script posts the `amount` of such inputs; quick orders (`data-sc-fast-buy`) send it with the other inputs.

Labels follow the language: units come from the language file (`kg` is `кг` in Ukrainian) and so do the decimal and thousands separators (`2,53 м`). Use `MeasuredQuantity::label($quantity, $rules, $locale)` and `MeasuredQuantity::unitPriceLabel($formattedPrice, $rules, $locale)`.

## Order lines

Measured lines include the following values. Lines sold by the piece omit the measurement-specific fields.

| Key | Example | Notes |
|---|---|---|
| `quantity` | `2530` | integer, base units |
| `measure` | `"length"` | `weight`, `length`, `volume` or `count` |
| `base_unit` | `"mm"` | `g`, `mm`, `ml` or `unit` |
| `price_unit` | `"m"` | unit the price refers to |
| `price_per` | `1` | price basis (`100` for `€2.49 / 100 g`) |
| `factor` | `1000` | base units the price refers to, a power of ten |
| `quantity_rounding`, `quantity_step`, `quantity_min`, `quantity_tolerance` | `"up"`, `10`, `1000`, `500` | rules at checkout |
| `quantity_label`, `unit_price_label` | `"2.53 m"`, `"€1.20 / m"` | display only, in the order language |
| `line_weight` | `475` | grams for the whole line, when known |
| `actual_quantity`, `actual_quantity_at`, `actual_quantity_by`, `actual_quantity_source`, `actual_quantity_label` | `2553` | only when an actual quantity is set |

When reading an order line, follow these rules.

- The billable quantity is `actual_quantity ?? quantity`: `MeasuredQuantity::effective($line)`.
- The rules of a stored line come from the line, never from the current product: `MeasuredQuantity::fromLine($line)`.
- Use labels for display only. For accounting, call `MeasuredQuantity::forAccounting($quantity, $price, $rules)`. Weight, length and volume use the largest unit (`0.330 kg × 24.90`, `2.530 m × 1.20`, UN/ECE Rec 20 codes `KGM`, `MTR`, `LTR`). For `count`, quantities use the price basis (`1.234567 × 1,000,000 tokens @ 0.50`). In both cases the accounting line total exactly matches the sCommerce line total. The accounting system must accept 3 decimal places for quantities and up to 6 for `count`.
- Payment providers that need integer quantities send a measured line as quantity 1 with the exact line total and a name such as `2.53 m × €1.20`.
- Delivery integrations should prefer `line_weight` over `weight × quantity`.

The order form displays quantities in the price unit and the manager’s language. When you save, existing lines retain their measurement rules and actual quantity fields from the saved order. New lines use the product data. The manager checks the minimum, step and maximum without rounding. Repeat orders use current product rules and reject products whose measure has changed.

## Actual quantities

Cut or weighed goods often differ from the ordered amount: 2530 mm ordered, 2553 mm cut. `Seiger\sCommerce\Services\OrderActualQuantity::set()` records the actual quantity of a measured line:

```php
use Seiger\sCommerce\Services\OrderActualQuantity;

$order = (new OrderActualQuantity())->set($order, '12:0', 2553, 'erp', 0, 'cut-REF-2026-0042');
```

- Arguments: order, `line_key`, actual quantity in base units, source (`manager`, `erp` or `api`), actor ID, an idempotency key and `overTolerance`.
- Reusing the same key and value returns the unchanged order. A different value with the same key causes a conflict (409). The last 50 keys are stored in `meta.actual_quantity_ops`.
- There is no step check: the actual quantity is a measurement. It must be at least 1 and at most the line maximum.
- The actual quantity can exceed the ordered quantity within the line’s `quantity_tolerance`. A larger overrun requires customer consent, indicated by `overTolerance = true`. In the manager, this also requires `scommerce_order_actual_over_tolerance`.
- The method rejects canceled or deleted orders, lines sold by the piece and lines in a shipment with status shipped or delivered. Correct an order after dispatch through a return or refund.
- The line sum, retail excise, line weight, order cost and history are updated in one transaction, with one `sCommerce.OrderUpdated` in the event scope of the source. Locally committed stock follows the change.
- Refusals throw `MeasuredQuantityException` with `messageKey` and an HTTP `status`; a stock shortage throws `StockShortageException`.

In the manager, measured lines have an **Actual** input on the order screen.

## Stock and shipments

Stock operations, stock events, `StockWriter`, `StockProviderInterface` and shipment methods keep their existing signatures. Integer quantities for measured products represent base units. Stock deductions and shipment coverage use the billable quantity, so a longer cut requires more stock and a larger quantity to ship. For orders with local stock deductions, `StockCommitter::adjust($order)` adjusts stock for changed, added and removed lines after manager edits or actual quantity changes. If a provider deducted the stock, it receives `sCommerce.OrderUpdated` and handles the adjustment.

## Payments

`sOrder::authorizationCeiling()` starts with the order cost. For each measured line with a tolerance, it adds the line total multiplied by that tolerance. Payment methods that authorize funds for later capture can reserve up to this amount. Existing methods remain unchanged. If the actual quantity changes the cost, capture the new amount, collect the difference via the final payment link or refund the overpayment.

## Detecting support

`sCommerce::supportsIntegration('measured-quantities')` and `sCommerce::supportsIntegration('actual-quantities')` report support. `INTEGRATION_EVENTS_VERSION` stays `1`.
