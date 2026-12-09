<?php

// Real Courier, validator, setter/final checkout and Blade. All providers, payment/mail
// and database data are isolated doubles/SQLite; no site bootstrap or carrier calls.
require __DIR__ . '/fixtures/checkout-harness.php';

use Illuminate\Events\Dispatcher;
use Illuminate\Filesystem\Filesystem;
use Illuminate\View\Compilers\BladeCompiler;
use Illuminate\View\Engines\CompilerEngine;
use Illuminate\View\Engines\EngineResolver;
use Illuminate\View\Factory;
use Illuminate\View\FileViewFinder;
use Seiger\sCommerce\Checkout\sCheckout;
use Seiger\sCommerce\Delivery\CourierDelivery;
use Seiger\sCommerce\Models\sDeliveryMethod;
use Seiger\sCommerce\Models\sOrder;

/** Real courier behavior with in-memory configuration and the actual package widget. @since 1.5.0 */
class AddressCourier extends CourierDelivery
{
    /** No site method lookup; tariff makes address changes observable. @since 1.5.0 */
    public function __construct()
    {
        $this->method = (new sDeliveryMethod())->forceFill(['name' => 'courier', 'cost' => 10, 'currency' => 'EUR',
            'settings' => json_encode(['cities' => [['city' => 'Київ', 'extra_cost' => 2], ['city' => 'Львів', 'extra_cost' => 3]]])]);
    }
    /** Render the real Blade through the isolated factory, bypassing CMS path lookup only. @since 1.5.0 */
    public function renderWidget(array $data): string
    {
        return app('view')->file(dirname(__DIR__, 2) . '/views/delivery/courier.blade.php', [
            'delivery' => ['name' => 'courier'], 'checkout' => $data, 'settings' => $this->getSettings(),
        ])->render();
    }
}

$files = new Filesystem();
$cache = sys_get_temp_dir() . '/scommerce-courier-' . bin2hex(random_bytes(8));
$files->makeDirectory($cache);
register_shutdown_function(static function () use ($files, $cache): void {
    $path = realpath($cache); $temp = realpath(sys_get_temp_dir());
    if ($path !== false && $temp !== false && str_starts_with($path, $temp . DIRECTORY_SEPARATOR . 'scommerce-courier-')) {
        $files->deleteDirectory($path);
    }
});
$engines = new EngineResolver(); $compiler = new BladeCompiler($files, $cache);
$engines->register('blade', static fn () => new CompilerEngine($compiler, $files));
$view = new Factory($engines, new FileViewFinder($files, [$package . '/views']), new Dispatcher($app));
$view->setContainer($app); $view->share('__env', $view); $app->instance('view', $view);
$shop->products[1] = new FakeProduct(1, 'BOOK', 25);
$shop->config['basic.main_currency'] = 'EUR'; $shop->config['orders.rate_limit'] = 0;
$courier = new AddressCourier();
$makeAddress = static function (array $extra = []) use ($checkout, $courier): sCheckout {
    $instance = $checkout([['id' => 1, 'product_id' => 1, 'option_id' => 0, 'quantity' => 1, 'priceAsFloat' => 25]],
        array_replace_recursive(['delivery' => ['method' => 'courier']], $extra));
    $instance->registerDeliveryMethod($courier);
    return $instance;
};
$state = new ReflectionProperty(sCheckout::class, 'orderData');
/** Compare address value types without depending on validator key insertion order. @since 1.5.0 */
$sameAddress = static function (array $actual, array $expected): bool { ksort($actual); ksort($expected); return $actual === $expected; };
$persistAddress = static function (array $address) use ($makeAddress, $check): sOrder {
    $instance = $makeAddress();
    $set = $instance->setOrderData(['delivery' => ['method' => 'courier', 'courier' => $address]]);
    $check($set['success'] === true, 'Courier address is accepted by the partial setter: ' . json_encode($set));
    $result = $instance->processOrder();
    $check($result['success'] === true, 'Accepted courier address survives full checkout: ' . json_encode($result));
    return $result['order']->fresh();
};

foreach (['101', '12B', '10/2', '101-А', 101, '', null] as $room) {
    $address = ['country' => 'Україна', 'state' => 'Київська область', 'city' => 'Київ', 'street' => 'Лесі Українки',
        'build' => '10/2, корпус А', 'room' => $room, 'zip' => '01001'];
    $order = $persistAddress($address);
    $check($sameAddress($order->delivery_info['courier'], $address) && (float)$order->delivery_info['cost'] === 12.0
        && (float)$order->cost === 37.0, 'Unicode, apartment and zero-prefixed zip retain values/types with the correct city quote: ' . json_encode($order->delivery_info));
}

