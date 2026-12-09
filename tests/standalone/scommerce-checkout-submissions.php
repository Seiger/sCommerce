<?php
// Actual checkout/quick order and receipt persistence; isolated SQLite, fake gateway/mail only.
require __DIR__ . '/fixtures/checkout-harness.php';

use Illuminate\Http\Request;
use Seiger\sCommerce\Checkout\CheckoutSubmission;
use Seiger\sCommerce\Checkout\sCheckout;
use Seiger\sCommerce\Models\sOrder;
use Seiger\sCommerce\Services\StorefrontGuard;

/** Record gateway attempts, including errors and post-save timeout probes. @since 1.5.0 */
class SubmissionPayment extends RecordingPayment
{
    public static string $mode = 'success';
    /** Count each actual invocation; never call an external provider. @since 1.5.0 */
    public function processPayment(array $data): array|bool {
        self::$charges[] = $data;
        if (self::$mode === 'throw') { throw new RuntimeException('Fake provider timeout'); }
        return ['success' => self::$mode !== 'false', 'message' => 'Fake payment result', 'redirectTo' => '/fake-payment/' . $data['id']];
    }
}
/** Synthetic shipping method without database constructor/settings lookup. @since 1.5.0 */
final class SubmissionDelivery implements Seiger\sCommerce\Interfaces\DeliveryMethodInterface
{
    /** Fixture method key. @since 1.5.0 */ public function getName(): string { return 'fixture'; }
    /** Fixture method type. @since 1.5.0 */ public function getType(): string { return 'fixture'; }
    /** No real shipping UI. @since 1.5.0 */ public function getTitle(?string $lang = null): string { return 'Fixture'; }
    /** No real shipping UI. @since 1.5.0 */ public function getDescription(?string $lang = null): string { return ''; }
    /** No extra address rules for a fixed-cost fixture. @since 1.5.0 */ public function getValidationRules(): array { return []; }
    /** Fixed server quote, never posted cost. @since 1.5.0 */ public function calculateCost(array $data): float { return 7.0; }
    /** No persisted settings. @since 1.5.0 */ public function defineSettings(): array { return []; }
    /** No editable fields. @since 1.5.0 */ public function defineFields(): array { return []; }
    /** No settings are saved by this fixture. @since 1.5.0 */ public function prepareSettings(array $data): string { return '{}'; }
    /** Quote in the checkout currency. @since 1.5.0 */ public function getSettings(): array { return []; }
    /** No persisted credentials. @since 1.5.0 */ public function defineCredentials(): array { return []; }
    /** No shipping widget is rendered. @since 1.5.0 */ public function renderWidget(array $data): string { return ''; }
}
$migration = require $package . '/database/migrations/2026_12_09_000000_create_checkout_submissions_table.php';
$migration->up(); $migration->up();
$check($schema->hasTable('s_checkout_submissions'), 'Receipt migration is idempotent');
$shop->products[1] = new FakeProduct(1, 'BOOK', 25.0);
$shop->config['basic.main_currency'] = 'EUR';
$shop->config['notifications.email_template_admin_order_on'] = 1;
$shop->config['notifications.email_template_customer_order_on'] = 1;
$shop->config['notifications.email_template_admin_fast_order_on'] = 1;
$shop->config['notifications.email_template_customer_fast_order_on'] = 1;
$shop->config['orders.rate_limit'] = 0;
$submit = static function (?string $key, array $body = [], string $owner = 'fixture-session-one') use ($app): void {
    $_SESSION['_token'] = $owner;
    $request = Request::create('/scommerce/process-order', 'POST', $body);
    if ($key !== null) { $request->headers->set('Idempotency-Key', $key); }
    $app->instance('request', $request);
};
$newCheckout = static function () use ($checkout): sCheckout {
    $instance = $checkout([['id' => 1, 'product_id' => 1, 'option_id' => 0, 'title' => 'Book', 'sku' => 'BOOK', 'quantity' => 1, 'priceAsFloat' => 25.0]], ['delivery' => ['method' => 'fixture']]);
    $instance->registerPaymentMethod(new SubmissionPayment());
    $instance->registerDeliveryMethod(new SubmissionDelivery());
    return $instance;
};
$key = static fn () => bin2hex(random_bytes(16));
$submit($operation = $key());
$first = $newCheckout()->processOrder();
$check($first['success'] && (float)$first['order']->cost === 32.0, 'Creator saves products plus delivery once');
$orderId = $first['order']->id; $count = sOrder::count(); $charges = count(RecordingPayment::$charges); $mailCount = count($shop->mails); $eventCount = count($events);
$repeat = $newCheckout()->processOrder();
$check($repeat['order']->id === $orderId && $repeat['idempotent_replay'] && (float)$repeat['order']->cost === 32.0, 'Repeated submit returns the same order/total');
$check(sOrder::count() === $count && count(RecordingPayment::$charges) === $charges && count($shop->mails) === $mailCount && count($events) === $eventCount, 'Replay has no order, gateway, notification or event side effects');
$empty = (new ReflectionClass(sCheckout::class))->newInstanceWithoutConstructor();
$check($empty->processOrder()['order']->id === $orderId, 'A lost response can be recovered after checkout/cart session data was cleared');
$submit($operation, ['changed' => true]);
$check($newCheckout()->processOrder()['error_code'] === 'checkout_submission_conflict', 'Different input cannot reuse a key');
$submit($operation); $quick = sCheckout::quickOrder(['productId' => 1, 'email' => 'q@shop.test']);
$check($quick['error_code'] === 'checkout_submission_conflict', 'Checkout and quick order cannot reuse one key in the same session');
$submit($key()); $next = $newCheckout()->processOrder();
$check($next['order']->id !== $orderId && sOrder::count() === $count + 1, 'A new key creates an independent purchase');
$submit($operation, [], 'fixture-session-two');
$other = $newCheckout()->processOrder();
$check($other['order']->id !== $orderId, 'Another session cannot replay an owner private response');
$submit($operation); $app->webUser = 9;
$check($newCheckout()->processOrder()['order']->id !== $orderId, 'Same browser key is scoped to the authenticated actor');
$app->webUser = 0;

