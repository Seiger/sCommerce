<?php
// Actual setter/final checkout with synthetic delivery providers and SQLite only.
require __DIR__ . '/fixtures/checkout-harness.php';

use Illuminate\Support\Facades\Event;
use Seiger\sCommerce\Checkout\sCheckout;
use Seiger\sCommerce\Delivery\BaseDeliveryMethod;
use Seiger\sCommerce\Models\sDeliveryMethod;
use Seiger\sCommerce\Models\sOrder;

/** Declare only client address leaves; quotes come from a synthetic server configuration. @since 1.5.0 */
final class InputDelivery extends BaseDeliveryMethod
{
    public array $quotes = [];
    public bool $failQuote = false;
    /** Avoid any site method/settings lookup. @since 1.5.0 */
    public function __construct(private string $name, private float $quote = 7.0) { $this->method = new sDeliveryMethod(['name' => $name, 'currency' => 'EUR']); }
    /** Fixture method identity. @since 1.5.0 */ public function getName(): string { return $this->name; }
    /** No real delivery UI. @since 1.5.0 */ public function getType(): string { return $this->name; }
    /** Test nested/wildcard leaves beneath an otherwise permissive array rule. @since 1.5.0 */
    public function getValidationRules(): array { return [
        'delivery.' . $this->name => 'array',
        'delivery.' . $this->name . '.city' => 'required|string|max:40',
        'delivery.' . $this->name . '.street' => 'nullable|string|max:80',
        'delivery.' . $this->name . '.contacts.*.name' => 'required|string|max:40',
        'delivery.' . $this->name . '.warehouse_id' => 'nullable|string|max:36',
    ]; }
    /** Record the exact data seen by a provider; never contact a carrier. @since 1.5.0 */
    public function calculateCost(array $data): float { $this->quotes[] = $data; if ($this->failQuote) { throw new RuntimeException('Fake quote unavailable'); } return $this->quote; }
    /** No editable provider fields. @since 1.5.0 */ public function defineFields(): array { return []; }
    /** No provider settings are persisted. @since 1.5.0 */ public function prepareSettings(array $data): string { return '{}'; }
    /** Empty fixture settings. @since 1.5.0 */ public function getSettings(): array { return []; }
}
$shop->products[1] = new FakeProduct(1, 'BOOK', 25.0);
$shop->products[2] = new FakeProduct(2, 'SERVICE', 15.0, Seiger\sCommerce\Models\sProduct::MODE_SERVICE);
$shop->config['basic.main_currency'] = 'EUR'; $shop->config['orders.rate_limit'] = 0;
(require $package . '/database/migrations/2026_10_20_000007_create_order_shipments_table.php')->up();
$alpha = new InputDelivery('alpha'); $beta = new InputDelivery('beta', 3.0);
$make = static function (array $extra = []) use ($checkout, $alpha, $beta): sCheckout {
    $instance = $checkout([['id' => 1, 'product_id' => 1, 'option_id' => 0, 'title' => 'Book', 'sku' => 'BOOK', 'quantity' => 1, 'priceAsFloat' => 25.0]], $extra);
    $instance->registerDeliveryMethod($alpha); $instance->registerDeliveryMethod($beta);
    return $instance;
};
$instance = $make();
$first = $instance->setOrderData(['delivery' => ['method' => 'alpha', 'alpha' => ['city' => 'Київ', 'street' => 'Лесі Українки']]]);
$check($first['success'] && $first['delivery']['alpha']['city'] === 'Київ' && $first['delivery']['cost'] === 7.0, 'Declared Unicode address and authoritative quote are stored');
$changed = $instance->setOrderData(['delivery' => ['method' => 'beta', 'beta' => ['city' => 'Львів']]]);
$check($changed['success'] && $changed['delivery'] === ['method' => 'beta', 'beta' => ['city' => 'Львів'], 'cost' => 3.0], 'Switching method discards the previous address and quote');
$emptySwitch = $make(['delivery' => ['method' => 'alpha', 'alpha' => ['city' => 'Київ']]]);
$switched = $emptySwitch->setOrderData(['delivery' => ['method' => 'beta']]);
$check($switched['success'] && !isset($switched['delivery']['alpha'], $switched['delivery']['beta']), 'A method-only switch cannot reuse the old address');
$check(!$emptySwitch->processOrder()['success'], 'Final submission requires the new method address');
$partial = $instance->setOrderData(['delivery' => ['beta' => ['city' => 'Чернівці', 'contacts' => [['name' => 'Олена', 'unknown' => 'drop']]]]]);
$check($partial['delivery']['beta'] === ['city' => 'Чернівці', 'contacts' => [['name' => 'Олена']]], 'Method-less partial updates use current method rules and explicit wildcard leaves');
$before = $_SESSION['sCheckout'];
foreach ([['delivery' => ['method' => ['alpha']]], ['delivery' => 'invalid'], ['delivery' => ['beta' => ['city' => ['invalid']]]], ['delivery' => ['beta' => ['city' => str_repeat('x', 41)]]], ['delivery' => ['beta' => ['contacts' => 'invalid']]]] as $bad) {
    $result = $instance->setOrderData($bad);
    $check(!$result['success'] && $_SESSION['sCheckout'] === $before, 'Malformed method/address leaves session unchanged and never throw a TypeError');
}
$payload = ['method' => 'alpha', 'cost' => -900, 'tracking' => [['number' => 'FORGED']], 'required' => false,
    'alpha' => ['city' => 'Київ', 'cost' => -999, 'currency' => 'USD', 'tracking' => [['number' => 'FORGED']], 'shipment_id' => 17, 'status' => 'delivered', 'unknown' => 'drop', 'warehouse_id' => 'valid-location-ref']];
