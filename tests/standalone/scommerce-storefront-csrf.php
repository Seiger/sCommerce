<?php

// Real route registration/router and middleware, synthetic Evo sessions; no CMS, HTTP or database.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/bootstrap.php';

use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Events\Dispatcher;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Facade;
use Seiger\sCommerce\Http\Middleware\VerifyStorefrontCsrfToken;

/** Resolve only the isolated router configuration. @since 1.5.0 */
function config($key = null, $default = null) { return Container::getInstance()->make('config')->get($key, $default); }

/** Supply only the friendly URL default used during route registration. @since 1.5.0 */
function evo() { return Container::getInstance(); }

/** Provide only fixture defaults for Evo's configuration calls. @since 1.5.0 */
$app = new class extends Container {
    /** No site configuration is read by this fixture. @since 1.5.0 */
    public function getConfig($key, $default = null) { return $default; }
};
Container::setInstance($app);
Facade::setFacadeApplication($app);
$app->instance('config', new Repository(['seiger' => ['settings' => ['sCommerce' => ['basic' => ['friendlyUrlSuffix' => '.html']]]]]));
$router = new Router(new Dispatcher($app), $app);
$app->instance('router', $router);
$app->bind(\Illuminate\Routing\Contracts\CallableDispatcher::class, \Illuminate\Routing\CallableDispatcher::class);
// Evo's web session layer populates $_SESSION before the package guard. Here each
// request supplies that session explicitly; no real session cookie/store is opened.
$router->middlewareGroup('web', []);
require dirname(__DIR__, 2) . '/src/Http/routes.php';

$checks = 0;
$check = static function (bool $condition, string $message) use (&$checks): void {
    if (!$condition) { throw new RuntimeException($message); }
    $checks++;
};
$mutations = 0;
$callbacks = 0;
$paths = [];
foreach ($router->getRoutes() as $route) {
    $browser = str_starts_with($route->uri(), 'scommerce/');
    $middleware = $route->gatherMiddleware();
    $check(in_array(VerifyStorefrontCsrfToken::class, $middleware, true) === $browser, 'Only browser mutations use the package CSRF guard.');
    if ($browser) {
        $check(array_search('web', $middleware, true) < array_search(VerifyStorefrontCsrfToken::class, $middleware, true), 'The session layer precedes CSRF.');
        $check($route->methods() === ['POST'], 'Browser mutation routes remain POST-only.');
        $paths[] = '/' . str_replace('{method?}', 'cash', $route->uri());
        // Replace only the domain handler: dispatch still runs the actual registered
        // route and production middleware. Any handler execution is a side effect.
        $route->uses(static function () use (&$mutations): Response {
            $mutations++;
            $_SESSION['sCart'] = ['changed'];
            $_SESSION['sCheckout'] = ['changed'];
            $_SESSION['sWishlist'] = ['changed'];
            return new Response('saved');
        });
    } else {
        $route->uses(static function () use (&$callbacks): Response { $callbacks++; return new Response('callback'); });
    }
}
$check(count($paths) === 18, 'All nine browser actions, with and without suffix, are covered.');
$paths[] = '/scommerce/pay-order'; // Exercise the optional method parameter too.
$token = str_repeat('session-a-', 4);

