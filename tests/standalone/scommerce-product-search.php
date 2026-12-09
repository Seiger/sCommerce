<?php
// Product-only relevance/binding checks; actual model, storefront API and manager module.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
/** Resolve only the isolated search container. @since 1.5.0 */
function app($key = null) { return $key === null ? $GLOBALS['productSearchApp'] : $GLOBALS['productSearchApp']->make($key); }
/** Expose the synthetic CMS identity/settings, without a site bootstrap. @since 1.5.0 */
function evo() { return app(); }
/** Read the currently bound request, including query search values. @since 1.5.0 */
function request($key = null, $default = null) { return $key === null ? app('request') : app('request')->input($key, $default); }
/** Read fixture configuration through the normal config contract. @since 1.5.0 */
function config($key, $default = null) { return app('config')->get($key, $default); }
require __DIR__ . '/bootstrap.php';

use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Facade;
use Seiger\sCommerce\Models\sProduct;

/** Read-only manager/storefront context used by the actual package code. @since 1.5.0 */
final class ProductSearchApplication extends Illuminate\Container\Container
{
    public string $locale = 'en';
    public int $documentIdentifier = 2;
    public array $placeholders = [];
    /** Select the current translation/fallback deterministically. @since 1.5.0 */
    public function getLocale(): string { return $this->locale; }
    /** Provide fixture settings instead of CMS configuration. @since 1.5.0 */
    public function getConfig($key, $default = null) { return $key === 's_lang_default' ? $this->locale : $default; }
    /** Give module read access only, without catalog write permissions. @since 1.5.0 */
    public function hasPermission($permission, $context = '') { return $permission === 'exec_module' && $context !== 'web'; }
    /** Keep guest storefront and manager identities separate. @since 1.5.0 */
    public function getLoginUserID($context) { return $context === 'mgr' ? 42 : 0; }
    /** Replace manager extension listeners with an inert boundary. @since 1.5.0 */
    public function invokeEvent($name, $params = []) { return []; }
    /** Expose the real package search-context flag. @since 1.5.0 */
    public function getPlaceholder($key) { return $this->placeholders[$key] ?? null; }
    /** Allow the inspected project controller to set the real search-context flag. @since 1.5.0 */
    public function setPlaceholder($key, $value): void { $this->placeholders[$key] = $value; }
}
/** Keep the real product API while avoiding a CMS module-ID lookup for view URLs. @since 1.5.0 */
class ProductSearchShop extends Seiger\sCommerce\sCommerce
{
    /** Return a stable local manager URL; no real navigation occurs. @since 1.5.0 */
    public function moduleUrl(): string { return '/manager/index.php?a=112&id=1'; }
}
/** Capture the real module's final view data without rendering a CMS theme. @since 1.5.0 */
final class ProductSearchViews
{
    public array $data = [];
    /** Preserve the actual items/query result passed by the manager module. @since 1.5.0 */
    public function make($name, $data = []) {
        $this->data = $data;
        return new class { /** No CMS HTML is needed for query admission assertions. @since 1.5.0 */ public function __toString(): string { return ''; } };
    }
}
$app = new ProductSearchApplication();
$GLOBALS['productSearchApp'] = $app;
Illuminate\Container\Container::setInstance($app);
Facade::setFacadeApplication($app);
$app->instance('config', new Illuminate\Config\Repository(['seiger' => ['settings' => ['sCommerce' => [
    'basic' => ['search' => 'blurred', 'catalog_root' => 0, 'orders_on' => 0, 'integrations_on' => 0, 'payments_on' => 0, 'deliveries_on' => 0],
    'constructor' => [],
]]]]));
$app->instance('cache', new Illuminate\Cache\Repository(new Illuminate\Cache\ArrayStore()));
$app->instance('cookie', new class { /** Use fixture pagination defaults, not visitor cookies. @since 1.5.0 */ public function get($key, $default = null) { return $default; } });
$app->instance('translator', new Illuminate\Translation\Translator(new Illuminate\Translation\ArrayLoader(), 'en'));
$views = new ProductSearchViews(); $app->instance('view', $views);
if (!class_exists('View', false)) { class_alias(Illuminate\Support\Facades\View::class, 'View'); }
$shop = new ProductSearchShop(); Seiger\sCommerce\Facades\sCommerce::swap($shop);
$capsule = new Capsule($app); $capsule->setAsGlobal(); $capsule->bootEloquent();
$app->instance('db', $capsule->getDatabaseManager());
Illuminate\Pagination\Paginator::currentPageResolver(static fn () => (int)request('page', 1));
Illuminate\Pagination\Paginator::currentPathResolver(static fn () => '/search');
$root = sys_get_temp_dir() . '/scommerce-product-search-' . bin2hex(random_bytes(8));
mkdir($root . '/custom/config/seiger/settings', 0700, true);
file_put_contents($root . '/custom/config/seiger/settings/sCommerce.php', '<?php return [];');
define('EVO_CORE_PATH', $root . '/'); define('IN_MANAGER_MODE', true);
$fixturePid = getmypid();
register_shutdown_function(static function () use ($root, $fixturePid): void {
    if (getmypid() !== $fixturePid) { return; }
    if (dirname(realpath($root) ?: '') !== realpath(sys_get_temp_dir()) || !str_starts_with(basename($root), 'scommerce-product-search-')) { return; }
    unlink($root . '/custom/config/seiger/settings/sCommerce.php');
    foreach (['custom/config/seiger/settings', 'custom/config/seiger', 'custom/config', 'custom', ''] as $part) { rmdir($root . ($part ? '/' . $part : '')); }
});
$checks = 0;
$check = static function (bool $ok, string $label) use (&$checks): void { if (!$ok) { throw new RuntimeException($label); } $checks++; };
$bindRequest = static function (?string $needle, string $mode = 'blurred', array $extra = []) use ($app): void {
    $app['config']->set('seiger.settings.sCommerce.basic.search', $mode);
    $app->instance('request', Request::create('/search', 'GET', ($needle === null ? [] : ['search' => $needle]) + $extra));
};
$query = static fn () => sProduct::query()->search()->active()->orderBy('s_products.id');
$managerCall = static function (): void {
    ob_start();
    try { require dirname(__DIR__, 2) . '/module/sCommerceModule.php'; }
    finally { ob_end_clean(); }
};

