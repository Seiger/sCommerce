<?php
// Actual manager dispatch, discovery persistence and Payments Blade; no CMS/site bootstrap.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
/** Resolve the isolated container used by Blade and facades. @since 1.5.0 */
function app($key = null) { return $key === null ? Illuminate\Container\Container::getInstance() : app()->make($key); }
/** Supply a synthetic manager identity, never the installed CMS. @since 1.5.0 */
function evo() { return app(); }
/** Read only the current fixture request. @since 1.5.0 */
function request() { return app('request'); }
/** Confine classmap/exclusion reads to the owned test directory. @since 1.5.0 */
function base_path($path = '') { return $GLOBALS['paymentManagerRoot'] . '/' . $path; }
/** Render a deterministic token without starting a session. @since 1.5.0 */
function csrf_field() { return '<input type="hidden" name="_token" value="b24-token">'; }
require __DIR__ . '/bootstrap.php';

// The real dump() hook uses HTML-like buffered output instead of CLI's separate stream.
$dumped = [];
Symfony\Component\VarDumper\VarDumper::setHandler(static function ($value) use (&$dumped): void {
    $dumped[] = $value;
    echo '<pre class="sf-dump">' . htmlspecialchars(json_encode($value), ENT_QUOTES, 'UTF-8') . '</pre>';
});

use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Facade;
use Seiger\sCommerce\Payment\CashPayment;
use Seiger\sCommerce\Payment\PaymentMethodDiagnostics;

/** Admit explicit manager grants and keep all CMS integrations inert. @since 1.5.0 */
final class PaymentManagerApplication extends Illuminate\Container\Container
{
    public array $permissions = ['exec_module', 'scommerce_payments_manage'];
    /** Supply one synthetic authenticated manager. @since 1.5.0 */
    public function getLoginUserID($context) { return $context === 'mgr' ? 42 : 0; }
    /** Enforce only the fixture's explicitly assigned grants. @since 1.5.0 */
    public function hasPermission($permission, $context = '') { return in_array($permission, $this->permissions, true); }
    /** Keep controller locale/settings independent of a site. @since 1.5.0 */
    public function getConfig($key, $default = null) { return $default; }
    /** Supply no external tab handlers or event listeners. @since 1.5.0 */
    public function invokeEvent($name, $params = []) { return []; }
}

/** Capture the exact log payload and simulate channel/write failures. @since 1.5.0 */
final class PaymentManagerLog
{
    public array $records = [];
    public string $failure = '';
    /** Select the real package channel name without using disk logging. @since 1.5.0 */
    public function channel($name): self {
        if ($this->failure === 'channel') { throw new RuntimeException('b24-secret logger channel failure'); }
        if ($name !== 'scommerce') { throw new LogicException('Unexpected channel'); }
        return $this;
    }
    /** Capture metadata only, or fail before writing a record. @since 1.5.0 */
    public function warning($message, $context = []): void {
        if ($this->failure === 'write') { throw new RuntimeException('b24-secret logger write failure'); }
        $this->records[] = compact('message', 'context');
    }
    /** Capture the old registration path too, for baseline leakage detection. @since 1.5.0 */
    public function error($message, $context = []): void { $this->records[] = compact('message', 'context'); }
}

