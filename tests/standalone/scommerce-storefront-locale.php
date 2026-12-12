<?php

// Run: php tests/standalone/scommerce-storefront-locale.php
// Real route registration, router and middleware with a synthetic sLang; no CMS, HTTP or database.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

/** Return the isolated container that stands in for the CMS. @since 1.5.0 */
function evo() { return Illuminate\Container\Container::getInstance(); }

require __DIR__ . '/bootstrap.php';

use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Events\Dispatcher;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Facade;
use Seiger\sCommerce\Http\Middleware\ApplyStorefrontLocale;
use Seiger\sCommerce\Http\Middleware\VerifyStorefrontCsrfToken;

define('EVO_BASE_URL', '/');

$app = new class extends Container {
    public array $settings = [];
    /** Read the synthetic CMS settings. @since 1.5.0 */
    public function getConfig($key, $default = null) { return $this->settings[$key] ?? $default; }
    /** Change a synthetic CMS setting for this request. @since 1.5.0 */
    public function setConfig($key, $value) { $this->settings[$key] = $value; }
    /** Read the application locale like the CMS core. @since 1.5.0 */
    public function getLocale() { return $this['config']->get('app.locale'); }
    /** Set the application locale like the CMS core. @since 1.5.0 */
    public function setLocale($locale) { $this['config']->set('app.locale', $locale); }
};
Container::setInstance($app);
Facade::setFacadeApplication($app);
$app->instance('config', new Repository(['seiger' => ['settings' => ['sCommerce' => ['basic' => ['friendlyUrlSuffix' => '.html']]]]]));
$router = new Router(new Dispatcher($app), $app);
$app->instance('router', $router);
$app->bind(\Illuminate\Routing\Contracts\CallableDispatcher::class, \Illuminate\Routing\CallableDispatcher::class);
$router->middlewareGroup('web', []);
require dirname(__DIR__, 2) . '/src/Http/routes.php';

// sLang 2.x maps locales to URL segments; this site uses custom segments for two of them.
$sLang = new class {
    public array $segments = ['sk' => 'sk', 'en' => 'english', 'uk' => 'ua'];
    /** Front-end languages; sk is the default. @since 1.5.0 */
    public function langFront(): array { return ['sk', 'en', 'uk']; }
    /** Map a URL segment to its locale. @since 1.5.0 */
    public function localeFromSegment(string $segment): ?string { return array_search($segment, $this->segments, true) ?: null; }
    /** Prefix a URL with the segment of a non-default locale. @since 1.5.0 */
    public function localizeGeneratedUrl(string $url, ?string $locale = null): string { return $locale === 'sk' ? $url : $url . $this->segments[$locale] . '/'; }
};
// sLang 1.x has neither segment maps nor URL localization: the segment is the locale.
$legacySLang = new class {
    /** Front-end languages; sk is the default. @since 1.5.0 */
    public function langFront(): array { return ['sk', ' en', 'uk', '']; }
};

$checks = 0;
$check = static function (bool $condition, string $message) use (&$checks): void {
    if (!$condition) { throw new RuntimeException($message); }
    $checks++;
};
$seen = null;
$paths = [];
foreach ($router->getRoutes() as $route) {
    $storefront = str_starts_with($route->uri(), 'scommerce/');
    $middleware = $route->gatherMiddleware();
    $check(in_array(ApplyStorefrontLocale::class, $middleware, true) === $storefront, 'Only storefront routes take the page locale.');
    if (!$storefront) {
        continue;
    }
    $check(array_search(VerifyStorefrontCsrfToken::class, $middleware, true) < array_search(ApplyStorefrontLocale::class, $middleware, true),
        'CSRF refusal precedes the locale switch.');
    $paths[] = '/' . str_replace('{method?}', 'cash', $route->uri());
    // Replace only the domain handler; the registered route and middleware still run.
    $route->uses(static function () use ($app, &$seen): Response {
        $seen = [$app->getLocale(), $app->getConfig('lang'), $app->getConfig('base_url')];
        return new Response('ok');
    });
}
$check(count($paths) === 18, 'All nine storefront actions, with and without suffix, are covered.');

