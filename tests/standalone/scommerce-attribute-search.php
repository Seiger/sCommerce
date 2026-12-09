<?php
// Attribute-only search checks through the actual model and manager dispatch.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
/** Resolve services from the isolated attribute fixture. @since 1.5.0 */
function app($key = null) { return $key === null ? $GLOBALS['attributeSearchApp'] : $GLOBALS['attributeSearchApp']->make($key); }
/** Expose fixture CMS settings and manager identity. @since 1.5.0 */
function evo() { return app(); }
/** Supply search input to the actual scope and module. @since 1.5.0 */
function request($key = null, $default = null) { return $key === null ? app('request') : app('request')->input($key, $default); }
/** Read fixture settings without loading site configuration. @since 1.5.0 */
function config($key, $default = null) { return app('config')->get($key, $default); }
require __DIR__ . '/bootstrap.php';

use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Facade;
use Seiger\sCommerce\Models\sAttribute;

/** Read-only manager context; no CMS/site bootstrap or database. @since 1.5.0 */
final class AttributeSearchApplication extends Illuminate\Container\Container
{
    public string $locale = 'en';
    /** Use the fixture locale for selected translations. @since 1.5.0 */
    public function getLocale(): string { return $this->locale; }
    /** Expose only the language setting required by the real controller. @since 1.5.0 */
    public function getConfig($key, $default = null) { return $key === 's_lang_default' ? $this->locale : $default; }
    /** Grant module read access without catalog write permissions. @since 1.5.0 */
    public function hasPermission($permission, $context = '') { return $permission === 'exec_module' && $context !== 'web'; }
    /** Keep the synthetic manager separate from a frontend guest. @since 1.5.0 */
    public function getLoginUserID($context) { return $context === 'mgr' ? 42 : 0; }
    /** Leave UI extension listeners inert. @since 1.5.0 */
    public function invokeEvent($name, $params = []) { return []; }
}
/** Keep package configuration/API while avoiding a CMS URL lookup. @since 1.5.0 */
final class AttributeSearchShop extends Seiger\sCommerce\sCommerce
{
    /** Return a stable fixture URL without navigation. @since 1.5.0 */
    public function moduleUrl(): string { return '/manager/index.php?a=112&id=1'; }
}
/** Capture query results passed by the full manager dispatch. @since 1.5.0 */
final class AttributeSearchViews
{
    public array $data = [];
    /** Replace only final CMS HTML rendering, preserving actual query data. @since 1.5.0 */
    public function make($name, $data = []) {
        $this->data = $data;
        return new class { /** No theme output is needed by this fixture. @since 1.5.0 */ public function __toString(): string { return ''; } };
    }
}
$app = new AttributeSearchApplication(); $GLOBALS['attributeSearchApp'] = $app;
Illuminate\Container\Container::setInstance($app); Facade::setFacadeApplication($app);
$app->instance('config', new Illuminate\Config\Repository(['seiger' => ['settings' => ['sCommerce' => [
    'basic' => ['orders_on' => 0, 'integrations_on' => 0, 'payments_on' => 0, 'deliveries_on' => 0],
]]]]));
$app->instance('translator', new Illuminate\Translation\Translator(new Illuminate\Translation\ArrayLoader(), 'en'));
$views = new AttributeSearchViews(); $app->instance('view', $views);
if (!class_exists('View', false)) { class_alias(Illuminate\Support\Facades\View::class, 'View'); }
Seiger\sCommerce\Facades\sCommerce::swap(new AttributeSearchShop());
$capsule = new Capsule($app); $capsule->setAsGlobal(); $capsule->bootEloquent();
$app->instance('db', $capsule->getDatabaseManager());
Illuminate\Pagination\Paginator::currentPageResolver(static fn () => (int)request('page', 1));
Illuminate\Pagination\Paginator::currentPathResolver(static fn () => '/manager/index.php');
$root = sys_get_temp_dir() . '/scommerce-attribute-search-' . bin2hex(random_bytes(8));
mkdir($root . '/custom/config/seiger/settings', 0700, true);
file_put_contents($root . '/custom/config/seiger/settings/sCommerce.php', '<?php return [];');
define('EVO_CORE_PATH', $root . '/'); define('IN_MANAGER_MODE', true);
register_shutdown_function(static function () use ($root): void {
    if (dirname(realpath($root) ?: '') !== realpath(sys_get_temp_dir()) || !str_starts_with(basename($root), 'scommerce-attribute-search-')) { return; }
    unlink($root . '/custom/config/seiger/settings/sCommerce.php');
    foreach (['custom/config/seiger/settings', 'custom/config/seiger', 'custom/config', 'custom', ''] as $part) { rmdir($root . ($part ? '/' . $part : '')); }
});
$checks = 0;
$check = static function (bool $ok, string $label) use (&$checks): void { if (!$ok) { throw new RuntimeException($label); } $checks++; };
$bindRequest = static function (?string $needle, array $extra = []) use ($app): void {
    $app->instance('request', Request::create('/manager/index.php', 'GET', ($needle === null ? [] : ['search' => $needle]) + $extra, ['scom_attributes_page_items' => 2]));
};
$query = static fn (string $lang = 'en') => sAttribute::lang($lang)->search()->active()->orderBy('s_attributes.position');
$managerCall = static function (): void {
    ob_start();
    try { require dirname(__DIR__, 2) . '/module/sCommerceModule.php'; }
    finally { ob_end_clean(); }
};
$fields = ['pagetitle', 'longtitle', 'introtext', 'content'];
foreach (['', 'evo_', 'shop-'] as $prefix) {
    $capsule->getDatabaseManager()->purge();
    $capsule->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => $prefix]);
    $schema = $capsule->schema();
    $schema->create('s_attributes', static function ($t): void { $t->integer('id'); $t->integer('published'); $t->integer('position'); $t->string('alias'); });
    $schema->create('s_attribute_translates', static function ($t) use ($fields): void {
        $t->integer('attribute'); $t->string('lang');
        foreach ($fields as $field) { $t->text($field)->default(''); }
    });
    $schema->create('s_attribute_category', static function ($t): void { $t->integer('attribute'); $t->integer('category'); });
    $schema->create('site_content', static function ($t): void { $t->integer('id'); $t->string('pagetitle'); });
    $texts = [1 => ['Atlas Raven'], 2 => ['Atlas', '', 'Raven'], 3 => ['Atlas'], 4 => ['Raven'],
        5 => ["O'Brien"], 6 => ['Київ Ворона'], 7 => ['100%_sale'], 8 => ['100ABsale'],
        9 => array_fill(0, 4, 'Atlas Raven'), 10 => ['', 'Atlas'], 11 => ['', '', '', 'Atlas'],
        12 => ['Base Sparrow'], 13 => ['English Selected'], 14 => ['Ω'], 15 => ['support+tour@example.invalid'],
        16 => ['Route Bridge'], 91 => ['Atlas Raven HiddenOnly']];
    foreach ($texts as $id => $values) {
        $capsule->table('s_attributes')->insert(['id' => $id, 'published' => $id === 91 ? 0 : 1, 'position' => $id, 'alias' => 'attribute-' . $id]);
        $capsule->table('s_attribute_translates')->insert(['attribute' => $id, 'lang' => $id === 12 ? 'base' : 'en'] + array_combine($fields, array_pad($values, 4, '')));
        $capsule->table('s_attribute_category')->insert(['attribute' => $id, 'category' => 2]);
    }
    $capsule->table('s_attribute_translates')->insert(['attribute' => 13, 'lang' => 'base', 'pagetitle' => 'Base Fallback']);
    $capsule->table('s_attribute_translates')->insert(['attribute' => 13, 'lang' => 'uk', 'pagetitle' => 'Український Переклад']);
    $capsule->table('site_content')->insert(['id' => 2, 'pagetitle' => 'Catalog']);
    $before = [$capsule->table('s_attributes')->get()->toJson(), $capsule->table('s_attribute_translates')->get()->toJson()];

    $bindRequest('Atlas Raven'); $q = $query(); $rows = $q->get(); $base = $q->toBase();
    $check($rows->mapWithKeys(static fn ($a) => [(int)$a->id => (int)$a->points])->all() === [9 => 8, 1 => 2, 2 => 2, 3 => 1, 4 => 1, 10 => 1, 11 => 1], "$prefix: score each matching word once in each of four fields, without phrase bonus");
    $check($base->getRawBindings()['select'] === [...array_fill(0, 4, '%Atlas%'), ...array_fill(0, 4, '%Raven%')], 'All word/field score patterns are bound in order');
    $check(!str_contains($base->toSql(), 'Atlas') && !str_contains($base->toSql(), 'Raven'), 'Neither score nor WHERE embeds words in SQL');
    $check(substr_count($base->toSql(), '?') === count($base->getBindings()), 'Every placeholder has a binding including selected locale');
    $connection = $capsule->getConnection(); $sqliteGrammar = $connection->getQueryGrammar();
    try {
        $connection->setQueryGrammar(new Illuminate\Database\Query\Grammars\MySqlGrammar($connection));
        $mysql = $query()->toBase();
        $check(str_contains($mysql->toSql(), "`{$prefix}s_attribute_translates`.`attribute` = `{$prefix}s_attributes`.`id`"), 'MySQL grammar quotes both correlated columns including the table prefix');
        $check($mysql->getRawBindings()['select'] === $base->getRawBindings()['select'] && !str_contains($mysql->toSql(), 'Atlas'), 'MySQL compilation retains bound scoring values');
    } finally { $connection->setQueryGrammar($sqliteGrammar); }
    $page = $query()->paginate(2, ['*'], 'page', 2);
    $check($page->total() === 7 && $page->getCollection()->modelKeys() === [2, 3], 'Pagination keeps relevance and secondary ordering');
    $bindRequest('Raven Atlas');
    $check($query()->get()->modelKeys() === $rows->modelKeys(), 'Word order adds no phrase preference');
    $bindRequest('Atlas Atlas');
    $check($query()->get()->mapWithKeys(static fn ($a) => [(int)$a->id => (int)$a->points])->all() === [9 => 8, 1 => 2, 2 => 2, 3 => 2, 10 => 2, 11 => 2], 'Repeated words retain their scoring contribution');
    foreach (["O'Brien" => [5], 'Київ Ворона' => [6], '100%_sale' => [7, 8], 'support+tour@example.invalid' => [15], 'Route\\Bridge' => [16], ' <b>Atlas</b>   Raven ' => [9, 1, 2, 3, 4, 10, 11], 'Ω Atlas' => [9, 1, 2, 3, 10, 11]] as $needle => $ids) {
        $bindRequest($needle); $q = $query();
        $check($q->get()->modelKeys() === $ids, "Normalization/Unicode/wildcard input follows existing semantics: $needle");
        $check($q->toBase()->getRawBindings()['select'] !== [], 'Retained words use select bindings');
    }
    foreach (['', '   ', '<b></b>', 'ab', 'Ω', 'Ки', '%_', '";()'] as $needle) {
        $bindRequest($needle); $q = $query(); $rows = $q->get();
        $check($rows->count() === 16 && $rows->every(static fn ($a) => (int)$a->points === 0), 'Empty/short/removed words retain all active attributes with zero points');
        $check($q->toBase()->getRawBindings()['select'] === [], 'No word patterns are bound when no words remain');
        $check($rows->modelKeys() === array_keys(array_filter($texts, static fn ($v, $id) => $id !== 91, ARRAY_FILTER_USE_BOTH)), 'Zero-score results keep secondary position ordering');
    }
    $bindRequest(null); $q = $query();
    $check(!str_contains($q->toSql(), ' as points') && $q->get()->count() === 16, 'Absent search leaves query unscored');
    foreach ([["needle' OR 9071=(SELECT SLEEP(5)) --", [13]], ["probe'); DROP TABLE s_attributes; --", []], ['quote"; SELECT 1; --', [13]], [str_repeat('Ворона', 200), []]] as [$needle, $ids]) {
        $bindRequest($needle); $q = $query(); $base = $q->toBase();
        $check(!str_contains($base->toSql(), $needle) && $base->getRawBindings()['select'] !== [], 'SQL punctuation and long Unicode are data-only patterns');
        $check(substr_count($base->toSql(), '?') === count($base->getBindings()), 'SQL-like input retains complete binding count');
        $check($q->get()->modelKeys() === $ids, 'SQL-like input retains ordinary word matches (SELECT matches Selected), without executing SQL');
    }
    $long = str_repeat('Ворона', 200); $bindRequest($long);
    $check($query()->toBase()->getRawBindings()['select'] === array_fill(0, 4, '%' . $long . '%'), 'Long Unicode words remain complete bound patterns');
    foreach (['focused', 'all_words', 'blurred', 'unknown'] as $productMode) {
        $app['config']->set('seiger.settings.sCommerce.basic.search', $productMode); $bindRequest('Atlas Raven');
        $check($query()->get()->modelKeys() === [9, 1, 2, 3, 4, 10, 11], 'Product search mode does not change attribute any-word semantics');
    }
    $bindRequest('attribute-1'); $check($query()->get()->isEmpty(), 'Definition aliases are not part of translated-field search');
    $bindRequest('Alpha Raven'); $sql = $query()->toSql();
    $bindRequest("O'Brien Safety");
    $check($query()->toSql() === $sql, 'Different same-count words leave SQL structure unchanged');
    $bindRequest('Base Sparrow'); $check($query()->get()->modelKeys() === [12], 'Base fallback is used only when no selected translation exists');
    $bindRequest('Fallback'); $check($query()->get()->isEmpty(), 'Existing locale translation takes priority over base');
    $bindRequest('Український Переклад'); $check($query('uk')->get()->modelKeys() === [13], 'Explicit locale selection still joins and ranks safely');
    $bindRequest('Atlas'); $check($query("en' OR 1=1 --")->get()->modelKeys() === [], 'Quoted locale stays bound and only base fallback is considered');

    // The full module reads selected translations, applies search, then its own sort/pagination.
    foreach ([['Atlas Raven', [], [9, 1], 8], ['Atlas Raven', ['page' => 2], [2, 91], 8],
        ['Atlas Raven', ['order' => 'position', 'direc' => 'desc'], [9, 91], 8],
        ['Atlas Raven', ['order' => 'category'], [9, 1], 8],
        ["O'Brien", [], [5], 1], ['Ω', [], [1, 2], 17], ['', [], [1, 2], 17],
        ['HiddenOnly', [], [91], 1], ["probe'); DROP TABLE s_attributes; --", [], [], 0]] as [$needle, $extra, $ids, $total]) {
        $bindRequest($needle, ['get' => 'attributes'] + $extra);
        $_SESSION = ['mgrValidated' => true, '_token' => 'fixture']; $managerCall();
        $items = $views->data['items'];
        $check($items->total() === $total && $items->getCollection()->modelKeys() === $ids, 'Actual manager dispatch retains scores, sorting, pagination and visibility: ' . json_encode([$prefix, $needle, $extra, $items->total(), $items->getCollection()->modelKeys()]));
    }
    $check([$capsule->table('s_attributes')->get()->toJson(), $capsule->table('s_attribute_translates')->get()->toJson()] === $before, 'All search/manager reads leave attribute and translation rows unchanged');
}
echo "Passed $checks attribute search checks (actual model/translation join/manager dispatch; three SQLite prefixes, no site DB).\n";
