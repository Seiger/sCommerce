<?php

// Real checkout facade, setter, final order persistence and currency path; fake carriers,
// payments/mail and an isolated SQLite database. No site/provider HTTP calls.
require __DIR__ . '/fixtures/checkout-harness.php';

use Seiger\sCommerce\Checkout\sCheckout;
use Seiger\sCommerce\Delivery\BaseDeliveryMethod;
use Seiger\sCommerce\Delivery\CourierDelivery;
use Seiger\sCommerce\Interfaces\DeliveryMethodInterface;
use Seiger\sCommerce\Models\sDeliveryMethod;
use Seiger\sCommerce\Models\sProduct;

/**
 * Carrier double records quote input and derives the amount solely from server fields.
 * @since 1.5.0
 */
class QuoteDelivery extends BaseDeliveryMethod
{
    public array $quotes = [];
    public bool $fail = false;
    public array $settings = [];
    public array $cityCosts = [];

    /** Build a configured carrier without touching a site's method table. @since 1.5.0 */
    public function __construct(private string $name, public float $amount = 10, string $currency = 'EUR')
    {
        $this->method = (new sDeliveryMethod())->forceFill(['name' => $name, 'currency' => $currency]);
    }
    /** Stable configured method name. @since 1.5.0 */
    public function getName(): string { return $this->name; }
    /** Administrative fixture label. @since 1.5.0 */
    public function getType(): string { return $this->name; }
    /** Keep metadata assertions independent of CMS localization. @since 1.5.0 */
    public function getTitle(?string $lang = null): string { return 'Title ' . $this->name; }
    /** Public method description independent of a settings row. @since 1.5.0 */
    public function getDescription(?string $lang = null): string { return 'Description ' . $this->name; }
    /** Address constraints are shared by preview, setter and final checkout. @since 1.5.0 */
    public function getValidationRules(): array { return ['delivery.' . $this->name . '.city' => 'required|string|max:80']; }
    /** Record admitted data and apply server-side city pricing only. @since 1.5.0 */
    public function calculateCost(array $data): float
    {
        $this->quotes[] = $data;
        if ($this->fail) { throw new RuntimeException('Carrier unavailable'); }
        return $this->amount + ($this->cityCosts[$data['delivery'][$this->name]['city'] ?? ''] ?? 0);
    }
    /** Expose synthetic settings, including deliberate metadata conflicts. @since 1.5.0 */
    public function getSettings(): array { return $this->settings; }
    /** Return local widget HTML without resolving CMS filesystem helpers. @since 1.5.0 */
    public function renderWidget(array $data): string { return '<span>Quote widget</span>'; }
    /** No administration fields in this double. @since 1.5.0 */
    public function defineFields(): array { return []; }
    /** No settings persistence in this double. @since 1.5.0 */
    public function prepareSettings(array $data): string { return '{}'; }
}

/**
 * Older interface-only provider intentionally has no optional getCostCurrency().
 * @since 1.5.0
 */
class LegacyQuoteDelivery implements DeliveryMethodInterface
{
    /** Identify the interface-only method. @since 1.5.0 */
    public function getName(): string { return 'legacyquote'; }
    /** Administrative fixture label. @since 1.5.0 */
    public function getType(): string { return $this->getName(); }
    /** Public fixture label. @since 1.5.0 */
    public function getTitle(?string $lang = null): string { return $this->getName(); }
    /** Public fixture description. @since 1.5.0 */
    public function getDescription(?string $lang = null): string { return ''; }
    /** An address-free fixed-rate provider. @since 1.5.0 */
    public function getValidationRules(): array { return []; }
    /** Return a fixed amount in the main shop currency. @since 1.5.0 */
    public function calculateCost(array $data): float { return 10.0; }
    /** No provider fields. @since 1.5.0 */
    public function defineFields(): array { return []; }
    /** No settings persistence. @since 1.5.0 */
    public function prepareSettings(array $data): string { return '{}'; }
    /** These settings must not override calculated response fields. @since 1.5.0 */
    public function getSettings(): array { return ['cost' => -10, 'currency' => 'FORGED']; }
    /** No widget requirements for the legacy provider. @since 1.5.0 */
    public function renderWidget(array $data): string { return ''; }
}

