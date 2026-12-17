---
id: methods
title: Built-in payment methods
sidebar_position: 2
---

# Cash and bank transfers

In the manager, open the payment settings, enable the method and enter its title and instructions. Editing payment methods requires `scommerce_payments_manage`. For multiple accounts, give each configured instance a distinct identifier.

Both methods accept the order without contacting a bank. A successful `processPayment()` result lets checkout proceed. Record the payment only after you receive the funds. Neither method handles provider callbacks.

## Cash

Use `CashPayment` when a courier or cashier collects the money. Enter pickup or delivery instructions in `info`. The method returns an empty string from `payButton()`. Display instructions during checkout if the customer needs them.

## Bank invoice

Enter the bank details in the settings of `BankInvoicePayment`. Check the account and the payment reference before publishing them.

| Field | Value |
| --- | --- |
| `account_holder` | Recipient |
| `bank_name` | Bank name |
| `account_number` | Account number |
| `bank_code` | Bank code |
| `tax_id` | Tax identifier |
| `info` | Payment instructions |

### Display instructions after checkout

Authorize access to the order before displaying any details. Call `sCommerce::payButton($lookup)` on the thank-you page. The method checks the saved order, the selected account and the balance due. It returns an empty string if payment is unavailable. Keep the page out of shared caches.

sCommerce uses the first template it finds in the list below. To customize it, copy the package template to the first path.

1. `views/payment/bank_invoice.blade.php`
2. `core/custom/packages/seiger/views/sCommercePro/Payment/bank_invoice.blade.php`
3. `core/vendor/seiger/scommerce/views/payment/bank_invoice.blade.php`

The template receives the fields above plus `title`, `order_id`, `cost`, `currency` and `payment_terms` (7 days by default). For scheduled payments, it displays the current installment in the order currency. Escape all values in Blade.

```blade
<h3>{{ $title }}</h3>
<p>{{ $account_holder }} · {{ $account_number }}</p>
<p>#{{ $order_id }} · {{ $cost }} {{ $currency }}</p>
<p>{{ $info }}</p>
```

If the details are missing, check access, the payment instance and the balance first. Then check the template paths and rendering log. Displaying instructions does not generate a PDF or confirm a transfer.

## Record a payment

Check the amount, currency and order number against the actual receipt or bank statement. Record the payment in the order with `scommerce_payment_record`. For reporting, use the payment ledger. Keep payment details out of public pages and logs.

Automatic settlement is off by default. In `settle_on_statuses`, select only statuses that confirm receipt of funds. For live orders, the background worker can record a missed settlement. Check existing payments before recording one manually.

- [Payment methods, ledger and offline settlement](index.md)
- [Refunds](refunds.md)
- [Managing orders](../../admin/index.md)
- [Storefront requests](../api.md)
