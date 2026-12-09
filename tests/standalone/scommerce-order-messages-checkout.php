<?php
// Real checkout/quick order with file translations, SQLite and recording payment/mail.
if ($installedCheckout = getenv('SCOMMERCE_TEST_CHECKOUT')) { require $installedCheckout; }
require __DIR__ . '/fixtures/checkout-harness.php';

use Illuminate\Translation\FileLoader;
use Illuminate\Translation\Translator;
use Seiger\sCommerce\Checkout\sCheckout;
use Seiger\sCommerce\Models\sOrder;

/** Preserve actual payment handling while supplying deterministic provider outcomes. @since 1.5.0 */
final class OrderMessagePayment extends RecordingPayment
{
    public static string $mode = 'success';
    /** Record the actual server payload without a bank request. @since 1.5.0 */
    public function processPayment(array $data): array|bool {
        self::$charges[] = $data;
        if (self::$mode === 'throw') { throw new RuntimeException('Fixture payment unavailable'); }
        if (self::$mode === 'false') { return false; }
        return ['success' => self::$mode !== 'declined', 'message' => 'Fixture provider result', 'redirectTo' => '/fixture-payment'];
    }
}
$root = sys_get_temp_dir() . '/scommerce-order-message-checkout-' . bin2hex(random_bytes(8));
mkdir($root . '/lang', 0700, true); $files = new Illuminate\Filesystem\Filesystem();
register_shutdown_function(static function () use ($files, $root): void {
    if (dirname(realpath($root) ?: '') === realpath(sys_get_temp_dir()) && str_starts_with(basename($root), 'scommerce-order-message-checkout-')) { $files->deleteDirectory($root); }
});
$load = static function (string $locale, ?string $fallback = null) use ($app, $files, $root, $package): Translator {
    $loader = new FileLoader($files, [$root . '/lang']); $loader->addNamespace('sCommerce', $package . '/lang');
    $translator = new Translator($loader, $locale); $translator->setFallback($fallback); $app->instance('translator', $translator);
    $app->instance('validator', new Illuminate\Validation\Factory($translator, $app)); return $translator;
};
$shop->products = [1 => new FakeProduct(1, 'MESSAGE', 10)];
$shop->config['basic.deliveries_on'] = 0; $shop->config['basic.payments_on'] = 1;
foreach (['admin_order', 'customer_order', 'admin_fast_order', 'customer_fast_order'] as $type) { $shop->config['notifications.email_template_' . $type . '_on'] = 1; }
$normal = static function (array $extra = []) use ($checkout, $cartLines): array {
    $instance = $checkout($cartLines([1 => [0 => 1]]), $extra); $instance->registerPaymentMethod(new OrderMessagePayment());
    return $instance->processOrder();
};
$both = static function (string $locale, ?string $fallback, string $expected) use ($load, $normal, $check, $shop): void {
    $translator = $load($locale, $fallback);
    $before = sOrder::count(); $charges = count(RecordingPayment::$charges); $mails = count($shop->mails);
    $result = $normal();
    $check($result['success'] && $result['message'] === $expected, 'Normal order returns placement text: ' . $locale);
    $check(sOrder::count() === $before + 1 && count(RecordingPayment::$charges) === $charges + 1 && count($shop->mails) === $mails + 2, 'Normal message preserves one order/payment and two fake notifications');
    $check($result['redirectTo'] === '/fixture-payment', 'A success translation does not replace the provider redirect');
    $result = sCheckout::quickOrder(['productId' => 1, 'email' => 'quick@shop.test']);
    $check($result['success'] && $result['message'] === $expected, 'Quick order returns the same placement text: ' . $locale);
    $check(sOrder::count() === $before + 2 && count(RecordingPayment::$charges) === $charges + 1 && count($shop->mails) === $mails + 4, 'Quick message preserves its order/notification behavior without starting payment');
    $check($translator->getLocale() === $locale && $translator->getFallback() === $fallback, 'Neither checkout path changes global translation state');
};
$english = (require $package . '/lang/en/order.php')['success'];
// Also fails on the previous checkout source even if the new dictionaries are present.
$both('zz', null, $english);
foreach (['en', 'uk', 'ru', 'de', 'fr', 'pl'] as $locale) {
    $both($locale, null, (require $package . '/lang/' . $locale . '/order.php')['success']);
}
$both('zz', 'fr', (require $package . '/lang/fr/order.php')['success']);
mkdir($root . '/lang/vendor/sCommerce/uk', 0700, true);
file_put_contents($root . '/lang/vendor/sCommerce/uk/order.php', '<?php return ["success" => "Повідомлення проєкту"];');
$both('uk', null, 'Повідомлення проєкту');