$token = str_repeat('session-a-', 4);
$send = static function (string $path, array $headers = [], ?object $service = null, bool $active = true, ?string $bodyToken = null)
    use ($app, $router, $sLang, $token, &$seen): array {
    $app->settings = ['check_sLang' => $active, 'lang' => 'sk', 'base_url' => '/'];
    $app['config']->set('app.locale', 'sk');
    $app->instance('sLang', $service ?? $sLang);
    $_SESSION = ['_token' => $token];
    $seen = null;
    $request = Request::create('http://shop.test' . $path, 'POST', ['_token' => $bodyToken ?? $token]);
    foreach ($headers as $name => $value) { $request->headers->set($name, $value); }
    $status = $router->dispatch($request)->getStatusCode();
    return [$status, $seen ?? [$app->getLocale(), $app->getConfig('lang'), $app->getConfig('base_url')]];
};
$default = [200, ['sk', 'sk', '/']];
$english = [200, ['en', 'en', '/english/']];

foreach ($paths as $path) {
    $check($send($path) === $default, "No hint keeps the default language on {$path}");
    $check($send($path, ['X-sCommerce-Locale' => 'en']) === $english, "Header switches {$path} to English");
    $check($send($path, ['Referer' => 'http://shop.test/english/catalog/tour.html']) === $english, "Referer prefix switches {$path} to English");
}
$path = $paths[0];
$check($send($path, ['Referer' => 'https://SHOP.test/ua/']) === [200, ['uk', 'uk', '/ua/']], 'Referer host compares case-insensitively; custom segments map to locales');
$check($send($path, ['X-sCommerce-Locale' => 'uk', 'Referer' => 'http://shop.test/english/']) === [200, ['uk', 'uk', '/ua/']], 'Header wins over the Referer');
$check($send($path, ['X-sCommerce-Locale' => 'de', 'Referer' => 'http://shop.test/english/']) === $english, 'An unknown header falls back to the Referer');
foreach (['de', '../en', 'EN', 'english', ' ', 'en,uk'] as $value) {
    $check($send($path, ['X-sCommerce-Locale' => $value]) === $default, "Ignore header value '{$value}'");
}
foreach (['http://other.test/english/', '/english/', 'http://shop.test/catalog/tour.html', 'http://shop.test/', 'http://shop.test/en/',
             'http://shop.test/de/', 'not a url', 'http:///english/'] as $referer) {
    $check($send($path, ['Referer' => $referer]) === $default, "Ignore Referer '{$referer}'");
}
$check($send($path, ['Referer' => 'http://shop.test/sk/catalog/']) === $default, 'A default-language prefix keeps the default language');
$check($send($path, ['X-sCommerce-Locale' => 'en'], null, false) === $default, 'Do nothing when sLang is disabled');
$app->forgetInstance('sLang');
$check($send($path, ['X-sCommerce-Locale' => 'en'], new stdClass()) === $default, 'Do nothing without a usable sLang service');
$check($send($path, ['X-sCommerce-Locale' => 'en'], null, true, 'wrong-token') === [403, ['sk', 'sk', '/']],
    'A refused request never switches the locale');

$check($send($path, ['Referer' => 'http://shop.test/en/catalog/'], $legacySLang) === [200, ['en', 'en', '/']],
    'sLang 1.x: the segment is the locale and base_url is left to sLang');
$check($send($path, ['X-sCommerce-Locale' => 'en'], $legacySLang) === [200, ['en', 'en', '/']], 'sLang 1.x: front languages are trimmed');
$check($send($path, ['Referer' => 'http://shop.test/english/'], $legacySLang) === $default, 'sLang 1.x: an unknown segment is ignored');

echo "OK: {$checks} storefront locale checks; isolated router, synthetic sLang, no CMS database.\n";
