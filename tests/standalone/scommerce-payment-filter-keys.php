<?php
// Canonical payment metadata through actual checkout APIs; no database or CMS.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
/** Resolve fixture payment-feature configuration only. @since 1.5.0 */
function evo() { return $GLOBALS['paymentKeyApp']; }
if ($source = getenv('SCOMMERCE_TEST_CHECKOUT')) { require $source; }
require __DIR__ . '/bootstrap.php';

use Seiger\sCommerce\Checkout\sCheckout;
use Seiger\sCommerce\Payment\CashPayment;

/** Capture conflict diagnostics without a CMS log or database. @since 1.5.0 */
final class PaymentKeyApp extends Illuminate\Container\Container
{
    public array $events = [];
    /** Record only the real metadata conflict boundary. @since 1.5.0 */
    public function logEvent(...$arguments): void { $this->events[] = $arguments; }
}
/** Keep provider identity independent of deliberately conflicting settings. @since 1.5.0 */
final class PaymentKeyFixture extends CashPayment
{
    /** Supply inert identity values without the model-backed constructor. @since 1.5.0 */
    public function __construct(private string $name, private string $identifier) {}
    /** Fixture provider name shared by its configured instances. @since 1.5.0 */
    public function getName(): string { return $this->name; }
    /** Match BasePaymentMethod's existing name-plus-identifier contract. @since 1.5.0 */
    public function getIdentifier(): string { return $this->name . $this->identifier; }
    /** Keep model retrieval outside this metadata regression. @since 1.5.0 */
    public function getId(): int { return 1; }
    /** Supply a recognizable independent title. @since 1.5.0 */
    public function getTitle(?string $lang = null): string { return $this->identifier ?: 'Default'; }
    /** Supply ordinary description metadata. @since 1.5.0 */
    public function getDescription(?string $lang = null): string { return 'Fixture'; }
    /** Attempt to shadow the canonical key, with one ordinary setting to retain. @since 1.5.0 */
    public function getSettings(): array { return ['key' => 'wrong-key', 'hint' => 'Provider hint']; }
}
$app = new PaymentKeyApp(); $GLOBALS['paymentKeyApp'] = $app;
Illuminate\Container\Container::setInstance($app); Illuminate\Support\Facades\Facade::setFacadeApplication($app);
$shop = new class {
    public int $enabled = 1;
    /** Read only the payment feature flag for the real checkout methods. @since 1.5.0 */
    public function config($key, $default = null) { return $key === 'basic.payments_on' ? $this->enabled : $default; }
};
Seiger\sCommerce\Facades\sCommerce::swap($shop);
$checkout = (new ReflectionClass(sCheckout::class))->newInstanceWithoutConstructor();
foreach ([['cash', ''], ['card', '_A'], ['card', '_B']] as [$name, $id]) { $checkout->registerPaymentMethod(new PaymentKeyFixture($name, $id)); }
$checks = 0;
$check = static function (bool $ok, string $label) use (&$checks): void { if (!$ok) { throw new RuntimeException($label); } $checks++; };
$methods = $checkout->getPayments();
$check(array_column($methods, 'key') === ['cash', 'card_A', 'card_B'], 'Canonical checkout keys cannot be replaced by provider settings');
$check(array_column($methods, 'name') === ['cash', 'card', 'card'], 'Two instances retain the same provider name without losing their identities');
foreach (['cash', 'card_A', 'card_B'] as $key) {
    $one = $checkout->getPayment($key);
    $check($one['key'] === $key && $one['hint'] === 'Provider hint', 'Single-instance lookup protects its key and preserves ordinary settings: ' . $key);
}
$check(count($app->events) === 3, 'List metadata reports conflicting settings through the existing log boundary');
try { $checkout->getPayment('card'); throw new LogicException('Base name selected an arbitrary instance'); }
catch (InvalidArgumentException) { $check(true, 'A provider base name never silently chooses one configured instance'); }
$shop->enabled = 0;
$check($checkout->getPayments() === [] && $checkout->getPayment('cash') === [], 'Disabled payment behavior is retained');
echo "Passed $checks payment key metadata checks (actual getPayments/getPayment; no models or site bootstrap).\n";