/** Use the built-in courier calculation without CMS widget/config discovery. @since 1.5.0 */
class QuoteCourier extends CourierDelivery
{
    /** Configure the real courier's model in memory. @since 1.5.0 */
    public function __construct()
    {
        $this->method = (new sDeliveryMethod())->forceFill(['name' => 'courier', 'cost' => 100, 'currency' => 'UAH',
            'settings' => json_encode(['cities' => [['city' => 'Київ', 'extra_cost' => 50]]])]);
    }
    /** Local widget avoids CMS filesystem resolution in the test. @since 1.5.0 */
    public function renderWidget(array $data): string { return ''; }
}

$shop->products[1] = new FakeProduct(1, 'BOOK', 25);
$shop->products[2] = new FakeProduct(2, 'SERVICE', 15, sProduct::MODE_SERVICE);
$shop->config['basic.deliveries_on'] = 1;
$shop->config['basic.main_currency'] = 'EUR';
$shop->config['orders.rate_limit'] = 0;
$shop->rates = ['UAH_EUR' => 0.025, 'USD_EUR' => 0.5, 'EUR_USD' => 2.0];
$makeQuote = static function (DeliveryMethodInterface $method, array $extra = [], bool $shipping = true) use ($checkout): sCheckout {
    $id = $shipping ? 1 : 2;
    $instance = $checkout([['id' => $id, 'product_id' => $id, 'option_id' => 0, 'quantity' => 1, 'priceAsFloat' => $shipping ? 25 : 15,
        'requires_shipping' => $shipping]], array_replace_recursive(['delivery' => ['method' => $method->getName(), $method->getName() => ['city' => 'Київ']]], $extra));
    $instance->registerDeliveryMethod($method);
    return $instance;
};
$state = new ReflectionProperty(sCheckout::class, 'orderData');
$quote = static fn (sCheckout $instance, string $name): array => $instance->getDelivery($name);
$compare = static function (sCheckout $instance, string $name, float $expected) use ($check, $state): void {
    $before = $state->getValue($instance);
    $session = $_SESSION;
    $list = $instance->getDeliveries();
    $single = $instance->getDelivery($name);
    $check($single['cost'] === $expected && $list[0]['cost'] === $single['cost'] && $list[0]['currency'] === $single['currency'], 'List and single quote agree with the expected converted amount: ' . json_encode([$expected, $single['cost'], $list[0]['cost'], $single['currency']]));
    $check(is_finite($single['cost']) && $single['cost'] >= 0 && $state->getValue($instance) === $before && $_SESSION === $session, 'Preview is finite, nonnegative and leaves checkout/session unchanged');
    $saved = $instance->processOrder();
    $check($saved['success'] === true && (float)$saved['order']->delivery_info['cost'] === $expected
        && (float)$saved['order']->cost === 25 + $expected, 'Final checkout charges the same quote exactly once');
};

foreach ([[10.0, 'EUR', 10.0], [150.0, 'UAH', 3.75], [10.0, 'USD', 5.0], [100.2, 'uah', 2.51],
    [0.0, 'EUR', 0.0], [-10.0, 'EUR', 0.0], [INF, 'EUR', 0.0], [-INF, 'EUR', 0.0], [NAN, 'EUR', 0.0]] as [$amount, $currency, $expected]) {
    $compare($makeQuote(new QuoteDelivery('quote', $amount, $currency)), 'quote', $expected);
}

$method = new QuoteDelivery('quote');
$method->settings = ['name' => 'FORGED', 'title' => 'FORGED', 'description' => 'FORGED', 'widget' => 'FORGED', 'cost' => -1,
    'currency' => 'FORGED', 'info' => 'Keep this setting'];
