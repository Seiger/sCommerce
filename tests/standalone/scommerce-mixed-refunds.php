<?php

// Real controller/service/ledger/Blade baseline, then isolated account routing and
// external PHP API checks. No site DB, real payment, carrier or HTTP provider calls.
ob_start(); require __DIR__ . '/scommerce-payment-actions.php'; ob_end_clean();

use Seiger\sCommerce\Models\sOrder;
use Seiger\sCommerce\Models\sOrderPayment;
use Seiger\sCommerce\Models\sPaymentOperation;
use Seiger\sCommerce\Payment\LedgerEntry;
use Seiger\sCommerce\Payment\LedgerConflictException;
use Seiger\sCommerce\Payment\PaymentActionException;
use Seiger\sCommerce\Payment\PaymentMethodResolver;
use Seiger\sCommerce\Payment\PaymentOperationResult;
use Seiger\sCommerce\Services\OrderPaymentAction;

/** Distinguish two configured accounts while retaining the actual operation pipeline. @since 1.5.0 */
class MultiAccountPsp extends FakeLookupPsp
{
    public static array $routes = [];
    public static array $foundFor = [];
    /** Provider name is shared across account instances. @since 1.5.0 */
    public function getName(): string { return 'multipsp'; }
    /** Account a supports partial capture; b only full capture. @since 1.5.0 */
    public function supportsPartialCapture(): bool { return $this->getIdentifier() === 'multipspa'; }
    /** Record which account would receive the refund; no network call. @since 1.5.0 */
    public function refund(sOrder $order, sOrderPayment $payment, float $amount, string $reason, string $idempotencyKey): PaymentOperationResult
    {
        self::$routes[] = ['refund', $this->getIdentifier()];
        return parent::refund($order, $payment, $amount, $reason, $idempotencyKey);
    }
    /** Record the account used for uncertain-operation lookup. @since 1.5.0 */
    public function findPaymentOperation(Seiger\sCommerce\Payment\PaymentOperationRequest $request): ?PaymentOperationResult
    {
        self::$routes[] = ['lookup', $this->getIdentifier()];
        if (array_key_exists($request->order->id, self::$foundFor)) { return self::$foundFor[$request->order->id]; }
        return parent::findPaymentOperation($request);
    }
}

/** Delegated store reports local reservations not yet represented by ledger rows. @since 1.5.0 */
class ReservingDelegated extends FakeDelegated
{
    public static array $reserved = [];
    /** Separate configured identity. @since 1.5.0 */
    public function getName(): string { return 'reserving'; }
    /** Read local reservations, excluding a replay's own key. @since 1.5.0 */
    public function reservedRefundMinor(sOrderPayment $payment, ?string $exceptKey = null): int
    {
        return array_sum(array_diff_key(self::$reserved[$payment->id] ?? [], $exceptKey === null ? [] : [$exceptKey => true]));
    }
}

/** Old delegate without the new reservation capability must not receive a new refund. @since 1.5.0 */
class UnreportedDelegated extends FakeMethod implements Seiger\sCommerce\Interfaces\DelegatedPaymentOperationsInterface
{
    public static int $called = 0;
    /** Separate configured identity. @since 1.5.0 */
    public function getName(): string { return 'unreported'; }
    /** Advertise a refund but no reservation capability. @since 1.5.0 */
    public function supportsPaymentOperation(string $action): bool { return $action === 'refund'; }
    /** Never expected to execute when local reservations cannot be read. @since 1.5.0 */
    public function runPaymentOperation(Seiger\sCommerce\Payment\PaymentOperationRequest $request): PaymentOperationResult { self::$called++; return new PaymentOperationResult('succeeded', 'must-not-run'); }
}