foreach (['false', 'throw'] as $mode) {
    SubmissionPayment::$mode = $mode; $submit($key());
    $failed = $newCheckout()->processOrder(); $before = count(RecordingPayment::$charges); $count = sOrder::count();
    $retry = $newCheckout()->processOrder();
    $check(!$failed['success'] && !$retry['success'] && $retry['order']->id === $failed['order']->id, 'Provider error replay returns the same failed attempt/order');
    $check(sOrder::count() === $count && count(RecordingPayment::$charges) === $before && (float)$retry['order']->cost === 32.0, 'Provider error retry never starts payment or adds delivery again');
}
SubmissionPayment::$mode = 'success';

foreach (['', 'short', str_repeat('x', 129), 'invalid key with spaces'] as $invalid) {
    $submit($invalid); $count = sOrder::count();
    $check($newCheckout()->processOrder()['error_code'] === 'checkout_submission_invalid' && sOrder::count() === $count, 'Malformed explicit keys fail closed');
}
$submit(null, ['idempotency_key' => ['invalid']]);
$check($newCheckout()->processOrder()['error_code'] === 'checkout_submission_invalid', 'Array form keys fail closed');
$submit(null, ['idempotency_key' => $key()]);
$bodyFirst = $newCheckout()->processOrder();
$check($bodyFirst['success'] && $newCheckout()->processOrder()['order']->id === $bodyFirst['order']->id, 'Form keys support keyed replay');

$submit($key(), ['email' => 'quick@shop.test']);
$data = ['productId' => 1, 'quantity' => 1, 'email' => 'quick@shop.test'];
$quick = sCheckout::quickOrder($data); $mailCount = count($shop->mails); $count = sOrder::count();
$quickReplay = sCheckout::quickOrder($data);
$check($quickReplay['order']->id === $quick['order']->id && sOrder::count() === $count && count($shop->mails) === $mailCount, 'Quick-order replay creates and notifies once');
$check(sCheckout::quickOrder($data + ['comment' => 'changed'])['error_code'] === 'checkout_submission_conflict', 'Changed quick input conflicts with a prior key');

// Simulate a process stopping after the atomic order link but before completion.
$row = $db->table('s_checkout_submissions')->where('order_id', $orderId)->first();
$db->table('s_checkout_submissions')->where('id', $row->id)->update(['state' => 'processing', 'result' => null]);
$submit($operation); $before = count(RecordingPayment::$charges); $mailCount = count($shop->mails);
$pending = $newCheckout()->processOrder();
$check($pending['error_code'] === 'checkout_submission_reconcile' && $pending['order']->id === $orderId, 'Post-save timeout returns the linked order for reconciliation');
$check(count(RecordingPayment::$charges) === $before && count($shop->mails) === $mailCount, 'Ambiguous saved orders never restart side effects');
$db->table('s_checkout_submissions')->where('id', $row->id)->update(['order_id' => null]);
$check($newCheckout()->processOrder()['error_code'] === 'checkout_submission_pending', 'An in-flight claim without order cannot be taken over');

$submit($key()); $shop->config['orders.rate_limit'] = 1; StorefrontGuard::orderPlaced();
$check($newCheckout()->processOrder()['error_code'] === 'order_rate_limited', 'Keyed creation still checks the order limit');
$submit($operation); $check($newCheckout()->processOrder()['idempotent_replay'], 'Existing keyed receipt can be read even when the order limit is reached');
$shop->config['orders.rate_limit'] = 0;
$submit($key()); $count = sOrder::count();
$inside = $db->getConnection()->transaction(static fn () => $newCheckout()->processOrder());
$check($inside['error_code'] === 'checkout_submission_unavailable' && sOrder::count() === $count, 'An outer transaction cannot make a keyed provider attempt ambiguous');
$submit($key()); unset($_SESSION['_token']); $count = sOrder::count();
$check($newCheckout()->processOrder()['error_code'] === 'checkout_submission_unavailable' && sOrder::count() === $count, 'Keyed calls without a trusted session identity fail closed');
$submit($key()); $count = sOrder::count();
$result = CheckoutSubmission::run('atomic-probe', [], static function () use ($first): array {
    return $first['order']->getConnection()->transaction(static function () use ($first): array {
        $one = $first['order']->replicate(); $one->save(); CheckoutSubmission::attach($one);
        $two = $first['order']->replicate(); $two->save(); CheckoutSubmission::attach($two);
        return ['success' => true, 'order' => $two];
    });
});
$check(!$result['success'] && sOrder::count() === $count, 'A second order link rolls back its entire order transaction');
$check($db->table('s_checkout_submissions')->where('kind', 'atomic-probe')->value('order_id') === null, 'Rolled-back order links are never visible in receipts');
$migration->down(); $submit($key()); $count = sOrder::count();
$check($newCheckout()->processOrder()['error_code'] === 'checkout_submission_unavailable' && sOrder::count() === $count, 'Missing migration refuses keyed execution without falling back');
$submit(null); $legacy = $newCheckout()->processOrder();
$check($legacy['success'] && sOrder::count() === $count + 1, 'Unkeyed legacy clients keep working without the receipt migration');
echo "Passed $checks checkout submission checks (SQLite, actual checkout/quick order; fake gateway/mail).\n";