$instance = $make(); $clean = $instance->setOrderData(['delivery' => $payload]);
$check($clean['delivery'] === ['method' => 'alpha', 'alpha' => ['city' => 'Київ', 'warehouse_id' => 'valid-location-ref'], 'cost' => 7.0], 'Array rules do not admit unknown or server-owned delivery state');
$lastQuote = end($alpha->quotes);
$check(!isset($lastQuote['delivery']['tracking'], $lastQuote['delivery']['alpha']['cost']), 'Provider quote receives only admitted client delivery fields');
$result = $instance->processOrder();
$check($result['success'] && (float)$result['order']->cost === 32.0 && $result['order']->delivery_info == $clean['delivery'], 'Final order uses cleaned address and server quote exactly once: ' . json_encode($result));
$check($db->table('s_order_shipments')->count() === 0, 'Client delivery/tracking fields do not create a shipment row');

$instance = $make(['delivery' => $payload]);
$result = $instance->processOrder();
$check($result['success'] && !isset($result['order']->delivery_info['tracking'], $result['order']->delivery_info['alpha']['status']), 'Final submit also strips stale/legacy session system fields');
$instance = $make(['delivery' => ['method' => 'alpha', 'alpha' => ['city' => ['invalid']]]]);
$count = sOrder::count(); $payments = count(RecordingPayment::$charges); $mails = count($shop->mails);
$check(!$instance->processOrder()['success'] && sOrder::count() === $count && count(RecordingPayment::$charges) === $payments && count($shop->mails) === $mails, 'Invalid final address has no order/payment/mail effects');
$forged = $make();
$result = $forged->setOrderData(['products' => [['id' => 1, 'quantity' => 1, 'priceAsFloat' => 25, 'requires_shipping' => false]], 'delivery' => ['method' => 'alpha', 'alpha' => ['city' => 'Київ']]]);
$check(!isset($result['products'][0]['requires_shipping']) || $result['products'][0]['requires_shipping'] !== false, 'Client cannot replace authoritative cart/fulfilment flags through setter');
$check((float)$forged->processOrder()['order']->cost === 32.0, 'Client product flags cannot bypass delivery charge');
$forgedLegacy = $make(['products' => [['id' => 1, 'product_id' => 1, 'option_id' => 0, 'quantity' => 1, 'priceAsFloat' => 25, 'requires_shipping' => false]], 'delivery' => ['method' => 'alpha', 'alpha' => ['city' => 'Київ']]]);
$check((float)$forgedLegacy->processOrder()['order']->cost === 32.0, 'Final cart refresh restores authoritative fulfilment flags in legacy session lines');

// Even a trusted extension's broad parent array must not implicitly allow shipment state.
Event::listen('sCommerce.CheckoutValidationRules', static function (array $payload): void { $payload['rules']['delivery'] = 'array'; $payload['rules']['delivery.alpha.status'] = 'string'; });
$clean = $make()->setOrderData(['delivery' => $payload]);
$check(!isset($clean['delivery']['tracking'], $clean['delivery']['alpha']['status']), 'Protected delivery state remains blocked independently of extension array rules');
$dotted = $make()->setOrderData(['delivery' => ['method' => 'alpha', 'alpha' => ['city' => 'Київ'], 'alpha.city' => str_repeat('x', 100)]]);
$check($dotted['delivery']['alpha']['city'] === 'Київ' && !isset($dotted['delivery']['alpha.city']), 'Literal dotted input keys cannot alias validated address paths');

