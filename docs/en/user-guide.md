# Manage orders

Open **Orders** and select an order number. The tab shows the same number. In a multisite store, the domain badge matches the color of the dot in the list.

![Order details showing a deposit and the balance due](./assets/order-details.png)

Order #2112 shows how much the customer has paid and how much is still due. Available actions, documents and payment links depend on your permissions and the services connected to the store.

## Edit an order

1. Select the colored order status badge and choose a status. Payment status is a separate field.
2. Select **Edit** in the customer section. To find a customer with previous orders, enter at least three characters of their name, phone number or email address. If someone else will receive the parcel, enter the recipient’s name and phone number.
3. Check the carrier, address, tracking number, shipping fee and who pays it. The fee increases the order total only when the customer pays it as part of the order. The total excludes fees paid by the seller or paid directly to the carrier by the customer.
4. Check stock, adjust quantities and add or remove items. Use **Additional details** for information such as the floor number. To prepare a note, enter the text and select **Add**.
5. Select **Apply** in each dialog, review the total and select **Save** at the top of the page. Until you save, changes stay in the form. Save before printing, recording a payment or shipment, or entering an actual quantity.

The change history shows who made each change and when, including previous and new statuses, notes and reasons for manual adjustments.

## Change the order currency

1. Under **Payment information**, select **Edit** and choose an **Order currency**. The list includes the store’s enabled currencies and the currency already on the order. If an option is disabled, check the [direct exchange rate](./developers/currencies.md).
2. Review the total, amount paid and balance due. For example, at 1 UAH = 0.025 USD, an order for 3,350 UAH becomes 83.75 USD. A deposit of 2,000 UAH covers 50 USD, leaving 33.75 USD due.
3. Select **Apply**, check item prices and shipping, then select **Save**. If the rate or currency has changed in the meantime, reload the page and check the amounts again.

The deposit stays in UAH in the payment ledger. The order history shows the rate used. Changing currency removes the old payment link from the order. Get a new link from the payment provider before sending it to the customer.

Give a separate reason for each manual adjustment to the total or payment status. Changing the status alone records no funds. Use **Record payment** for the amount received if the payment method supports manual recording.

## Repeat an order

1. Select **Repeat** on the order page or **Repeat order** from the row’s `•••` menu. Check the original order number in the confirmation dialog and select **Open draft**.
2. Review the contact details, items, quantities, payment method and delivery address. The draft keeps the original currency and prices even if catalog prices have changed. You can add or remove items. Shipping fees, tracking numbers, payments, payment links, previous notes and history stay with the original.
3. Select **Save** to assign a new number, the New status and the initial payment status. Canceling or closing the draft creates no order. Resubmitting the same form returns the existing copy.

In the original order’s history, select the number next to **Copy created** to open the copy. In the copy’s history, the number next to **Copy of order** takes you back to the original.

## Storefront prices

Without sPricing, sCommerce displays the product’s standard base or promotional price. With sPricing, the customer’s personal price type or cumulative discount can affect the price.

The same rule applies in the catalog, on product pages, in the cart and at checkout. Guests get the promotional price while the promotion is active. A personal price applies only to the customer assigned to it.
