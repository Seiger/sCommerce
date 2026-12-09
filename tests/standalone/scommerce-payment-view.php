<?php
// Actual shared renderer, BankInvoice and Blade, isolated request/session/SQLite.
require __DIR__ . '/fixtures/payment-view-harness.php';

use Illuminate\Http\Request;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Seiger\sCommerce\Models\sOrder;
use Seiger\sCommerce\Payment\BankInvoicePayment;
use Seiger\sCommerce\Payment\PaymentFlow;
use Seiger\sCommerce\Payment\PaymentView;
use Seiger\sCommerce\sCommerce;

$http = new Factory(); $http->preventStrayRequests(); Http::swap($http); Http::fake();
$db->table('s_payment_methods')->insert(['name' => 'bank_invoice', 'class' => BankInvoicePayment::class,
    'settings' => json_encode(['account_holder' => 'B15-private-recipient', 'account_number' => 'B15-PRIVATE-IBAN'])]);
$bank = new BankInvoicePayment(); $next = 0;
$newOrder = static function (int $owner = 0, string $method = 'bank_invoice') use (&$next): sOrder {
    $order = (new sOrder())->forceFill(['identifier' => 'secret-b15-order-' . (++$next), 'user_id' => $owner,
        'cost' => '350.25', 'currency' => 'EUR', 'payment_info' => ['method' => $method], 'history' => []]);
    $order->save(); return $order->fresh();
};
$snapshot = static fn () => json_encode([$db->table('s_orders')->orderBy('id')->get()->toArray(),
    $schema->hasTable('s_order_payments') ? $db->table('s_order_payments')->orderBy('id')->get()->toArray() : []]);
$connection = $db->getConnection(); $connection->enableQueryLog();
foreach ([true, false] as $ledger) {
    if (!$ledger) { $schema->drop('s_order_payments'); }
    foreach ([0, 42] as $owner) {
        $order = $newOrder($owner);
        foreach (['id', 'key', 'array', 'order alias', 'no key', 'conflicting aliases'] as $shape) {
            $data = match ($shape) {
                'id' => (int)$order->id, 'key' => $order->identifier, 'order alias' => ['order' => $order->identifier],
                'no key' => ['id' => $order->id], 'conflicting aliases' => ['identifier' => $order->identifier, 'order' => 'different'],
                default => ['identifier' => $order->identifier, 'id' => 999999, 'cost' => 0.01, 'currency' => 'USD',
                    'payment_request' => ['amount' => 0.01], 'payment_info' => ['method' => 'forged'], 'user_id' => 0],
            };
            foreach (['owner', 'foreign', 'manager only', 'valid guest', 'missing capability', 'wrong capability', 'array capability'] as $case) {
                $app->webUser = $case === 'owner' ? 42 : ($case === 'foreign' ? 99 : 0);
                $app->mgrUser = $case === 'manager only' ? 42 : 0;
                $params = $case === 'valid guest' ? ['order' => $order->identifier] : [];
                if ($case === 'wrong capability') { $params['order'] = 'invalid'; }
                if ($case === 'array capability') { $params['order'] = [$order->identifier]; }
                $app->instance('request', Request::create('/thank-you/', 'GET', $params));
                $allowed = !in_array($shape, ['no key', 'conflicting aliases'], true)
                    && ($owner === 0 ? $case === 'valid guest' : $case === 'owner');
                foreach (['shared', 'direct'] as $entry) {
                    $events = []; $before = $snapshot(); $session = serialize($_SESSION); $connection->flushQueryLog();
                    $html = $entry === 'shared' ? sCommerce::payButton($data) : $bank->payButton($data);
                    $queries = $connection->getQueryLog();
                    $check($allowed ? str_contains($html, 'B15-PRIVATE-IBAN') && str_contains($html, '350.25 EUR') && !str_contains($html, '0.01 EUR') : $html === '',
                        "$entry $owner $shape $case: saved details only for owner/capability");
                    $check($snapshot() === $before && serialize($_SESSION) === $session && $events === [] && Http::recorded()->count() === 0
                        && !array_filter($queries, static fn ($q) => preg_match('/\A\s*(insert|update|delete|replace)\b/i', $q['query'])),
                        'Rendering makes no SQL/session/provider/event mutations');
                }
            }
        }
        $app->webUser = $owner; $app->mgrUser = 0;
        $app->instance('request', Request::create('/thank-you/', 'GET', ['order' => $order->identifier]));
        foreach ([sOrder::PAYMENT_STATUS_PAID, sOrder::PAYMENT_STATUS_REFUND_REQUESTED, sOrder::PAYMENT_STATUS_REFUNDED,
            sOrder::PAYMENT_STATUS_PARTIALLY_REFUNDED, sOrder::PAYMENT_STATUS_DISPUTED, sOrder::PAYMENT_STATUS_PENDING_VERIFICATION] as $status) {
            $db->table('s_orders')->where('id', $order->id)->update(['payment_status' => $status]);
            $check(sCommerce::payButton($order->identifier) === '' && $bank->payButton($order->toArray()) === '', 'Protected financial state exposes no instructions');
        }
    }
    $app->webUser = 0; $order = $newOrder();
    $app->instance('request', Request::create('/thank-you/', 'GET', ['order' => $order->identifier]));
    if ($ledger) {
        (new PaymentFlow())->recordCaptured($order, 'final', 100, 'EUR', 'fixture', 'partial-b15');
        $html = sCommerce::payButton(['identifier' => $order->identifier, 'payment_request' => ['amount' => 0.01]]);
        $check(str_contains($html, '250.25 EUR') && !str_contains($html, '0.01 EUR'), 'Real invoice template displays exact ledger balance');
    } else {
        $db->table('s_orders')->where('id', $order->id)->update(['payment_status' => sOrder::PAYMENT_STATUS_PARTIALLY_PAID]);
        $check(sCommerce::payButton($order->identifier) === '', 'Unknown legacy partial amount is not guessed');
    }
}