// Existing pickup widget uses a configured numeric location; legacy scalar addresses still work.
$pickup = (new ReflectionClass(Seiger\sCommerce\Delivery\PickupDelivery::class))->newInstanceWithoutConstructor();
(new ReflectionProperty(BaseDeliveryMethod::class, 'method'))->setValue($pickup, (new sDeliveryMethod())->forceFill(['name' => 'pickup', 'currency' => 'EUR', 'settings' => json_encode(['locations' => [['address' => 'Київ'], ['address' => 'Львів']]])]));
$instance = $make(); $instance->registerDeliveryMethod($pickup);
$chosen = $instance->setOrderData(['delivery' => ['method' => 'pickup', 'pickup' => ['location' => '1', 'tracking' => 'FORGED']]]);
$check($chosen['success'] && $chosen['delivery'] == ['method' => 'pickup', 'pickup' => ['location' => '1'], 'cost' => 0], 'Shipped pickup widget field is admitted and server state is dropped');
$check((float)$instance->processOrder()['order']->cost === 25.0, 'Pickup selection has zero authoritative delivery charge');
foreach ([['location' => 99], ['location' => []], 17, str_repeat('x', 256)] as $badPickup) {
    $current = $make(); $current->registerDeliveryMethod($pickup); $before = $_SESSION['sCheckout'] ?? null;
    $check(!$current->setOrderData(['delivery' => ['method' => 'pickup', 'pickup' => $badPickup]])['success'] && ($_SESSION['sCheckout'] ?? null) === $before, 'Invalid pickup shape/index does not change the session');
}
$current = $make(); $current->registerDeliveryMethod($pickup);
$legacy = $current->setOrderData(['delivery' => ['method' => 'pickup', 'pickup' => 'Київ, Склад №1']]);
$check($legacy['success'] && $legacy['delivery']['pickup'] === 'Київ, Склад №1', 'Legacy scalar pickup addresses remain supported');
Event::listen('sCommerce.CheckoutValidationRules', static function (array $event): void {
    $event['rules']['delivery.address.street'] = 'string|max:80';
    $event['rules']['delivery.beta.city'] = 'string';
});
$generic = $make()->setOrderData(['delivery' => ['method' => 'alpha', 'alpha' => ['city' => 'Київ'], 'address' => ['street' => 'Лесі Українки', 'unknown' => 'drop'], 'beta' => ['city' => 'stale']]]);
$check($generic['delivery']['address'] === ['street' => 'Лесі Українки'] && !isset($generic['delivery']['beta']), 'Explicit legacy root address leaves remain supported without inactive method data');
$check($db->table('s_order_shipments')->count() === 0, 'All checkout probes leave shipment creation to the authorized shipping service');
Event::listen('sCommerce.CheckoutValidationRules', static function (array $event): void {
    $event['rules']['delivery.alpha.*'] = 'nullable';
    $event['rules']['delivery.*.*'] = 'nullable';
});
$wide = $make()->setOrderData(['delivery' => ['method' => 'alpha', 'alpha' => ['city' => 'Київ', 'trackingNumber' => 'FORGED', 'Status' => 'delivered', 'shipmentId' => 12], 'beta' => ['city' => 'stale']]]);
$check($wide['success'] && $wide['delivery']['alpha'] === ['city' => 'Київ'] && !isset($wide['delivery']['beta']), 'Broad wildcard rules cannot admit camelCase system fields or inactive method branches');
$unavailable = $make(); $state = (new ReflectionProperty(sCheckout::class, 'orderData'))->getValue($unavailable); $session = $_SESSION['sCheckout'];
$alpha->failQuote = true;
try { $unavailable->setOrderData(['delivery' => ['method' => 'alpha', 'alpha' => ['city' => 'Київ']]]); throw new LogicException('Quote should have failed'); }
catch (RuntimeException) { $check((new ReflectionProperty(sCheckout::class, 'orderData'))->getValue($unavailable) === $state && $_SESSION['sCheckout'] === $session, 'Quote failure preserves both local and session state'); }
finally { $alpha->failQuote = false; }
echo "Passed $checks delivery input checks (actual setter/final checkout, Unicode, fake providers, SQLite).\n";
