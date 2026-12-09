<?php
// Actual registered routes, CSRF and customer projection over isolated checkout fixtures.
/** Resolve only fixture package configuration. @since 1.5.0 */
function config($key, $default = null) { return app('config')->get($key, $default); }
/** Return real JSON responses without a CMS response factory. @since 1.5.0 */
function response() { return new class { /** Preserve production handler status/body. @since 1.5.0 */ public function json($data, $status = 200) { return new Illuminate\Http\JsonResponse($data, $status); } }; }
ob_start(); try { require __DIR__ . '/scommerce-checkout-submissions.php'; } finally { ob_end_clean(); }

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Facade;

$migration->up(); $checks = 0;
$app['cache']->store()->clear(); $shop->config['orders.rate_limit'] = 1;
$app['config']->set('seiger.settings.sCommerce.basic.friendlyUrlSuffix', '.html');
$router = new Illuminate\Routing\Router(new Illuminate\Events\Dispatcher($app), $app);
$app->instance('router', $router); Facade::clearResolvedInstance('router');
$app->bind(Illuminate\Routing\Contracts\CallableDispatcher::class, Illuminate\Routing\CallableDispatcher::class);
/** Keep only the web bootstrap inert; real package CSRF still runs. @since 1.5.0 */
final class SubmissionWebFixture { /** Forward this already isolated request. @since 1.5.0 */ public function handle($request, $next) { return $next($request); } }
$router->aliasMiddleware('web', SubmissionWebFixture::class);
require $package . '/src/Http/routes.php';
$http = static function (string $path, ?string $operation, array $body = [], bool $csrf = true) use ($app, $router, $newCheckout): object {
    $_SESSION['_token'] = 'http-fixture-owner';
    $request = Request::create($path, 'POST', $body);
    if ($operation !== null) { $request->headers->set('Idempotency-Key', $operation); }
    if ($csrf) { $request->headers->set('X-CSRF-TOKEN', $_SESSION['_token']); }
    $app->instance('request', $request); $app->instance(Seiger\sCommerce\Checkout\sCheckout::class, $newCheckout()); Facade::clearResolvedInstance(Seiger\sCommerce\Checkout\sCheckout::class);
    return $router->dispatch($request);
};
$response = $http('/scommerce/process-order', $operation = $key()); $first = $response->getData(true);
$check($response->getStatusCode() === 200 && $first['success'], 'Keyed checkout runs through real registered route/CSRF: ' . $response->getStatusCode() . ' ' . $response->getContent());
$id = $first['order']['id'];
$check(!isset($first['order']['meta'], $first['order']['manager_notes'], $first['order']['history']), 'Creator uses the customer order projection');
$shop->config['orders.rate_limit'] = 1;
$replayed = $http('/scommerce/process-order.html', $operation); $body = $replayed->getData(true);
$check($replayed->getStatusCode() === 200 && $body['idempotent_replay'] && $body['order']['id'] === $id, 'Suffixed route replays even at the order rate limit');
$check(!isset($body['order']['meta'], $body['order']['manager_notes'], $body['order']['history']), 'Replay retains the customer projection');
$check($http('/scommerce/process-order', $key())->getStatusCode() === 429, 'New keyed request still observes rate limiting');
$shop->config['orders.rate_limit'] = 0;
$check($http('/scommerce/process-order', $operation, ['changed' => 1])->getStatusCode() === 409, 'Key conflict has a real HTTP 409');
$check($http('/scommerce/process-order', 'bad')->getStatusCode() === 422, 'Malformed key has a real HTTP 422');
$check($http('/scommerce/process-order', $operation, [], false)->getStatusCode() === 403, 'Known replay key never bypasses CSRF');
$quick = $http('/scommerce/quick-order', $operation = $key(), ['productId' => 1, 'email' => 'quick@shop.test'])->getData(true);
$repeat = $http('/scommerce/quick-order.html', $operation, ['email' => 'quick@shop.test', 'productId' => 1])->getData(true);
$check($quick['success'] && $repeat['order']['id'] === $quick['order']['id'], 'Quick-route aliases share canonical-input replay protection');
$check($http('/scommerce/process-order', null)->getStatusCode() === 200, 'Legacy route remains available without a key');
$app['cache']->store()->clear(); $shop->config['orders.rate_limit'] = 1;
$invalid = $http('/scommerce/quick-order', $key(), ['productId' => 1])->getData(true);
$check(!$invalid['success'] && !isset($invalid['order']), 'An invalid quick intent produces no order');
$check($http('/scommerce/process-order', $key())->getStatusCode() === 429, 'Invalid new keyed intents also consume quota and bound receipt accumulation');
echo "Passed $checks checkout replay HTTP checks (actual routes/CSRF/customer projection; no site DB).\n";