foreach (['country', 'state', 'city', 'street', 'build', 'room', 'zip', 'date', 'time', 'datetime', 'receiver', 'first_name', 'middle_name', 'last_name', 'phone'] as $field) {
    foreach (['', null] as $empty) {
        $order = $persistAddress([$field => $empty]);
        $check(array_key_exists($field, $order->delivery_info['courier']) && $order->delivery_info['courier'][$field] === $empty,
            'Optional empty/null field retains its explicit value');
    }
}

foreach ([['date', '2028-02-29'], ['time', '09:05'], ['datetime', '2026-12-10T14:30'],
    ['date', '2026-12-10 14:30'], ['time', '2026-12-10 14:30'], ['datetime', '2026-12-10 14:30']] as [$field, $value]) {
    $order = $persistAddress([$field => $value]);
    $check($order->delivery_info['courier'][$field] === $value, 'ISO/local or documented legacy schedule value is retained without timezone conversion');
}

$invalidCases = [
    ['room', []], ['room', false], ['room', 12.5], ['room', str_repeat('А', 33)],
    ['build', []], ['build', str_repeat('1', 33)], ['zip', 1001], ['zip', []], ['zip', str_repeat('0', 11)],
    ['country', []], ['state', true], ['city', []], ['street', str_repeat('А', 256)], ['receiver', 'someone'],
    ['date', '2026-02-30'], ['date', '10/12/2026'], ['time', '25:00'], ['time', '9:5'],
    ['time', '2026-02-30 09:00'], ['datetime', '2026-12-10T14:30+02:00'], ['datetime', 'next Friday'],
];
foreach ($invalidCases as [$field, $value]) {
    $instance = $makeAddress(); $before = $state->getValue($instance); $session = $_SESSION;
    $result = $instance->setOrderData(['delivery' => ['courier' => [$field => $value]]]);
    $check($result['success'] === false && isset($result['messages']['delivery[courier][' . $field . ']'])
        && $state->getValue($instance) === $before && $_SESSION === $session,
        'Invalid courier address is rejected without partial state/session writes: ' . $field);
    $count = sOrder::query()->count(); $charges = count(RecordingPayment::$charges);
    $legacy = $makeAddress(['delivery' => ['courier' => [$field => $value]]]);
    $check($legacy->processOrder()['success'] === false && sOrder::query()->count() === $count && count(RecordingPayment::$charges) === $charges,
        'Full checkout also rejects malformed legacy/session values before order/payment writes: ' . $field);
}

$alternate = ['receiver' => 'other', 'first_name' => 'Олена', 'last_name' => 'Коваль', 'phone' => '+380 (50) 123-45-67'];
$order = $persistAddress($alternate);
$check($sameAddress($order->delivery_info['courier'], $alternate), 'Every alternate recipient field survives full checkout');
$step = $makeAddress();
$check($step->setOrderData(['delivery' => ['courier' => ['receiver' => 'other']]])['success'] === true,
    'Multi-step receiver selection permits missing fields until final submit');
$count = sOrder::query()->count();
$check($step->processOrder()['success'] === false && sOrder::query()->count() === $count, 'Final submit requires explicit alternate recipient contacts');
$check($step->setOrderData(['delivery' => ['courier' => $alternate]])['success'] === true && $step->processOrder()['success'] === true,
    'Completing the alternate recipient step permits checkout');

// Legacy fields retain their original keys; they remain visible and affect courier pricing.
$legacy = ['recipient_city' => 'Львів', 'recipient_region' => 'Львівська область', 'recipient_street' => 'Шевченка',
    'recipient_build' => 101, 'recipient_room' => '12B', 'recipient_zip' => '00123'];
$order = $persistAddress($legacy);
$check($sameAddress($order->delivery_info['courier'], $legacy) && (float)$order->cost === 38.0, 'Legacy recipient aliases survive without migration and use their city tariff');
$profile = ['country' => 'Україна', 'state' => 'Київська область', 'city' => 'Київ', 'street' => 'Банкова',
    'build' => 101, 'room' => '12B', 'zip' => '01001'];
$instance = $makeAddress();
$set = $instance->setOrderData(['user' => ['address' => $profile]]);
$result = $instance->processOrder();
$check($set['success'] && $result['success'] && $sameAddress($result['order']->user_info['address'], $profile)
    && (float)$result['order']->cost === 37.0, 'Legacy user.address round-trips with house, apartment, postal code and profile city pricing');
$cleared = $makeAddress(['user' => ['address' => $profile]]);
$check($cleared->setOrderData(['user' => ['address' => ['state' => null, 'zip' => '']]])['success'] === true,
    'Optional legacy profile address fields can be cleared');
