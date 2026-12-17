# Refunds, configured accounts and external records

> Version 1.5.0 is planned and unreleased. See the [API release policy](../../developer-guide.md).

In the planned 1.5.0 release, each payment entry is linked to a specific configured payment method instance, independently of the order’s current `payment_info.method`. The manager determines the available actions and partial capture support separately for each entry.

## Bind the original payment

Trusted provider code supplies both identity fields from the actual method object:

```php
$result = $flow->record($order, new LedgerEntry(
    'final', 'captured', 100.00, $order->currency,
    $providerNamespace, $providerPaymentId,
    methodKey: $method->getIdentifier(),
    methodId: $method->getId(),
));
```

The `recordAuthorized()`, `recordFailed()`, `recordCaptured()` and `recordRefunded()` shortcuts accept the same optional named `methodKey`/`methodId` parameters. For a new binding, both are required and must identify one configured row. Never take them from client input. `_ledger` in arbitrary caller metadata cannot create or replace a binding.

Callbacks may omit the pair to keep an existing binding. Refunds inherit the original payment’s pair even after the method is removed. You can still record confirmed transactions, but a missing, replaced or ambiguous instance blocks automatic provider actions. Recreating a key under a new ID cannot redirect an old payment. Create a new configuration row for a different merchant account. Never reuse the old ID. Use a stable namespace for each account and environment (up to 32 characters) and the actual transaction ID as `providerRef`.

For a legacy entry without a binding, exactly one configuration row must match the provider. Inactive rows count too. The first permitted operation stores the verified instance. If several rows match, reconcile the entry in trusted code by recording the same original transaction with the verified pair. sCommerce neither guesses amounts nor rewrites historical entries in bulk. Namespaced providers require an explicit binding. The operation record keeps both identifiers so retries and reconciliation use the same account even if the order’s payment method changes.

## Capabilities and permissions

All payment actions in the manager require `exec_module`. Each capability can be enabled independently.

| Method | Provider operations / accounting | Required right |
| --- | --- | --- |
| Native capture/refund/cancel interfaces | Only supported operations, through the parent payment's instance | `scommerce_payment_capture`, `scommerce_payment_refund`, `scommerce_payment_cancel` respectively |
| `OfflineSettlementPaymentMethodInterface` | Record receipts or returns against the order. The refund limit counts only amounts for this configured instance. | `scommerce_payment_record` |
| `DelegatedPaymentOperationsInterface` | The integration stores operations durably. sCommerce does not create a second executable operation. New refunds also require the local reservation check described below. | The corresponding capture, refund or cancel permission |
| Unsupported, missing or ambiguous automatic method | No automatic call to the provider. The PHP API can record a confirmed refund if the refund limit is known. | Both refund and external recording permissions |
| External PHP recording for an eligible original payment | Record the refund and audit entry atomically without requesting a refund, capture, cancellation or lookup from the provider. | `scommerce_payment_refund` **and** `scommerce_payment_external_refund` |

The `2026_12_10_000000_add_external_refund_permission.php` migration grants the new permission automatically only to the administrator role (ID 1). Run the package migrations and explicitly grant access to other authorized roles as needed. The API takes the actor ID from the authenticated CMS manager. Callers cannot supply a different ID. There is no manager button or HTTP endpoint for external recording. The server integration must establish an authorized CMS session.

The refund limit accounts for the original payment amount, less completed and pending refunds and active reservations in sCommerce. It also accounts for the actual order balance. If the customer paid with a gift card and a bank card, each account retains its own credentials and refundable amount. Closing an order still allows eligible refunds under the current collection policy.

## Delegated stores

Implement `PaymentRefundReservationInterface::reservedRefundMinor($payment, $exceptKey = null)` alongside the delegated interface. Return an integer in minor currency units for the amount reserved locally against this payment and **not yet recorded in the ledger**. Exclude amounts already represented by pending or refunded entries. Read local data only, without network calls or writes. A missing interface, negative value or read failure blocks new refunds and external entries that depend on this balance.

The delegated implementation must deduplicate requests by retry key, recheck and reserve the amount under the same order row lock and reconcile uncertain outcomes before contacting the provider. The delegated store must perform its own transactional checks even after sCommerce has checked the request. In the refund metadata, set `operation_key` to `$request->idempotencyKey` and copy `reason` from the request. Retrying a completed operation then returns the confirmed entry without another provider call. A different amount or reason causes a conflict. Pending operations continue through the same delegated process. Its own worker handles reconciliation. The built-in worker never executes delegated operations.

## Record an already completed external refund

```php
$outcome = (new OrderPaymentAction())->recordExternalRefund(
    $order,
    $parentPayment,
    retryKey: 'erp/refund/return-123',
    amount: 20.00,
    refundRef: 'actual-provider-refund-id',
    reason: 'Confirmed refund in provider dashboard; return 123',
);
```

Only server-side PHP code can call this API. Use a stable retry key and the exact refund transaction ID used by the webhook. The original payment ID, webhook event ID and newly generated local IDs are invalid substitutes. The API trusts the authorized caller’s confirmation and does not check with the provider. If the provider supplies no stable refund ID, the adapter and callback must first agree on a single canonical transaction ID.

While holding the order lock, sCommerce checks the refund limit, writes the ledger entry and completes the `external_refund` audit record with the actor, reason, refund ID, original payment and resulting entry. It makes no provider calls. A retry with the same key returns the saved result. Changing the amount, refund ID or reason causes a conflict. Whether the webhook arrives before or after the API call, both refer to the same `(provider, refundRef)` pair, so the refund counts once. Confirming an existing pending refund consumes its reservation once. If the audit write fails, the ledger entry rolls back. External audit records never enter provider reconciliation.

sCommerce uses the existing ledger and operation tables. No migration fills in historical bindings. Integrations with multiple accounts must supply both identifiers. Delegated methods must support reservations and retries. Custom templates must read each payment’s capabilities separately. These requirements do not establish how a third-party provider behaves in production.