/** Real payment interface via CashPayment, with no database/provider constructor. @since 1.5.0 */
class PaymentManagerHealthy extends CashPayment
{
    public static array $identifiers = [];
    public string $fixtureIdentifier;
    /** Capture the configured instance identifier without credentials or transport. @since 1.5.0 */
    public function __construct(string $identifier = '') { $this->fixtureIdentifier = $identifier; self::$identifiers[] = $identifier; }
    /** Provide a stable discovery name. @since 1.5.0 */
    public function getName(): string { return 'b24_healthy'; }
    /** Provide trusted manager type markup. @since 1.5.0 */
    public function getType(): string { return '<b>Healthy type</b>'; }
    /** Expose the instance identifier to the actual list renderer. @since 1.5.0 */
    public function getTitle(?string $lang = null): string { return 'Healthy payment ' . ($this->fixtureIdentifier ?: 'default'); }
    /** Keep the actual description path covered without tooltip HTML. @since 1.5.0 */
    public function getDescription(?string $lang = null): string { return ''; }
}
/** A second valid class after failing candidates, proving discovery continues. @since 1.5.0 */
final class PaymentManagerSecond extends PaymentManagerHealthy
{
    /** Persist a distinct payment name. @since 1.5.0 */
    public function getName(): string { return 'b24_second'; }
    /** Render a recognizable healthy row after failures. @since 1.5.0 */
    public function getTitle(?string $lang = null): string { return 'Second healthy payment'; }
}
/** Simulate a provider constructor failure with sensitive diagnostic text. @since 1.5.0 */
final class PaymentManagerBadConstructor extends PaymentManagerHealthy
{
    /** Fail without network access or writes. @since 1.5.0 */
    public function __construct(string $identifier = '') { throw new RuntimeException('b24-secret credential=private /private/provider.php <script>secret</script>'); }
}
/** Fail after construction while discovery reads the provider name. @since 1.5.0 */
final class PaymentManagerBadName extends PaymentManagerHealthy
{
    /** Exercise the existing registration catch after successful reflection. @since 1.5.0 */
    public function getName(): string { throw new Error('b24-secret name metadata'); }
}
/** Fail during list metadata loading, after a healthy constructor and type. @since 1.5.0 */
final class PaymentManagerBadTitle extends PaymentManagerHealthy
{
    /** Ensure a partial row is not rendered after metadata failure. @since 1.5.0 */
    public function getTitle(?string $lang = null): string { throw new TypeError('b24-secret title metadata'); }
}