// A real checkout grants only its own guest order; a numeric ID does not mint a grant.
$shop->products = [1 => new FakeProduct(1, 'BOOK', 25.0)]; $shop->config['basic.deliveries_on'] = 0;
$app->webUser = 0; $app->instance('request', Request::create('/checkout', 'POST'));
$native = $checkout([['id' => 1, 'product_id' => 1, 'option_id' => 0, 'quantity' => 1, 'priceAsFloat' => 25.0]], ['payment' => ['method' => 'bank_invoice']]);
$native->registerPaymentMethod($bank); $placed = $native->processOrder(); $own = $placed['order'];
$check($placed['success'] && isset($_SESSION['sCommercePaymentViews'][$own->id]), 'Explicit successful checkout issues its session receipt');
$app->instance('request', Request::create('/thank-you/', 'POST', ['orderNumber' => $own->id]));
$before = $snapshot(); $session = serialize($_SESSION);
$check(str_contains(sCommerce::payButton($own->toArray()), 'B15-PRIVATE-IBAN') && str_contains($bank->payButton((int)$own->id), '25.00 EUR')
    && $snapshot() === $before && serialize($_SESSION) === $session, 'Own receipt preserves readonly numeric thank-you compatibility');
$foreign = $newOrder();
$app->instance('request', Request::create('/thank-you/', 'POST', ['orderNumber' => $foreign->id]));
$check(sCommerce::payButton($foreign->toArray()) === '' && $bank->payButton((int)$foreign->id) === '', 'Another order loaded by numeric ID cannot launder its opaque key');
$app->instance('request', Request::create('/thank-you/', 'GET', ['order' => 'wrong']));
$check(sCommerce::payButton($own->toArray()) === '', 'Wrong explicit capability cannot fall back to a session receipt');
$check(count($_SESSION['sCommercePaymentViews']) <= 20, 'Session receipt storage is bounded');

$db->table('s_payment_methods')->insert(['name' => 'bank_invoice', 'identifier' => '_second', 'class' => BankInvoicePayment::class,
    'settings' => json_encode(['account_number' => 'B15-SECOND-IBAN'])]);
$order = $newOrder(0, 'bank_invoice_second');
$app->instance('request', Request::create('/thank-you', 'GET', ['order' => $order->identifier]));
$check(str_contains(sCommerce::payButton(['identifier' => $order->identifier, 'payment_info' => ['method' => 'bank_invoice']]), 'B15-SECOND-IBAN')
    && $bank->payButton($order->identifier) === '', 'Configured instance is taken from storage and cannot fall back to the default method');