$instance = $makeQuote($method);
$single = $quote($instance, 'quote'); $list = $instance->getDeliveries();
$check($single['name'] === 'quote' && $single['title'] === 'Title quote' && $single['description'] === 'Description quote'
    && $single['cost'] === 10.0 && $single['currency'] === 'EUR' && $single['info'] === 'Keep this setting' && !isset($single['widget']), 'Single response protects metadata and quote while retaining other flat settings');
$check($list[0]['widget'] === '<span>Quote widget</span>' && $list[0]['cost'] === 10.0 && $list[0]['currency'] === 'EUR', 'List widget and quote cannot be overridden by settings');

$method = new QuoteDelivery('quote'); $method->cityCosts = ['Київ' => 2, 'Львів' => 3];
$instance = $makeQuote($method);
$check($quote($instance, 'quote')['cost'] === 12.0, 'Preview uses the current Unicode delivery address');
$instance->setOrderData(['delivery' => ['quote' => ['city' => 'Львів'], 'cost' => 0.01, 'currency' => 'USD']]);
$compare($instance, 'quote', 13.0);

$alpha = new QuoteDelivery('alpha'); $beta = new QuoteDelivery('beta', 4);
$instance = $makeQuote($alpha, ['delivery' => ['cost' => -50, 'tracking' => 'FORGED', 'beta' => ['city' => 'STALE']]]);
$instance->registerDeliveryMethod($beta);
$before = $state->getValue($instance); $session = $_SESSION;
$list = $instance->getDeliveries(); $single = $quote($instance, 'beta');
$check($list[1]['cost'] === 4.0 && $single['cost'] === 4.0 && end($beta->quotes)['delivery'] === ['method' => 'beta'], 'Unselected preview has its own method and no stale address from the old selection');
$check(end($alpha->quotes)['delivery'] === ['method' => 'alpha', 'alpha' => ['city' => 'Київ']], 'Provider receives only admitted address leaves, no old quote or shipment metadata');
$check($state->getValue($instance) === $before && $_SESSION === $session, 'Previewing alternatives does not select or store them');

$missing = $makeQuote(new QuoteDelivery('quote'), ['delivery' => ['quote' => ['city' => null]]]);
// Null is not admitted by this provider's city rule; absent city may still produce a base quote.
$bad = false;
try { $missing->getDelivery('quote'); } catch (Illuminate\Validation\ValidationException) { $bad = true; }
$check($bad, 'Invalid present address is refused before pricing');
$empty = $makeQuote(new QuoteDelivery('quote'));
$data = $state->getValue($empty); unset($data['delivery']['quote']); $state->setValue($empty, $data);
$check($empty->getDelivery('quote')['cost'] === 10.0, 'Missing address can preview a provider base amount without bypassing final validation');
$check($empty->processOrder()['success'] === false, 'Final checkout still requires the full provider address');

$method = new QuoteDelivery('quote'); $instance = $makeQuote($method); $method->fail = true;
$before = $state->getValue($instance); $session = $_SESSION; $bad = false;
try { $instance->getDelivery('quote'); } catch (RuntimeException) { $bad = true; }
$check($bad && $state->getValue($instance) === $before && $_SESSION === $session, 'Carrier failure propagates without fake free quote or session mutation');
$calls = count($method->quotes); $labels = $instance->getDeliveries(false);
$check(count($method->quotes) === $calls && !isset($labels[0]['cost'], $labels[0]['currency']), 'Metadata-only manager lookup never calls carrier pricing');