$root = sys_get_temp_dir() . '/scommerce-payment-manager-' . bin2hex(random_bytes(8));
$GLOBALS['paymentManagerRoot'] = $root;
foreach (['custom/config/seiger/settings', 'vendor/composer', 'vendor/seiger/scommerce/config', 'autoload', 'compiled'] as $path) { mkdir($root . '/' . $path, 0700, true); }
file_put_contents($root . '/custom/config/seiger/settings/sCommerce.php', '<?php return [];');
file_put_contents($root . '/vendor/seiger/scommerce/config/excluded_namespaces.php', '<?php return ["B24Excluded\\\\"];');
define('EVO_CORE_PATH', $root . '/'); define('IN_MANAGER_MODE', true);
$files = new Illuminate\Filesystem\Filesystem();
register_shutdown_function(static function () use ($root, $files): void {
    if (dirname(realpath($root) ?: '') === realpath(sys_get_temp_dir()) && str_starts_with(basename($root), 'scommerce-payment-manager-')) { $files->deleteDirectory($root); }
});
$autoloads = [];
foreach (['B24RuntimeFailure' => '<?php throw new RuntimeException("b24-secret autoload runtime"); if (true) { class B24RuntimeFailure extends \\Seiger\\sCommerce\\Payment\\CashPayment {} }',
          'B24ErrorFailure' => '<?php throw new Error("b24-secret autoload error"); if (true) { class B24ErrorFailure extends \\Seiger\\sCommerce\\Payment\\CashPayment {} }',
          'B24ParseFailure' => '<?php class B24ParseFailure extends \\Seiger\\sCommerce\\Payment\\CashPayment { invalid b24-secret }',
          'B24Excluded\\Candidate' => '<?php throw new RuntimeException("Excluded class was loaded");'] as $name => $source) {
    $path = $root . '/autoload/' . count($autoloads) . '.php';
    file_put_contents($path, $source); $autoloads[$name] = $path;
}
$autoloadCalls = [];
spl_autoload_register(static function ($class) use ($autoloads, &$autoloadCalls): void {
    if (isset($autoloads[$class])) { $autoloadCalls[] = $class; require $autoloads[$class]; }
}, true, true);
$map = [PaymentManagerHealthy::class => __FILE__, ...$autoloads, PaymentManagerBadConstructor::class => __FILE__, PaymentManagerBadName::class => __FILE__, PaymentManagerSecond::class => __FILE__];
file_put_contents($root . '/vendor/composer/autoload_classmap.php', '<?php return ' . var_export($map, true) . ';');
$app = new PaymentManagerApplication(); Illuminate\Container\Container::setInstance($app); Facade::setFacadeApplication($app);
$app->instance('events', new Illuminate\Events\Dispatcher($app));
$loader = new Illuminate\Translation\ArrayLoader();
$loader->addMessages('en', 'global', require dirname(__DIR__, 2) . '/lang/en/global.php', 'sCommerce');
$app->instance('translator', new Illuminate\Translation\Translator($loader, 'en'));
$app->instance('cookie', new class {
    /** Use the package page-size default without visitor cookies. @since 1.5.0 */
    public function get($key, $default = null) { return $default; }
});
$logger = new PaymentManagerLog(); $app->instance('log', $logger);
Seiger\sCommerce\Facades\sCommerce::swap(new class {
    /** Enable only Payments to avoid unrelated CMS/domain integrations. @since 1.5.0 */
    public function config($key, $default = null) { return str_starts_with($key, 'basic.') ? ($key === 'basic.payments_on' ? 1 : ($key === 'basic.available_currencies' ? [] : 0)) : $default; }
    /** Keep discovery redirects and list links local. @since 1.5.0 */
    public function moduleUrl() { return '/manager/index.php?a=112&id=1'; }
});
$db = new Capsule($app); $db->addConnection(['driver' => 'sqlite', 'database' => ':memory:']);
$db->setEventDispatcher($app['events']); $db->setAsGlobal(); $db->bootEloquent();
$app->instance('db', $db->getDatabaseManager()); $app->instance('db.schema', $db->schema());
$db->schema()->create('s_payment_methods', static function ($t): void {
    $t->id(); foreach (['name', 'class', 'uuid', 'title', 'description'] as $field) { $t->text($field)->nullable(); }
    $t->string('identifier')->default(''); $t->string('mode')->default('test');
    $t->integer('position')->default(0); $t->integer('active')->default(0); $t->timestamps();
});
$engines = new Illuminate\View\Engines\EngineResolver();
$compiler = new Illuminate\View\Compilers\BladeCompiler($files, $root . '/compiled');
$engines->register('blade', static fn () => new Illuminate\View\Engines\CompilerEngine($compiler, $files));
$views = new Illuminate\View\Factory($engines, new Illuminate\View\FileViewFinder($files, []), $app['events']);
$views->addNamespace('sCommerce', dirname(__DIR__, 2) . '/views'); $views->setContainer($app);
Illuminate\Pagination\Paginator::viewFactoryResolver(static fn () => $views);
$app->instance('view', new class($views) {
    /** Use real Payments Blade while omitting the CMS-dependent outer layout. @since 1.5.0 */
    public function __construct(private Illuminate\View\Factory $views) {}
    /** Preserve the actual controller's render boundary and data. @since 1.5.0 */
    public function make($name, $data = []) { return $this->views->make($name === 'sCommerce::index' ? 'sCommerce::paymentsTab' : $name, $data); }
});
if (!class_exists('View', false)) { class_alias(Illuminate\Support\Facades\View::class, 'View'); }
if (!class_exists('sCommerce', false)) { class_alias(Seiger\sCommerce\Facades\sCommerce::class, 'sCommerce'); }
$_SESSION = ['mgrValidated' => true, '_token' => 'b24-token'];
$module = getenv('SCOMMERCE_PAYMENT_MANAGER_MODULE') ?: dirname(__DIR__, 2) . '/module/sCommerceModule.php';
$run = static function (string $action, string $method = 'POST', array $input = ['_token' => 'b24-token']) use ($app, $module): array {
    $app->instance('request', Request::create('/manager/?get=' . $action, $method, $input));
    ob_start();
    try { require $module; $status = 200; }
    catch (HttpResponseException $e) { $status = $e->getResponse()->getStatusCode(); }
    finally { $html = ob_get_clean(); }
    return [$status, $html];
};
$checks = 0;
$check = static function (bool $ok, string $message) use (&$checks): void { if (!$ok) { throw new RuntimeException($message); } $checks++; };

