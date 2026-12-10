# Refunds, configured accounts and external records

> Version 1.5.0 is planned and unreleased. See the [API release policy](../../developer-guide.md).

Since 1.5.0, a ledger payment owns its configured payment instance independently of the order's current `payment_info.method`. Each manager row uses that instance's capture/refund/cancel capabilities and partial-capture flag.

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

Callbacks may omit the tuple to retain an existing binding. Refund rows inherit the parent's tuple, including after a method is removed. Money facts remain recordable; absent, replaced or ambiguous instances disable automatic provider actions. Deleting and recreating the same key with a new row id cannot redirect an old payment. Use a new configured row for another merchant account; do not repurpose an old account's row id. Providers must use a stable account/environment namespace (up to 32 characters) and the actual movement id as `providerRef`.

Legacy rows without a tuple resolve only when exactly one configured provider row exists, including inactive rows. The first admitted operation freezes that verified instance. Ambiguous rows require trusted reconciliation: re-record the exact original fact with a verified tuple; no amount/history is inferred or mass-rewritten. Namespaced providers require explicit binding. Operation receipts retain the tuple so retries and recovery use the same account after an order method switch.

## Capabilities and permissions

All manager actions require `exec_module`; capability combinations remain independent.

| Method | Provider operations / accounting | Required right |
| --- | --- | --- |
| Native capture/refund/cancel interfaces | Only supported operations, through the parent payment's instance | `scommerce_payment_capture`, `scommerce_payment_refund`, `scommerce_payment_cancel` respectively |
| `OfflineSettlementPaymentMethodInterface` | Order-level receive/return records; return cap includes only that exact configured instance | `scommerce_payment_record` |
| `DelegatedPaymentOperationsInterface` | Own durable operation store; no second executable sCommerce operation store. New refunds also require local reservation reporting described below | The corresponding capture/refund/cancel right |
| Unsupported, missing or ambiguous automatic method | No automatic provider action; external PHP recording may register a confirmed fact if its limits can be determined | Refund + external-record rights |
| External PHP record, any admitted parent | No provider refund/capture/cancel or provider lookup; atomic accounting/audit only | `scommerce_payment_refund` **and** `scommerce_payment_external_refund` |

The new external right is granted automatically only to administrator role 1 by `2026_12_10_000000_add_external_refund_permission.php`. Run package migrations and explicitly grant it to other authorized roles when required. The API derives the actor id from the authenticated CMS manager; callers cannot supply another audit actor. No new manager button or HTTP action exposes external recording. Server integrations must establish the authorized CMS context themselves.

Refund limits combine the parent amount minus confirmed/pending returns, active native reservations and the net order balance. Gift-card/card payments do not pool account credentials or refundable amounts. Closing an order still allows eligible refunds under the existing collection policy.

## Delegated stores

Implement `PaymentRefundReservationInterface::reservedRefundMinor($payment, $exceptKey = null)` alongside the delegated interface. Return integer minor units of durable **unledgered** local reservations for that parent; exclude amounts already represented by pending/refunded ledger rows. This is a local read only, without network calls or writes. A missing interface, negative amount or failed report blocks new refunds and external records that depend on that balance.

The delegated implementation must deduplicate its retry key, recheck and reserve under the same order row lock, and recover uncertain results before provider I/O. The package preflight does not replace the delegated store's transactional validation. Record `operation_key` from `$request->idempotencyKey` and `reason` from the request in refund metadata. A completed retry can then return the confirmed ledger fact without another provider operation; a changed amount/reason conflicts. Pending rows resume through the same delegated pipeline. Its worker owns recovery; native reconciliation never executes delegated operations.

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

This is a server-side PHP API, not a public route. Use a stable retry key and the exact refund movement id used by the webhook, not the parent payment id, an event id or a newly generated local reference. The API trusts the authorized caller's confirmation; it does not verify completion with the provider. A provider without a stable refund id needs an adapter-defined canonical movement id shared with its callback before this API can be used safely.

The order lock covers cap validation, the ledger fact and a completed `external_refund` audit receipt (actor, reason, provider refund id, parent row and ledger row). No provider attempts are made. Repeating the key returns the saved result; changing its amount/reference/reason conflicts. A webhook before or after the record refers to the same `(provider, refundRef)` fact and cannot count it twice. Confirming an existing pending refund consumes its own reservation once. Failed audit persistence rolls back the money fact. External audit rows never enter provider reconciliation.

The core uses existing ledger/operation tables; there is no historical backfill migration. Third-party producers with multiple accounts must supply the tuple, delegated methods must implement the reservation/replay contract, and project overrides must read per-row capabilities. These integration obligations do not certify live third-party PSP behavior.