// One process per session scenario: EvoSessionProxy deliberately initializes once
// per HTTP request. Only its helper files are loaded; the CMS is never bootstrapped.
if (($argv[1] ?? '') === '--session') {
    $scenario = $argv[2] ?? 'valid';
    if (!in_array($scenario, ['valid', 'missing', 'rotated'], true)) { throw new RuntimeException('Unknown session scenario.'); }
    $core = dirname(getenv('SCOMMERCE_TEST_AUTOLOAD') ?: dirname(__DIR__, 2) . '/vendor/autoload.php', 2);
    require $core . '/functions/laravel.php';
    require $core . '/functions/session_proxy.php';
    if (!class_exists('Str')) { class_alias(\Illuminate\Support\Str::class, 'Str'); }
    $app->make('config')->set('session', [
        'driver' => 'array', 'cookie' => 'scommerce_csrf_fixture', 'lifetime' => 120,
        'lottery' => [0, 100], 'expire_on_close' => false, 'path' => '/', 'domain' => null,
        'secure' => false, 'http_only' => true, 'same_site' => 'lax',
    ]);
    $manager = new \Illuminate\Session\SessionManager($app);
    $app->instance('session', $manager);
    $app->instance(\Illuminate\Session\SessionManager::class, $manager);
    $store = $manager->driver();
    $store->start();
    $store->put('_token', $scenario === 'rotated' ? 'rotated-session-token' : $token);
    $store->save();
    $sessionId = $store->getId();
    $temporary = sys_get_temp_dir() . '/scommerce-csrf-session-' . bin2hex(random_bytes(8));
    mkdir($temporary, 0700);
    session_save_path($temporary);
    $_SESSION = [];
    $_COOKIE = []; // Prevent the proxy from inspecting any real legacy session cookie.
    $router->middlewareGroup('web', [\Illuminate\Session\Middleware\StartSession::class, \EvolutionCMS\Middleware\SessionProxy::class]);
    $request = Request::create($paths[0], 'POST', $scenario === 'missing' ? [] : ['_token' => $token], [$store->getName() => $sessionId]);
    try {
        $response = $router->dispatch($request);
        $check($response->getStatusCode() === ($scenario === 'valid' ? 200 : 403), 'Actual StartSession + Evo SessionProxy enforce the expected token outcome.');
        $check($mutations === ($scenario === 'valid' ? 1 : 0), 'Actual session middleware still refuses before the handler.');
        $check(csrf_token() === $store->get('_token'), 'The core Blade helper and guard use the same proxy session token.');
        $check($scenario === 'valid' || !isset($store->all()['sCart']), 'Refused requests leave the persisted cart unchanged.');
        if ($scenario === 'valid') {
            $router->getRoutes()->refreshNameLookups();
            $app->instance('url', new \Illuminate\Routing\UrlGenerator($router->getRoutes(), $request));
            \Seiger\sCommerce\Facades\sWishlist::swap(new class {
                /** Render no products and never load a wishlist database. @since 1.5.0 */
                public function getWishlist(): array { return []; }
            });
            $compiler = new \Illuminate\View\Compilers\BladeCompiler(new \Illuminate\Filesystem\Filesystem(), $temporary);
            foreach (['global', 'cart', 'wishlist'] as $view) {
                $compiled = $compiler->compileString(file_get_contents(dirname(__DIR__, 2) . '/views/scripts/' . $view . '.blade.php'));
                ob_start();
                try { eval('?>' . $compiled); $rendered = ob_get_contents(); } finally { ob_end_clean(); }
                $check(!str_contains($rendered, '@json(') && !str_contains($rendered, '<?php'), 'Real Blade compilation leaves no PHP/directive source in the script.');
                if ($view !== 'wishlist') {
                    $check(str_contains($rendered, json_encode(csrf_token())), 'Real Blade rendering embeds the proxy session token as a JS string.');
                }
            }
        }
    } finally {
        session_write_close();
        foreach (glob($temporary . '/sess_*') as $file) { unlink($file); }
        rmdir($temporary);
    }
    echo "Passed {$scenario} session integration ({$checks} checks; array store and temporary native session only).\n";
    exit;
}

