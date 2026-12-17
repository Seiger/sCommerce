<?php
// Render the actual manager order template using the established isolated SQLite/Blade fixture.
ob_start(); try { require __DIR__ . '/scommerce-bulk-menu.php'; } finally { ob_end_clean(); }

use Seiger\sCommerce\Models\sOrder;

$checks = 0;
$payload = '<svg onload=alert(42)>';
$order = (new sOrder())->forceFill([
    'status' => sOrder::ORDER_STATUS_NEW, 'payment_status' => sOrder::PAYMENT_STATUS_PENDING,
    'currency' => 'UAH', 'cost' => 0, 'user_info' => ['first_name' => 'Fixture'], 'products' => [],
    'payment_info' => [], 'delivery_info' => ['method' => 'courier', 'cost' => 0,
        'courier' => ['city' => $payload, $payload => 'label', 'nested' => ['street' => $payload, 'name' => 'Київ'], 'flag' => true]],
    'manager_notes' => [], 'history' => [],
]);
$html = $view->file(__DIR__ . '/fixtures/scommerce-new-order.blade.php', ['item' => $order, 'domains' => null, 'payment' => false, 'delivery' => ['title' => 'Courier']])->render();
$check(!str_contains($html, $payload) && str_contains($html, '&lt;svg onload=alert(42)&gt;'), 'Actual manager Blade escapes arbitrary address values and labels');
$check(str_contains($html, 'Київ') && str_contains($html, 'true'), 'Nested legacy values render as escaped text without a TypeError');
preg_match_all('/(?:href|action|data-url)="([^"]+)"/', $html, $urls);
$modulePath = '/manager/modules/' . md5('sCommerce');
$check(str_contains($html, 'action="' . $modulePath) && str_contains($html, 'href="' . $modulePath), 'Actual Blade uses the manager route for form and navigation');
$check(!str_contains(implode(' ', $urls[1]), '_token') && str_contains($html, 'name="_token"'), 'CSRF is in the form body only');
class_alias(Illuminate\Support\Facades\View::class, 'View');
$shop = $app->make('sCommerce');
$builtIn = $shop->tabRender('products', null, ['get' => 'orders']);
$extension = $shop->tabRender('thirdParty', null, ['get' => 'orders']);
$check(str_contains($builtIn, 'href="' . $modulePath) && str_contains($builtIn, '&amp;get=products"'), 'Built-in tab is a GET link');
$check(str_contains($extension, 'href="#"') && str_contains($extension, 'submitManagerAction(this.dataset.url)')
    && str_contains($extension, '&amp;get=thirdParty"'), 'Extension tab opens only on explicit POST');
$adapter = $view->make('sCommerce::scripts.managerTabs')->render();
$check(str_contains(str_replace('\/', '/', $adapter), $modulePath) && !str_contains($adapter, 'test-bulk-token'), 'Tab adapter renders only the public route');
$order->delivery_info = ['method' => ['invalid'], 'cost' => 0];
$html = $view->file(__DIR__ . '/fixtures/scommerce-new-order.blade.php', ['item' => $order, 'domains' => null, 'payment' => false, 'delivery' => ['title' => 'Legacy']])->render();
$check(str_contains($html, 'Legacy'), 'Malformed legacy method shape does not index the address with an array');
echo "Passed $checks delivery render checks (actual manager Blade; no site bootstrap).\n";
