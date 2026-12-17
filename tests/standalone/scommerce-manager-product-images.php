<?php
// Real product accessors, installed sGallery and Blade; synthetic files, no site bootstrap/database.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
/** Resolve the isolated fixture application. @since 1.5.0 */
function evo() { return Illuminate\Container\Container::getInstance(); }
/** Read only synthetic gallery configuration. @since 1.5.0 */
function config($key, $default = null) { return evo()['config']->get($key, $default); }
/** Keep dashboard counters independent of CMS helpers. @since 1.5.0 */
function niceCount($count) { return (string) $count; }
require __DIR__ . '/bootstrap.php';

use Composer\InstalledVersions;
use Illuminate\Support\Facades\Facade;
use Seiger\sCommerce\Models\sProduct;
use Seiger\sCommerce\Services\ManagerProductImage;

if (!extension_loaded('gd')) { throw new RuntimeException('GD is required for the PNG fixtures.'); }
$mode = $argv[1] ?? 'root';
if (!in_array($mode, ['root', 'subdir'], true)) { throw new RuntimeException('Expected root or subdir.'); }
$version = InstalledVersions::getVersion('seiger/sgallery');
$installed = InstalledVersions::getPrettyVersion('seiger/sgallery');
$hasSpatie = class_exists(Spatie\Image\Image::class);
// Composer normalizes the 1.8.1 release to four components.
$is181 = $version === '1.8.1.0';
$is19OrNewer = version_compare($version, '1.9.0', '>=');
$originalsOnly = $is181 && !$hasSpatie;
$profile = $argv[2] ?? 'auto';
$matchesProfile = match ($profile) {
    'auto' => true,
    'originals' => $originalsOnly,
    'spatie' => $is181 && $hasSpatie,
    'native' => $is19OrNewer && !$hasSpatie,
    default => false,
};
if (!$matchesProfile) {
    throw new RuntimeException("Unexpected dependencies for $profile: sGallery $installed, spatie/image " . ($hasSpatie ? 'present' : 'absent'));
}
$root = sys_get_temp_dir() . '/scommerce-manager-images-' . bin2hex(random_bytes(8));
$files = new Illuminate\Filesystem\Filesystem();
$files->makeDirectory($root . '/assets/images', 0700, true);
$files->makeDirectory($root . '/assets/site', 0700, true);
$files->makeDirectory($root . '/compiled', 0700, true);
$files->makeDirectory($root . '/storage', 0700, true);
define('EVO_BASE_PATH', $root . '/');
define('EVO_SITE_URL', getenv('SCOMMERCE_IMAGE_BASE_URL') ?: 'https://shop.test/' . ($mode === 'subdir' ? 'shop/' : ''));
register_shutdown_function(static function () use ($root, $files): void {
    if (dirname(realpath($root) ?: '') === realpath(sys_get_temp_dir())
        && str_starts_with(basename($root), 'scommerce-manager-images-')) {
        $files->deleteDirectory($root);
    }
});
$app = new class extends Illuminate\Container\Container {
    /** Supply gallery filesystem permissions without CMS configuration. @since 1.5.0 */
    public function getConfig($key, $default = null) { return $default; }
};
Illuminate\Container\Container::setInstance($app);
Facade::setFacadeApplication($app);
$app->instance('path.storage', $root . '/storage');
$app->instance('config', new Illuminate\Config\Repository());
$events = new Illuminate\Events\Dispatcher($app);
$app->instance('events', $events);
$app->instance('log', new class {
    /** Fail when a gallery conversion silently falls back after an exception. @since 1.5.0 */
    public function error($message, $context = []) { throw new RuntimeException($message); }
});
$app->instance('translator', new Illuminate\Translation\Translator(new Illuminate\Translation\ArrayLoader(), 'en'));
$app->instance('sGallery', new Seiger\sGallery\sGallery());
$app->instance('sCommerce', new class {
    /** Keep dashboard prices independent of currency/database state. @since 1.5.0 */
    public function convertPrice($price, $currency = null) { return (string) $price; }
    /** Provide a fixture currency for dashboard labels. @since 1.5.0 */
    public function currentCurrency() { return 'UAH'; }
    /** Preserve manager link rendering without a real module lookup. @since 1.5.0 */
    public function moduleUrl() { return EVO_SITE_URL . 'manager/index.php?a=112&id=1'; }
});
class_alias(Seiger\sCommerce\Facades\sCommerce::class, 'sCommerce');
class_alias(Seiger\sGallery\Facades\sGallery::class, 'sGallery');

$image = imagecreatetruecolor(320, 240);
imagefill($image, 0, 0, imagecolorallocate($image, 20, 100, 200));
imagepng($image, $root . '/assets/local.png');
copy($root . '/assets/local.png', $root . '/assets/images/noimage.png');
copy($root . '/assets/local.png', $root . '/assets/site/noimage.png');
// An img source is never inlined into the manager DOM.
$svg = '<svg xmlns="http://www.w3.org/2000/svg" width="320" height="240"><rect width="320" height="240" fill="#1464c8"/></svg>';
file_put_contents($root . '/assets/local.svg', $svg);

