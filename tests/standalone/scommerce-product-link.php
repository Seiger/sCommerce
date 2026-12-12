<?php

// Run: php tests/standalone/scommerce-product-link.php
// The real sProduct::getLinkAttribute() with synthetic CMS URLs; no CMS boot or database.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

/** Return the isolated container that stands in for the CMS. @since 1.5.0 */
function evo() { return Illuminate\Container\Container::getInstance(); }

require __DIR__ . '/bootstrap.php';

use Illuminate\Container\Container;
use Illuminate\Support\Facades\Facade;
use Seiger\sCommerce\Models\sProduct;

$app = new class extends Container {
    public string $suffix = '';
    /** Supply the friendly URL suffix and the start page. @since 1.5.0 */
    public function getConfig($key, $default = null) { return match ($key) { 'friendly_url_suffix' => $this->suffix, 'site_start' => 1, default => $default }; }
};
Container::setInstance($app);
Facade::setFacadeApplication($app);
$app->instance('sCommerce', new class {
    /** Build product links under the catalog root. @since 1.5.0 */
    public function config($key, $default = null) { return match ($key) { 'product.link_rule' => 'catalog', 'basic.catalog_root' => 5, default => $default }; }
});
$urls = new class {
    public string $url = '';
    /** Return the catalog URL under test. @since 1.5.0 */
    public function makeUrl($id) { return $this->url; }
};
$app->instance('UrlProcessor', $urls);

$checks = 0;
$check = static function (bool $condition, string $message) use (&$checks): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
    ++$checks;
};
$suffixCache = new ReflectionProperty(sProduct::class, 'friendlyUrlSuffix');
$product = new sProduct();
$product->alias = 'tour';

// Catalog paths ending in a character of the suffix (h, t, m, l, ".") must keep it.
foreach ([
    ['.html', '/catalog/metal.html', '/catalog/metal/tour.html'],
    ['.html', '/en/math.html', '/en/math/tour.html'],
    ['.html', '/shop/', '/shop/tour.html'],
    ['.htm', '/catalog/item.htm', '/catalog/item/tour.htm'],
    ['/', '/catalog/metal/', '/catalog/metal/tour/'],
    ['', '/catalog/html', '/catalog/html/tour'],
    ['.html', 'https://shop.test/', 'https://shop.test/tour.html'],
] as [$suffix, $catalog, $expected]) {
    $app->suffix = $suffix;
    $suffixCache->setValue(null, null);
    $urls->url = $catalog;
    $check($product->link === $expected, "Link under {$catalog} with suffix '{$suffix}' is {$expected}, got {$product->link}");
}

echo "OK: {$checks} product link checks; synthetic CMS URLs, no database.\n";
