<?php
// Isolated actual review/module fixture: prefixed SQLite and an owned temporary config.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
/** Resolve the isolated manager container, never a CMS. @since 1.5.0 */
function evo() { return Illuminate\Container\Container::getInstance(); }
/** Read only the currently bound synthetic request. @since 1.5.0 */
function request($key = null, $default = null) { return $key === null ? evo()->make('request') : evo()->make('request')->input($key, $default); }
require dirname(__DIR__) . '/bootstrap.php';
require_once __DIR__ . '/MemorySessionHandler.php';

/** Effective manager permissions and observable cache effects for review tests. @since 1.5.0 */
final class ReviewTestApplication extends Illuminate\Container\Container
{
    public array $permissions = ['exec_module', 'scommerce_reviews_edit'];
    public int $manager = 42;
    public array $effects = [];
    public bool $veto = false;
    public bool $throwSaved = false;
    public bool $cacheFailure = false;
    /** Return only the synthetic manager identity. @since 1.5.0 */
    public function getLoginUserID($context) { return $context === 'mgr' ? $this->manager : 0; }
    /** Grant only explicit manager permissions. @since 1.5.0 */
    public function hasPermission($key, $context = '') { return $context !== 'web' && in_array($key, $this->permissions, true); }
    /** Return fixture defaults without loading site configuration. @since 1.5.0 */
    public function getConfig($key, $default = null) { return $default; }
    /** Record cache changes only after the outer transaction commits. @since 1.5.0 */
    public function clearCache($type) {
        if ($this['db']->connection()->transactionLevel() !== 0) { throw new RuntimeException('Cache ran before commit'); }
        if ($this->cacheFailure) { throw new RuntimeException('private cache fixture'); }
        $this->effects[] = ['cache', $type];
    }
    /** Record manager UI hooks so invalid writes can prove they invoke none. @since 1.5.0 */
    public function invokeEvent($name, $params = []) { $this->effects[] = ['event', $name]; return []; }
}
$app = new ReviewTestApplication();
Illuminate\Container\Container::setInstance($app);
Illuminate\Support\Facades\Facade::setFacadeApplication($app);
$package = dirname(__DIR__, 3);
$loader = new Illuminate\Translation\ArrayLoader();
$loader->addMessages('en', 'global', require $package . '/lang/en/global.php', 'sCommerce');
$app->instance('translator', new Illuminate\Translation\Translator($loader, 'en'));
$app->instance('events', new Illuminate\Events\Dispatcher($app));
$app->instance('session', new Illuminate\Session\Store('b17', new \Seiger\sCommerce\Tests\Fixtures\MemorySessionHandler()));
$app->instance('log', new class {
    public array $records = [];
    /** Record diagnostic metadata without external log IO. @since 1.5.0 */
    public function __call($method, $args) { $this->records[] = [$method, $args]; return $this; }
});
Seiger\sCommerce\Facades\sCommerce::swap(new class {
    /** Keep optional integrations disabled in actual module dispatch. @since 1.5.0 */
    public function config($key, $default = null) { return in_array($key, ['basic.orders_on', 'basic.integrations_on', 'basic.payments_on', 'basic.deliveries_on']) ? 0 : $default; }
    /** Supply an inert redirect target for the real module. @since 1.5.0 */
    public function moduleUrl() { return '/manager/index.php?a=112&id=1'; }
});
$db = new Illuminate\Database\Capsule\Manager($app);
$db->addConnection($reviewParallelConnection ?? ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => 'b17_']);
$db->setEventDispatcher($app['events']);
$db->setAsGlobal();
$db->bootEloquent();
$app->instance('db', $db->getDatabaseManager());
$app->instance('db.schema', $db->schema());
$db->getConnection()->setTransactionManager(new Illuminate\Database\DatabaseTransactionsManager());
$db->schema()->create('s_products', static function ($table): void { $table->id(); $table->decimal('rating', 3, 1)->default(0); $table->text('votes')->nullable(); });
$migration = file_get_contents($package . '/database/migrations/2023_12_27_190234_ecommerce_structure_tables.php');
$start = strpos($migration, "\$this->createTableIfMissing('s_reviews', ");
$end = strpos($migration, "\n        });", $start) + strlen("\n        });");
$schema = str_replace(["\$this->createTableIfMissing", 'Blueprint $table'], ['\\Illuminate\\Support\\Facades\\Schema::create', '\\Illuminate\\Database\\Schema\\Blueprint $table'], substr($migration, $start, $end - $start));
eval($schema);
$db->schema()->table('s_reviews', static function ($table): void { $table->string('future_system')->default('safe'); });
$root = sys_get_temp_dir() . '/scommerce-review-write-' . bin2hex(random_bytes(8));
mkdir($root . '/custom/config/seiger/settings', 0700, true);
file_put_contents($root . '/custom/config/seiger/settings/sCommerce.php', '<?php return [];');
define('EVO_CORE_PATH', $root . '/');
define('IN_MANAGER_MODE', true);
$fixturePid = getmypid();
register_shutdown_function(static function () use ($root, $fixturePid): void {
    if (getmypid() !== $fixturePid) { return; }
    if (dirname(realpath($root) ?: '') !== realpath(sys_get_temp_dir()) || !str_starts_with(basename($root), 'scommerce-review-write-')) { return; }
    unlink($root . '/custom/config/seiger/settings/sCommerce.php');
    foreach (['custom/config/seiger/settings', 'custom/config/seiger', 'custom/config', 'custom', ''] as $path) { rmdir($root . ($path === '' ? '' : '/' . $path)); }
});
Carbon\Carbon::setTestNow('2026-12-09 12:00:00');
Seiger\sCommerce\Models\sReview::saving(static fn () => !$app->veto);
Seiger\sCommerce\Models\sReview::deleting(static fn () => !$app->veto);
Seiger\sCommerce\Models\sReview::saved(static function () use ($app): void { if ($app->throwSaved) { throw new RuntimeException('private saved listener fixture'); } });
$reset = static function () use ($db, $app): void {
    $db->table('s_reviews')->delete(); $db->table('s_products')->delete();
    foreach ([1 => [4 => 1, 5 => 1], 2 => [2 => 1], 3 => []] as $id => $stars) {
        $votes = array_replace(['total' => array_sum($stars), 1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0], $stars);
        $sum = 0; foreach ($stars as $star => $count) { $sum += $star * $count; }
        $db->table('s_products')->insert(['id' => $id, 'rating' => $votes['total'] ? $sum / $votes['total'] : 0, 'votes' => json_encode($votes)]);
    }
    foreach ([1 => [1, 0, 5, 1, 'uk'], 2 => [1, 0, 4, 1, 'uk'], 3 => [1, 1, 3, 0, 'uk'], 4 => [2, 0, 2, 1, 'uk'], 5 => [1, 0, 4, 0, 'en'], 6 => [0, 0, 5, 0, 'base']] as $id => [$product, $parent, $rating, $published, $lang]) {
        $db->table('s_reviews')->insert(['id' => $id, 'product' => $product, 'parent' => $parent, 'rating' => $rating, 'published' => $published, 'lang' => $lang,
            'user' => 77, 'name' => 'Customer', 'title' => 'Original', 'message' => 'Original message', 'image' => 'images/scommerce.svg',
            'created_at' => '2025-01-02 03:04:05', 'updated_at' => '2025-01-02 03:04:05']);
    }
    $app->permissions = ['exec_module', 'scommerce_reviews_edit']; $app->manager = 42;
    $app->effects = []; $app->veto = $app->throwSaved = $app->cacheFailure = false;
    $app['log']->records = [];
    $_SESSION = ['mgrValidated' => true, '_token' => 'b17-token'];
};
$snapshot = static fn (): array => [$db->table('s_reviews')->orderBy('id')->get()->toJson(), $db->table('s_products')->orderBy('id')->get()->toJson(), $_SESSION, $app->effects];
$call = static function (array $input = [], string $method = 'POST', string $action = 'save', string $query = '') use ($app) {
    $request = Illuminate\Http\Request::create('/manager/?' . $query, $method, array_replace(['i' => 1, '_token' => 'b17-token'], $input));
    $app->instance('request', $request);
    return (new Seiger\sCommerce\Controllers\ReviewActionController())->{$action}($request);
};
$moduleCall = static function (array $input = [], string $method = 'POST', string $action = 'reviewSave') use ($app, $package): int {
    $request = Illuminate\Http\Request::create('/manager/?get=' . $action, $method, array_replace(['i' => 1, '_token' => 'b17-token'], $input));
    $app->instance('request', $request);
    try { require $package . '/module/sCommerceModule.php'; return 200; }
    catch (Illuminate\Http\Exceptions\HttpResponseException $error) { return $error->getResponse()->getStatusCode(); }
};
$votes = static fn (int $id): array => json_decode($db->table('s_products')->where('id', $id)->value('votes'), true);
$row = static fn (int $id = 1): ?object => $db->table('s_reviews')->where('id', $id)->first();
$reset();
