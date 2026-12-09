<?php
// Actual CSV methods with SQLite fixtures; no site bootstrap, queue or site configuration writes.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
/** Resolve fixture services without CMS initialization. @since 1.5.0 */
function app($key = null) { return $key === null ? $GLOBALS['csvLanguageApp'] : $GLOBALS['csvLanguageApp']->make($key); }
/** Expose synthetic language configuration only. @since 1.5.0 */
function evo() { return app(); }
/** Keep generated CSV labels deterministic without a site translator. @since 1.5.0 */
function __($key, $replace = []) { return $key; }
/** Read package configuration from the isolated repository. @since 1.5.0 */
function config($key, $default = null) { return app('config')->get($key, $default); }
require __DIR__ . '/bootstrap.php';

use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Support\Facades\Facade;
use Seiger\sCommerce\Controllers\sCommerceController;
use Seiger\sCommerce\Integration\ImportExportCSV;
use Seiger\sCommerce\Models\sProduct;

/** Optional sSeo persistence adapter when its package is absent from a test core. @since 1.5.0 */
final class CsvLanguageSeoFixture extends Illuminate\Database\Eloquent\Model
{
    protected $table = 's_seo';
    protected $primaryKey = 'seoid';
}
/** Model only optional sLang availability; no sLang behavior is replaced or tested. @since 1.5.0 */
final class CsvLanguageSLangMarker {}
$forceOptionalFixtures = getenv('SCOMMERCE_CSV_OPTIONAL_FIXTURES') === '1';
foreach ([CsvLanguageSeoFixture::class => 'Seiger\\sSeo\\Models\\sSeoModel', CsvLanguageSLangMarker::class => 'Seiger\\sLang\\Facades\\sLang'] as $fixture => $optional) {
    if (!class_exists($optional, !$forceOptionalFixtures)) { class_alias($fixture, $optional); }
}

/** Supply raw config shapes, including values rejected by typed langDefault(). @since 1.5.0 */
final class CsvLanguageApplication extends Illuminate\Container\Container
{
    public array $settings = ['s_lang_default' => 'uk', 's_lang_config' => 'base,uk,en', 'check_sLang' => true];
    /** Read each setting with the real controller's default contract. @since 1.5.0 */
    public function getConfig($key, $default = null) { return $this->settings[$key] ?? $default; }
    /** Resolve product joins without a session/CMS locale service. @since 1.5.0 */
    public function getLocale(): string { return 'en'; }
}
/** Preserve real models/CSV query code while isolating product retrieval and categories. @since 1.5.0 */
final class CsvLanguageShop
{
    /** Resolve package settings in the same shape as sCommerce::config(). @since 1.5.0 */
    public function config($key, $default = null) { return config('seiger.settings.sCommerce.' . $key, $default); }
    /** Return an actual fixture product without CMS category/render bootstrap. @since 1.5.0 */
    public function getProduct(int $id): object {
        $product = sProduct::withoutGlobalScopes()->findOrFail($id);
        $product->setRelation('categories', collect());
        return $product;
    }
}
/** Stop the alias probe at the real model's saving event, before writes. @since 1.5.0 */
final class CsvAliasCaptured extends RuntimeException {}

$app = new CsvLanguageApplication(); $GLOBALS['csvLanguageApp'] = $app;
Illuminate\Container\Container::setInstance($app); Facade::setFacadeApplication($app);
$app->instance('config', new Illuminate\Config\Repository());
$app->instance('events', new Illuminate\Events\Dispatcher($app));
Seiger\sCommerce\Facades\sCommerce::swap(new CsvLanguageShop());
$capsule = new Capsule($app); $capsule->setEventDispatcher($app['events']); $capsule->setAsGlobal(); $capsule->bootEloquent();
$app->instance('db', $capsule->getDatabaseManager());
$worker = (new ReflectionClass(ImportExportCSV::class))->newInstanceWithoutConstructor();
$call = static fn (string $method, ...$args) => (new ReflectionMethod(ImportExportCSV::class, $method))->invoke($worker, ...$args);
$controller = new sCommerceController(); $checks = 0;
$check = static function (bool $ok, string $label) use (&$checks): void { if (!$ok) { throw new RuntimeException($label); } $checks++; };
sProduct::saving(static fn (sProduct $product) => throw new CsvAliasCaptured((string)$product->alias));

