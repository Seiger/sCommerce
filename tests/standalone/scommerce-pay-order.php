<?php
// Real payOrder, models, ledger and package route; SQLite only, recording gateways.
require __DIR__ . '/fixtures/checkout-harness.php';

use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Facade;
use Seiger\sCommerce\Interfaces\InstallmentPaymentMethodInterface;
use Seiger\sCommerce\Models\sOrder;
use Seiger\sCommerce\Payment\LedgerEntry;
use Seiger\sCommerce\Payment\PaymentFlow;
use Seiger\sCommerce\Checkout\sCheckout;

/** Record the exact server-built installment request without bank HTTP. @since 1.5.0 */
class PayOrderPartsFixture extends RecordingPayment implements InstallmentPaymentMethodInterface
{
    /** Keep this fixture separate from the full-cost method. @since 1.5.0 */
    public function getName(): string { return 'parts'; }
}
/** Exercise the existing boolean offline method contract. @since 1.5.0 */
class PayOrderBooleanFixture extends RecordingPayment
{
    public static bool $outcome = true;
    /** Name the synthetic offline method. @since 1.5.0 */
    public function getName(): string { return 'offline'; }
    /** Record admission and return the configured offline outcome. @since 1.5.0 */
    public function processPayment(array $data): bool { self::$charges[] = $data; return self::$outcome; }
}
/** Simulate a gateway that keeps reconciliation metadata in an unsuccessful outcome. @since 1.5.0 */
class PayOrderUnavailableFixture extends RecordingPayment
{
    /** Give the synthetic unavailable gateway its own saved method key. @since 1.5.0 */
    public function getName(): string { return 'unavailable'; }
    /** Return internal proof to verify the public pay response strips it. @since 1.5.0 */
    public function processPayment(array $data): array|bool {
        return ['success' => false, 'code' => 503, 'message' => 'Unavailable', 'internal_proof' => 'private', 'redirectTo' => 'https://private.invalid'];
    }
}
$native = $checkout([]); $native->registerPaymentMethod(new PayOrderPartsFixture());
$native->registerPaymentMethod(new PayOrderBooleanFixture()); $native->registerPaymentMethod(new RecordingPayment('_second'));
$native->registerPaymentMethod(new PayOrderUnavailableFixture());
$next = 0;
$newOrder = static function (string $method = 'card', int $owner = 0) use (&$next): sOrder {
    $order = (new sOrder())->forceFill(['identifier' => 'opaque-pay-order-' . (++$next), 'user_id' => $owner,
        'cost' => 25.01, 'currency' => 'EUR', 'user_info' => ['phone' => '+380501234567', 'email' => 'saved@shop.test'],
        'products' => [['name' => 'Saved product', 'quantity' => 1, 'priceAsFloat' => 25.01]],
        'payment_info' => ['method' => $method, 'term' => 4], 'history' => [],
        'meta' => ['integration' => ['environment' => 'live'], 'saved' => 'trusted']]);
    $order->save(); return $order->fresh();
};
$snapshot = static fn (): string => json_encode([$db->table('s_orders')->orderBy('id')->get()->toArray(),
    $schema->hasTable('s_order_payments') ? $db->table('s_order_payments')->orderBy('id')->get()->toArray() : []]);
$forged = ['id' => 999999, 'identifier' => 'another-order', 'cost' => 0.01, 'currency' => 'USD', 'products' => ['forged'],
    'user_id' => 99, 'user' => ['id' => 99], 'user_info' => ['phone' => 'forged'], 'phone' => 'forged',
    'payment' => ['method' => 'another'], 'payment_info' => ['method' => 'another'], 'owner' => 99,
    'payment_request' => ['amount' => 0.01], 'checkout_context' => ['environment' => 'test'],
    'meta' => ['integration' => ['environment' => 'test']], 'sandbox' => 1, 'environment' => 'test',
    'redirectTo' => 'https://evil.invalid', 'unexpected' => 'client-only'];
