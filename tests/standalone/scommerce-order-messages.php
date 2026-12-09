<?php
// Real file translator and checkout message resolver, without models or CMS initialization.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
/** Resolve the isolated translator container without a CMS. @since 1.5.0 */
function app($key = null) { return $key === null ? Illuminate\Container\Container::getInstance() : app()->make($key); }
require __DIR__ . '/bootstrap.php';

use Illuminate\Translation\FileLoader;
use Illuminate\Translation\Translator;
use Seiger\sCommerce\Checkout\sCheckout;

$app = new Illuminate\Container\Container(); Illuminate\Container\Container::setInstance($app);
$root = sys_get_temp_dir() . '/scommerce-order-messages-' . bin2hex(random_bytes(8));
mkdir($root . '/lang', 0700, true);
$files = new Illuminate\Filesystem\Filesystem();
register_shutdown_function(static function () use ($files, $root): void {
    if (dirname(realpath($root) ?: '') === realpath(sys_get_temp_dir()) && str_starts_with(basename($root), 'scommerce-order-messages-')) { $files->deleteDirectory($root); }
});
$package = dirname(__DIR__, 2); $checks = 0;
$check = static function (bool $ok, string $label) use (&$checks): void { if (!$ok) { throw new RuntimeException($label); } $checks++; };
$message = new ReflectionMethod(sCheckout::class, 'orderSuccessMessage');
$load = static function (string $locale, ?string $fallback = null) use ($app, $files, $root, $package): Translator {
    $loader = new FileLoader($files, [$root . '/lang']); $loader->addNamespace('sCommerce', $package . '/lang');
    $translator = new Translator($loader, $locale); $translator->setFallback($fallback);
    $app->instance('translator', $translator); return $translator;
};
$override = static function (string $locale, mixed $value) use ($root): void {
    $directory = $root . '/lang/vendor/sCommerce/' . $locale;
    if (!is_dir($directory)) { mkdir($directory, 0700, true); }
    file_put_contents($directory . '/order.php', '<?php return ' . var_export(['success' => $value], true) . ';');
};
$expected = [];
foreach (['en', 'uk', 'ru', 'de', 'fr', 'pl'] as $locale) {
    $expected[$locale] = (require $package . '/lang/' . $locale . '/order.php')['success'];
    $translator = $load($locale);
    $check($message->invoke(null) === $expected[$locale] && $expected[$locale] !== 'sCommerce::order.success' && trim($expected[$locale]) !== '', 'Bundled placement message resolves in ' . $locale);
    $check($translator->getLocale() === $locale && $translator->getFallback() === null, 'Resolution preserves the CMS locale/fallback in ' . $locale);
}
$check($expected['ru'] === $expected['uk'], 'The new ru translation is Ukrainian, identical to uk');
$check(count(array_unique($expected)) === 5, 'Each other bundled language has its own placement text');
$translator = $load('zz');
$check($message->invoke(null) === $expected['en'], 'An unsupported locale has English even when the CMS supplies no fallback');
$check($translator->getLocale() === 'zz' && $translator->getFallback() === null, 'English fallback does not change global translator state');
$load('zz', 'pl');
$check($message->invoke(null) === $expected['pl'], 'The configured CMS fallback takes precedence over package English');
foreach (['en', 'uk', 'ru', 'de', 'fr', 'pl', 'zz'] as $locale) {
    $override($locale, 'Project placement ' . $locale); $load($locale, 'en');
    $check($message->invoke(null) === 'Project placement ' . $locale, 'Existing namespace project overrides retain priority in ' . $locale);
}
$files->deleteDirectory($root . '/lang/vendor/sCommerce');
$override('en', 'Project English placement'); $load('zz');
$check($message->invoke(null) === 'Project English placement', 'Explicit English lookup honors its project override too');
$files->deleteDirectory($root . '/lang/vendor/sCommerce');
foreach (['', '   ', 'sCommerce::order.success', ['nested' => 'Malformed message'], null, 42] as $invalid) {
    $override('uk', $invalid); $override('en', $invalid); $load('uk');
    $check($message->invoke(null) === $expected['en'], 'Empty/raw-key/non-string project values never turn a saved order response into an invalid message');
}
$files->deleteDirectory($root . '/lang/vendor/sCommerce');
file_put_contents($root . '/lang/uk.json', json_encode(['sCommerce::order.success' => 'Project JSON placement']));
$load('uk');
$check($message->invoke(null) === 'Project JSON placement', 'Standard full-key JSON overrides remain supported');
echo "Passed $checks order message translation checks (six locales, actual FileLoader, project overrides, isolated resolver).\n";