$checks = 0; $service = new OrderPaymentAction();
FakeMethod::$answers = []; FakeLookupPsp::$found = null;
foreach (['a', 'b'] as $identifier) {
    $db->table('s_payment_methods')->insert(['name' => 'multipsp', 'class' => MultiAccountPsp::class, 'identifier' => $identifier]);
}
PaymentMethodResolver::flush();
$accountA = PaymentMethodResolver::forKey('multipspa'); $accountB = PaymentMethodResolver::forKey('multipspb');
$bound = static function (sOrder $order, string $key, float $amount, string $status = 'captured', ?string $provider = null) use ($flow): sOrderPayment {
    $method = PaymentMethodResolver::forKey($key);
    return $flow->record($order, new LedgerEntry('final', $status, $amount, 'EUR', $provider ?? $method->getName(),
        'p31-' . bin2hex(random_bytes(8)), methodKey: $key, methodId: $method->getId()))->payment;
};
$expect = static function (Closure $call, int $status, string $label) use ($check): void {
    try { $call(); throw new RuntimeException($label); }
    catch (PaymentActionException $exception) { $check($exception->status === $status, $label); }
};
$refundCount = static fn (sOrder $order): int => sOrderPayment::query()->where('order_id', $order->id)->where('kind', 'refund')->count();

// A mixed order's current method is account b, but each row owns its credentials.
$order = $newOrder('multipspb', 170);
$a = $bound($order, 'multipspa', 100); $b = $bound($order, 'multipspb', 50); $gift = $bound($order, 'offline', 20);
[$status] = $post($form($order, $a, 'refund', ['amount' => '10', 'reason' => 'Return card part']));
$check($status === 200 && end(MultiAccountPsp::$routes) === ['refund', 'multipspa'], 'Mixed refund uses the parent account, not order.payment_info.method');
$refund = $refundRows($order)->last();
$check(PaymentMethodResolver::reference($refund) === ['method_key' => 'multipspa', 'method_id' => $accountA->getId()], 'Refund inherits the immutable parent instance');
$operation = sPaymentOperation::query()->where('order_id', $order->id)->first();
$check($operation->context['method_key'] === 'multipspa' && $operation->context['method_id'] === $accountA->getId()
    && $operation->reason === 'Return card part' && $operation->actor_id === 42, 'Operation audit records its account, actor and reason');
[$status] = $post($form($order, $b, 'refund', ['amount' => '50.01']));
$check($status === 422, 'Gift/card funds cannot increase another parent payment refund cap');
$order->payment_info = ['method' => 'offline']; $order->save();
[$status] = $post($form($order, $b, 'refund', ['amount' => '10']));
$check($status === 200 && end(MultiAccountPsp::$routes) === ['refund', 'multipspb'], 'Changing the selected method does not redirect a bound card refund');

// Provider namespaces can differ from method names when the adapter supplies a verified binding.
$namespaced = $newOrder('offline'); $row = $bound($namespaced, 'multipspa', 100, provider: 'card-live-account-a');
$check(PaymentMethodResolver::forPayment($row)?->getIdentifier() === 'multipspa', 'Bound provider/account namespaces resolve without guessing the name');
$forged = $flow->record($namespaced, new LedgerEntry('manual', 'captured', 1, 'EUR', 'unconfigured', 'forged-binding', null,
    ['_ledger' => ['method_key' => 'multipspb', 'method_id' => $accountB->getId()]]))->payment;
$check(PaymentMethodResolver::reference($forged) === null && PaymentMethodResolver::forPayment($forged) === null, 'Caller _ledger metadata cannot select credentials');
try { $flow->record($namespaced, new LedgerEntry('final', 'captured', 100, 'EUR', 'card-live-account-a', $row->provider_ref,
    methodKey: 'multipspb', methodId: $accountB->getId())); throw new RuntimeException('Binding must be immutable'); }
catch (LedgerConflictException) { $check(PaymentMethodResolver::reference($row->fresh())['method_key'] === 'multipspa', 'A replay cannot replace the configured instance'); }