$clearedCity = $makeAddress(['user' => ['address' => $profile]]);
$set = $clearedCity->setOrderData(['delivery' => ['courier' => ['city' => null]]]);
$check($set['success'] && (float)$set['delivery']['cost'] === 10.0 && $clearedCity->getDelivery('courier')['cost'] === 10.0,
    'Explicitly cleared city suppresses the old profile tariff in both setter and quote API');
$priority = $makeAddress(['user' => ['address' => $profile], 'delivery' => ['courier' => ['city' => 'Чернівці', 'recipient_city' => 'Львів']]]);
$check($priority->getDelivery('courier')['cost'] === 10.0, 'Canonical city takes precedence over legacy and profile city prices');
$errors = $makeAddress()->setOrderData(['user' => ['address' => ['zip' => []]], 'comment' => str_repeat('x', 1001)]);
$check(!$errors['success'] && isset($errors['messages']['user[address][zip]'], $errors['messages']['comment']),
    'Profile nested and flat validation errors also use their real input names');

// Read actual rendered input values/names rather than mirroring the widget implementation.
$inputs = static function (string $html): array {
    $document = new DOMDocument();
    $previous = libxml_use_internal_errors(true);
    try { $document->loadHTML('<?xml encoding="utf-8" ?>' . $html); }
    finally { libxml_clear_errors(); libxml_use_internal_errors($previous); }
    $result = [];
    foreach ($document->getElementsByTagName('input') as $input) {
        if ($input->getAttribute('type') !== 'radio' || $input->hasAttribute('checked')) {
            $result[$input->getAttribute('name')] = $input->getAttribute('value');
        }
    }
    return $result;
};
$instance = $makeAddress(['user' => ['address' => $profile], 'delivery' => ['courier' => array_merge($alternate,
    ['city' => 'Чернівці', 'street' => 'Головна', 'country' => 'Україна', 'state' => '', 'build' => '2-А', 'room' => '12B', 'zip' => '00001'])]]);
$html = $courier->renderWidget($state->getValue($instance)); $values = $inputs($html);
$check($values['delivery[courier][city]'] === 'Чернівці' && $values['delivery[courier][state]'] === ''
    && $values['delivery[courier][zip]'] === '00001', 'Widget prefers the saved courier address, including explicit empty fields, over the profile');
$check($values['delivery[courier][receiver]'] === 'other' && $values['delivery[courier][phone]'] === $alternate['phone']
    && str_contains($html, "otherReceiver === 'other'"), 'Widget restores receiver selection/contacts and compares the explicit radio value');
$rules = $courier->getValidationRules();
foreach (array_keys($values) as $name) {
    $field = str_replace(['][', '[', ']'], ['.', '.', ''], $name);
    $check(array_key_exists($field, $rules), 'Every actual widget input has a courier validation rule: ' . $name);
}
$roundtrip = $makeAddress();
$check($roundtrip->setOrderData(['delivery' => ['courier' => array_combine(
    array_map(static fn ($name) => substr($name, strlen('delivery[courier]['), -1), array_keys($values)), array_values($values))]])['success'] === true,
    'Rendered widget input names can be submitted back through the real setter');
$html = $courier->renderWidget($state->getValue($makeAddress(['delivery' => ['courier' => $legacy]])));
$check($inputs($html)['delivery[courier][city]'] === 'Львів' && $inputs($html)['delivery[courier][room]'] === '12B', 'Widget restores legacy recipient aliases');
$payload = '"><svg onload=alert(1)>';
$html = $courier->renderWidget(['delivery' => ['courier' => ['city' => $payload, 'room' => ['bad'], 'receiver' => ['bad']]]]);
$check(!str_contains($html, $payload) && str_contains($html, '&lt;svg') && $inputs($html)['delivery[courier][room]'] === '',
    'Widget escapes stored address text and safely renders malformed legacy containers');
$self = $inputs($courier->renderWidget(['delivery' => ['courier' => ['receiver' => 'self']]]));
$check($self['delivery[courier][receiver]'] === 'self', 'Widget restores self recipient without a truthy string showing other contacts');

foreach (['uk', 'ru', 'en', 'de', 'fr', 'pl'] as $locale) {
    $labels = require $package . '/lang/' . $locale . '/global.php';
    foreach (['delivery_country', 'delivery_state', 'delivery_postal_code'] as $key) {
        $check(isset($labels[$key]) && $labels[$key] !== '', 'Address label exists for ' . $locale . '.' . $key);
    }
}
$uk = require $package . '/lang/uk/global.php'; $ru = require $package . '/lang/ru/global.php';
foreach (['delivery_country', 'delivery_state', 'delivery_postal_code'] as $key) { $check($uk[$key] === $ru[$key], 'New ru address text follows Ukrainian'); }

echo "Passed $checks courier address checks (actual Courier/setter/final/Blade, SQLite; no site/provider calls).\n";
