<?php
// Actual module/controller admission with SQLite and owned temporary files; no CMS/site bootstrap.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
/** Resolve only the isolated manager container. @since 1.5.0 */
function evo() { return Illuminate\Container\Container::getInstance(); }
/** Resolve the test request; never start a site session. @since 1.5.0 */
function request() { return evo()->make('request'); }
/** Keep method discovery inside this test's owned directory. @since 1.5.0 */
function base_path($path = '') { return $GLOBALS['managerTestRoot'] . '/' . $path; }
require __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/fixtures/MemorySessionHandler.php';

use Illuminate\Container\Container;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Events\Dispatcher;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Facade;
use Seiger\sCommerce\Models\sOrder;
use Seiger\sCommerce\Services\ManagerAccess;

/** Manager identity, effective role grants and side-effect recording without CMS access. @since 1.5.0 */
final class ManagerAccessApp extends Container
{
    public int $manager = 42;
    public array $permissions = ['exec_module'];
    public array $effects = [];
    /** Return the synthetic manager only in mgr context. @since 1.5.0 */
    public function getLoginUserID($context) { return $context === 'mgr' ? $this->manager : 0; }
    /** Match the explicit effective mgr permissions, without an implicit admin bypass. @since 1.5.0 */
    public function hasPermission($permission, $context = '') { return $context === 'web' ? false : in_array($permission, $this->permissions, true); }
    /** Provide fixture defaults rather than site configuration. @since 1.5.0 */
    public function getConfig($key, $default = null) { return $default; }
    /** Use a fixture locale for real adapter title accessors. @since 1.5.0 */
    public function getLocale() { return 'en'; }
    /** Record extension events; no external listeners are installed. @since 1.5.0 */
    public function invokeEvent($event, $data = []) { $this->effects[] = $event; return []; }
    /** Record cache invalidation without touching a site cache. @since 1.5.0 */
    public function clearCache($mode) { $this->effects[] = 'cache:' . $mode; }
}

/** A payment fixture using real persisted method preparation and no provider transport. @since 1.5.0 */
final class ManagerFixturePayment extends Seiger\sCommerce\Payment\CashPayment
{
    public static int $connections = 0;
    /** Return a credential definition with a recognizable secret field. @since 1.5.0 */
    public function defineCredentials(): array { return ['secret' => ['type' => 'text']]; }
    /** Return an explicit settings payload for this isolated adapter. @since 1.5.0 */
    public function prepareCredentials(array $data): string { return json_encode(['secret' => $data['secret'] ?? '']); }
    /** Preserve one setting so an admitted mutation has an observable result. @since 1.5.0 */
    public function prepareSettings(array $data): string { return json_encode(['label' => $data['label'] ?? '']); }
    /** Record the explicit connection action; never call a bank. @since 1.5.0 */
    public function checkConnection($method): array { self::$connections++; return ['success' => true, 'calls' => self::$connections]; }
}