// Old rows are usable only when the provider/account is unambiguous.
$legacy = $newOrder('multipspa');
$old = $flow->record($legacy, new LedgerEntry('final', 'captured', 100, 'EUR', 'multipsp', 'unbound-ambiguous'))->payment;
$check(PaymentMethodResolver::forPayment($old) === null && $service->panel($legacy)['rows'][0]['actions'] === [], 'Ambiguous legacy provider is blocked even when the order selects an account');
$flow->record($legacy, new LedgerEntry('final', 'captured', 100, 'EUR', 'multipsp', $old->provider_ref, methodKey: 'multipspa', methodId: $accountA->getId()));
$check(PaymentMethodResolver::forPayment($old->fresh())?->getId() === $accountA->getId(), 'Trusted reconciliation can bind a verified old fact without changing money');
[$legacyUnique, $oldUnique] = $paid('fakepsp');
$legacyUnique->payment_info = ['method' => 'offline']; $legacyUnique->save();
[$status] = $post($form($legacyUnique, $oldUnique, 'refund', ['amount' => '1']));
$check($status === 200, 'Unique legacy provider resolves independently of the order current method');
$check(PaymentMethodResolver::reference($oldUnique->fresh())['method_key'] === 'fakepsp', 'First verified legacy operation freezes its resolved instance for later requests');

// Per-row capabilities determine capture UI, including two accounts of the same provider.
$authOrder = $newOrder('multipspb', 120); $authA = $bound($authOrder, 'multipspa', 100, 'authorized'); $authB = $bound($authOrder, 'multipspb', 20, 'authorized');
$panel = $service->panel($authOrder);
$check($panel['rows'][0]['partialCapture'] === true && $panel['rows'][1]['partialCapture'] === false, 'Each row exposes its own partial-capture capability');
$files->makeDirectory($cache);
try {
    $html = $render($authOrder);
    preg_match_all('/<span data-payment-form="capture">([\s\S]*?)<\/span>/', $html, $captureForms);
    $check(count($captureForms[1]) === 2 && str_contains($captureForms[1][0], 'data-payment-amount')
        && !str_contains($captureForms[1][1], 'data-payment-amount') && !str_contains($html, 'external_refund'),
        'Actual Blade offers an amount only for the partial-capable row and no external-refund UI');
} finally { $files->deleteDirectory($cache); }

// A claimed uncertain request keeps its account snapshot during method changes/reconciliation.
$uncertain = $newOrder('multipspa'); $original = $bound($uncertain, 'multipspa', 100);
FakeMethod::$answers[] = static fn () => throw new RuntimeException('Unknown provider result');
$input = $form($uncertain, $original, 'refund', ['amount' => '20']); $post($input);
$uncertain->payment_info = ['method' => 'multipspb']; $uncertain->save();
FakeLookupPsp::$found = new PaymentOperationResult('succeeded', 'p31-recovered');
$calls = count(FakeMethod::$calls); [$status] = $post($input);
$check($status === 200 && count(FakeMethod::$calls) === $calls && end(MultiAccountPsp::$routes) === ['lookup', 'multipspa'], 'Uncertain retry looks up the original account without another refund');
FakeLookupPsp::$found = null;

$workerOrder = $newOrder('multipspb'); $workerParent = $bound($workerOrder, 'multipspb', 100);
FakeMethod::$answers[] = static fn () => throw new RuntimeException('Worker must reconcile');
$post($form($workerOrder, $workerParent, 'refund', ['amount' => '15']));
$workerOrder->payment_info = ['method' => 'multipspa']; $workerOrder->save();
MultiAccountPsp::$foundFor[$workerOrder->id] = new PaymentOperationResult('succeeded', 'p31-worker-recovered');
$calls = count(FakeMethod::$calls); $service->recover();
$check(count(FakeMethod::$calls) === $calls && end(MultiAccountPsp::$routes) === ['lookup', 'multipspb']
    && $refundCount($workerOrder) === 1, 'Reconciliation worker also looks up the original instance after an order switch');