foreach ([NAN, INF, -INF, -1.0, 0.0] as $rate) {
    $shop->rates['UAH_EUR'] = $rate;
    $compare($makeQuote(new QuoteDelivery('quote', 10, 'UAH')), 'quote', 0.0);
}
$shop->rates['UAH_EUR'] = 0.025;
$shop->config['basic.main_currency'] = 'USD';
$compare($makeQuote(new LegacyQuoteDelivery()), 'legacyquote', 5.0);
$compare($makeQuote(new QuoteDelivery('quote', 10, '')), 'quote', 5.0);
$shop->config['basic.main_currency'] = 'EUR';
$shop->currency = 'USD';
$foreign = $makeQuote(new QuoteDelivery('quote', 10), ['currency' => 'USD']);
$check($foreign->getDelivery('quote')['cost'] === 20.0 && $foreign->getDelivery('quote')['currency'] === 'USD', 'Quote metadata follows the saved checkout currency, not the display/main currency');
$compare($foreign, 'quote', 20.0);
$changing = $makeQuote(new QuoteDelivery('quote', 10), ['currency' => 'USD']);
$shop->currency = 'EUR';
$changedCurrency = $changing->processOrder();
$check(!$changedCurrency['success'] && $changedCurrency['error_code'] === 'cart_changed'
    && $changing->getDelivery('quote')['currency'] === 'EUR' && $changing->getDelivery('quote')['cost'] === 10.0,
    'Changing the authoritative cart currency refuses a stale final charge and refreshes the next preview');
$fallback = $makeQuote(new QuoteDelivery('quote', 10), ['currency' => '']);
$check($fallback->getDelivery('quote')['currency'] === 'EUR', 'Missing legacy order currency falls back to the normalized current shop currency');
$app->instance(sCheckout::class, $fallback);
Illuminate\Support\Facades\Facade::clearResolvedInstance(sCheckout::class);
$check(Seiger\sCommerce\Facades\sCheckout::getDeliveries()[0]['cost'] === 10.0
    && Seiger\sCommerce\Facades\sCheckout::getDelivery('quote')['currency'] === 'EUR', 'Public checkout facade exposes the same calculated fields');
$compare($makeQuote(new QuoteCourier(), ['user' => ['address' => ['city' => 'Київ']]]), 'courier', 3.75);

$method = new QuoteDelivery('quote'); $service = $makeQuote($method, [], false);
$check($service->getDelivery('quote')['cost'] === 0.0 && $service->getDeliveries()[0]['cost'] === 0.0 && $method->quotes === [], 'Non-shipping carts preview zero without contacting a carrier');
$result = $service->processOrder();
$check($result['success'] && (float)$result['order']->cost === 15.0 && $result['order']->delivery_info['cost'] === 0, 'Non-shipping final checkout also has no delivery charge');

// Viewing a saved delivery in the manager must work without a storefront checkout session.
$managerCarrier = new QuoteDelivery('quote');
$app->instance(sCheckout::class, $makeQuote($managerCarrier));
Illuminate\Support\Facades\Facade::clearResolvedInstance(sCheckout::class);
unset($_SESSION['sCheckout']);
$validations = 0;
Illuminate\Support\Facades\Event::listen('sCommerce.CheckoutValidationRules', static function () use (&$validations): void {
    $validations++;
});
$module = file_get_contents(dirname(__DIR__, 2) . '/module/sCommerceModule.php');
$start = strpos($module, 'case "order":');
$orderBlock = substr($module, $start, strpos($module, 'case "ordersBulkMenu":', $start) - $start);
$check(str_contains($orderBlock, 'OrderDetails::methods(false)') && !str_contains($orderBlock, 'sCheckout::getDelivery('),
    'Manager order dispatch uses labels instead of the storefront quote');
$titles = Seiger\sCommerce\Services\OrderDetails::methods(false);
$check($titles['quote'] === 'Title quote', 'Manager can resolve the configured delivery label');
$check(!$validations && !$managerCarrier->quotes && !isset($_SESSION['sCheckout']), 'Manager lookup does not validate or quote the cart');

$shop->config['basic.deliveries_on'] = '1';
$check($makeQuote(new QuoteDelivery('quote'))->getDelivery('quote')['cost'] === 10.0, 'String config enablement agrees between single and list');
$shop->config['basic.deliveries_on'] = 0;
$check($instance->getDeliveries() === [] && $instance->getDelivery('unknown') === [], 'Disabled delivery API returns no methods and performs no quote');

echo "Passed $checks delivery quote checks (list/single/setter/final; fake carriers, SQLite).\n";
