<?php
// Reuse actual manager admission, real Payments Blade and SQLite; no site bootstrap.
ob_start(); try { require __DIR__ . '/scommerce-payment-manager-diagnostics.php'; } finally { ob_end_clean(); }

$checks = 0;
$app->permissions[] = 'scommerce_deliveries_manage';
$app->instance('view', new class($views) {
    /** Retain real list templates while avoiding the CMS outer layout. @since 1.5.0 */
    public function __construct(private Illuminate\View\Factory $views) {}
    /** Choose the production child view from the actual dispatched tab. @since 1.5.0 */
    public function make($name, $data = []) {
        $tab = request()->input('get') === 'deliveries' ? 'deliveries' : 'payments';
        return $this->views->make($name === 'sCommerce::index' ? 'sCommerce::' . $tab . 'Tab' : $name, $data);
    }
});
$db->schema()->create('s_delivery_methods', static function ($t): void {
    $t->id(); foreach (['name', 'class', 'uuid', 'title', 'description', 'settings'] as $field) { $t->text($field)->nullable(); }
    $t->string('currency')->default('EUR'); $t->decimal('cost')->default(0);
    $t->integer('position')->default(0); $t->integer('active')->default(0); $t->timestamps();
});
$fixtures = [];
$write = static function (string $class, string $source) use ($root, &$fixtures): void {
    $path = $root . '/autoload/b25-' . count($fixtures) . '.php';
    file_put_contents($path, $source); $fixtures[$class] = $path;
};
$write('B25Manager\\PaymentBase', '<?php namespace B25Manager; use \\PaymentManagerHealthy as P; abstract class PaymentBase extends P {}');
$write('B25Manager\\Gateway', '<?php namespace B25Manager; class Gateway extends PaymentBase { public function getName(): string { return "b25_gateway"; } public function getTitle(?string $lang = null): string { return "B25 gateway ".$this->fixtureIdentifier; } }');
$write('B25Manager\\OptionalPayment', '<?php namespace B25Manager; class OptionalPayment extends MissingSdk implements \\Seiger\\sCommerce\\Interfaces\\PaymentMethodInterface {}');
$write('B25Manager\\Delivery', <<<'PHP'
<?php namespace B25Manager;
use Seiger\sCommerce\Delivery\PickupDelivery as ParentDelivery;
class Delivery extends ParentDelivery {
    public function __construct() {}
    public function getName(): string { return 'b25_delivery'; }
    public function getType(): string { return 'B25 delivery type'; }
    public function getTitle(?string $lang = null): string { return 'B25 healthy delivery'; }
    public function getDescription(?string $lang = null): string { return ''; }
}
PHP);
$write('B25Manager\\OptionalDelivery', '<?php namespace B25Manager; class OptionalDelivery extends MissingSdk implements \\Seiger\\sCommerce\\Interfaces\\DeliveryMethodInterface {}');
$write('B25Manager\\WrongType', '<?php namespace B25Manager; class WrongType {}');
for ($i = 0; $i < 100; $i++) {
    $write('B25Vendor\\Unrelated' . $i, '<?php namespace B25Vendor; $GLOBALS["b25_unrelated"] = ($GLOBALS["b25_unrelated"] ?? 0) + 1; class Unrelated' . $i . ' {}');
}
$loaded = [];
spl_autoload_register(static function (string $class) use ($fixtures, &$loaded): void {
    if (isset($fixtures[$class])) { $loaded[] = $class; require $fixtures[$class]; }
}, true, true);
file_put_contents($root . '/vendor/composer/autoload_classmap.php', '<?php return ' . var_export($fixtures, true) . ';');
$logger->records = [];
[$status, $html] = $run('paymentsDiscover');
$check($status === 200 && $html === '' && !isset($GLOBALS['b25_unrelated']), 'Actual payment discovery does not execute unrelated vendor files');
$check($db->table('s_payment_methods')->where('class', 'B25Manager\\Gateway')->count() === 1, 'Indirect third-party payment inheritance registers automatically without configuration');
$check($db->table('s_payment_methods')->where('class', 'B25Manager\\OptionalPayment')->count() === 0, 'A missing optional SDK does not persist a failed payment candidate');
$check(!in_array('B25Manager\\WrongType', $loaded, true) && !in_array('B25Manager\\Delivery', $loaded, true), 'Payment discovery does not autoload unrelated or delivery classes');
[$status, $html] = $run('deliveriesDiscover');
$check($status === 200 && $html === '' && !isset($GLOBALS['b25_unrelated']), 'Actual delivery discovery does not execute unrelated vendor files');
$check($db->table('s_delivery_methods')->where('class', 'B25Manager\\Delivery')->count() === 1, 'A class with an imported delivery parent registers automatically');
$check($db->table('s_delivery_methods')->where('class', 'B25Manager\\OptionalDelivery')->count() === 0, 'A missing optional delivery SDK leaves other methods available');
$db->table('s_payment_methods')->insert(['name' => 'b25_gateway', 'class' => 'B25Manager\\Gateway', 'identifier' => 'one', 'position' => 1, 'title' => '{"base":"saved one"}']);
$db->table('s_payment_methods')->insert(['name' => 'b25_gateway', 'class' => 'B25Manager\\Gateway', 'identifier' => 'two', 'position' => 2, 'title' => '{"base":"saved two"}']);
$before = $db->table('s_payment_methods')->orderBy('id')->get()->toJson();
$run('paymentsDiscover');
$check($db->table('s_payment_methods')->orderBy('id')->get()->toJson() === $before, 'Repeated discovery retains all configurations and does not add another default instance');
$beforeLoaded = count($loaded);
[$status, $html] = $run('payments', 'GET', []);
$check($status === 200 && str_contains($html, 'B25 gateway one') && str_contains($html, 'B25 gateway two'), 'Both existing configurations render with their own constructor identifiers');
$db->table('s_delivery_methods')->insert(['name' => 'optional', 'class' => 'B25Manager\\OptionalDelivery', 'title' => '{}', 'description' => '{}']);
[$status, $html] = $run('deliveries', 'GET', []);
$check($status === 200 && str_contains($html, 'B25 healthy delivery'), 'A saved unavailable delivery SDK does not break the actual delivery list');
$check(!isset($GLOBALS['b25_unrelated']) && !str_contains($html, 'MissingSdk') && !str_contains($html, 'sf-dump'), 'GET lists do not scan or expose unrelated/optional dependency diagnostics');
$check(!in_array('B25Manager\\WrongType', $loaded, true), 'An unrelated real class in a candidate namespace is never autoloaded');
echo "Passed $checks manager discovery checks (automatic third-party methods, two configurations, actual dispatch/Blade, SQLite).\n";