foreach (['giftA', 'giftB'] as $identifier) { $db->table('s_payment_methods')->insert(['name' => 'offline', 'class' => FakeOffline::class, 'identifier' => $identifier]); }
PaymentMethodResolver::flush();
$giftOrder = $newOrder('offlinegiftB'); $giftA = $bound($giftOrder, 'offlinegiftA', 30); $giftB = $bound($giftOrder, 'offlinegiftB', 70);
[$status] = $post($offlineForm($giftOrder, 'return', '70.01'));
$check($status === 422, 'One offline account cannot return money received by another instance');
[$status] = $post($offlineForm($giftOrder, 'return', '70'));
$check($status === 200 && PaymentMethodResolver::reference($refundRows($giftOrder)->last())['method_key'] === 'offlinegiftB', 'Offline return uses the selected exact instance cap and binding');

foreach ([ReservingDelegated::class, UnreportedDelegated::class] as $class) {
    $db->table('s_payment_methods')->insert(['name' => (new ReflectionClass($class))->newInstanceWithoutConstructor()->getName(), 'class' => $class, 'identifier' => '']);
}
PaymentMethodResolver::flush();
$delegated = $newOrder('multipspb'); $delegatedParent = $bound($delegated, 'reserving', 100);
ReservingDelegated::$reserved[$delegatedParent->id] = ['other-pending' => 6000];
$calls = FakeDelegated::$providerCalls;
[$status] = $post($form($delegated, $delegatedParent, 'refund', ['amount' => '40.01']));
$check($status === 422 && FakeDelegated::$providerCalls === $calls, 'Unledgered delegated reservations constrain new refunds before delegation');
$input = $form($delegated, $delegatedParent, 'refund', ['amount' => '40', 'reason' => 'Delegated card part']);
[$status] = $post($input); $calls = FakeDelegated::$providerCalls;
[$replayed] = $post($input);
$check($status === 200 && $replayed === 200 && FakeDelegated::$providerCalls === $calls
    && sPaymentOperation::query()->where('order_id', $delegated->id)->count() === 0, 'Delegated refund routes correctly and replays its ledger fact without a second operation store/call');
[$status] = $post(['amount' => '39'] + $input);
$check($status === 409, 'Delegated retry cannot change the recorded amount');
$unreported = $newOrder('offline'); $unreportedParent = $bound($unreported, 'unreported', 100);
[$status] = $post($form($unreported, $unreportedParent, 'refund', ['amount' => '1']));
$check($status === 422 && UnreportedDelegated::$called === 0, 'Delegates without local reservation reporting fail closed');

try { $flow->record($order, new LedgerEntry('manual', 'captured', 1, 'EUR', 'multipsp', 'bad-tuple', methodKey: 'multipspa', methodId: $accountB->getId())); throw new RuntimeException('Expected wrong instance id'); }
catch (InvalidArgumentException) { $check(true, 'A configured key/id tuple must identify the same actual instance'); }

// Cross-parent and unparented returns also cap the net available amount.
[$capped, $parent] = $paid();
$flow->recordRefunded($capped, 20, 'EUR', 'manual', 'p31-unallocated-return');
[$status] = $post($form($capped, $parent, 'refund', ['amount' => '80.01']));
$check($status === 422, 'Global net balance limits the parent cap after an unparented return');

// External recording is a separate privileged PHP API, independent of provider capabilities.
$basePermissions = require $package . '/database/migrations/2026_10_20_000000_add_scommerce_payment_permissions.php';
$basePermissions->up();
$migration = require $package . '/database/migrations/2026_12_10_000000_add_external_refund_permission.php';
$migration->up(); $migration->up();
$check($db->table('permissions')->where('key', 'scommerce_payment_external_refund')->count() === 1
    && $db->table('role_permissions')->where('permission', 'scommerce_payment_external_refund')->count() === 1
    && (int)$db->table('role_permissions')->where('permission', 'scommerce_payment_external_refund')->value('role_id') === 1, 'Permission migration is idempotent and grants only administrator role 1');
