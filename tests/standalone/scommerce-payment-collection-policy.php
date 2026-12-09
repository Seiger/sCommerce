<?php

// Reuse the real controller/SQLite/Blade payment-action harness and its baseline assertions.
// All money facts are local; fake providers never make HTTP requests.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
ob_start();
require __DIR__ . '/scommerce-payment-actions.php';
ob_end_clean();

use Seiger\sCommerce\Checkout\sCheckout;
use Seiger\sCommerce\Models\sOrder;
use Seiger\sCommerce\Models\sOrderPayment;
use Seiger\sCommerce\Models\sPaymentOperation;
use Seiger\sCommerce\Payment\LedgerEntry;
use Seiger\sCommerce\Payment\PaymentActionException;
use Seiger\sCommerce\Payment\PaymentOperationResult;
use Seiger\sCommerce\Payment\PaymentOperationRequest;
use Seiger\sCommerce\Payment\PaymentMethodResolver;
use Seiger\sCommerce\Payment\PaymentSchedule;
use Seiger\sCommerce\Payment\PaymentView;
use Seiger\sCommerce\Services\OrderPaymentAction;

/**
 * Local delegated capture double; only admitted captures can reach its operation store.
 *
 * @since 1.5.0
 */
class CollectionDelegatedCapture extends FakeDelegated
{
    /**
     * Separate configured method key for the delegated capture double.
     * @since 1.5.0
     */
    public function getName(): string { return 'collectiondelegate'; }

    /**
     * Advertise capture for the collection-policy boundary, leaving refunds to the baseline.
     * @since 1.5.0
     */
    public function supportsPaymentOperation(string $action): bool { return $action === 'capture'; }

    /**
     * Count and record the local confirmed capture; no external provider is involved.
     * @since 1.5.0
     */
    public function runPaymentOperation(PaymentOperationRequest $request): PaymentOperationResult
    {
        self::$providerCalls++;
        (new Seiger\sCommerce\Payment\PaymentFlow())->record($request->order, new LedgerEntry('final', 'captured',
            $request->amount ?? (float)$request->payment->amount, $request->currency, $this->getName(), $request->payment->provider_ref));
        return new PaymentOperationResult('succeeded', $request->payment->provider_ref);
    }
}

$checks = 0;
$service = new OrderPaymentAction();
$snapshot = static fn (sOrder $order): string => sOrderPayment::query()->where('order_id', $order->id)->orderBy('id')->get()->toJson();
$close = static function (sOrder $order, int $status) use ($db): void {
    // Direct update simulates a concurrent manager changing the persisted state, leaving the caller stale.
    $db->table('s_orders')->where('id', $order->id)->update(['status' => $status]);
};
$reject = static function (Closure $action, string $label) use ($check): void {
    try { $action(); throw new RuntimeException($label); }
    catch (PaymentActionException $exception) { $check(true, $label); }
};
$app->instance('sCommerce', new class {
    public function config($key, $default = null) { return $default; }
    public function moduleUrl() { return 'index.php?a=112&id=test'; }
});
$checkout = (new ReflectionClass(sCheckout::class))->newInstanceWithoutConstructor();