// Admission remains ahead of classmap loads, logging and persistence.
$app->permissions = ['exec_module'];
$check($run('paymentsDiscover')[0] === 403, 'Discovery still requires its management grant');
$app->permissions[] = 'scommerce_payments_manage';
$check($run('paymentsDiscover', 'GET')[0] === 405, 'Discovery still requires physical POST');
$check($run('paymentsDiscover', 'POST', [])[0] === 403, 'Discovery still requires CSRF');
$check($autoloadCalls === [] && $logger->records === [] && $db->table('s_payment_methods')->count() === 0, 'Denied dispatch has no discovery side effects');
[$status, $html] = $run('paymentsDiscover');
$check($status === 200 && $html === '' && $dumped === [], 'Discovery catches failures without dump, exception text or response output');
$check($db->table('s_payment_methods')->orderBy('id')->pluck('class')->all() === [PaymentManagerHealthy::class, PaymentManagerSecond::class], 'Valid methods before and after failures register; failed candidates do not persist');
$check(!in_array('B24Excluded\\Candidate', $autoloadCalls, true), 'Existing excluded namespace behavior is preserved');
$check(count($logger->records) === 5, 'Three loading failures and two registration failures are observable');
foreach ($logger->records as $record) {
    $check($record['message'] === 'sCommerce payment method was skipped' && array_keys($record['context']) === ['stage', 'method_class', 'exception_type'], 'Log entries contain only the documented metadata');
    $check(!str_contains(json_encode($record), 'b24-secret') && !str_contains(json_encode($record), '/private/'), 'Log entries omit exception messages, traces and credentials');
}
$before = $db->table('s_payment_methods')->get()->toJson();
$run('paymentsDiscover');
$check($db->table('s_payment_methods')->get()->toJson() === $before, 'Repeated discovery preserves existing methods without duplicates');

// Persist broken/absent methods as legacy records; healthy configured instances still render.
foreach ([PaymentManagerBadConstructor::class, PaymentManagerBadTitle::class, 'B24RuntimeFailure', 'B24MissingClass', null, ''] as $class) {
    $db->table('s_payment_methods')->insert(['name' => 'broken', 'class' => $class, 'position' => 0, 'title' => '{"base":"Must not render"}', 'description' => '{}']);
}
$db->table('s_payment_methods')->insert(['name' => 'b24_healthy', 'class' => PaymentManagerHealthy::class, 'identifier' => 'custom-instance', 'position' => 1]);
$before = $db->table('s_payment_methods')->orderBy('id')->get()->toJson();
foreach (['', 'channel', 'write'] as $failure) {
    $logger->failure = $failure; $logger->records = [];
    [$status, $html] = $run('payments', 'GET', []);
    $check($status === 200 && str_contains($html, 'Healthy payment default') && str_contains($html, 'Second healthy payment'), 'Healthy rows render through the actual Blade despite broken methods or logger failures');
    $check(str_contains($html, 'Healthy payment custom-instance') && in_array('custom-instance', PaymentManagerHealthy::$identifiers, true), 'Configured instance identifiers reach their actual adapter constructor');
    $check(!str_contains($html, 'b24-secret') && !str_contains($html, 'sf-dump') && !str_contains($html, 'Must not render'), 'Payments HTML contains no diagnostic text, VarDumper or partial broken row');
    $check($db->table('s_payment_methods')->orderBy('id')->get()->toJson() === $before, 'Displaying unavailable methods never mutates their stored configuration');
    if ($failure === '') { $check(count($logger->records) === 3 && array_unique(array_column(array_column($logger->records, 'context'), 'stage')) === ['listing'], 'List failures use the same metadata policy'); }
    [$status, $html] = $run('paymentsDiscover');
    $check($status === 200 && $html === '', 'Discovery also continues when channel selection or log writes fail');
}
$logger->failure = ''; $logger->records = [];
PaymentMethodDiagnostics::report('listing', "invalid\ncredential=b24-secret", new class('b24-secret') extends RuntimeException {});
$check($logger->records[0]['context']['method_class'] === '[unavailable]', 'Malformed class metadata is not stringified into the log');
$check($logger->records[0]['context']['exception_type'] === 'RuntimeException@anonymous', 'Anonymous exception types omit their source path');
$check(!str_contains(json_encode($logger->records), 'b24-secret') && !str_contains(json_encode($logger->records), __FILE__), 'Sensitive diagnostic data stays out of every log field');
foreach ([[], (object)['secret' => 'b24-secret'], null] as $class) {
    PaymentMethodDiagnostics::report('listing', $class, new Error('b24-secret'));
    $check(end($logger->records)['context']['method_class'] === '[unavailable]', 'Non-string class metadata is omitted without conversion warnings');
}
echo "Passed $checks payment manager diagnostics checks (actual discovery/module/Blade, SQLite, fake providers/log; no CMS bootstrap).\n";