foreach (['', 'evo_', 'shop-'] as $prefix) {
    $capsule->getDatabaseManager()->purge();
    $capsule->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => $prefix]);
    $schema = $capsule->schema(); $app->instance('db.schema', $schema); Facade::clearResolvedInstance('db.schema');
    $schema->create('s_products', static function ($t): void { $t->integer('id'); $t->string('alias'); $t->string('currency')->default('USD'); });
    $schema->create('s_product_translates', static function ($t): void {
        $t->increments('tid'); $t->integer('product'); $t->string('lang');
        foreach (['pagetitle', 'longtitle', 'introtext', 'content'] as $field) { $t->text($field)->default(''); }
        $t->timestamps();
    });
    $schema->create('s_attributes', static function ($t): void { $t->integer('id'); $t->string('alias'); $t->integer('published'); });
    $schema->create('s_attribute_translates', static function ($t): void { $t->integer('attribute'); $t->string('lang'); $t->string('pagetitle'); });
    $schema->create('s_seo', static function ($t): void {
        $t->increments('seoid'); $t->integer('resource_id'); $t->string('resource_type'); $t->string('domain_key'); $t->string('lang');
        foreach (['meta_title', 'meta_description', 'meta_keywords', 'canonical_url'] as $field) { $t->text($field)->default(''); }
        $t->timestamps();
    });
    $db = $capsule->getConnection(); $db->enableQueryLog();
    $db->table('s_products')->insert(['id' => 1, 'alias' => 'fixture']);
    $product = sProduct::withoutGlobalScopes()->findOrFail(1);
    $snapshot = $db->table('s_products')->get()->toJson();
    $assertOrder = static function (array $bindings, array $values) use ($check): void {
        $check($bindings === $values, 'Locale preference values stay bound in their declared order');
    };

    // Config fixtures: normalized helpers keep existing behavior; non-string arrays fail before queries/writes.
    foreach (['base', 'uk', 'en', ' UK ', 'pt-BR', "xx' OR 1=1 --", 'xx"; SELECT 1; --', 'not/a/locale', ''] as $raw) {
        $app->settings['s_lang_default'] = $raw;
        $check($call('csvDefaultLanguage', $controller) === (strtolower(trim($raw)) ?: 'base'), 'Default-language normalization retains string data without SQL evaluation');
    }
    $app->settings['s_lang_default'] = ['uk']; $db->flushQueryLog();
    try { $call('processProductRow', ['id' => 1, 'alias' => 'new-product']); throw new RuntimeException('Array config accepted'); }
    catch (TypeError) { $check($db->getQueryLog() === [] && $db->table('s_products')->get()->toJson() === $snapshot, 'Array language config fails before the import queries or writes'); }

    // Header fixtures: real normalization, label mapping and indexed-key parsers, independent of SQL ordering.
    $app->settings['s_lang_default'] = 'uk'; $app->settings['s_lang_config'] = 'base, UK, en,uk';
    $headers = $call('buildHeaderRow', true, $controller);
    $check(isset($headers['lang.base.pagetitle'], $headers['lang.uk.pagetitle'], $headers['seo.en.meta_title']), 'Multilingual headers retain base/uk/en text and SEO columns');
    $check($call('csvLanguagesList', $controller) === ['base', 'uk', 'en'], 'Configured CSV languages remain normalized and deduplicated');
    $single = $call('buildHeaderRow', false, $controller);
    $check(isset($single['pagetitle'], $single['meta_title']) && !isset($single['lang.uk.pagetitle']), 'Single-language headers retain legacy text/SEO keys');
    $map = $call('importHeaderLabelToFieldMap');
    $normalized = $call('normalizeImportRowData', [$headers['lang.uk.pagetitle'], $headers['seo.en.meta_title']], ['Назва', 'English SEO'], $map);
    $check($normalized === ['lang.uk.pagetitle' => 'Назва', 'seo.en.meta_title' => 'English SEO'], 'Real localized header labels map back to indexed keys');
    foreach (['lang.uk.pagetitle', 'lang.pt-BR.content', 'seo.uk.meta_title', 'seo.en.canonical_url'] as $key) {
        $method = str_starts_with($key, 'lang.') ? 'parseLangIndexedTextKey' : 'parseLangIndexedSeoKey';
        $check($call($method, $key) !== null, 'Supported indexed language key is parsed');
    }
    foreach (["lang.uk'.pagetitle", 'lang.uk/../../en.content', 'seo.uk".meta_title', 'seo.uk.meta_title;drop', "lang.uk\n.pagetitle"] as $key) {
        $check($call('parseLangIndexedTextKey', $key) === null && $call('parseLangIndexedSeoKey', $key) === null, 'Quoted/path/SQL-like CSV language keys are ignored by existing parsers');
    }
    $check($call('extractTextPayloadByLang', ['lang.uk.pagetitle' => 'Назва', "lang.x'.content" => 'ignored'], 'en') === ['uk' => ['pagetitle' => 'Назва']], 'Malformed indexed text header does not become a locale payload');
    $check($call('extractSeoPayloadByLang', ['seo.en.meta_title' => 'Title', 'seo.x".meta_title' => 'ignored'], 'uk') === ['en' => ['meta_title' => 'Title']], 'Malformed indexed SEO header does not become a locale payload');
    $app->settings['s_lang_config'] = ['uk'];
    try { $call('buildHeaderRow', true, $controller); throw new RuntimeException('Array language list accepted'); }
    catch (TypeError) { $check($db->table('s_products')->get()->toJson() === $snapshot, 'Array language-list config is rejected without product changes'); }
    $app->settings['s_lang_config'] = 'base,uk,en';

    // Alias SQL: invoke actual import row processing and capture its result before saving a product.
    $aliasTemplate = null;
    foreach (['base', 'uk', 'en', "xx' OR 1=1 --", 'xx"; SELECT 1; --', 'not/a/locale'] as $locale) {
        $app->settings['s_lang_default'] = $locale;
        foreach ([true, false] as $english) {
            $db->table('s_product_translates')->delete();
            if ($locale !== 'en' || !$english) { $db->table('s_product_translates')->insert(['product' => 1, 'lang' => $locale, 'pagetitle' => 'Default Source']); }
            if ($english) { $db->table('s_product_translates')->insert(['product' => 1, 'lang' => 'en', 'pagetitle' => 'English Source']); }
            $db->flushQueryLog();
            try { $call('processProductRow', ['id' => 1, 'alias' => 'new-product']); throw new RuntimeException('Alias probe reached a write'); }
            catch (CsvAliasCaptured $probe) { $check($probe->getMessage() === ($english ? 'english-source' : 'default-source'), 'Alias source prefers English before configured locale'); }
            $orders = array_values(array_filter($db->getQueryLog(), static fn ($q) => str_contains($q['query'], 'CASE lang') && !str_contains($q['query'], ' join ')));
            $check(count($orders) === 1, 'Import alias uses exactly one language preference query');
            $aliasTemplate ??= $orders[0]['query'];
            $check($orders[0]['query'] === $aliasTemplate, 'Import alias SQL structure stays identical across all locale values');
            $assertOrder(array_slice($orders[0]['bindings'], -2), ['en', $locale]);
            $check($db->table('s_products')->get()->toJson() === $snapshot, 'Alias query probe does not change product rows');
        }
    }
    $app->settings['s_lang_default'] = 'uk'; $db->table('s_product_translates')->delete();
    foreach ([['id' => 1, 'alias' => 'new-product', 'pagetitle' => 'Payload Source'], ['id' => 1, 'alias' => 'explicit-alias']] as $data) {
        $db->flushQueryLog();
        try { $call('processProductRow', $data); throw new RuntimeException('Fallback alias probe reached a write'); }
        catch (CsvAliasCaptured $probe) { $check($probe->getMessage() === (isset($data['pagetitle']) ? 'payload-source' : 'explicit-alias'), 'Missing translations fall back to payload; explicit aliases stay explicit'); }
    }

    // SEO SQL fixtures: export/read fallback and real model writes, with isolated resource/domain rows.
    $seoTemplate = null;
    foreach (['base', 'uk', 'en', "xx' OR 1=1 --", 'xx"; SELECT 1; --', 'not/a/locale'] as $rawLocale) {
        $app->settings['s_lang_default'] = $rawLocale; $locale = strtolower($rawLocale);
        $db->table('s_seo')->delete();
        $seoRow = static fn (string $lang, string $title, array $extra = []) => $extra + ['resource_id' => 1, 'resource_type' => 'product', 'domain_key' => 'default', 'lang' => $lang, 'meta_title' => $title];
        if ($locale !== 'base') { $db->table('s_seo')->insert($seoRow($locale, 'Default SEO')); }
        $db->table('s_seo')->insert($seoRow('base', 'Base SEO'));
        $db->table('s_seo')->insert($seoRow('base', 'Other domain', ['domain_key' => 'other']));
        $db->table('s_seo')->insert($seoRow('base', 'Other type', ['resource_type' => 'page']));
        $db->table('s_seo')->insert($seoRow('base', 'Other resource', ['resource_id' => 2]));
        $db->flushQueryLog();
        $check($call('getProductSeoField', $product, 'base', 'meta_title') === 'Base SEO', 'SEO export prefers base and keeps resource/type/domain boundary');
        $logs = $db->getQueryLog(); $read = end($logs);
        $seoTemplate ??= $read['query'];
        $check($read['query'] === $seoTemplate, 'SEO fallback SQL structure stays identical across locale values');
        $assertOrder(array_slice($read['bindings'], -2), ['base', strtolower($locale)]);
        $call('syncProductSeo', $product, [$locale => ['meta_title' => 'Updated base']], $locale);
        $check($call('getProductSeoField', $product, 'base', 'meta_title') === 'Updated base', 'Default-language import updates base before legacy locale');
        if ($locale !== 'base') {
            $check($db->table('s_seo')->where('lang', $locale)->where('domain_key', 'default')->value('meta_title') === 'Default SEO', 'Existing default-locale duplicate stays untouched when base exists');
            $db->table('s_seo')->where('resource_id', 1)->where('resource_type', 'product')->where('domain_key', 'default')->where('lang', 'base')->delete();
            $check($call('getProductSeoField', $product, 'base', 'meta_title') === 'Default SEO', 'SEO export falls back to legacy default-locale row');
            $call('syncProductSeo', $product, [$locale => ['meta_title' => 'Migrated base']], $locale);
            $check($db->table('s_seo')->where('resource_id', 1)->where('resource_type', 'product')->where('domain_key', 'default')->where('lang', 'base')->value('meta_title') === 'Migrated base', 'Legacy default-locale SEO row is reused and mapped to base');
        }
        $target = "zz' or 1=1 --"; $db->flushQueryLog();
        $call('syncProductSeo', $product, [$target => ['meta_title' => 'Bound target']], $locale);
        $ordered = array_values(array_filter($db->getQueryLog(), static fn ($q) => str_contains($q['query'], 'CASE lang')));
        $check(count($ordered) === 1 && !str_contains($ordered[0]['query'], $target), 'SEO import target stays bound even for direct malformed locale strings');
        $assertOrder(array_slice($ordered[0]['bindings'], -1), [$target]);
        $check($call('getProductSeoField', $product, $target, 'meta_title') === 'Bound target', 'Explicit SEO locale read/write remains a literal bound value');
        $check($db->table('s_seo')->where('domain_key', 'other')->value('meta_title') === 'Other domain', 'Other-domain SEO is never updated');
        $check($call('getProductSeoField', $product, 'base', 'not_a_field') === '', 'Unknown SEO field is rejected before querying');
    }
    $app->settings['s_lang_default'] = 'uk';
    $check($db->table('s_products')->get()->toJson() === $snapshot, 'All language/SEO probes leave product rows unchanged');
    $schema->drop('s_seo');
    $check($call('getProductSeoField', $product, 'base', 'meta_title') === '', 'Optional SEO reads stay empty without an installed SEO table');
    $call('syncProductSeo', $product, ['uk' => ['meta_title' => 'ignored']], 'uk');
    $check(!isset($call('buildHeaderRow', true, $controller)['seo.uk.meta_title']), 'Optional SEO import/header handling stays disabled without its table');
}
echo "Passed $checks CSV language checks (actual import alias queries, SEO reads/writes and headers; three SQLite prefixes, no site DB).\n";