foreach ([sOrder::ORDER_STATUS_CANCELED, sOrder::ORDER_STATUS_RETURNED, sOrder::ORDER_STATUS_DELETED] as $closedStatus) {
    $order = $newOrder('offline');
    $nonce = OrderPaymentAction::issueNonce((int)$order->id, 0, 'receive');
    $close($order, $closedStatus);
    $before = $snapshot($order);
    $reject(fn () => $service->recordOffline('receive', $order, $nonce, 1, '', 42), 'A stale caller cannot record new money on a closed order');
    $panel = $service->panel($order->fresh());
    $check($panel['totals']['due'] === '0.00' && $panel['totals']['receivable'] === '0.00'
        && !isset($panel['orderActions']['receive']) && $snapshot($order) === $before, 'Closed unpaid order shows zero and no receipt action');
    $check(PaymentView::data($order->fresh(), new FakeOffline()) === null, 'Closed unpaid order exposes no payment button data');
    $check(($checkout->payOrder('offline', ['order' => $order->identifier])['code'] ?? 0) === 409, 'Direct pay endpoint rejects a closed order before invoking a provider');

    [$auth, $payment] = $paid('fakepsp', 100, 'authorized');
    $input = $form($auth, $payment, 'capture');
    $close($auth, $closedStatus);
    $calls = count(FakeMethod::$calls);
    $reject(fn () => $service->run('capture', $auth, $payment, bin2hex(random_bytes(16)), null, '', 42),
        'Direct service rejects capture after reloading a stale open order');
    [$status] = $post($input);
    $panel = $service->panel($auth->fresh());
    $check($status === 422 && count(FakeMethod::$calls) === $calls && !isset($panel['rows'][0]['actions']['capture'])
        && isset($panel['rows'][0]['actions']['cancel']) && sPaymentOperation::query()->where('order_id', $auth->id)->count() === 0,
        'An issued capture form is refused after closure, while authorization cancellation remains available');
    [$status] = $post($form($auth, $payment, 'cancel'));
    $check($status === 200, 'Authorization can be canceled on a closed order');

    [$order, $payment] = $paid('offline');
    $close($order, $closedStatus);
    [$status] = $post($offlineForm($order, 'return', '30'));
    $summary = $flow->summary($order->fresh());
    $panel = $service->panel($order->fresh());
    $check($status === 200 && $summary->outstandingMinor() === 3000 && $summary->collectibleMinor() === 0
        && $summary->netMinor() === 7000 && !isset($panel['orderActions']['receive']) && isset($panel['orderActions']['return']),
        'Partial return preserves the net balance and does not create a collectible debt on a closed order');
    [$status] = $post($offlineForm($order, 'return', '70'));
    $summary = $flow->summary($order->fresh());
    $before = $snapshot($order);
    $check($status === 200 && $summary->outstandingMinor() === 10000 && $summary->collectibleMinor() === 0
        && $summary->refundedMinor === 10000 && (int)$order->fresh()->payment_status === sOrder::PAYMENT_STATUS_REFUNDED,
        'Full refund remains REFUNDED with zero collectible and intact arithmetic outstanding');
    $close($order, sOrder::ORDER_STATUS_PROCESSING);
    $summary = $flow->summary($order->fresh());
    $panel = $service->panel($order->fresh());
    $check($summary->collectibleMinor() === 10000 && $summary->receivableMinor() === 10000
        && $panel['totals']['due'] === '100.00' && isset($panel['orderActions']['receive']) && $snapshot($order) === $before,
        'Reopening restores collection against the net balance without rewriting any ledger row');

    [$card, $payment] = $paid();
    $close($card, $closedStatus);
    [$status] = $post($form($card, $payment, 'refund', ['amount' => '100']));
    $check($status === 200 && (int)$card->fresh()->payment_status === sOrder::PAYMENT_STATUS_REFUNDED,
        'Provider refund remains available on a closed order');
}

// All other fulfillment states retain collection rights, including completed, failed and on hold.
foreach ([1, 2, 3, 4, 5, 6, 7, 8, 10, 11, 13] as $status) {
    $order = $newOrder('offline');
    $close($order, $status);
    $panel = $service->panel($order->fresh());
    $check($panel['totals']['due'] === '100.00' && $panel['totals']['receivable'] === '100.00'
        && isset($panel['orderActions']['receive']), 'An active unpaid status offers its actual collectible balance');
}

