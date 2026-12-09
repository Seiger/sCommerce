<?php
// Real Blade and real package templates; all storage is in disposable temp files/SQLite.
require __DIR__ . '/checkout-harness.php';

use Illuminate\Filesystem\Filesystem;
use Illuminate\View\Compilers\BladeCompiler;
use Illuminate\View\Engines\CompilerEngine;
use Illuminate\View\Engines\EngineResolver;
use Illuminate\View\FileViewFinder;

/** Resolve the isolated Blade factory without booting a CMS. @since 1.5.0 */
function view($name = null, $data = []) { return $name === null ? app('view') : app('view')->make($name, $data); }
/** Read fixture config, preserving Capsule's original database configuration. @since 1.5.0 */
function config($key, $default = null) { return app('config')->get($key, $default); }
/** Use the fixture's stable session token without generating or modifying one. @since 1.5.0 */
function csrf_field() { return '<input type="hidden" name="_token" value="b15-fixture-token">'; }
/** Keep form actions local and observable; no real routing or redirect is invoked. @since 1.5.0 */
function route($name, $params = []) { return '/scommerce/pay-order/' . ($params['method'] ?? ''); }

$package = dirname(__DIR__, 3);
$pro = getenv('SCOMMERCE_PRO_TEST_SOURCE') ?: dirname($package) . '/sCommercePro';
$viewRoot = sys_get_temp_dir() . '/scommerce-b15-' . bin2hex(random_bytes(8));
mkdir($viewRoot . '/compiled', 0777, true);
mkdir($viewRoot . '/views/payment', 0777, true);
mkdir($viewRoot . '/views/partials', 0777, true);
file_put_contents($viewRoot . '/views/layout-cat.blade.php', '@yield("content")');
file_put_contents($viewRoot . '/views/partials/menu-nohome.blade.php', '');
file_put_contents($viewRoot . '/views/partials/breadcrumbs.blade.php', '');
copy($package . '/views/payment/bank_invoice.blade.php', $viewRoot . '/views/payment/bank_invoice.blade.php');
foreach (['monobank_invoice', 'monobank_installment'] as $template) {
    $path = $pro . '/core/custom/packages/seiger/views/sCommercePro/Payment/' . $template . '.blade.php';
    if (is_file($path)) { copy($path, $viewRoot . '/views/payment/' . $template . '.blade.php'); }
}
if (!defined('EVO_BASE_PATH')) { define('EVO_BASE_PATH', $viewRoot . '/'); }
if (!defined('EVO_SITE_URL')) { define('EVO_SITE_URL', 'https://shop.test/'); }
$files = new Filesystem(); $engines = new EngineResolver();
register_shutdown_function(static function () use ($files, $viewRoot): void {
    $path = realpath($viewRoot); $temp = realpath(sys_get_temp_dir());
    if ($path !== false && $temp !== false && str_starts_with($path, $temp . '/scommerce-b15-')) { $files->deleteDirectory($path); }
});
$compiler = new BladeCompiler($files, $viewRoot . '/compiled');
$engines->register('blade', static fn () => new CompilerEngine($compiler, $files));
$views = new \Illuminate\View\Factory($engines, new FileViewFinder($files, [$viewRoot . '/views']), app('events'));
$views->setContainer($app); $app->instance('view', $views);

/** Keep existing synthetic shop behavior while exposing the actual renderer and ISO catalog. @since 1.5.0 */
$renderShop = new class($shop, require $package . '/config/currencies.php') {
    /** Preserve the original fake storefront services. @since 1.5.0 */
    public function __construct(private object $shop, private object $currencies) {}
    /** Render through the actual package method. @since 1.5.0 */
    public function payButton($data) { return \Seiger\sCommerce\sCommerce::payButton($data); }
    /** Return the real numeric currency catalog used in provider bindings. @since 1.5.0 */
    public function getCurrencies($where = null) { return $where ? $this->currencies->whereIn('alpha', $where)->values() : $this->currencies; }
    /** Expose currency-source mistakes while keeping the formatter isolated from a live shop. @since 1.5.0 */
    public function convertPrice($value, $currencyFrom = null, $currencyTo = null) {
        return number_format((float)$value, 2, '.', '') . ' ' . ($currencyTo ?? $currencyFrom ?? $this->shop->currentCurrency());
    }
    /** Delegate unrelated formatting/configuration to the established fixture. @since 1.5.0 */
    public function __call($method, $args) { return $this->shop->$method(...$args); }
};
\Seiger\sCommerce\Facades\sCommerce::swap($renderShop);
if (!class_exists('sCommerce', false)) { class_alias(\Seiger\sCommerce\Facades\sCommerce::class, 'sCommerce'); }
$_SESSION['_token'] = 'b15-fixture-token';