foreach (['', 'evo_', 'shop-'] as $prefix) {
    $capsule->getDatabaseManager()->purge();
    $capsule->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => $prefix]);
    $schema = $capsule->schema(); $app->instance('db.schema', $schema);
    Illuminate\Support\Facades\Schema::clearResolvedInstance('db.schema');
    $schema->create('s_products', static function ($t): void { $t->integer('id'); $t->string('sku'); $t->integer('published'); $t->integer('availability')->default(1); $t->decimal('price_regular')->default(1); });
    $schema->create('s_product_translates', static function ($t): void {
        $t->integer('product'); $t->string('lang');
        foreach (['pagetitle', 'longtitle', 'introtext', 'content'] as $field) { $t->text($field)->default(''); }
    });
    $schema->create('s_product_category', static function ($t): void { $t->integer('product'); $t->integer('category'); $t->integer('position'); $t->string('scope'); });
    $schema->create('s_reviews', static function ($t): void { $t->integer('id'); $t->integer('product'); $t->integer('published'); });
    $schema->create('site_content', static function ($t): void { $t->integer('id'); $t->integer('parent')->default(0); $t->integer('published')->default(1); $t->integer('deleted')->default(0); $t->string('pagetitle')->default(''); });
    $texts = [1 => ['Atlas Raven', ''], 2 => ['Atlas', 'Raven'], 3 => ['Atlas', ''], 4 => ['Raven', ''],
        5 => ["O'Brien", ''], 6 => ['Київ Ворона', ''], 7 => ['100%_sale', ''], 8 => ['100ABsale', ''],
        9 => ['Other product', ''], 10 => ['Ω', ''], 11 => ['Orbit', ''], 12 => ['Base Sparrow', ''], 13 => ['English Selected', ''], 91 => ['HiddenOnly', '']];
    foreach ($texts as $id => [$title, $intro]) {
        $capsule->table('s_products')->insert(['id' => $id, 'sku' => $id === 9 ? 'SKU-ONE' : 'item-' . $id, 'published' => $id === 91 ? 0 : 1]);
        $capsule->table('s_product_translates')->insert(['product' => $id, 'lang' => $id === 12 ? 'base' : 'en', 'pagetitle' => $title, 'introtext' => $intro]);
        $capsule->table('s_product_category')->insert(['product' => $id, 'category' => 2, 'position' => $id, 'scope' => 'primary']);
    }
    $capsule->table('s_product_translates')->insert(['product' => 13, 'lang' => 'base', 'pagetitle' => 'Base Fallback']);
    $capsule->table('s_product_translates')->insert(['product' => 13, 'lang' => 'uk', 'pagetitle' => 'Український Переклад']);
    $capsule->table('site_content')->insert(['id' => 2, 'pagetitle' => 'Catalog']);
    $before = $capsule->table('s_products')->orderBy('id')->get()->toJson();
    foreach (['focused' => [1 => 12], 'all_words' => [1 => 12, 2 => 2], 'blurred' => [1 => 12, 2 => 2, 3 => 1, 4 => 1], 'unknown-mode' => [1 => 12, 2 => 2, 3 => 1, 4 => 1]] as $mode => $expected) {
        $bindRequest('Atlas Raven', $mode);
        $q = $query(); $base = $q->toBase(); $rows = $q->get();
        $check($rows->mapWithKeys(static fn ($p) => [(int)$p->id => (int)$p->points])->all() === $expected, "$prefix/$mode retains exact phrase and word scores");
        $selectBindings = $base->getRawBindings()['select'];
        $check($selectBindings === [...array_fill(0, 5, '%Atlas Raven%'), ...array_fill(0, 5, '%Atlas%'), ...array_fill(0, 5, '%Raven%')], 'Every score term is a bound value in the five fixed fields');
        $check(substr_count($base->toSql(), '?') === count($base->getBindings()), 'All SQL placeholders have bindings, including locale and filters');
        $check(!str_contains($base->toSql(), 'Atlas') && !str_contains($base->toSql(), 'Raven'), 'No score or WHERE expression interpolates search words');
        $page = $q->paginate(1, ['*'], 'page', count($expected) > 1 ? 2 : 1);
        $check($page->total() === count($expected) && (int)$page->items()[0]->id === array_keys($expected)[count($expected) > 1 ? 1 : 0], 'Pagination retains ranking and total');
    }
    foreach (['focused', 'all_words', 'blurred'] as $mode) {
        foreach (["O'Brien" => [5], 'Київ Ворона' => [6], '100%_sale' => [7, 8], 'SKU-ONE' => [9], 'Ω' => [10], 'Base Sparrow' => [12]] as $needle => $ids) {
            $bindRequest($needle, $mode); $q = $query();
            $check($q->get()->modelKeys() === $ids, "$prefix/$mode finds punctuation, Unicode, SKU, short terms and locale fallback: $needle");
            $check(!str_contains($q->toSql(), $needle), 'The complete user string never becomes SQL syntax');
        }
        foreach (['', '   ', '<b></b>'] as $empty) {
            $bindRequest($empty, $mode); $rows = $query()->get();
            $check($rows->count() === 13 && $rows->every(static fn ($p) => (int)$p->points === 50), 'Present empty search retains the existing unfiltered/empty-phrase scores');
        }
        $bindRequest(null, $mode); $q = $query();
        $check(!str_contains($q->toSql(), ' as points') && $q->get()->count() === 13, 'Absent search keeps the original unscored query');
        $bindRequest(' <b>Atlas</b>   Raven ', $mode);
        $expected = $mode === 'focused' ? [1] : ($mode === 'all_words' ? [1, 2] : [1, 2, 3, 4]);
        $check($query()->get()->modelKeys() === $expected, 'Existing markup/whitespace normalization is preserved');
        $bindRequest('Atlas Atlas', $mode); $rows = $query()->get();
        $check($rows->modelKeys() === ($mode === 'focused' ? [] : [1, 2, 3]) && $rows->every(static fn ($p) => (int)$p->points === 2), 'Repeated words retain their existing weights');
        foreach (["needle' OR 9071=(SELECT SLEEP(5)) --", "probe'); DROP TABLE s_products; --", 'C:\\routes\\probe', 'quote"; SELECT 1; --', str_repeat('Ворона', 200)] as $needle) {
            $bindRequest($needle, $mode); $q = $query(); $base = $q->toBase();
            $check(!str_contains($base->toSql(), $needle) && $base->getRawBindings()['select'] !== [], 'SQL punctuation and long Unicode remain bound score data');
            $check($q->get()->count() <= 13, 'Punctuation executes as search data without changing query structure');
        }
        $bindRequest('Alpha Beta', $mode); $first = $query()->toSql();
        $bindRequest("O'Brien Safety", $mode);
        $check($query()->toSql() === $first, 'Different words of the same count leave the complete SQL structure unchanged');
    }
    $bindRequest('English Selected');
    $check($query()->get()->modelKeys() === [13], 'Current locale translation is selected');
    $bindRequest('Base Fallback', 'focused');
    $check($query()->get()->isEmpty(), 'Base text is not searched instead of an existing current-locale translation');
    $bindRequest('Український Переклад');
    $check(sProduct::lang('uk')->search()->active()->get()->modelKeys() === [13], 'Explicit language selection retains bound scoring');
    $bindRequest('Atlas Raven'); $app->placeholders = ['checkAsSearch' => true];
    $public = $shop->setSort('name')->getProducts(array_keys($texts), 'en', 2);
    $check($public->total() === 4 && $public->getCollection()->modelKeys() === [1, 2], 'Actual storefront getProducts applies search/ranking before pagination');
    $bindRequest('HiddenOnly');
    $check($shop->getProducts(array_keys($texts), 'en', 10)->total() === 0, 'Storefront search keeps unpublished products hidden');

    // Full module dispatch: only CMS theme rendering and category UI caches are inert.
    foreach (['focused' => [1], 'all_words' => [1, 2], 'blurred' => [1, 2, 4, 3]] as $mode => $ids) {
        $bindRequest('Atlas Raven', $mode, ['get' => 'products']);
        Cache::forever('sCommerceProductsResourcesManager', []); Cache::forever('sCommerceListCategoriesManager', []);
        $_SESSION = ['mgrValidated' => true, '_token' => 'fixture'];
        $managerCall();
        $check($views->data['items']->getCollection()->modelKeys() === $ids, 'Actual manager product dispatch uses relevance before its ID tie-breaker');
    }
    $check($capsule->table('s_products')->orderBy('id')->get()->toJson() === $before && $capsule->table('s_product_translates')->count() === 16, 'Search does not change products, publication or translations');
    $app->placeholders = [];
}
echo "Passed $checks product search checks (actual model/storefront API/manager dispatch; three SQLite prefixes, no site DB).\n";