// Receipt prefill and server cap deduct reservations across every payment provider.
$order = $newOrder('offline');
$flow->record($order, new LedgerEntry('final', 'captured', 20, 'EUR', 'card', 'mixed-paid'));
$flow->record($order, new LedgerEntry('final', 'authorized', 30, 'EUR', 'card', 'mixed-auth'));
$flow->record($order, new LedgerEntry('final', 'pending', 10, 'EUR', 'giftcard', 'mixed-pending'));
$foreign = $flow->record($order, new LedgerEntry('final', 'captured', 99, 'EUR', 'foreign', 'mixed-foreign'))->payment;
$db->table('s_order_payments')->where('id', $foreign->id)->update(['currency' => 'USD']); // Existing legacy row in another currency.
$panel = $service->panel($order->fresh());
$check($panel['totals']['due'] === '80.00' && $panel['totals']['receivable'] === '40.00', 'Mixed reservations reduce a new receipt without altering the net balance due');
[$status] = $post($offlineForm($order, 'receive', '40.01'));
$check($status === 422, 'Server refuses more than the mixed-provider receivable balance');
$files->makeDirectory($cache);
try {
    $html = $render($order->fresh());
    $check((bool)preg_match('/data-payment-form="receive"[\s\S]*?data-payment-amount value="40\.00"/', $html), 'Blade receipt default matches the server cap');
    $close($order, sOrder::ORDER_STATUS_CANCELED);
    $html = $render($order->fresh());
    $check(str_contains($html, 'data-payment-due>0.00<') && !str_contains($html, 'data-payment-form="receive"'), 'Closed Blade panel shows zero collectible and no receipt form');
    [$refunded] = $paid('offline');
    $close($refunded, sOrder::ORDER_STATUS_CANCELED);
    $post($offlineForm($refunded, 'return', '100'));
    $html = $render($refunded->fresh());
    $check(str_contains($html, 'data-payment-due>0.00<') && str_contains($html, __('sCommerce::global.payment_status_refunded'))
        && !str_contains($html, 'data-payment-form="receive"'), 'Fully returned canceled order renders Refunded and zero collectible');
} finally { $files->deleteDirectory($cache); }
$close($order, sOrder::ORDER_STATUS_PROCESSING);
[$status] = $post($offlineForm($order, 'receive', '40'));
$check($status === 200 && $flow->summary($order->fresh())->receivableMinor() === 0, 'The exact suggested receipt is accepted once');

[$order] = $paid('offline');
[$status] = $post($offlineForm($order, 'return', '25'));
$check($status === 200 && $service->panel($order->fresh())['totals']['receivable'] === '25.00', 'Active partial refund makes the returned amount collectible again');
$order->cost = 70;
$order->save();
$panel = $service->panel($order->fresh());
$check($panel['totals']['overpaid'] === '5.00' && $panel['totals']['due'] === '0.00'
    && !isset($panel['orderActions']['receive']), 'An overpayment has no collectible debt');

// Soft deletion and stale price are checked under the same row lock as a new operation.
$order = $newOrder('offline');
$db->table('s_orders')->where('id', $order->id)->update(['deleted_at' => '2026-12-09 12:00:00']);
$reject(fn () => $service->recordOffline('receive', $order, bin2hex(random_bytes(16)), 1, '', 42), 'Stale caller cannot collect a soft-deleted order');
[$order, $payment] = $paid('partialpsp', 100, 'authorized');
$db->table('s_orders')->where('id', $order->id)->update(['cost' => 35]);
$calls = count(FakeMethod::$calls);
$reject(fn () => $service->run('capture', $order, $payment, bin2hex(random_bytes(16)), 36, '', 42), 'Stale capture cannot exceed the current collectible cost');
$check(count(FakeMethod::$calls) === $calls && $service->panel($order->fresh())['rows'][0]['capturable'] === '35.00', 'Rejected capture makes no provider call and the panel suggests the same cap');
[$status] = $post($form($order, $payment, 'capture', ['amount' => '35']));
$check($status === 200, 'Partial capture at the current cap succeeds');
[$order, $payment] = $paid('fakepsp', 100, 'authorized');
$order->cost = 35;
$order->save();
$panel = $service->panel($order->fresh());
[$status] = $post($form($order, $payment, 'capture'));
$check($status === 422 && !isset($panel['rows'][0]['actions']['capture']) && isset($panel['rows'][0]['actions']['cancel']),
    'Full-only capture above the remaining balance is hidden and rejected');

