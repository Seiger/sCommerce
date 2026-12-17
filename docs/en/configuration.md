# Configuration

The basic catalog works without configuration. To enable dynamic pricing, install sPricing and create the active price types you need. Without sPricing, existing price fields and pricing rules continue to work as before.

## Stock

Since 1.4.0, orders can reduce product stock. The settings are on the product settings tab, next to **Quantity**:

| Setting | Values | Default |
|---|---|---|
| `product.inventory_commit` (**Reduce stock on orders**) | `none`: never; `order_created`: when the order is placed; `order_paid`: when the payment status becomes *Paid* | `none` |
| `product.inventory_release_on_cancel` (**Return stock on cancellation**) | `1`: restore deducted quantities when an order is canceled or deleted; `0`: stock stays reduced | `1` |

- sCommerce deducts stock once per order, for all lines together. If any product has insufficient stock, no quantities change and sCommerce retries later. Stock never goes below zero.
- Products without inventory tracking, such as virtual products and services, and orders from trusted test users never affect stock.
- If a manager changes, adds or removes lines after stock has been deducted, sCommerce adjusts the quantities accordingly. Releasing stock restores exactly the quantities currently held for the order. Reopening a canceled order deducts stock again.
- `s_orders.inventory_committed_at` identifies orders for which stock has been deducted. `meta.inventory` stores the quantities deducted.
- Stock is deducted after the order is saved, independently of event listeners. Every 15 minutes, the hidden sTask worker **Stock reconciliation** retries failed deductions and releases.
- If your ERP supplies quantities that already exclude open orders, keep `none` to avoid deducting those orders twice. A registered stock provider can also deduct and restore stock directly in the ERP. See [Stock events](developers/events.md#stock-events).
- The settings tab shows a warning if stock deduction is enabled while quantity tracking is disabled, or if the migrations have not run.
