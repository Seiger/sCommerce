<?php
// Actual storefront delivery endpoints and CSRF over the isolated delivery fixture.
/** Resolve fixture package configuration without CMS bootstrap. @since 1.5.0 */
function config($key, $default = null) { return app('config')->get($key, $default); }
/** Return actual JSON responses used by the registered endpoint. @since 1.5.0 */
function response() { return new class { /** Preserve endpoint response data/status. @since 1.5.0 */ public function json($data, $status = 200) { return new Illuminate\Http\JsonResponse($data, $status); } }; }
ob_start(); try { require __DIR__ . '/scommerce-delivery-input.php'; } finally { ob_end_clean(); }

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Facade;
use Seiger\sCommerce\Checkout\sCheckout;

$checks = 0; $_SESSION = ['_token' => 'delivery-http-token'];
$app['config']->set('seiger.settings.sCommerce.basic.friendlyUrlSuffix', '.html');
$router = new Illuminate\Routing\Router(new Illuminate\Events\Dispatcher($app), $app);
$app->instance('router', $router); Facade::clearResolvedInstance('router');
$app->bind(Illuminate\Routing\Contracts\CallableDispatcher::class, Illuminate\Routing\CallableDispatcher::class);
/** Keep only CMS session bootstrap inert while package CSRF runs. @since 1.5.0 */
final class DeliveryWebFixture { /** Forward the already isolated request. @since 1.5.0 */ public function handle($request, $next) { return $next($request); } }
$router->aliasMiddleware('web', DeliveryWebFixture::class);
require $package . '/src/Http/routes.php';
$http = static function (string $path, array $data, bool $json = false, bool $csrf = true) use ($app, $router, $make): object {
    $request = $json ? Request::create($path, 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'], json_encode($data)) : Request::create($path, 'POST', $data);
    if ($csrf) { $request->headers->set('X-CSRF-TOKEN', $_SESSION['_token']); }
    $app->instance('request', $request); $app->instance(sCheckout::class, $make($_SESSION['sCheckout'] ?? [])); Facade::clearResolvedInstance(sCheckout::class);
    return $router->dispatch($request);
};
$first = $http('/scommerce/set-order-data', ['delivery' => ['method' => 'alpha', 'alpha' => ['city' => 'Київ', 'trackingNumber' => 'FORGED'], 'cost' => -500]], true)->getData(true);
$check($first['success'] && $first['delivery'] == ['method' => 'alpha', 'alpha' => ['city' => 'Київ'], 'cost' => 7], 'JSON endpoint admits address and rejects client state/cost');
$partial = $http('/scommerce/set-order-data.html', ['delivery' => ['alpha' => ['city' => 'Львів']]])->getData(true);
$check($partial['delivery']['alpha']['city'] === 'Львів', 'Suffixed form endpoint validates a method-less update');
$snapshot = $_SESSION['sCheckout'];
$invalid = $http('/scommerce/set-order-data', ['delivery' => ['alpha' => ['city' => []]]], true)->getData(true);
$check(!$invalid['success'] && $_SESSION['sCheckout'] === $snapshot, 'Actual endpoint does not store a malformed JSON address');
$refused = $http('/scommerce/set-order-data', ['delivery' => ['method' => 'beta']], false, false);
$check($refused->getStatusCode() === 403 && $_SESSION['sCheckout'] === $snapshot, 'Delivery updates require CSRF before any session mutation');
$switched = $http('/scommerce/set-order-data', ['delivery' => ['method' => 'beta', 'beta' => ['city' => 'Чернівці']]])->getData(true);
$check($switched['success'] && !isset($switched['delivery']['alpha']) && $switched['delivery']['cost'] === 3, 'Actual route switch discards inactive method data and recomputes quote');
$saved = $http('/scommerce/process-order', [])->getData(true);
$check($saved['success'] && (float)$saved['order']['cost'] === 28.0 && !isset($saved['order']['delivery_info']['tracking']), 'Final HTTP submit uses server cost and the cleaned method DTO');
echo "Passed $checks delivery HTTP checks (actual setter/process routes/CSRF; fake providers, SQLite).\n";