/** Serve deterministic HTTP(S) raster bytes without network or site access. @since 1.5.0 */
final class ManagerImageRemoteFixture
{
    public $context;
    public static int $downloads = 0;
    private int $offset = 0;
    private string $body = '';
    /** Accept only the permitted synthetic raster fixture. @since 1.5.0 */
    public function stream_open($path, $mode, $options, &$openedPath): bool
    {
        if ($path !== $GLOBALS['managerRemotePng']) { throw new RuntimeException('Unexpected remote fetch: ' . $path); }
        self::$downloads++;
        $this->body = file_get_contents(EVO_BASE_PATH . 'assets/local.png');
        return true;
    }
    /** Expose the original PNG to the actual gallery downloader. @since 1.5.0 */
    public function stream_read($count): string
    {
        $chunk = substr($this->body, $this->offset, $count);
        $this->offset += strlen($chunk);
        return $chunk;
    }
    /** Stop reads once the synthetic response is consumed. @since 1.5.0 */
    public function stream_eof(): bool { return $this->offset >= strlen($this->body); }
    /** Supply a stream without filesystem metadata. @since 1.5.0 */
    public function stream_stat(): array { return []; }
}
$remoteBase = getenv('SCOMMERCE_IMAGE_REMOTE_URL') ?: 'https://cdn.test/';
$GLOBALS['managerRemotePng'] = $remoteBase . 'remote.png';
// Without a resizer, 1.8.1 also leaves remote rasters to the browser.
$remotePngIsExternal = $originalsOnly || $is19OrNewer;
foreach (['http', 'https'] as $protocol) {
    stream_wrapper_unregister($protocol);
    stream_wrapper_register($protocol, ManagerImageRemoteFixture::class);
}
$checks = 0;
$check = static function (bool $ok, string $label) use (&$checks): void {
    if (!$ok) { throw new RuntimeException($label); }
    $checks++;
};
$hasEventAttribute = static function (string $html): bool {
    preg_match_all('/<img\b[^>]*>/', $html, $images);
    $dom = new DOMDocument();
    $dom->loadHTML('<!doctype html><html><body>' . implode('', $images[0]) . '</body></html>');
    foreach ($dom->getElementsByTagName('img') as $img) {
        if ($img->hasAttribute('onerror')) { return true; }
    }
    return false;
};
$package = dirname(__DIR__, 2);
$compiler = new Illuminate\View\Compilers\BladeCompiler($files, $root . '/compiled');
$compiler->directive('svg', static fn ($expression) => '<svg aria-hidden="true"></svg>');
$engines = new Illuminate\View\Engines\EngineResolver();
$engines->register('blade', static fn () => new Illuminate\View\Engines\CompilerEngine($compiler, $files));
$finder = new Illuminate\View\FileViewFinder($files, [$package . '/views']);
$finder->addNamespace('sCommerce', $package . '/views');
$view = new Illuminate\View\Factory($engines, $finder, $events);
$view->setContainer($app); $view->share('__env', $view); $app->instance('view', $view);