// Existing failure contracts retain their own messages and side-effect boundaries.
$load('en');
foreach (['declined' => 'Fixture provider result', 'false' => 'Payment processing failed.', 'throw' => 'Fixture payment unavailable'] as $mode => $expected) {
    OrderMessagePayment::$mode = $mode; $before = sOrder::count();
    $result = $normal();
    $check(!$result['success'] && $result['message'] === $expected && sOrder::count() === $before + 1, 'Payment failure retains its prior message and saved order: ' . $mode);
}
OrderMessagePayment::$mode = 'success'; $before = sOrder::count(); $charges = count(RecordingPayment::$charges); $mails = count($shop->mails);
$result = $normal(['user' => ['first_name' => '']]);
$check(!$result['success'] && $result['message'] !== $english && sOrder::count() === $before, 'Normal validation failure is not replaced by success text');
$result = sCheckout::quickOrder(['productId' => 1]);
$check(!$result['success'] && $result['message'] === 'Either phone number or email is required.' && sOrder::count() === $before, 'Quick contact failure retains its existing response');
$check(count(RecordingPayment::$charges) === $charges && count($shop->mails) === $mails, 'Validation failures still precede payment and notifications');

// Receipts created before this fix can already contain the raw key. Normalize only
// successful response text; keep the persisted snapshot and all side effects intact.
(require $package . '/database/migrations/2026_12_09_000000_create_checkout_submissions_table.php')->up();
$load('pl');
$polish = (require $package . '/lang/pl/order.php')['success'];
foreach (['checkout', 'quick'] as $kind) {
    $request = Illuminate\Http\Request::create('/scommerce/' . ($kind === 'checkout' ? 'process-order' : 'quick-order'), 'POST');
    $request->headers->set('Idempotency-Key', bin2hex(random_bytes(16)));
    $_SESSION['_token'] = 'b26-replay-owner'; $app->instance('request', $request);
    $execute = $kind === 'checkout' ? $normal : static fn () => sCheckout::quickOrder(['productId' => 1, 'email' => 'replay@shop.test']);
    $first = $execute();
    $receipt = $db->table('s_checkout_submissions')->where('order_id', $first['order']->id)->first();
    $check($first['success'] && $receipt !== null, 'The actual keyed path creates a completed receipt: ' . $kind);
    $stored = json_decode($receipt->result, true); $stored['message'] = 'sCommerce::order.success';
    $legacy = json_encode($stored); $db->table('s_checkout_submissions')->where('id', $receipt->id)->update(['result' => $legacy]);
    $before = sOrder::count(); $charges = count(RecordingPayment::$charges); $mails = count($shop->mails);
    $replay = $execute();
    $check($replay['idempotent_replay'] && $replay['message'] === $polish && $replay['order']->id === $first['order']->id, 'A legacy raw success key is translated in the replay response: ' . $kind);
    $check($db->table('s_checkout_submissions')->where('id', $receipt->id)->value('result') === $legacy && sOrder::count() === $before
        && count(RecordingPayment::$charges) === $charges && count($shop->mails) === $mails, 'Replay translation neither rewrites history nor repeats payment/mail: ' . $kind);
    $stored['message'] = 'Saved project message';
    $db->table('s_checkout_submissions')->where('id', $receipt->id)->update(['result' => json_encode($stored)]);
    $check($execute()['message'] === 'Saved project message', 'Existing human-readable replay messages remain unchanged: ' . $kind);
    $stored['success'] = false; $stored['message'] = 'sCommerce::order.success';
    $db->table('s_checkout_submissions')->where('id', $receipt->id)->update(['result' => json_encode($stored)]);
    $check(!$execute()['success'] && $execute()['message'] === 'sCommerce::order.success', 'Failure snapshots are never rewritten as success messages: ' . $kind);
}
echo "Passed $checks checkout order message checks (both real checkout paths, six locales, fake payment/mail, SQLite).\n";
