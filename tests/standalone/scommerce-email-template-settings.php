<?php
// Exercise the settings dispatch and its Blade dropdowns without booting a site.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
function evo() { return Illuminate\Container\Container::getInstance(); }
function request() { return evo()['request']; }
require __DIR__ . '/bootstrap.php';

use Illuminate\Container\Container;
use Illuminate\Events\Dispatcher;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Facade;
use Illuminate\View\Compilers\BladeCompiler;
use Illuminate\View\Engines\CompilerEngine;
use Illuminate\View\Engines\EngineResolver;
use Illuminate\View\Factory;
use Illuminate\View\FileViewFinder;
use Symfony\Component\Finder\SplFileInfo;

$app = new class extends Container {
    public function getLoginUserID($context) { return 1; }
    public function hasPermission($key, $context = '') { return in_array($key, ['exec_module', 'settings'], true); }
    public function getConfig($key, $default = null) { return $default; }
    public function invokeEvent($name, $params = []) { return []; }
};
Container::setInstance($app);
Facade::setFacadeApplication($app);
$app->instance('request', Request::create('/manager/?get=settings'));
$app->instance('translator', new Illuminate\Translation\Translator(new Illuminate\Translation\ArrayLoader(), 'en'));
$_SESSION = ['mgrValidated' => true];
define('IN_MANAGER_MODE', true);
class_alias(Illuminate\Support\Facades\File::class, 'File');
class_alias(Illuminate\Support\Facades\View::class, 'View');
class_alias(Seiger\sCommerce\Facades\sCommerce::class, 'sCommerce');
sCommerce::swap(new class {
    public function moduleUrl() { return '/manager/'; }
    public function config($key, $default = null) {
        return $key === 'notifications.email_template_admin_order' ? 'notifications/email/orders/paid.blade.php' : $default;
    }
});

$files = new class extends Filesystem {
    public ?string $separator = null;
    public function allFiles($directory, $hidden = false) {
        $files = parent::allFiles($directory, $hidden);
        if ($this->separator === null) { return $files; }
        // Exercise both Finder path conventions on every CI host.
        $convert = fn ($path) => str_replace(['/', '\\'], $this->separator, $path);
        return array_map(fn ($file) => new SplFileInfo(
            $file->getPathname(), $convert($file->getRelativePath()), $convert($file->getRelativePathname())
        ), $files);
    }
};
$app->instance('files', $files);
$root = sys_get_temp_dir() . '/scommerce-email-settings-' . bin2hex(random_bytes(8));
define('EVO_CORE_PATH', $root . '/');
$package = dirname(__DIR__, 2);
$files->makeDirectory($root, 0700);
try {
    foreach (['custom/config/seiger/settings/sCommerce.php', 'views/notifications/email/orders/paid.blade.php',
        'views/notifications/email/orders/layout.blade.php', 'views/notifications/email/notes.txt',
        'views/notifications/email-old/ignored.blade.php', 'extra/notifications/email/customer.blade.php'] as $path) {
        $files->ensureDirectoryExists(dirname("$root/$path"));
        $files->put("$root/$path", '');
    }
    // Render only the actual settings partial in place of the outer manager layout.
    $files->copy($package . '/views/partials/settingsNotificationsEmailConfiguration.blade.php', "$root/views/index.blade.php");
    $compiler = new BladeCompiler($files, "$root/cache");
    $compiler->directive('svg', static fn () => '');
    $engines = new EngineResolver();
    $engines->register('blade', fn () => new CompilerEngine($compiler, $files));
    $finder = new FileViewFinder($files, ["$root/views", "$root/extra"]);
    $finder->addNamespace('sCommerce', "$root/views");
    $view = new Factory($engines, $finder, new Dispatcher($app));
    $view->setContainer($app);
    $view->share('__env', $view);
    $app->instance('view', $view);

    foreach (['native' => null, 'Windows' => '\\', 'Linux' => '/'] as $mode => $separator) {
        $files->separator = $separator;
        $html = (static function ($package) {
            ob_start();
            try { require $package . '/module/sCommerceModule.php'; return ob_get_contents(); }
            finally { ob_end_clean(); }
        })($package);
        $dom = Dom\HTMLDocument::createFromString('<!doctype html>' . $html);
        $selects = $dom->getElementsByTagName('select');
        if ($selects->length !== 4) { throw new RuntimeException("$mode: expected four template selectors"); }
        $savedName = 'notifications__email_template_admin_order';
        if (!$dom->getElementById($savedName)) { throw new RuntimeException("$mode: missing admin order selector"); }
        foreach ($selects as $select) {
            $values = $selected = [];
            foreach ($select->getElementsByTagName('option') as $option) {
                $values[] = $value = $option->getAttribute('value');
                if ($option->hasAttribute('selected')) { $selected[] = $value; }
            }
            sort($values);
            if ($values !== ['', 'notifications/email/customer.blade.php', 'notifications/email/orders/paid.blade.php']) {
                throw new RuntimeException("$mode: unexpected email templates " . json_encode($values));
            }
            $saved = $select->getAttribute('id') === $savedName;
            if ($selected !== [$saved ? 'notifications/email/orders/paid.blade.php' : '']) {
                throw new RuntimeException("$mode: incorrect saved selection");
            }
        }
    }
} finally {
    $files->deleteDirectory($root);
}
echo "Email template settings passed (native, Windows and Linux paths, four Blade selectors).\n";