$app = new ManagerAccessApp();
Container::setInstance($app);
Facade::setFacadeApplication($app);
$app->instance('events', new Dispatcher($app));
$app->instance('translator', new Illuminate\Translation\Translator(new Illuminate\Translation\ArrayLoader(), 'en'));
$app->instance('session', new Illuminate\Session\Store('b16', new \Seiger\sCommerce\Tests\Fixtures\MemorySessionHandler()));
$app->instance('cookie', new class {
    /** Return fixture defaults without reading visitor cookies. @since 1.5.0 */
    public function get($key, $default = null) { return $default; }
});
$app->instance('log', new class {
    /** Keep diagnostics local and inert. @since 1.5.0 */
    public function __call($name, $arguments) { return $this; }
});
$app->instance('view', new class {
    /** Stop after actual dispatch/database work; full manager HTML uses separate Blade tests. @since 1.5.0 */
    public function make($name, $data = []) { return new class { public function __toString() { return ''; } }; }
});
if (!class_exists('View', false)) { class_alias(Illuminate\Support\Facades\View::class, 'View'); }
Seiger\sCommerce\Facades\sCommerce::swap(new class {
    /** Avoid optional CMS integrations while exercising the real module cases. @since 1.5.0 */
    public function config($key, $default = null) {
        if ($key === 'basic.available_currencies') return ['EUR', 'USD'];
        return in_array($key, ['basic.orders_on', 'basic.integrations_on', 'basic.payments_on', 'basic.deliveries_on']) ? 0 : $default;
    }
    public function getCurrencyFormat($code) { return ['symbol' => $code]; }
    public function convertPrice($amount, $code) { return number_format($amount, 2) . ' ' . $code; }
    /** Return an inert manager destination for successful redirects. @since 1.5.0 */
    public function moduleUrl() { return \Seiger\sCommerce\Services\ManagerUrl::base(); }
});
$db = new Capsule($app);
$db->addConnection(['driver' => 'sqlite', 'database' => ':memory:']);
$db->setEventDispatcher($app['events']);
$db->setAsGlobal();
$db->bootEloquent();
$app->instance('db', $db->getDatabaseManager());
$app->instance('db.schema', $db->schema());
foreach (['s_payment_methods', 's_delivery_methods'] as $name) {
    $db->schema()->create($name, function ($table) {
        $table->id();
        foreach (['name', 'class', 'identifier', 'uuid', 'title', 'description', 'settings', 'credentials', 'mode', 'currency'] as $field) { $table->text($field)->nullable(); }
        $table->integer('active')->default(0); $table->integer('position')->default(0); $table->decimal('cost')->default(0); $table->timestamps();
    });
}
$db->schema()->create('s_orders', function ($table) {
    $table->id(); $table->integer('status')->default(1); $table->integer('payment_status')->default(0);
    $table->integer('user_id')->default(0); $table->decimal('cost')->default(100); $table->text('currency')->default('EUR');
    foreach (['identifier', 'reference', 'uuid', 'products', 'history', 'manager_notes', 'manager_info', 'user_info', 'payment_info', 'delivery_info', 'meta'] as $field) { $table->text($field)->nullable(); }
    $table->timestamps(); $table->softDeletes();
});
$db->table('s_orders')->insert(['id' => 1, 'identifier' => 'saved-order', 'status' => 1, 'payment_status' => 0, 'history' => '[]', 'manager_notes' => '[]', 'products' => '[]']);
$db->table('s_payment_methods')->insert(['id' => 1, 'name' => 'cash', 'identifier' => '', 'class' => ManagerFixturePayment::class, 'title' => '{"base":"Cash"}', 'description' => '{}', 'credentials' => '{}', 'settings' => '{}']);
$db->table('s_delivery_methods')->insert(['id' => 1, 'name' => 'pickup', 'class' => Seiger\sCommerce\Delivery\PickupDelivery::class, 'title' => '{"base":"Pickup"}', 'description' => '{}']);
$root = sys_get_temp_dir() . '/scommerce-manager-access-' . bin2hex(random_bytes(8));
$GLOBALS['managerTestRoot'] = $root;
mkdir($root . '/custom/config/seiger/settings', 0700, true);
mkdir($root . '/vendor/composer', 0700, true);
mkdir($root . '/vendor/seiger/scommerce/config', 0700, true);
file_put_contents($root . '/custom/config/seiger/settings/sCommerce.php', '<?php return [];');
file_put_contents($root . '/vendor/composer/autoload_classmap.php', '<?php return ' . var_export([
    Seiger\sCommerce\Payment\BankInvoicePayment::class => dirname(__DIR__, 2) . '/src/Payment/BankInvoicePayment.php',
    Seiger\sCommerce\Delivery\CourierDelivery::class => dirname(__DIR__, 2) . '/src/Delivery/CourierDelivery.php',
], true) . ';');
file_put_contents($root . '/vendor/seiger/scommerce/config/excluded_namespaces.php', '<?php return [];');
define('EVO_CORE_PATH', $root . '/');
define('IN_MANAGER_MODE', true);
register_shutdown_function(static function () use ($root): void {
    $parent = realpath(sys_get_temp_dir());
    if (dirname(realpath($root) ?: '') !== $parent || !str_starts_with(basename($root), 'scommerce-manager-access-')) { return; }
    $entries = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($entries as $entry) { $entry->isDir() ? rmdir($entry->getPathname()) : unlink($entry->getPathname()); }
    rmdir($root);
});
$checks = 0;
$check = static function (bool $condition, string $message) use (&$checks): void {
    if (!$condition) { throw new RuntimeException($message); }
    $checks++;
};
define('EVO_MANAGER_URL', 'https://shop.test/manager/');
$module = dirname(__DIR__, 2) . '/module/sCommerceModule.php';
$run = static function (Request $request) use ($app, $module): int {
    $app->instance('request', $request);
    try { require $module; return 200; }
    catch (HttpResponseException $exception) { return $exception->getResponse()->getStatusCode(); }
};
$reset = static function (array $permissions = ['exec_module']) use ($app): void {
    $app->permissions = $permissions; $app->manager = 42; $app->effects = [];
    $_SESSION = ['mgrValidated' => true, '_token' => 'b16-token'];
};
$snapshot = static function () use ($db, $root, $app): array {
    return [array_map(fn ($name) => $db->table($name)->orderBy('id')->get()->toJson(), ['s_orders', 's_payment_methods', 's_delivery_methods']),
        file_get_contents($root . '/custom/config/seiger/settings/sCommerce.php'),
        is_file($root . '/custom/config/seiger/settings/sCommerceCurrencies.php') ? file_get_contents($root . '/custom/config/seiger/settings/sCommerceCurrencies.php') : null,
        $_SESSION, $app->effects, ManagerFixturePayment::$connections];
};