$db->table('s_payment_methods')->where('identifier', '_second')->update(['active' => false]);
$check(sCommerce::payButton($order->identifier) === '' && (new BankInvoicePayment('_second'))->payButton($order->identifier) === '', 'Disabled method exposes no instructions');
$db->table('s_payment_methods')->where('identifier', '_second')->update(['active' => true]);
$db->table('s_payment_methods')->insert(['name' => 'bank_invoice', 'identifier' => '_second', 'class' => BankInvoicePayment::class]);
$check(sCommerce::payButton($order->identifier) === '', 'Ambiguous active configured method fails closed');
$db->table('s_orders')->where('id', $order->id)->update(['deleted_at' => now()->toDateTimeString()]);
$check(sCommerce::payButton($order->identifier) === '' && (new BankInvoicePayment('_second'))->payButton($order->identifier) === '', 'Soft-deleted order has no payment view');
$first = null;
for ($i = 0; $i < 21; $i++) {
    $issued = $newOrder(); PaymentView::remember($issued); $first ??= $issued;
}
$app->instance('request', Request::create('/thank-you', 'GET'));
$check(count($_SESSION['sCommercePaymentViews']) === 20 && PaymentView::order($first->identifier) === null
    && PaymentView::order($issued->identifier)?->id === $issued->id, 'Receipt rotation evicts old entries without granting unknown orders');
$app->instance('request', Request::create('/thank-you', 'GET', ['order' => $first->identifier]));
$check(PaymentView::order($first->identifier)?->id === $first->id, 'An evicted receipt remains accessible with its actual opaque request key');
$shop->currency = 'USD';
$check(str_contains($bank->payButton($first->identifier), '350.25 EUR'), 'Invoice currency comes from the saved order, not the visitor display currency');
$shop->config['basic.payments_on'] = 0;
$check(sCommerce::payButton($first->identifier) === '' && $bank->payButton($first->identifier) === '', 'Disabled payments hide shared and direct instructions');
$shop->config['basic.payments_on'] = 1; $shop->currency = 'EUR';
$app->instance('request', Request::create('/quick-order', 'POST'));
$quick = \Seiger\sCommerce\Checkout\sCheckout::quickOrder(['productId' => 1, 'quantity' => 1, 'email' => 'guest@shop.test']);
$check($quick['success'] && isset($_SESSION['sCommercePaymentViews'][$quick['order']->id]), 'Real quick checkout issues a guest receipt after saving');
$app->instance('request', Request::create('/thank-you', 'POST', ['orderNumber' => $quick['order']->id]));
$check(PaymentView::order((int)$quick['order']->id)?->id === $quick['order']->id, 'Quick checkout receipt authorizes only its own saved order');
$account = $newOrder(42); $before = serialize($_SESSION); PaymentView::remember($account);
$check(serialize($_SESSION) === $before && PaymentView::order((int)$account->id) === null, 'Account orders receive no guest grant and cannot use one to bypass login');
$duplicate = $newOrder(); $other = $newOrder();
$db->table('s_orders')->where('id', $other->id)->update(['identifier' => $duplicate->identifier]);
$app->instance('request', Request::create('/thank-you', 'GET', ['order' => $duplicate->identifier]));
foreach ([(int)$duplicate->id, $duplicate->identifier, ['identifier' => $duplicate->identifier]] as $lookup) {
    $check(sCommerce::payButton($lookup) === '' && $bank->payButton($lookup) === '', 'Ambiguous order key cannot authorize any lookup shape');
}
$app->webUser = 0; $faultOrder = $newOrder();
$app->instance('request', Request::create('/thank-you', 'GET', ['order' => $faultOrder->identifier]));
$template = $viewRoot . '/views/payment/bank_invoice.blade.php';
file_put_contents($template, '{{ b15_undefined_template_function() }}'); $compiler->compile($template);
$before = $snapshot(); $session = serialize($_SESSION); $app['log']->records = [];
$check($bank->payButton($faultOrder->identifier) === '' && sCommerce::payButton($faultOrder->identifier) === ''
    && $snapshot() === $before && serialize($_SESSION) === $session && !str_contains(json_encode($app['log']->records), 'B15-PRIVATE-IBAN'),
    'Broken Blade override fails closed without financial writes or sensitive exception text');
echo "Passed {$checks} payment view checks (actual shared/direct renderer and Blade; SQLite, no HTTP).\n";