// Read the real mapper fields and list img markup, so these checks follow view/source changes.
preg_match_all('/\x27cover\x27\s*=>\s*(?:\(string\)\s*)?\$product->(cover_src|cover)/', file_get_contents($package . '/module/sCommerceModule.php'), $coverFields);
$check(count($coverFields[1]) === 2, 'Both actual dashboard branches expose their cover field');
preg_match('/<img\s+src="[^\n]+class="product-thumbnail">/', file_get_contents($package . '/views/productsTab.blade.php'), $listImage);
$check(count($listImage) === 1, 'Actual products list thumbnail markup is available');
$files->put($root . '/list-image.blade.php', $listImage[0]);
$finder->addLocation($root);
$baseData = array_fill_keys(['totalOrders', 'newOrders', 'workingOrders', 'completedOrders', 'totalRevenue', 'todayRevenue', 'monthRevenue', 'totalProducts', 'publishedProducts', 'unpublishedProducts', 'paidOrders', 'pendingOrders', 'periodPaidOrders', 'previousPeriodOrders', 'previousPeriodRevenue', 'previousPeriodPaidOrders', 'totalViews', 'totalReviews', 'newReviews', 'averageRating'], 0);
$baseData += ['recentOrders' => [], 'recentReviews' => [], 'salesChartData' => [], 'viewsChartData' => [], 'dashboardPeriod' => 30];
$cases = [
    'local-png' => 'assets/local.png',
    'local-svg' => 'assets/local.svg',
    'empty' => '',
    'missing' => 'assets/missing.png',
    'remote-png' => $GLOBALS['managerRemotePng'],
    'remote-svg' => $remoteBase . 'remote.svg',
    'remote-svg-query' => $remoteBase . 'remote.SVG?v=1&theme=light',
    'remote-svg-escaped' => $remoteBase . 'remote.svg?label=" onerror="alert(1)',
];
$artifacts = [];
foreach ($cases as $label => $cover) {
    $product = new sProduct();
    $product->setRawAttributes(['id' => 1, 'cover' => $cover]);
    $listHtml = $view->make('list-image', ['item' => $product])->render();
    $artifacts[$label . '-list'] = '<article>' . $listHtml . '</article>';
    preg_match('/src="([^"]*)"/', $listHtml, $listSource);
    $listUrl = html_entity_decode($listSource[1], ENT_QUOTES, 'UTF-8');
    $urls = ['list' => $listUrl];
    foreach ([true, false] as $ordersAvailable) {
        $field = $coverFields[1][$ordersAvailable ? 1 : 0];
        $row = ['id' => 1, 'title' => $label, 'cover' => $product->{$field}, 'views' => 2, 'sku' => '', 'count' => 1, 'revenue' => 10, 'price' => '10.00'];
        $html = $view->make('sCommerce::dashboardTab', $baseData + ['ordersAvailable' => $ordersAvailable, 'topProducts' => [$row]])->render();
        preg_match('/<img\s+src="([^"]*)"/', $html, $dashboardSource);
        $check(count($dashboardSource) === 2, "$label: real dashboard img rendered");
        $sink = $ordersAvailable ? 'orders' : 'catalog';
        $urls[$sink] = html_entity_decode($dashboardSource[1], ENT_QUOTES, 'UTF-8');
        $artifacts[$label . '-' . $sink] = $html;
        $check(!$hasEventAttribute($html), "$label: dashboard escapes URL attributes");
    }
    $check($urls['orders'] === $urls['catalog'], "$label: both dashboard branches use the same image");
    $check(!$hasEventAttribute($listHtml), "$label: products list escapes URL attributes");
    foreach ($urls as $sink => $url) {
        if (str_starts_with($label, 'remote-svg') || ($label === 'remote-png' && $remotePngIsExternal)) {
            $check($url === $cover, "$label/$sink: external image URL preserved without a site prefix");
        } else {
            $check(str_starts_with($url, EVO_SITE_URL), "$label/$sink: expected URL under " . EVO_SITE_URL . ", got $url");
            $path = $root . '/' . substr($url, strlen(EVO_SITE_URL));
            $check(is_file($path), "$label/$sink: returned local image exists");
            if ($label === 'local-svg') {
                $check($url === EVO_SITE_URL . $cover, "$label/$sink: local SVG path is unchanged");
            } else {
                $size = getimagesize($path);
                $check(is_array($size), "$label/$sink: returned image has decodable bytes");
                if ($originalsOnly || ($label === 'missing' && $sink === 'list')) {
                    $placeholder = $sink === 'list' ? 'assets/site/noimage.png' : 'assets/images/noimage.png';
                    $original = $label === 'local-png' ? $cover : $placeholder;
                    $check($url === EVO_SITE_URL . $original, "$label/$sink: expected original $original, got $url");
                    $expected = [320, 240];
                } else {
                    $expected = $sink === 'list' ? [240, 120] : [128, 112];
                }
                $check([$size[0], $size[1]] === $expected, "$label/$sink: expected {$expected[0]}x{$expected[1]}, got {$size[0]}x{$size[1]} from $url");
            }
        }
    }
}
$expectedDownloads = $remotePngIsExternal ? 0 : 2;
$check(ManagerImageRemoteFixture::$downloads === $expectedDownloads, "Expected $expectedDownloads server-side PNG downloads");
$check(ManagerProductImage::url(null) === ManagerProductImage::url(''), 'Null and empty covers use the same placeholder');
$check(ManagerProductImage::url('javascript:alert(1)') === Seiger\sGallery\Models\sGalleryModel::NOIMAGE, 'Non-HTTP source cannot enter the SVG bypass');
if ($destination = getenv('SCOMMERCE_IMAGE_ARTIFACT_PATH')) {
    $files->ensureDirectoryExists($destination);
    $files->copyDirectory($root . '/assets', $destination . '/' . ($mode === 'subdir' ? 'subdir/' : '') . 'assets');
    $files->ensureDirectoryExists($destination . '/cdn');
    $files->copy($root . '/assets/local.png', $destination . '/cdn/remote.png');
    $files->put($destination . '/cdn/remote.svg', $svg);
    $files->put($destination . '/cdn/remote.SVG', $svg);
    $files->put($destination . '/index.html', '<!doctype html><meta charset="utf-8"><title>Manager image checks</title>' . implode("\n", $artifacts));
}
$processing = $originalsOnly ? 'originals' : ($hasSpatie ? 'spatie/image' : 'native');
echo "$checks manager image checks passed (PHP " . PHP_VERSION . "; sGallery $installed; GD; $mode; $processing; real Blade)\n";
