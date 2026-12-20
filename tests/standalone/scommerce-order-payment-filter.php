<?php
// Actual Orders manager dispatch, real payment instances, SQL and Blade; no CMS bootstrap.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
/** Resolve the isolated manager container. @since 1.5.0 */
function app($key = null) { return $key === null ? Illuminate\Container\Container::getInstance() : app()->make($key); }
/** Expose fixture identity/configuration only. @since 1.5.0 */
function evo() { return app(); }
/** Read the real parsed Symfony request used by module/Blade. @since 1.5.0 */
function request($key = null, $default = null) { return $key === null ? app('request') : app('request')->input($key, $default); }
/** Render a deterministic fixture token without a live session. @since 1.5.0 */
function csrf_field() { return '<input type="hidden" name="_token" value="b27-token">'; }
require __DIR__ . '/bootstrap.php';

use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Support\Facades\Facade;
use Seiger\sCommerce\Checkout\sCheckout;
use Seiger\sCommerce\Models\sPaymentMethod;
use Seiger\sCommerce\Payment\CashPayment;
use Seiger\sCommerce\Payment\BankInvoicePayment;

/** An authenticated manager with no external event handlers. @since 1.5.0 */
final class OrderFilterApplication extends Illuminate\Container\Container
{
    public int $perpage = 50;
    public bool $editOrders = false;
    /** Only the repeat action rendering check uses edit permissions. @since 1.5.0 */
    public function hasPermission($permission, $context = '') {
        return $context !== 'web' && ($permission === 'exec_module' || ($this->editOrders && $permission === 'scommerce_orders_edit'));
    }
    /** Supply one synthetic manager identity. @since 1.5.0 */
    public function getLoginUserID($context) { return $context === 'mgr' ? 42 : 0; }
    /** Use package defaults without site configuration. @since 1.5.0 */
    public function getConfig($key, $default = null) { return $default; }
    /** Resolve saved payment titles in the fixture language. @since 1.5.0 */
    public function getLocale(): string { return 'en'; }
    /** Keep optional manager extension code out of this fixture. @since 1.5.0 */
    public function invokeEvent($event, $params = []) { return []; }
    /** Keep metadata-conflict warnings off site logs/output. @since 1.5.0 */
    public function logEvent(...$arguments): void {}
}
/** A third-party gateway inheriting the actual name-plus-identifier implementation. @since 1.5.0 */
final class OrderFilterCard extends CashPayment
{
    /** Reuse real BasePaymentMethod constructor/settings/title behavior. @since 1.5.0 */
    public function getName(): string { return 'card'; }
}
$app = new OrderFilterApplication(); Illuminate\Container\Container::setInstance($app); Facade::setFacadeApplication($app);
$app->instance('config', new Illuminate\Config\Repository());
$app->instance('events', new Illuminate\Events\Dispatcher($app));
$loader = new Illuminate\Translation\ArrayLoader(); $package = dirname(__DIR__, 2);
$loader->addMessages('en', 'global', require $package . '/lang/en/global.php', 'sCommerce');
$loader->addMessages('en', 'order', require $package . '/lang/en/order.php', 'sCommerce');
$loader->addMessages('en', 'global', ['cancel' => 'Cancel']);
$app->instance('translator', new Illuminate\Translation\Translator($loader, 'en'));
Seiger\sCommerce\Facades\sCommerce::swap(new class {
    /** Enable the actual payment metadata path and keep other CMS integrations inert. @since 1.5.0 */
    public function config($key, $default = null) {
        return match ($key) { 'basic.payments_on', 'basic.orders_on' => 1,
            'basic.deliveries_on', 'basic.integrations_on' => 0, 'currencies', 'basic.available_currencies' => [], default => $default };
    }
    /** Keep generated links in an inert manager destination. @since 1.5.0 */
    public function moduleUrl(): string { return '/manager/?a=112&id=1'; }
    /** Avoid unrelated currency services while rendering actual order rows. @since 1.5.0 */
    public function convertPrice($value, $currency = null): string { return number_format((float)$value, 2, '.', ''); }
});
$db = new Capsule($app); $db->setAsGlobal(); $db->bootEloquent();
$app->instance('db', $db->getDatabaseManager());
$root = sys_get_temp_dir() . '/scommerce-order-filter-' . bin2hex(random_bytes(8));
mkdir($root . '/custom/config/seiger/settings', 0700, true); mkdir($root . '/compiled', 0700);
file_put_contents($root . '/custom/config/seiger/settings/sCommerce.php', '<?php return [];');
define('EVO_CORE_PATH', $root . '/'); define('IN_MANAGER_MODE', true);
$files = new Illuminate\Filesystem\Filesystem();
register_shutdown_function(static function () use ($files, $root): void {
    if (dirname(realpath($root) ?: '') === realpath(sys_get_temp_dir()) && str_starts_with(basename($root), 'scommerce-order-filter-')) { $files->deleteDirectory($root); }
});
$compiler = new Illuminate\View\Compilers\BladeCompiler($files, $root . '/compiled');
$compiler->directive('svg', static fn ($expression) => '<svg aria-hidden="true"></svg>');
$engines = new Illuminate\View\Engines\EngineResolver();
$engines->register('blade', static fn () => new Illuminate\View\Engines\CompilerEngine($compiler, $files));
$views = new Illuminate\View\Factory($engines, new Illuminate\View\FileViewFinder($files, []), $app['events']);
$views->addNamespace('sCommerce', $package . '/views'); $views->setContainer($app);
Illuminate\Pagination\Paginator::viewFactoryResolver(static fn () => $views);
Illuminate\Pagination\Paginator::currentPageResolver(static fn () => (int)request('page', 1));
Illuminate\Pagination\Paginator::currentPathResolver(static fn () => '/manager/');
Illuminate\Pagination\Paginator::queryStringResolver(static fn () => request()->query());
$viewPath = getenv('SCOMMERCE_PAYMENT_FILTER_VIEW') ?: $package . '/views/ordersTab.blade.php';
$proxy = new class($views, $viewPath) {
    public array $data = [];
    /** Capture module data and render its actual Orders child view. @since 1.5.0 */
    public function __construct(private Illuminate\View\Factory $views, private string $file) {}
    /** Bypass only the CMS-dependent outer layout. @since 1.5.0 */
    public function make($name, $data = []) { $this->data = $data; return $name === 'sCommerce::index' ? $this->views->file($this->file, $data) : $this->views->make($name, $data); }
};
$app->instance('view', $proxy);
if (!class_exists('View', false)) { class_alias(Illuminate\Support\Facades\View::class, 'View'); }
if (!class_exists('sCommerce', false)) { class_alias(Seiger\sCommerce\Facades\sCommerce::class, 'sCommerce'); }
$_SESSION = ['mgrValidated' => true, '_token' => 'b27-token'];
$module = getenv('SCOMMERCE_ORDER_FILTER_MODULE') ?: $package . '/module/sCommerceModule.php';
$dispatch = static function (array $filters = []) use ($app, $module): string {
    $app->instance('request', Illuminate\Http\Request::create('/manager/?' . http_build_query(array_replace(['get' => 'orders', 'order' => 'id', 'direc' => 'asc'], $filters)), 'GET', [], ['scom_orders_page_items' => $app->perpage]));
    ob_start(); try { require $module; } finally { $html = ob_get_clean(); }
    return $html;
};
$checks = 0;
$check = static function (bool $ok, string $label) use (&$checks): void { if (!$ok) { throw new RuntimeException($label); } $checks++; };
$ids = static fn () => $proxy->data['items']->getCollection()->modelKeys();
$opaque = 'card,Case&"Київ ';
$literal = "cardx' OR 1=1 --";
foreach (['', 'evo_', 'shop-'] as $prefix) {
    $db->getDatabaseManager()->purge(); $db->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => $prefix]);
    $schema = $db->schema(); $app->instance('db.schema', $schema); Illuminate\Support\Facades\Schema::clearResolvedInstance('db.schema');
    // SQLite already unquotes JSON strings; identity bridges unchanged legacy
    // delivery/search expressions only. Payment filtering uses native JSON grammar.
    $pdo = new Pdo\Sqlite('sqlite::memory:'); $db->getConnection()->setPdo($pdo);
    $pdo->createFunction('JSON_UNQUOTE', static fn ($value) => $value, 1);
    $pdo->createFunction('CONCAT_WS', static fn ($separator, ...$parts) => implode((string)$separator, array_filter($parts, static fn ($v) => $v !== null)), -1);
    $schema->create('s_payment_methods', static function ($t): void {
        $t->id(); foreach (['name', 'class', 'uuid', 'identifier', 'title', 'description', 'settings', 'credentials'] as $field) { $t->text($field)->nullable(); }
        $t->integer('active')->default(1); $t->integer('position')->default(0); $t->timestamps();
    });
    $schema->create('s_orders', static function ($t): void {
        $t->id(); foreach (['identifier', 'uuid', 'reference', 'comment', 'payment_info', 'delivery_info', 'user_info', 'meta', 'history', 'manager_notes', 'domain'] as $field) { $t->text($field)->nullable(); }
        $t->integer('status')->default(1); $t->integer('payment_status')->default(0); $t->decimal('cost')->default(10); $t->string('currency')->default('EUR'); $t->timestamps(); $t->softDeletes();
    });
    $methods = [['cash', '', CashPayment::class, 'Cash'], ['bank_invoice', '', BankInvoicePayment::class, 'Bank'],
        ['card', '_A', OrderFilterCard::class, 'Card alpha'], ['card', '_B', OrderFilterCard::class, 'Card beta'],
        ['card', substr($opaque, 4), OrderFilterCard::class, 'Card special'], ['card', substr($literal, 4), OrderFilterCard::class, 'Card literal']];
    foreach ($methods as [$name, $identifier, $class, $title]) {
        $db->table('s_payment_methods')->insert(['name' => $name, 'identifier' => $identifier, 'class' => $class,
            'title' => json_encode(['en' => $title]), 'description' => '{}', 'settings' => '{"key":"wrong-key"}', 'credentials' => '{}']);
    }
    $checkout = (new ReflectionClass(sCheckout::class))->newInstanceWithoutConstructor();
    foreach (sPaymentMethod::query()->orderBy('id')->get() as $row) { $checkout->registerPaymentMethod(new $row->class($row->identifier)); }
    $app->instance(sCheckout::class, $checkout); Seiger\sCommerce\Facades\sCheckout::clearResolvedInstance(sCheckout::class);
    $orders = [[1,'cash',1,0,1,'pickup'],[2,'card_A',2,3,5,'pickup'],[3,'card_B',2,0,6,'courier'],[4,'card_A',3,3,7,'courier'],
        [5,'bank_invoice',1,0,8,'pickup'],[6,$opaque,2,3,9,'courier'],[7,'card_A_extra',2,3,10,'pickup'],[8,'card_A',2,3,11,'pickup'],
        [9,'card_A',2,3,12,'pickup'],[10,$literal,1,0,13,'pickup'],[11,'card_A',2,3,14,'pickup']];
    foreach ($orders as [$id,$key,$status,$paymentStatus,$day,$delivery]) {
        $db->table('s_orders')->insert(['id' => $id, 'status' => $status, 'payment_status' => $paymentStatus,
            'payment_info' => json_encode(['method' => $key]), 'delivery_info' => json_encode(['method' => $delivery]), 'user_info' => '{"first_name":"Client"}',
            'reference' => 'REF-' . $id, 'comment' => in_array($id,[2,4],true) ? 'Needle' : '',
            'meta' => $id === 8 ? '{"integration":{"environment":"test"}}' : null, 'created_at' => sprintf('2026-12-%02d 12:00:00',$day),
            'deleted_at' => $id === 9 ? '2026-12-13 12:00:00' : null]);
    }
    $snapshot = [$db->table('s_orders')->get()->toJson(), $db->table('s_payment_methods')->get()->toJson()];
    $db->getConnection()->enableQueryLog();
    $html = $dispatch(['payment_method' => ['card_A']]);
    $check(!str_contains($html, 'data-repeat-url'), 'A read-only manager has no repeat action');
    $check($proxy->data['paymentMethods']->keys()->all() === ['cash','bank_invoice','card_A','card_B',$opaque,$literal], 'Actual manager retains every full-key filter entry: ' . $prefix);
    $check($ids() === [2,4,11], 'A configured key matches only its exact live non-deleted orders');
    preg_match_all('/<input\b[^>]*data-filter-param="payment_method"[^>]*>/', $html, $tags);
    $values = []; $checked = [];
    foreach ($tags[0] as $tag) {
        preg_match('/value="([^"]*)"/', $tag, $value); $key = html_entity_decode($value[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $values[] = $key; if (preg_match('/\schecked(?:\s|>|=)/', $tag)) { $checked[] = $key; }
    }
    $check($values === ['cash','bank_invoice','card_A','card_B',$opaque,$literal] && $checked === ['card_A'], 'Actual Blade uses complete escaped values and checks only the selected instance');
    $check(str_contains($html,'Card alpha') && str_contains($html,'Card beta') && !str_contains($html,'value="wrong-key"'), 'Instance labels remain distinct and provider settings cannot shadow keys');
    foreach (['cash' => [1], 'bank_invoice' => [5], 'card_A' => [2,4,11], 'card_B' => [3], 'card' => [], 'missing' => []] as $key => $expected) {
        $dispatch(['payment_method' => $key]); $check($ids() === $expected, 'Legacy scalar/full-key URL has exact matches: ' . $key);
    }
    $dispatch(['payment_method' => 'cash,bank_invoice']); $check($ids() === [1,5], 'Bookmarked built-in comma-separated URLs still work');
    $dispatch(['payment_method' => ['card_A','card_B']]); $check($ids() === [2,3,4,11], 'Multiple configured keys combine with OR within the payment filter');
    $dispatch(['payment_method' => [$opaque]]); $check($ids() === [6] && $proxy->data['selectedPaymentMethods'] === [$opaque], 'Array transport preserves comma, case, Unicode, quotes and trailing identifier whitespace');
    $dispatch(['payment_method' => [$literal]]); $check($ids() === [10], 'SQL-looking method keys remain literal bound data');
    $queries = $db->getConnection()->getQueryLog();
    $check(!array_filter($queries, static fn ($q) => str_contains($q['query'], $literal)), 'No payment key is interpolated into executed SQL');
    $dispatch(['payment_method' => ['card_A'], 'status' => 2, 'payment_status' => 3, 'delivery_method' => 'pickup', 'date_from' => '2026-12-05', 'date_to' => '2026-12-10']);
    $check($ids() === [2], 'Payment key combines with status, payment state, delivery and date filters');
    $dispatch(['payment_method' => ['card_A'], 'search' => 'Needle']); $check($ids() === [2,4], 'Search remains an AND condition around complete payment keys');
    $dispatch(['payment_method' => ['card_A'], 'environment' => 'test']); $check($ids() === [8], 'The same full key respects the separate test-order view');
    $dispatch(['payment_method' => ['cash', ['bad'], null, false]]); $check($ids() === [1], 'Malformed array entries are ignored without string-conversion warnings');
    $app->perpage = 2; $html = $dispatch(['payment_method' => ['card_A'], 'page' => 2]);
    $check($ids() === [11] && $proxy->data['items']->total() === 3, 'Pagination counts only the exact selected instance: ' . json_encode([$ids(), $proxy->data['items']->total(), $proxy->data['items']->currentPage(), $proxy->data['items']->perPage()]));
    $check(str_contains(html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8'), 'payment_method%5B0%5D=card_A'), 'Actual pagination retains the full array-valued key');
    $app->perpage = 50;
    $app->editOrders = true;
    $editableList = $dispatch(['payment_method' => ['card_A']]);
    $app->editOrders = false;
    $check(substr_count($editableList, 'data-repeat-url="') === 3 && str_contains($editableList, 'data-repeat-number="2"')
        && str_contains(html_entity_decode($editableList), 'get=order&i=0&repeat_from=2"')
        && str_contains($editableList, 'window.alertify.confirm(') && !str_contains($editableList, 'global.cancel'),
        'Each editable row confirms before opening the correct draft');
    $check([$db->table('s_orders')->get()->toJson(), $db->table('s_payment_methods')->get()->toJson()] === $snapshot, 'Filtering does not alter saved orders, settings or credentials');
    $mysql = new Illuminate\Database\MySqlConnection(static function () { throw new LogicException('No MySQL server is used'); }, 'fixture', $prefix);
    $compiled = $mysql->table('s_orders')->whereIn('payment_info->method', [$literal]);
    $check(str_contains(strtolower($compiled->toSql()), 'json_unquote(json_extract(') && $compiled->getBindings() === [$literal], 'MySQL grammar retains equivalent JSON extraction and bound opaque keys');
}
echo "Passed $checks order payment filter checks (actual module/payment metadata/Blade, three SQLite prefixes; MySQL grammar only).\n";