// Independent role/action expectations, exercising actual module entry before any branch.
$groups = [
    'scommerce_orders_edit' => ['orderSearchCustomers', 'orderSave', 'ordersBulkStatus', 'orderRepeatSave', 'orderShipmentSave', 'orderActualQuantitySave'],
    'scommerce_catalog_edit' => ['productSave', 'productDuplicate', 'productDelete', 'sortproductssave', 'modificationsSave', 'prodattributesSave', 'contentSave', 'attributeSave', 'attributeDelete', 'attrvaluesSave'],
    'scommerce_reviews_edit' => ['reviewSave', 'reviewDelete'],
    'scommerce_payments_manage' => ['paymentSave', 'paymentCheck', 'paymentsDiscover'],
    'scommerce_deliveries_manage' => ['deliverySave', 'deliveriesDiscover'],
    'scommerce_currencies_manage' => ['currenciesSave'], 'settings' => ['settingsSave', 'orderDelete'],
    'scommerce_payment_record' => ['containerReturnSave'],
];
foreach ($groups as $permission => $actions) {
    foreach ($actions as $action) {
        foreach (['exec_module', ...array_keys($groups)] as $role) {
            $reset(array_unique(['exec_module', $role]));
            $request = Request::create('/manager/?get=' . $action, 'POST', ['_token' => 'b16-token', 'i' => 1, 'secret' => 'forged', 'currencies__EUR_USD' => '0.01']);
            if ($role !== $permission) {
                $before = $snapshot();
                $check($run($request) === 403, "$role cannot dispatch $action");
                $check($snapshot() === $before, 'Denied dispatch leaves DB, files, session, provider and events unchanged');
            } else { $check(ManagerAccess::check($request, $action) === null, 'The matching action grant admits request validation'); }
        }
        $reset(['exec_module', $permission]);
        foreach (['GET', 'HEAD', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'] as $method) {
            $before = $snapshot();
            $check($run(Request::create('/manager/?get=' . $action, $method, ['_token' => 'b16-token', 'i' => 1])) === 405, "$method cannot mutate $action");
            $check($snapshot() === $before, 'Non-POST leaves every observed state unchanged');
        }
        foreach ([null, '', [], 'wrong'] as $token) {
            $before = $snapshot();
            $check($run(Request::create('/manager/?get=' . $action, 'POST', ['_token' => $token])) === 403, 'Invalid body CSRF fails before dispatch');
            $check($snapshot() === $before, 'Invalid CSRF has no side effects');
        }
        $check($run(Request::create('/manager/?get=' . $action . '&_token=b16-token', 'POST')) === 403, 'A query-only token cannot authorize a mutation');
        $request = Request::create('/manager/?get=' . $action, 'POST', [], [], [], ['HTTP_X_CSRF_TOKEN' => 'b16-token']);
        $check(ManagerAccess::check($request, $action) === null, 'A header token authorizes the same action');
        $request->request->set('_token', 'wrong');
        $check(ManagerAccess::check($request, $action)?->getStatusCode() === 403, 'Wrong body token cannot fall back to a valid header');
        $reset([$permission]);
        $check($run(Request::create('/manager/?get=' . $action, 'POST', ['_token' => 'b16-token'])) === 403, 'Action permission does not replace exec_module');
    }
}
$reset(['exec_module', ...array_keys($groups)]);
Request::enableHttpMethodParameterOverride();
$request = Request::create('/manager/?get=currenciesSave', 'POST', ['_token' => 'b16-token', '_method' => 'DELETE']);
$check($run($request) === 405, 'A physical POST overriding DELETE is refused');
$request = Request::create('/manager/?get=currenciesSave', 'GET', ['_token' => 'b16-token'], [], [], ['HTTP_X_HTTP_METHOD_OVERRIDE' => 'POST']);
$check(ManagerAccess::check($request, 'currenciesSave')?->getStatusCode() === 405, 'A method override header cannot turn GET into a physical POST');
$request = Request::create('/manager/?get=currenciesSave', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'], json_encode(['_token' => 'b16-token']));
$check(ManagerAccess::check($request, 'currenciesSave') === null, 'JSON body tokens are accepted');
$request = Request::create('/manager/?get=currenciesSave&_token=b16-token', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'], '{}');
$check(ManagerAccess::check($request, 'currenciesSave')?->getStatusCode() === 403, 'JSON requests cannot borrow a query token');
foreach ([null, [], '', 12] as $action) { $check($run(Request::create('/manager/', 'POST', ['get' => $action, '_token' => 'b16-token'])) === 403, 'Malformed action rejected'); }
foreach ([0, -1] as $id) { $app->manager = $id; $check($run(Request::create('/manager/?get=settingsSave', 'POST', ['_token' => 'b16-token'])) === 403, 'Effective manager ID required'); }
$app->manager = 42;
$_SESSION['mgrValidated'] = false;
$check($run(Request::create('/manager/?get=settingsSave', 'POST', ['_token' => 'b16-token'])) === 403, 'Validated manager session required');

foreach (['paid' => 'scommerce_payment_record', 'delete' => 'settings'] as $action => $permission) {
    $reset(); $before = $snapshot();
    $check($run(Request::create('/manager/?get=ordersBulkMenu', 'POST', ['_token' => 'b16-token', 'action' => $action, 'ids' => [1]])) === 403, 'Bulk sub-action requires its own grant');
    $check($snapshot() === $before, 'Denied bulk sub-action is inert');
}
foreach (['payments', 'payment', 'deliveries', 'delivery', 'currencies', 'settings', 'getCurrencyItem'] as $view) {
    $reset(); $before = $snapshot();
    $check($run(Request::create('/manager/?get=' . $view, 'GET', ['i' => 1])) === 403, 'Configuration and credential views require their management grant');
    $check($snapshot() === $before, 'Denied configuration view cannot discover methods or invoke events');
}

// Execute admitted production branches, rather than only testing a policy table.
$reset(['exec_module', 'scommerce_currencies_manage']);
$app->instance('request', Request::create('/manager/?get=currenciesSave', 'POST', [
    '_token' => 'b16-token', 'currencies__EUR_USD' => '1.08', 'back' => '&get=currencies&_token=fixture',
]));
$redirect = (static fn () => require $module)();
$check($redirect->getStatusCode() === 303 && str_ends_with($redirect->getTargetUrl(), '&get=currencies'), 'Currency write redirects to a clean GET');
$check((require $root . '/custom/config/seiger/settings/sCommerceCurrencies.php') === ['EUR_USD' => 1.08], 'Actual config holds the admitted typed rates');
$reset(['exec_module', 'settings']);
$check($run(Request::create('/manager/?get=settingsSave', 'POST', ['_token' => 'b16-token', 'basic__label' => 'Authorized'])) === 200, 'Actual settings writer succeeds with settings permission');
$check((require $root . '/custom/config/seiger/settings/sCommerce.php')['basic']['label'] === 'Authorized', 'Actual settings persisted the authorized value');
foreach (['paymentSave' => 'scommerce_payments_manage', 'deliverySave' => 'scommerce_deliveries_manage'] as $action => $permission) {
    $reset(['exec_module', $permission]);
    $check($run(Request::create('/manager/?get=' . $action, 'POST', ['_token' => 'b16-token', 'i' => 1, 'active' => '1', 'secret' => 'authorized-secret', 'label' => 'authorized', 'cost' => '12.50', 'currency' => 'EUR'])) === 200, 'Actual authorized adapter settings writer succeeds');
}
$check(json_decode($db->table('s_payment_methods')->value('credentials'), true) === ['secret' => 'authorized-secret'], 'Only admitted payment settings changed credentials');
$check((float)$db->table('s_delivery_methods')->value('cost') === 12.5, 'Only admitted delivery settings changed delivery cost');

// No catalog or order grant may be used to write financial state through orderSave.
$reset(['exec_module', 'scommerce_orders_edit']);
$check($run(Request::create('/manager/?get=orderSave', 'POST', ['_token' => 'b16-token', 'i' => 1, 'status' => 2, 'note' => 'authorized note'])) === 200, 'Actual order editor can save non-financial changes');
$check((int)$db->table('s_orders')->where('id', 1)->value('status') === 2
    && json_decode($db->table('s_orders')->where('id', 1)->value('manager_notes'), true)[0]['comment'] === 'authorized note', 'Authorized order status and note persisted');
$detailsPost = ['_token' => 'b16-token', 'i' => 1, 'user_info' => ['recipient_person' => 'Test contact', 'recipient_phone' => '1234'],
    'details' => ['fields' => [['name' => 'Floor', 'value' => '4']], 'fields_confirmed' => '1'],
    'note' => '**ready**', 'note_markdown' => '1'];
$before = $snapshot();
$withPayment = $detailsPost;
$withPayment['details']['payment'] = ['method' => '', 'total' => '92.50', 'amount_reason' => 'Review', 'status' => '3', 'status_reason' => 'Verified'];
$check($run(Request::create('/manager/?get=orderSave', 'POST', $withPayment)) === 403, 'Payment dialog requires a payment grant');
$check($snapshot() === $before && !\Seiger\sCommerce\Events\EventScope::active(), 'Refused payment cannot save other staged changes or leave an event scope open');
$reset(['exec_module', 'scommerce_orders_edit', 'scommerce_payment_record']);
$check($run(Request::create('/manager/?get=orderSave', 'POST', $withPayment)) === 200, 'Manager can save confirmed details in one request');
$updated = $db->table('s_orders')->where('id', 1)->first();
$check((float)$updated->cost === 92.5 && (int)$updated->payment_status === 3, 'Updated amount and status persisted');
$check(json_decode($updated->manager_info, true)['fields']['Floor'] === '4'
    && json_decode($updated->user_info, true)['recipient_person'] === 'Test contact'
    && json_decode($updated->manager_notes, true)[1]['markdown'], 'Recipient, order fields and Markdown note persisted');
$app['config']['seiger'] = ['settings' => ['sCommerceCurrencies' => ['EUR_USD' => 1.2]]];
$lines = [['line_key' => 'test', 'quantity' => 2, 'priceNumber' => 40]];
$db->table('s_orders')->insert(['id' => 2, 'identifier' => 'fx', 'currency' => 'EUR', 'cost' => 100,
    'products' => json_encode($lines), 'delivery_info' => json_encode(['cost' => 20]), 'history' => '[]']);
$fx = ['_token' => 'b16-token', 'i' => 2, 'source_currency' => 'EUR', 'products_data' => json_encode($lines),
    'details' => ['payment' => ['source_currency' => 'EUR', 'currency' => 'USD', 'rate' => '1.2']]];
$check($run(Request::create('/manager/?get=orderSave', 'POST', $fx)) === 200, 'Manager can convert an order via the actual save case');
$afterFx = $db->table('s_orders')->where('id', 2)->first();
$check($afterFx->currency === 'USD' && (float)$afterFx->cost === 120.0 && json_decode($afterFx->products, true)[0]['sum'] === '96.00 USD'
    && json_decode($afterFx->delivery_info, true)['cost'] === 24, 'Submitted lines and shipping are converted exactly once');
unset($fx['details']);
$check($run(Request::create('/manager/?get=orderSave', 'POST', $fx)) === 409 && $db->table('s_orders')->where('id', 2)->first() == $afterFx,
    'A second open tab cannot restore the previous currency prices');
$reset(['exec_module', 'scommerce_orders_edit']);
$before = $snapshot();
$check($run(Request::create('/manager/?get=orderSave', 'POST', ['_token' => 'b16-token', 'i' => 1, 'status' => 0, 'note' => 'must not save'])) === 403, 'Order editor cannot bypass delete permission through status zero');
$check($snapshot() === $before, 'Denied deletion status preserves order, notes and events');
foreach ([0, 6, 11] as $from) {
    $db->table('s_orders')->where('id', 1)->update(['payment_status' => $from]);
    $reset(['exec_module', 'scommerce_orders_edit']); $before = $snapshot();
    $check($run(Request::create('/manager/?get=orderSave', 'POST', ['_token' => 'b16-token', 'i' => 1, 'payment_status' => 3, 'status' => 8, 'note' => 'must not save'])) === 403, 'Order edit cannot launder a payment override');
    $check($snapshot() === $before, 'Denied override also preserves order status, notes and history');
}
$reset(['exec_module', 'scommerce_payment_record']);
$check(ManagerAccess::paymentStatus(0, 3), 'Record grant admits manual paid transition');
$check(!ManagerAccess::paymentStatus(0, 6) && !ManagerAccess::paymentStatus(6, 3), 'Refund grant required on both sides of refund state');
$check(!ManagerAccess::paymentStatus(0, 11) && !ManagerAccess::paymentStatus(11, 3), 'Capture grant required on both sides of authorization state');
$check(!ManagerAccess::paymentStatus(3, 0), 'Cancel grant required to clear a payment state');
$app->permissions = ['exec_module', 'scommerce_payment_record', 'scommerce_payment_refund', 'scommerce_payment_capture', 'scommerce_payment_cancel'];
$check(ManagerAccess::paymentStatus(6, 3) && ManagerAccess::paymentStatus(11, 3) && ManagerAccess::paymentStatus(3, 0), 'Matching financial grants retain explicit override behavior');

foreach (['payments' => 'scommerce_payments_manage', 'deliveries' => 'scommerce_deliveries_manage'] as $tab => $permission) {
    $reset(['exec_module', $permission]);
    $table = $tab === 'payments' ? 's_payment_methods' : 's_delivery_methods';
    $before = $db->table($table)->count();
    $rows = $db->table($table)->orderBy('id')->get()->toJson();
    $check($run(Request::create('/manager/?get=' . $tab, 'GET')) === 200, 'Actual method list remains readable for an authorized role');
    $check($db->table($table)->count() === $before, 'GET list does not register newly available classes');
    $check($db->table($table)->orderBy('id')->get()->toJson() === $rows, 'GET list does not update saved settings or credentials');
    $check($run(Request::create('/manager/?get=' . $tab . 'Discover', 'POST', ['_token' => 'b16-token'])) === 200, 'Explicit authorized discovery succeeds');
    $check($db->table($table)->count() === $before + 1, 'POST discovery registers the available method');
    $run(Request::create('/manager/?get=' . $tab . 'Discover', 'POST', ['_token' => 'b16-token']));
    $check($db->table($table)->count() === $before + 1, 'Repeated discovery does not duplicate a class');
}

// Apply/rollback the real migration twice, preserving non-admin grants and shared groups.
foreach (['permissions_groups' => ['name', 'lang_key'], 'permissions' => ['key', 'name', 'lang_key', 'group_id', 'disabled'], 'role_permissions' => ['role_id', 'permission']] as $table => $columns) {
    $db->schema()->create($table, function ($t) use ($columns) { $t->id(); foreach ($columns as $column) { $t->string($column)->nullable(); } $t->timestamps(); });
}
$db->table('role_permissions')->insert(['role_id' => 2, 'permission' => 'existing_permission']);
$migration = require dirname(__DIR__, 2) . '/database/migrations/2026_12_09_000001_add_scommerce_manager_action_permissions.php';
$migration->up(); $migration->up();
$check($db->table('permissions')->count() === 6 && $db->table('role_permissions')->where('role_id', 1)->count() === 6, 'Migration creates exactly six permissions/admin grants idempotently');
$check($db->table('role_permissions')->where('role_id', 2)->count() === 1, 'No new grant is assigned to another role');
$migration->down(); $migration->down();
$check($db->table('permissions')->count() === 0 && $db->table('role_permissions')->count() === 1, 'Repeated rollback removes only these grants');
foreach (['body', 'header', 'query'] as $mode) {
    $reset(['exec_module', 'scommerce_payments_manage']);
    ManagerFixturePayment::$connections = 0;
    $url = '/manager/?get=paymentCheck&i=1' . ($mode === 'query' ? '&_token=b16-token' : '');
    $app->instance('request', Request::create($url, 'POST', $mode === 'body' ? ['_token' => 'b16-token'] : [], [], [],
        $mode === 'header' ? ['HTTP_X_CSRF_TOKEN' => 'b16-token'] : []));
    try { $response = (static fn () => require $module)(); }
    catch (HttpResponseException $exception) { $response = $exception->getResponse(); }
    $check($mode === 'query' ? ($response->getStatusCode() === 403 && ManagerFixturePayment::$connections === 0)
        : ($response->getStatusCode() === 200 && $response->getData(true) === ['success' => true, 'calls' => 1]),
        'Actual connection check requires explicit body/header CSRF before the adapter call');
}

// Direct controller calls are protected even without the legacy module entrypoint.
$reset();
foreach ([
    'OrderBulkStatusController', 'OrderRepeatController', 'OrderShipmentController', 'OrderActualQuantityController',
] as $name) {
    $class = 'Seiger\\sCommerce\\Controllers\\' . $name; $controller = new $class();
    $before = $snapshot();
    $check($controller->handle(Request::create('/', 'POST', ['_token' => 'b16-token']))->getStatusCode() === 403, 'Direct controller requires order-edit permission');
    $check($snapshot() === $before, 'Denied direct controller has no effects');
}

// The package gallery policy retains CMS file rights and adds the catalog grant.
$db->schema()->create('s_products', function ($table) { $table->id(); $table->softDeletes(); });
$db->table('s_products')->insert(['id' => 1]);
$cms = new class extends EvolutionCMS\Core {
    public array $grants = ['exec_module', 'edit_document', 'save_document'];
    /** Avoid the real CMS constructor and its site connections. @since 1.5.0 */
    public function __construct() {}
    /** Return only explicit synthetic CMS file permissions. @since 1.5.0 */
    public function hasPermission($key, $context = '') { return in_array($key, $this->grants, true); }
};
foreach (['upload', 'uploadDownload', 'register', 'addYoutube', 'reorder', 'translate', 'delete'] as $action) {
    $check(!Seiger\sCommerce\Services\ProductGalleryPolicy::allows($action, 1, '1', $cms), 'CMS file rights alone cannot mutate the commerce gallery');
}
$cms->grants[] = 'scommerce_catalog_edit';
$check(Seiger\sCommerce\Services\ProductGalleryPolicy::allows('upload', 1, '1', $cms), 'Catalog and CMS file rights together permit gallery upload');
$check(!Seiger\sCommerce\Services\ProductGalleryPolicy::allows('delete', 1, '1', $cms), 'Gallery deletion retains its additional CMS delete requirement');
$cms->grants[] = 'delete_document';
$check(Seiger\sCommerce\Services\ProductGalleryPolicy::allows('delete', 1, '1', $cms), 'Matching catalog and CMS delete grants permit gallery deletion');
$cms->grants = ['exec_module', 'view_document'];
$check(Seiger\sCommerce\Services\ProductGalleryPolicy::allows('read', 1, '1', $cms), 'Gallery reads retain existing CMS read policy');

// Compile actual manager templates; PHP lint catches broken generated Blade control flow.
$files = new Illuminate\Filesystem\Filesystem();
mkdir($root . '/compiled', 0700);
$compiler = new Illuminate\View\Compilers\BladeCompiler($files, $root . '/compiled');
foreach (array_merge(glob(dirname(__DIR__, 2) . '/views/*Tab.blade.php'), [dirname(__DIR__, 2) . '/views/index.blade.php']) as $template) {
    $compiled = $root . '/compiled/' . basename($template) . '.php';
    file_put_contents($compiled, $compiler->compileString(file_get_contents($template)));
    $pipes = [];
    $process = proc_open([PHP_BINARY, '-l', $compiled], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    $output = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
    fclose($pipes[1]); fclose($pipes[2]);
    $check(proc_close($process) === 0, 'Actual Blade compiles to valid PHP: ' . basename($template) . ' ' . $output);
}
echo "Passed $checks manager access checks (actual module/controllers/config/migration; SQLite, no site or provider HTTP).\n";
