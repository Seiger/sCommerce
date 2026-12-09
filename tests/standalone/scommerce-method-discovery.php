<?php
// Static declaration selection with an autoload tripwire and owned source fixtures.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/bootstrap.php';

use Seiger\sCommerce\Interfaces\PaymentMethodInterface;
use Seiger\sCommerce\Interfaces\DeliveryMethodInterface;
use Seiger\sCommerce\Services\MethodDeclarationReader;
use Seiger\sCommerce\Services\MethodDiscovery;

$root = sys_get_temp_dir() . '/scommerce-method-discovery-' . bin2hex(random_bytes(8));
mkdir($root, 0700, true);
$files = new Illuminate\Filesystem\Filesystem();
register_shutdown_function(static function () use ($files, $root): void {
    if (dirname(realpath($root) ?: '') === realpath(sys_get_temp_dir()) && str_starts_with(basename($root), 'scommerce-method-discovery-')) { $files->deleteDirectory($root); }
});
$map = []; $sourceId = 0;
$source = static function (array $classes, string $code) use (&$map, &$sourceId, $root): string {
    $path = $root . '/' . ++$sourceId . '.php'; file_put_contents($path, $code);
    foreach ($classes as $class) { $map[$class] = $path; }
    return $path;
};
$source(['B25\\Direct'], '<?php namespace B25; class Direct implements \\Seiger\\sCommerce\\Interfaces\\PaymentMethodInterface {}');
$source(['B25\\Bridge', 'B25\\ViaInterface'], '<?php namespace B25; use Seiger\\sCommerce\\Interfaces\\PaymentMethodInterface as Pay; interface Bridge extends Pay {} class ViaInterface implements Bridge {}');
$source(['B25\\Base', 'B25\\Indirect'], '<?php namespace B25; use Seiger\\sCommerce\\Payment\\{BasePaymentMethod as ParentClass, CashPayment}; abstract class Base extends ParentClass {} class Indirect extends Base {}');
$source(['B25\\Delivery'], '<?php namespace B25; use Seiger\\sCommerce\\Interfaces as Contracts; class Delivery implements Contracts\\DeliveryMethodInterface {}');
$source(['B25\\Relative', 'B25\\RelativeChild'], '<?php namespace B25; class Relative extends \\Seiger\\sCommerce\\Payment\\CashPayment {} class RelativeChild extends namespace\\Relative {}');
$source(['B25\\One\\A', 'B25\\Two\\B'], '<?php namespace B25\\One { use Seiger\\sCommerce\\Payment\\CashPayment as P; class A extends P {} } namespace B25\\Two { use Seiger\\sCommerce\\Delivery\\PickupDelivery as D; class B extends D {} }');
$source(['B25\\Mixed'], '<?php namespace B25; use Seiger\\sCommerce\\Payment\\{function helper, const NAME, CashPayment as Cash}; class Mixed extends Cash {}');
$source(['B25\\Multiple'], '<?php namespace B25; use Seiger\\sCommerce\\Payment\\CashPayment as P, Seiger\\sCommerce\\Interfaces\\PaymentMethodInterface as I; class Multiple extends P implements I, \\Stringable {}');
$source(['B25\\Conditional'], '<?php namespace B25; if (true) { class Conditional extends \\Seiger\\sCommerce\\Payment\\CashPayment {} } else { interface Conditional extends Unknown {} }');
$source(['B25\\WithBody', 'B25\\AfterBody'], <<<'PHP'
<?php namespace B25;
use Seiger\sCommerce\Payment\CashPayment as ParentClass;
trait Noise { use NonexistentTrait; function x() { return "{$this->value}"; } }
class WithBody extends ParentClass { use Noise; function x() { return new class { function y() { return "{$this->other}"; } }; } }
class AfterBody extends ParentClass {}
PHP);
$source(['B25\\AfterClosure'], <<<'PHP'
<?php namespace B25;
$text = "{$obj->value}";
$fn = function () use ($text) { return $text; };
use Seiger\sCommerce\Payment\CashPayment as C;
#[NonexistentAttribute(C::class)] class AfterClosure extends C {}
PHP);
$source(['B25\\Noise'], <<<'PHP'
<?php namespace B25;
// class Fake implements SeigersCommerceInterfacesPaymentMethodInterface {}
$string = 'class Noise extends SeigersCommercePaymentCashPayment {}';
use function Unrelatedcash;
use const UnrelatedPAYMENT;
class Noise {}
PHP);
$source(['B25\\CycleA', 'B25\\CycleB'], '<?php namespace B25; class CycleA extends CycleB {} class CycleB extends CycleA {}');
$source(['B25\\MissingParent'], '<?php namespace B25; class MissingParent extends Unknown {}');
$source(['B25Excluded\\ParentClass', 'B25\\ExcludedParentChild'], '<?php namespace B25Excluded { class ParentClass extends \\Seiger\\sCommerce\\Payment\\CashPayment {} } namespace B25 { class ExcludedParentChild extends \\B25Excluded\\ParentClass {} }');
$source(['B25\\OptionalBroken'], '<?php namespace B25; throw new \\Error("optional SDK unavailable"); if (true) { class OptionalBroken extends \\Seiger\\sCommerce\\Payment\\CashPayment {} }');
$source(['B25\\SyntaxBroken'], '<?php namespace B25; class SyntaxBroken extends \\Seiger\\sCommerce\\Payment\\CashPayment { invalid syntax }');
$map['B25\\MissingFile'] = $root . '/missing.php';
// The optimized map may omit a PSR ancestor; findFile must retain original spelling.
mkdir($root . '/psr', 0700);
file_put_contents($root . '/psr/ParentClass.php', '<?php namespace B25Psr; class ParentClass extends \\Seiger\\sCommerce\\Payment\\CashPayment {}');
$source(['B25\\PsrChild'], '<?php namespace B25; class PsrChild extends \\B25Psr\\ParentClass {}');
class_alias(PaymentMethodInterface::class, 'B25ContractAlias');
class_alias(Seiger\sCommerce\Payment\CashPayment::class, 'B25LoadedAlias');
$map['B25LoadedAlias'] = $root . '/missing-alias.php';
$source(['B25\\LoadedInterfaceAlias'], '<?php namespace B25; class LoadedInterfaceAlias implements \\B25ContractAlias {}');
$psr = new Composer\Autoload\ClassLoader($root . '/vendor');
$psr->addPsr4('B25Psr\\', $root . '/psr'); $psr->register(true);
$autoloaded = [];
$tripwire = static function (string $class) use (&$autoloaded): void {
    if (str_starts_with($class, 'B25')) { $autoloaded[] = $class; throw new RuntimeException('Declaration analysis invoked an autoloader'); }
};
spl_autoload_register($tripwire, true, true);
$discovery = new MethodDiscovery(); $checks = 0;
$check = static function (bool $ok, string $label) use (&$checks): void { if (!$ok) { throw new RuntimeException($label); } $checks++; };
$payments = $discovery->candidates($map, PaymentMethodInterface::class, ['B25Excluded\\']);
foreach (['Direct', 'Base', 'Indirect', 'ViaInterface', 'Relative', 'RelativeChild', 'Mixed', 'Multiple', 'Conditional', 'WithBody', 'AfterBody', 'AfterClosure', 'ExcludedParentChild', 'OptionalBroken', 'SyntaxBroken', 'PsrChild'] as $name) {
    $check(in_array('B25\\' . $name, $payments, true), 'Static payment ancestry selected: ' . $name);
}
$check(in_array('B25\\One\\A', $payments, true), 'Bracketed namespace aliases are resolved');
$check(in_array('B25LoadedAlias', $payments, true), 'Already-loaded class aliases use Reflection without needing a source declaration');
$check(in_array('B25\\LoadedInterfaceAlias', $payments, true), 'Already-loaded interface aliases retain their canonical target identity');
foreach (['Bridge', 'Noise', 'CycleA', 'CycleB', 'MissingParent', 'MissingFile', 'Delivery'] as $name) {
    $check(!in_array('B25\\' . $name, $payments, true), 'Unrelated/interface/malformed graph is not a payment class: ' . $name);
}
$check(!in_array('B25Excluded\\ParentClass', $payments, true), 'Excluded ancestors may be read but are not candidates themselves');
$deliveries = $discovery->candidates($map, DeliveryMethodInterface::class, ['B25Excluded\\']);
$check($deliveries === ['B25\\Delivery', 'B25\\Two\\B'], 'Payment/delivery selection is independent and preserves classmap order');
$check($autoloaded === [], 'Declaration selection never autoloads source fixtures, attributes or missing SDK classes');
// Fresh requests/instances must not retain stale file metadata.
file_put_contents($map['B25\\Direct'], '<?php namespace B25; class Direct {}');
$check(!in_array('B25\\Direct', $discovery->candidates($map, PaymentMethodInterface::class), true), 'Subsequent scans see changed source without rebuilding Composer autoload');
$check((new MethodDeclarationReader())->read('<?php $x = new class {}; $x::class;') === [], 'Anonymous and class-constant syntax do not invent named declarations');
spl_autoload_unregister($tripwire); $psr->unregister();
echo "Passed $checks method declaration checks (no candidate autoload, temporary source files only).\n";