foreach ([true, false] as $ledger) {
    if (!$ledger) { $schema->drop('s_order_payments'); }
    foreach ([0, 42] as $owner) {
        $order = $newOrder('card', $owner); $app->webUser = $owner;
        foreach (['card', null] as $selector) {
            RecordingPayment::$charges = []; $events = []; $before = $snapshot();
            $response = $native->payOrder($selector, ['order' => $order->identifier] + $forged);
            $charge = RecordingPayment::$charges[0] ?? [];
            $check(($response['success'] ?? false) && count(RecordingPayment::$charges) === 1, 'Owner/guest is admitted with explicit or saved method');
            $check((float)$charge['cost'] === 25.01 && $charge['currency'] === 'EUR' && $charge['products'] === $order->products
                && $charge['user_id'] === $order->user_id && $charge['user_info'] === $order->user_info && $charge['id'] === $order->id,
                'Financial, customer and identity fields come from the saved order');
            $check($charge['order'] === $order->identifier && $charge['identifier'] === $order->identifier
                && $charge['payment'] === $order->payment_info && $charge['payment_info'] === $order->payment_info
                && $charge['payment_method'] === 'card' && $charge['checkout_context']['environment'] === 'live'
                && $charge['meta'] === $order->meta, 'All aliases and the context use persisted values');
            $check(!isset($charge['payment_request'], $charge['environment'], $charge['sandbox'], $charge['redirectTo'], $charge['unexpected'])
                && $snapshot() === $before && $events === [], 'Client-only fields disappear and admission makes no writes/events');
        }
        foreach (['missing', 'unknown', 'primary ID', 'array', 'empty', 'body method', 'URL method', 'other account', 'logged out', 'ambiguous'] as $case) {
            $data = ['order' => $order->identifier] + $forged; $selector = 'card'; $app->webUser = $owner;
            if ($case === 'missing') { unset($data['order']); }
            if ($case === 'unknown') { $data['order'] = 'not-found'; }
            if ($case === 'primary ID') { $data['order'] = (int)$order->id; }
            if ($case === 'array') { $data['order'] = [$order->identifier]; }
            if ($case === 'empty') { $data['order'] = ''; }
            if ($case === 'body method') { $data['payment_method'] = ['card']; }
            if ($case === 'URL method') { $selector = 'parts'; }
            if ($case === 'other account' || $case === 'logged out') {
                if ($owner === 0) { continue; }
                $app->webUser = $case === 'other account' ? 99 : 0;
            }
            $clone = null;
            if ($case === 'ambiguous') { $clone = $newOrder(); $db->table('s_orders')->where('id', $clone->id)->update(['identifier' => $order->identifier]); }
            $before = $snapshot(); $events = []; RecordingPayment::$charges = [];
            $response = $native->payOrder($selector, $data);
            $check(!$response['success'] && in_array($response['code'], [404, 409], true) && RecordingPayment::$charges === []
                && $snapshot() === $before && $events === [], "$case is rejected before gateway/write/event");
            if ($clone) { $db->table('s_orders')->where('id', $clone->id)->delete(); }
        }
        $app->webUser = $owner;
        foreach ([sOrder::PAYMENT_STATUS_PAID, sOrder::PAYMENT_STATUS_PARTIALLY_PAID, sOrder::PAYMENT_STATUS_AUTHORIZED,
            sOrder::PAYMENT_STATUS_REFUND_REQUESTED, sOrder::PAYMENT_STATUS_REFUNDED, sOrder::PAYMENT_STATUS_PARTIALLY_REFUNDED,
            sOrder::PAYMENT_STATUS_DISPUTED, sOrder::PAYMENT_STATUS_PENDING_VERIFICATION] as $status) {
            $db->table('s_orders')->where('id', $order->id)->update(['payment_status' => $status]);
            $before = $snapshot(); $events = []; RecordingPayment::$charges = [];
            $check($native->payOrder('card', ['order' => $order->identifier])['code'] === 409 && RecordingPayment::$charges === []
                && $snapshot() === $before && $events === [], 'Received/held/returned/disputed money is not charged by a full-cost method');
        }
    }
    $app->webUser = 0; $order = $newOrder('card_second');
    RecordingPayment::$charges = [];
    $check($native->payOrder('card', ['order' => $order->identifier])['code'] === 409 && RecordingPayment::$charges === [], 'Default method cannot replace a configured instance');
    $check($native->payOrder('card_second', ['order' => $order->identifier])['success'] === true
        && RecordingPayment::$charges[0]['payment_method'] === 'card_second', 'Exact configured instance is admitted');
    $order = $newOrder('offline');
    foreach ([true, false] as $accepted) {
        PayOrderBooleanFixture::$outcome = $accepted;
        $check($native->payOrder('offline', ['order' => $order->identifier])['success'] === $accepted, 'Boolean offline result is an array, without TypeError');
    }
    $order = $newOrder('parts');
    if ($ledger) {
        (new PaymentFlow())->record($order, new LedgerEntry('final', 'captured', 10, 'EUR', 'fixture', 'part-' . $order->id));
        RecordingPayment::$charges = [];
        $check($native->payOrder('parts', ['order' => $order->identifier] + $forged)['success']
            && RecordingPayment::$charges[0]['payment_request']['amount'] === 15.01, 'Installment method receives exactly the ledger balance');
        $db->table('s_orders')->where('id', $order->id)->update(['payment_status' => 0]);
        $info = $order->fresh()->payment_info; $info['method'] = 'card';
        $db->table('s_orders')->where('id', $order->id)->update(['payment_info' => json_encode($info)]);
        RecordingPayment::$charges = [];
        $check($native->payOrder('card', ['order' => $order->identifier])['code'] === 409 && RecordingPayment::$charges === [], 'Ledger allocation protects against a stale pending order projection');
    } else {
        $db->table('s_orders')->where('id', $order->id)->update(['payment_status' => sOrder::PAYMENT_STATUS_PARTIALLY_PAID]);
        RecordingPayment::$charges = [];
        $check($native->payOrder('parts', ['order' => $order->identifier])['code'] === 409 && RecordingPayment::$charges === [], 'Legacy partial payment without a known amount needs reconciliation');
    }
}

