<?php

// Exercise Evo's real module registration, router, manager gate, CSRF and module ACL without a site.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

use EvolutionCMS\Core;
use EvolutionCMS\Extensions\Router;
use EvolutionCMS\Middleware\Manager;
use EvolutionCMS\Middleware\VerifyCsrfToken;
use Illuminate\Container\Container;
use Illuminate\Events\Dispatcher;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Facade;
use Seiger\sCommerce\Services\ManagerAccess;
use Seiger\sCommerce\Services\ManagerUrl;

function is_cli() { return false; }
function evo() { return Container::getInstance(); }
function request() { return evo()->make('request'); }
function response($content, $status) { return new Response($content, $status); }
function config($key, $default = null) { return $default; }

require __DIR__ . '/bootstrap.php';

define('IN_MANAGER_MODE', true);
define('EVO_MANAGER_URL', 'https://shop.test/sub/admin/');
define('EVO_CORE_PATH', sys_get_temp_dir() . '/manager-route-' . bin2hex(random_bytes(8)) . '/');
$dir = EVO_CORE_PATH . 'custom/config/seiger/settings';
mkdir($dir, 0700, true);
touch($dir . '/sCommerce.php');
file_put_contents($dir . '/extension.php', '<?php return new \Illuminate\Http\Response("extension");');
register_shutdown_function(static function () use ($dir) {
    unlink($dir . '/sCommerce.php');
    unlink($dir . '/extension.php');
    for ($i = 0; $i < 5; ++$i) { rmdir($dir); $dir = dirname($dir); }
});

