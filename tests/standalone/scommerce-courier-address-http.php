<?php

// Actual form/JSON setter and order routes, with the isolated Courier/Blade fixture.
/** Resolve route configuration without bootstrapping the CMS. @since 1.5.0 */
function config($key, $default = null) { return app('config')->get($key, $default); }
/** Return the real JSON response used by storefront routes. @since 1.5.0 */
function response() { return new class { /** Preserve route payload/status. @since 1.5.0 */ public function json($data, $status = 200) { return new Illuminate\Http\JsonResponse($data, $status); } }; }
ob_start(); try { require __DIR__ . '/scommerce-courier-address.php'; } finally { ob_end_clean(); }

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Facade;
use Seiger\sCommerce\Checkout\sCheckout;
use Seiger\sCommerce\Models\sOrder;

/** Only CMS session bootstrap is inert; package CSRF and route handlers remain real. @since 1.5.0 */
final class CourierWebFixture
{
    /** Forward the already isolated request. @since 1.5.0 */
    public function handle($request, $next) { return $next($request); }
}
$checks = 0; $_SESSION = ['_token' => 'courier-http-token'];
$app['config']->set('seiger.settings.sCommerce.basic.friendlyUrlSuffix', '.html');
$router = new Illuminate\Routing\Router(new Illuminate\Events\Dispatcher($app), $app);
$app->instance('router', $router); Facade::clearResolvedInstance('router');
$app->bind(Illuminate\Routing\Contracts\CallableDispatcher::class, Illuminate\Routing\CallableDispatcher::class);
$router->aliasMiddleware('web', CourierWebFixture::class);
require $package . '/src/Http/routes.php';
$httpCourier = static function (string $path, array $data, bool $json = false, bool $csrf = true) use ($app, $router, $makeAddress): object {
    $request = $json ? Request::create($path, 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'], json_encode($data)) : Request::create($path, 'POST', $data);
    if ($csrf) { $request->headers->set('X-CSRF-TOKEN', $_SESSION['_token']); }
    $app->instance('request', $request); $app->instance(sCheckout::class, $makeAddress($_SESSION['sCheckout'] ?? []));
    Facade::clearResolvedInstance(sCheckout::class);
    $result = $router->dispatch($request);
    return $result;
};
$address = ['city' => 'Київ', 'street' => 'Лесі Українки', 'country' => 'Україна', 'state' => 'Київська область',
    'zip' => '01001', 'room' => '12B', 'build' => '101', 'receiver' => 'other', 'first_name' => 'Олена', 'last_name' => 'Коваль',
    'phone' => '+380 (50) 123-45-67', 'time' => '09:05'];
$first = $httpCourier('/scommerce/set-order-data', ['delivery' => ['method' => 'courier', 'courier' => $address]], true)->getData(true);
$check($first['success'] && $sameAddress($first['delivery']['courier'], $address) && $first['delivery']['cost'] == 12, 'JSON route retains full Unicode address, receiver, time, apartment and zero-prefixed zip');
$updated = $httpCourier('/scommerce/set-order-data.html', ['delivery' => ['courier' => ['room' => '101', 'zip' => '00012', 'state' => '']]])->getData(true);
$check($updated['success'] && $updated['delivery']['courier']['room'] === '101' && $updated['delivery']['courier']['zip'] === '00012'
    && $updated['delivery']['courier']['state'] === '', 'Suffixed form route preserves text numbers and allows clearing optional fields');
$before = $_SESSION['sCheckout'];
$bad = $httpCourier('/scommerce/set-order-data', ['delivery' => ['courier' => ['time' => '25:00']]], true);
// Existing setter route returns its array at HTTP 200; business validation uses success=false.
$check($bad->getStatusCode() === 200 && !$bad->getData(true)['success']
    && isset($bad->getData(true)['messages']['delivery[courier][time]']) && $_SESSION['sCheckout'] === $before,
    'Invalid schedule preserves the existing HTTP response contract without state writes: ' . json_encode([$bad->getStatusCode(), $bad->getData(true), $_SESSION['sCheckout'] === $before]));
$denied = $httpCourier('/scommerce/set-order-data', ['delivery' => ['courier' => ['room' => 'FORGED']]], true, false);
$check($denied->getStatusCode() === 403 && $_SESSION['sCheckout'] === $before, 'Courier data remains protected by storefront CSRF');
$count = sOrder::query()->count();
$saved = $httpCourier('/scommerce/process-order', [])->getData(true);
$check($saved['success'] && sOrder::query()->count() === $count + 1 && $saved['order']['delivery_info']['courier']['zip'] === '00012'
    && $saved['order']['delivery_info']['courier']['room'] === '101' && $saved['order']['delivery_info']['courier']['receiver'] === 'other'
    && $saved['order']['delivery_info']['courier']['phone'] === $address['phone'], 'Actual final HTTP order stores exactly the accepted address and alternate recipient');

echo "Passed $checks courier HTTP checks (actual JSON/form/setter/final/CSRF routes; SQLite).\n";
