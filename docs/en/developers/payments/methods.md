---
id: methods
title: Built-in payment methods
sidebar_position: 2
---

# Cash and bank transfers

In the manager, open the payment settings, enable the method and enter its title and instructions. Editing payment methods requires `scommerce_payments_manage`. For multiple accounts, give each configured instance a distinct identifier.

Both methods accept an order without contacting a bank. A successful `processPayment()` result means the order can proceed. Record the receipt only when the funds arrive. Neither method processes provider callbacks.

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

The first available template wins. Copy the vendor template to the first path to customize it.

1. `views/payment/bank_invoice.blade.php`
2. `core/custom/packages/seiger/views/sCommercePro/Payment/bank_invoice.blade.php`
3. `core/vendor/seiger/scommerce/views/payment/bank_invoice.blade.php`

The template receives the fields above, `title`, `order_id`, `cost`, `currency` and `payment_terms` (default 7 days). A scheduled payment shows the current installment in the saved currency. Escape all values in Blade.

```blade
<h3>{{ $title }}</h3>
<p>{{ $account_holder }} · {{ $account_number }}</p>
<p>#{{ $order_id }} · {{ $cost }} {{ $currency }}</p>
<p>{{ $info }}</p>
```

If the details are missing, check access, the payment instance and the balance first. Then check the template paths and rendering log. Displaying instructions does not generate a PDF or confirm a transfer.

## Record a receipt

Check the amount, currency and order number against the actual receipt or bank statement. Record the payment in the order with `scommerce_payment_record`. For reporting, use the payment ledger. Keep payment details out of public pages and logs.

Automatic settlement is disabled by default. Select `settle_on_statuses` only for statuses that confirm receipt. On a live order the worker can reconcile a missed settlement. Check the existing records before adding a manual receipt.

- [Payment methods, ledger and offline settlement](index.md)
- [Refunds](refunds.md)
- [Managing orders](../../admin/index.md)
- [Storefront requests](../api.md)