$external = $newOrder('offline');
$parent = $flow->record($external, new LedgerEntry('final', 'captured', 100, 'EUR', 'external-psp', 'external-original'))->payment;
$expect(fn () => $service->recordExternalRefund($external, $parent, 'external-1', 20, 'external-refund-1', 'Provider dashboard'), 403, 'Existing refund permission alone cannot record external refunds');
$permissions = $app->permissions; $app->permissions = ['exec_module', 'scommerce_payment_external_refund'];
$expect(fn () => $service->recordExternalRefund($external, $parent, 'external-1', 20, 'external-refund-1', 'Provider dashboard'), 403, 'New external permission alone cannot bypass the normal refund right');
$app->permissions = [...$permissions, 'scommerce_payment_external_refund'];
$expect(fn () => $service->recordExternalRefund($delegated, $delegatedParent, 'delegated-overlap', 1, 'delegated-overlap', 'External completed'), 422,
    'External API also respects unledgered delegated reservations');
$expect(fn () => $service->recordExternalRefund($unreported, $unreportedParent, 'unreported-overlap', 1, 'unreported-overlap', 'External completed'), 422,
    'External API cannot bypass an unreported delegated operation store');
$calls = count(FakeMethod::$calls); $delegatedCalls = FakeDelegated::$providerCalls;
$result = $service->recordExternalRefund($external, $parent, 'external-1', 20, 'external-refund-1', 'Provider dashboard');
$check($result['state'] === 'succeeded' && $refundCount($external) === 1 && count(FakeMethod::$calls) === $calls
    && FakeDelegated::$providerCalls === $delegatedCalls, 'External recording writes one fact and invokes no provider/delegated method');
$audit = $result['operation'];
$check($audit->actor_id === 42 && $audit->reason === 'Provider dashboard' && $audit->attempts === 0
    && $audit->provider_ref === 'external-refund-1' && $audit->ledger_payment_id === $result['payment']->id, 'External audit binds manager, reason, actual provider id and ledger row');
$again = $service->recordExternalRefund($external, $parent, 'external-1', 20, 'external-refund-1', 'Provider dashboard');
$check($again['operation']->id === $audit->id && $refundCount($external) === 1, 'External retry replays the saved outcome');
$expect(fn () => $service->recordExternalRefund($external, $parent, 'external-1', 21, 'external-refund-1', 'Provider dashboard'), 409, 'A reused retry key cannot change the external amount');
$flow->recordRefunded($external, 20, 'EUR', 'external-psp', 'external-refund-1', 'external-original');
$check($refundCount($external) === 1 && $flow->summary($external)->refundedMinor === 2000, 'Later webhook with the actual refund id cannot double-count external money');
$expect(fn () => $service->recordExternalRefund($external, $parent, 'external-too-much', 80.01, 'external-too-much', 'Provider dashboard'), 422, 'External API enforces the remaining parent/global cap');
$expect(fn () => $service->recordExternalRefund($external, $parent, 'external-no-reason', 1, 'external-new', ''), 422, 'External API requires an audit reason');
$expect(fn () => $service->recordExternalRefund($external, $parent, 'external-no-id', 1, '', 'Provider dashboard'), 422, 'External API requires the actual provider refund id');
$expect(fn () => $service->recordExternalRefund($external, $parent, 'external-conflict', 21, 'external-refund-1', 'Provider dashboard'), 409, 'The same provider refund id cannot acquire another amount');
[$status] = $post(['action' => 'external_refund', 'order' => $external->id, 'payment' => $parent->id]);
$check($status === 422 && !in_array('external_refund', OrderPaymentAction::ACTIONS, true), 'Manager HTTP action does not expose the PHP-only external API');