/** Serve only JSON responses for the actual route closure. @since 1.5.0 */
function response() {
    return new class {
        /** Use the real HTTP JSON response while avoiding the CMS response factory. @since 1.5.0 */
        public function json($data, $status = 200) { return new \Illuminate\Http\JsonResponse($data, $status); }
    };
}
/** Resolve only synthetic settings during actual route registration. @since 1.5.0 */
function config($key, $default = null) {
    return $key === 'seiger.settings.sCommerce.basic.friendlyUrlSuffix' ? '.html' : evo()->make('config')->get($key, $default);
}
/** Follow the route's existing HTML response contract without a live browser. @since 1.5.0 */
function back() { return new \Illuminate\Http\RedirectResponse('/thank-you'); }
$router = new Router(new \Illuminate\Events\Dispatcher($app), $app);
$app->instance('router', $router);
$app->bind(\Illuminate\Routing\Contracts\CallableDispatcher::class, \Illuminate\Routing\CallableDispatcher::class);
$router->middlewareGroup('web', []);
\Seiger\sCommerce\Facades\sCheckout::swap($native);
require dirname(__DIR__, 2) . '/src/Http/routes.php';
$order = $newOrder('card', 42); $_SESSION['_token'] = 'b14-session-token';
foreach (['/scommerce/pay-order/card', '/scommerce/pay-order/card.html', '/scommerce/pay-order'] as $uri) {
    foreach (['owner', 'foreign', 'logged out', 'paid', 'missing order', 'invalid csrf'] as $case) {
        $app->webUser = $case === 'foreign' ? 99 : ($case === 'logged out' ? 0 : 42);
        $db->table('s_orders')->where('id', $order->id)->update(['payment_status' => $case === 'paid' ? 3 : 0]);
        $data = ['order' => $order->identifier, '_token' => $case === 'invalid csrf' ? 'bad' : 'b14-session-token'] + $forged;
        if ($case === 'missing order') { unset($data['order']); }
        $request = Request::create($uri, 'POST', $data, [], [], ['HTTP_ACCEPT' => 'application/json']);
        $app->instance('request', $request); $events = []; RecordingPayment::$charges = []; $before = $snapshot();
        $result = $router->dispatch($request); $body = json_decode($result->getContent(), true);
        $expected = match ($case) { 'owner' => 200, 'paid' => 409, 'invalid csrf' => 403, default => 404 };
        $check($result->getStatusCode() === $expected && $body['success'] === ($case === 'owner'), "$uri $case: actual route preserves the admission HTTP code");
        $check(count(RecordingPayment::$charges) === ($case === 'owner' ? 1 : 0) && $snapshot() === $before && $events === [],
            "$uri $case: route/CSRF cannot bypass method authorization or mutate money");
    }
}
$app->webUser = 0; RecordingPayment::$charges = [];
$_SESSION['payOrderResponse'] = ['success' => true, 'redirectTo' => 'https://old-payment.invalid'];
$request = Request::create('/scommerce/pay-order/card', 'POST', ['order' => $order->identifier, '_token' => 'b14-session-token']);
$app->instance('request', $request); $result = $router->dispatch($request);
$check($result->getStatusCode() === 302 && $_SESSION['payOrderResponse']['success'] === false
    && !isset($_SESSION['payOrderResponse']['redirectTo']) && RecordingPayment::$charges === [], 'HTML refusal replaces an earlier payment link with the rejection');
$order = $newOrder('unavailable');
$request = Request::create('/scommerce/pay-order/unavailable', 'POST', ['order' => $order->identifier, '_token' => 'b14-session-token'], [], [], ['HTTP_ACCEPT' => 'application/json']);
$app->instance('request', $request); $result = $router->dispatch($request); $body = json_decode($result->getContent(), true);
$check($result->getStatusCode() === 503 && $body === ['success' => false, 'code' => 503, 'message' => 'Unavailable'],
    'Gateway unavailability retains HTTP 503 while excluding private reconciliation metadata and links');
echo "Passed {$checks} pay-order admission/route checks (real checkout/models/router/CSRF/ledger; SQLite, no provider HTTP).\n";