// Closure gates new instructions, never authoritative late provider facts.
$order = $newOrder('offline');
$order->payment_info = ['method' => 'offline', 'schedule' => [['id' => '1', 'kind' => 'final', 'amount' => 100, 'due' => 'manual']]];
$order->save();
$openSummary = $flow->summary($order);
$close($order, sOrder::ORDER_STATUS_CANCELED);
$closed = $order->fresh();
$check($flow->summary($closed)->nextInstallment === null && PaymentSchedule::nextPayment($closed, $openSummary) === null,
    'Closed order offers no scheduled payment even with a stale open summary');
$flow->record($closed, new LedgerEntry('final', 'captured', 40, 'EUR', 'card', 'late-confirmed'));
$summary = $flow->summary($closed->fresh());
$check($summary->capturedMinor === 4000 && $summary->netMinor() === 4000 && $summary->outstandingMinor() === 6000
    && $summary->collectibleMinor() === 0, 'A late callback remains an accounting fact without reopening collection');

// Retrying an uncertain capture may look up an old fact, but cannot resend after closure.
[$order, $payment] = $paid('lookuppsp', 100, 'authorized');
$input = $form($order, $payment, 'capture');
FakeLookupPsp::$found = null;
FakeMethod::$answers[] = static fn () => throw new RuntimeException('Unknown capture result');
$post($input);
$calls = count(FakeMethod::$calls);
$close($order, sOrder::ORDER_STATUS_CANCELED);
[$status, $body] = $post($input);
$check($status === 202 && $body['state'] === 'unknown' && count(FakeMethod::$calls) === $calls,
    'Null lookup on a closed order never resends an uncertain capture');
FakeLookupPsp::$found = new PaymentOperationResult('succeeded', $payment->provider_ref);
[$status] = $post($input);
$check($status === 200 && count(FakeMethod::$calls) === $calls && $payment->fresh()->status === 'captured',
    'A confirmed previous capture may still reconcile after closure without another capture call');

$order = $newOrder('offline');
$input = $offlineForm($order, 'receive', '10');
$post($input);
$close($order, sOrder::ORDER_STATUS_CANCELED);
$before = $snapshot($order);
[$status] = $post($input);
$check($status === 200 && $snapshot($order) === $before, 'Replaying a completed receipt after closure returns its fact without a second receipt');

$db->table('s_payment_methods')->insert(['name' => 'collectiondelegate', 'class' => CollectionDelegatedCapture::class, 'identifier' => '']);
PaymentMethodResolver::flush();
[$order, $payment] = $paid('collectiondelegate', 100, 'authorized');
$calls = FakeDelegated::$providerCalls;
$close($order, sOrder::ORDER_STATUS_CANCELED);
$reject(fn () => $service->run('capture', $order, $payment, bin2hex(random_bytes(16)), 10, '', 42), 'Delegated capture cannot bypass a closed status');
$close($order, sOrder::ORDER_STATUS_PROCESSING);
$db->table('s_orders')->where('id', $order->id)->update(['cost' => 40]);
$reject(fn () => $service->run('capture', $order, $payment, bin2hex(random_bytes(16)), 41, '', 42), 'Delegated capture cannot bypass the current collectible cap');
$check(FakeDelegated::$providerCalls === $calls, 'Rejected delegated captures never reach the delegated store');
$result = $service->run('capture', $order, $payment, bin2hex(random_bytes(16)), 40, '', 42);
$check($result['state'] === 'succeeded' && FakeDelegated::$providerCalls === $calls + 1 && $payment->fresh()->status === 'captured',
    'Delegated capture may consume its own authorization at the allowed balance');

echo "$checks payment collection policy checks passed (plus payment-action baseline)\n";