// A webhook received before external recording is reconciled into audit, not a second fact.
$flow->recordRefunded($external, 10, 'EUR', 'external-psp', 'webhook-first', 'external-original');
$before = $refundCount($external);
$result = $service->recordExternalRefund($external, $parent, 'webhook-first-audit', 10, 'webhook-first', 'Reconciled dashboard');
$check($refundCount($external) === $before && $result['operation']->ledger_payment_id === $result['payment']->id, 'Webhook-first external recording attaches audit to the existing fact');
$flow->record($external, new LedgerEntry('refund', 'pending', 5, 'EUR', 'external-psp', 'pending-confirm', 'external-original'));
$result = $service->recordExternalRefund($external, $parent, 'pending-confirm', 5, 'pending-confirm', 'Confirmed externally');
$check($result['payment']->status === 'refunded' && $flow->summary($external)->refundedMinor === 3500, 'External confirmation consumes its existing pending row once');

$workerAudit = $service->recordExternalRefund($workerOrder, $workerParent, 'worker-audit-only', 1, 'worker-audit-only', 'External fact');
$db->table('s_payment_operations')->where('id', $workerAudit['operation']->id)->update(['state' => 'unknown']);
$routes = count(MultiAccountPsp::$routes); $service->recover();
$check(count(MultiAccountPsp::$routes) === $routes, 'External audit rows never enter provider reconciliation even if marked unknown');
$db->table('s_payment_operations')->where('id', $workerAudit['operation']->id)->update(['state' => 'succeeded']);

// Canceled audit saves must roll back the ledger fact as well.
$failAudit = true;
sPaymentOperation::creating(static function ($operation) use (&$failAudit) { return $failAudit && $operation->action === 'external_refund' ? false : null; });
$before = $refundCount($external);
try { $service->recordExternalRefund($external, $parent, 'rollback-audit', 1, 'rollback-audit', 'Audit must persist'); throw new LogicException('Expected canceled audit'); }
catch (RuntimeException) { $check($refundCount($external) === $before, 'Canceled audit rolls back its money fact'); }
$failAudit = false;

$failNative = true;
sPaymentOperation::creating(static function ($operation) use (&$failNative) { return $failNative && $operation->action === 'refund' ? false : null; });
[$nativeAuditOrder, $nativeParent] = $paid();
$calls = count(FakeMethod::$calls);
[$status] = $post($form($nativeAuditOrder, $nativeParent, 'refund', ['amount' => '1']));
$check($status === 500 && count(FakeMethod::$calls) === $calls && $refundCount($nativeAuditOrder) === 0
    && sPaymentOperation::query()->where('order_id', $nativeAuditOrder->id)->count() === 0,
    'A canceled native reservation save cannot reach the provider or leave an unaudited refund');
$failNative = false;

// A removed/recreated key cannot redirect an existing payment to new account credentials.
$boundId = $accountA->getId();
$db->table('s_payment_methods')->where('id', $boundId)->delete();
PaymentMethodResolver::flush();
$check(PaymentMethodResolver::forPayment($a) === null, 'Removed bound instance disables automatic operations');
$db->table('s_payment_methods')->insert(['name' => 'multipsp', 'class' => MultiAccountPsp::class, 'identifier' => 'a']);
PaymentMethodResolver::flush();
$check(PaymentMethodResolver::forKey('multipspa')->getId() !== $boundId && PaymentMethodResolver::forPayment($a) === null, 'Reusing the same key with another row id fails closed');
$flow->recordRefunded($order, 1, 'EUR', 'multipsp', 'removed-account-fact', $a->provider_ref);
$check(PaymentMethodResolver::reference($refundRows($order)->last())['method_id'] === $boundId, 'Confirmed money facts still inherit the historical binding after method removal');

$migration->down();
$check($db->table('permissions')->where('key', 'scommerce_payment_refund')->exists()
    && !$db->table('permissions')->where('key', 'scommerce_payment_external_refund')->exists(), 'Permission rollback preserves other payment rights');
$migration->up();
foreach (['uk', 'ru', 'en', 'de', 'fr', 'pl'] as $locale) {
    $labels = require $package . '/lang/' . $locale . '/global.php';
    $check(!empty($labels['permission_payment_external_refund']), 'External API permission label exists in ' . $locale);
}
echo "$checks mixed/external refund checks passed (plus payment-action baseline; SQLite/fake providers)\n";