class RoutingLog
{
    public static array $entries = [];
    public function initAndWriteLog(...$args) { self::$entries[] = [request()->getRequestUri(), $args]; }
}
class_alias(RoutingLog::class, EvolutionCMS\Legacy\LogHandler::class);
class_alias(EvolutionCMS\Facades\ManagerTheme::class, 'ManagerTheme');
$app = new class extends Container {
    public array $modulesFromFile = [];
    public array $permissions = ['access_permissions', 'exec_module', 'settings'];
    public int $extensions = 0;
    public function getLoginUserID($context) { return 42; }
    public function hasPermission($name, $context = '') { return in_array($name, $this->permissions, true); }
    public function invokeEvent($name, $data = []) {
        if ($name === 'sCommerceManagerAddTabEvent') {
            ++$this->extensions;
            return [['handler' => EVO_CORE_PATH . 'custom/config/seiger/settings/extension.php']];
        }
        return [];
    }
};
Container::setInstance($app);
Facade::setFacadeApplication($app);
$events = new Dispatcher($app);
$router = new Router($events, $app);
$app->instance('events', $events);
$app->instance('router', $router);
$app->instance('translator', new Illuminate\Translation\Translator(new Illuminate\Translation\ArrayLoader(), 'en'));
$app->instance('sCommerce', new Seiger\sCommerce\sCommerce());
$app->instance('ManagerTheme', new class {
    public function getActionId() { return null; }
    public function isAuthManager() { return !empty($_SESSION['mgrValidated']); }
    public function hasManagerAccess() { return true; }
    public function renderLoginPage() { return new Response('Login', 401); }
    public function getLexicon($key) { return $key; }
    public function saveAction($id) { if ($id !== 112) { throw new RuntimeException('Wrong module action'); } }
});
Illuminate\Support\Facades\Response::swap(new class {
    public function make(...$args) { return new Response(...$args); }
});
$_SESSION = ['mgrRole' => 2, 'mgrValidated' => true, '_token' => 'fixture-token', 'mgrUsrConfigSet' => ['manager_language' => 'uk']];
$core = (new ReflectionClass(Core::class))->newInstanceWithoutConstructor();
$provider = new Seiger\sCommerce\sCommerceServiceProvider($core);
(new ReflectionMethod($provider, 'registerModule'))->invoke($provider);
$app->modulesFromFile = $core->modulesFromFile;
$router->middlewareGroup('mgr', [VerifyCsrfToken::class, Manager::class]);
$router->get('/', static fn () => 'legacy')->middleware('mgr');
$check = static function ($ok, $message) {
    if (!$ok) { throw new RuntimeException($message); }
};
$id = md5('sCommerce');
$url = $app->make('sCommerce')->moduleUrl();
$check($url === '/sub/admin/modules/' . $id . '?id=' . $id, 'Manager URL uses the configured base path');
$check(ManagerUrl::base(true) === 'https://shop.test' . $url, 'Absolute manager link');
$check(isset($app->modulesFromFile[$id]['properties']['routes']), 'Routed module registered');
$send = static function ($query, $method = 'GET', $body = [], $headers = []) use ($app, $router, $url) {
    $path = $query === 'legacy' ? '/sub/admin/?a=112' : $url . '&get=' . $query;
    $request = Request::create('https://shop.test' . $path, $method, $body, [], [], $headers + [
        'SCRIPT_NAME' => '/sub/admin/index.php', 'SCRIPT_FILENAME' => '/site/sub/admin/index.php',
    ]);
    $app->instance(Request::class, $request);
    $app->alias(Request::class, 'request');
    return $router->dispatch($request);
};
$check($send('legacy')->getStatusCode() === 403, 'Legacy action requires a token');
$read = 'getCurrencyItem';
$_SESSION['mgrValidated'] = false;
$check($send($read)->getStatusCode() === 401, 'Manager authentication');
$_SESSION['mgrValidated'] = true;
if (class_exists(EvolutionCMS\Middleware\RoutingModuleAccess::class)) {
    $app->modulesFromFile[$id]['properties']['roles'] = [3];
    $check($send($read)->getStatusCode() === 403, 'Core file module role restriction');
    unset($app->modulesFromFile[$id]['properties']['roles']);
}
foreach (['access_permissions', 'exec_module', 'settings'] as $permission) {
    $saved = $app->permissions;
    $app->permissions = array_diff($saved, [$permission]);
    $check($send($read)->getStatusCode() === 403, 'Required permission ' . $permission);
    $app->permissions = $saved;
}
foreach ([...array_keys(ManagerAccess::ACTIONS), 'thirdParty', 'productForView'] as $action) {
    $check($send($action)->getStatusCode() === 405, 'GET denied for ' . $action);
}
foreach (['thirdParty', $read] as $action) {
    $check($send($action, 'POST')->getStatusCode() === 403, 'Missing token');
    $check($send($action, 'POST', ['_token' => 'wrong'])->getStatusCode() === 403, 'Wrong token');
    $check($send($action . '&_token=fixture-token', 'POST')->getStatusCode() === 403, 'Query-only token');
}
$check(!$app->extensions && !RoutingLog::$entries, 'Rejected requests did not reach module dispatch');
$check(ManagerUrl::redirect('&get=thirdParty&_token=fixture-token')->getTargetUrl() === $url, 'Legacy extension return falls back to module home');
$check($send($read . '&a=0')->getStatusCode() === 403, 'Legacy action parameter rejected');
$check($send($read)->getContent() === '{"success":0}', 'Token-free read reaches real JSON handler');
$check($send($read, 'POST', [], ['HTTP_X_CSRF_TOKEN' => 'fixture-token'])->getContent() === '{"success":0}', 'Header token');
$check($send('thirdParty', 'POST', ['_token' => 'fixture-token'])->getContent() === 'extension' && $app->extensions === 1, 'External handler requires a verified POST');
$redirect = $send($read . '&_token=fixture-token');
$check($redirect->getStatusCode() === 303 && $redirect->getTargetUrl() === $url . '&get=' . $read, 'Strip restored query credentials');
$back = '&get=products&search=A%26B&attribute_filters[color]=blue&_token=fixture-token';
$target = ManagerUrl::redirect('&get=product&i=5&back=' . rawurlencode($back) . '&a=112&_token=fixture-token')->getTargetUrl();
$check($target === $url . '&get=product&i=5&back=' . rawurlencode('&get=products&search=A%26B&attribute_filters%5Bcolor%5D=blue'), 'Clean nested return target preserves filters');
$check(count(RoutingLog::$entries) === 3 && !str_contains(json_encode(RoutingLog::$entries), 'fixture-token'), 'No credentials in manager log fixture');
echo "Passed manager routing checks with Evo middleware and synthetic session.\n";