$makeRequest = static function (string $path, string $kind, array $body = [], array $headers = []) use ($token): Request {
    $request = $kind === 'json'
        ? Request::create($path, 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'], json_encode($body, JSON_THROW_ON_ERROR))
        : Request::create($path, 'POST', $body);
    foreach ($headers as $name => $value) { $request->headers->set($name, $value); }
    return $request;
};

foreach ([[], ['webValidated' => true, 'webInternalKey' => 7], ['mgrValidated' => true]] as $identity) {
    foreach ($paths as $path) {
        foreach (['form', 'json'] as $kind) {
            foreach ([[], ['_token' => ''], ['_token' => 'another-session'], ['_token' => [$token]], ['_token' => null],
                ['_token' => true], ['_token' => 123], ['_token' => ['nested' => $token]]] as $body) {
                $_SESSION = $identity + ['_token' => $token, 'sCart' => [1], 'sCheckout' => ['started' => true], 'sWishlist' => [2]];
                $before = $_SESSION;
                $calls = $mutations;
                $response = $router->dispatch($makeRequest($path, $kind, $body));
                $check($response->getStatusCode() === 403 && json_decode($response->getContent(), true)['error_code'] === 'csrf_token_mismatch', 'Malformed, missing or stale tokens return a stable JSON 403.');
                $check($mutations === $calls && $_SESSION === $before, 'Refusal does not execute the handler or change any session state.');
                $check(str_contains($response->headers->get('Cache-Control'), 'no-store'), 'Refusals cannot be cached.');
            }
            foreach ([['_token' => $token], []] as $body) {
                $_SESSION = $identity + ['_token' => $token];
                $calls = $mutations;
                $response = $router->dispatch($makeRequest($path, $kind, $body, $body ? [] : ['X-CSRF-TOKEN' => $token]));
                $check($response->getStatusCode() === 200 && $mutations === $calls + 1, 'Valid form/JSON body and header tokens execute the handler exactly once.');
            }
        }
    }
}

foreach ([null, '', [], 123, false] as $sessionToken) {
    $_SESSION = ['_token' => $sessionToken];
    $before = $_SESSION;
    $calls = $mutations;
    $response = $router->dispatch($makeRequest($paths[0], 'form', ['_token' => $token]));
    $check($response->getStatusCode() === 403 && $mutations === $calls && $_SESSION === $before, 'An absent/invalid session token fails without generating or changing it.');
}
foreach (['query', 'cookie', 'ajax-only', 'stale-body', 'null-body', 'stale-header'] as $source) {
    $_SESSION = ['_token' => $token];
    $body = match ($source) { 'stale-body' => ['_token' => 'old'], 'null-body' => ['_token' => null], default => [] };
    $headers = match ($source) {
        'stale-body', 'null-body' => ['X-CSRF-TOKEN' => $token],
        'stale-header' => ['X-CSRF-TOKEN' => 'old'],
        'ajax-only' => ['X-Requested-With' => 'XMLHttpRequest'],
        default => [],
    };
    $request = $makeRequest($paths[0] . ($source === 'query' ? '?_token=' . urlencode($token) : ''), 'form', $body, $headers);
    if ($source === 'cookie') { $request->cookies->set('_token', $token); }
    $calls = $mutations;
    $response = $router->dispatch($request);
    $check($response->getStatusCode() === 403 && $mutations === $calls, 'Query/cookie/AJAX headers cannot authorize requests or override malformed body tokens.');
}

// A genuinely expired token is still invalid even if it came from this session earlier.
$_SESSION = ['_token' => 'rotated-session-token'];
$calls = $mutations;
$check($router->dispatch($makeRequest($paths[0], 'form', ['_token' => $token]))->getStatusCode() === 403 && $mutations === $calls, 'Session token rotation invalidates the previous token.');

// Provider callback routes retain their own authentication boundary, with no browser token.
$_SESSION = [];
foreach (['/payment-callback', '/payment-callback/cash', '/payment-callback/cash/fixture'] as $path) {
    foreach (['GET', 'POST'] as $method) {
        $before = $callbacks;
        $check($router->dispatch(Request::create($path, $method))->getStatusCode() === 200 && $callbacks === $before + 1, 'Both real callback routes remain reachable without a browser token.');
    }
}
echo "Passed {$checks} storefront CSRF checks (real router; no site or database).\n";
