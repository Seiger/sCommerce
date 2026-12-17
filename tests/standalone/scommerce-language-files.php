<?php
// Real module registration and feed language includes, with owned temporary files only.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
/** Expose synthetic manager settings without initializing the CMS. @since 1.5.0 */
function evo() { return $GLOBALS['languageFileApp']; }
require __DIR__ . '/bootstrap.php';

use Seiger\sCommerce\Services\LanguageFile;
use Seiger\sCommerce\sCommerceServiceProvider;
use Seiger\sCommerce\Integration\GoogleMerchantFeed;

/** Capture module metadata while retaining the real provider and its includes. @since 1.5.0 */
final class LanguageFileApplication extends Illuminate\Container\Container
{
    public string $cache;
    public mixed $locale = 'en';
    public array $module = [];
    /** Supply a private cache fixture, never the site's generated cache. @since 1.5.0 */
    public function getSiteCacheFilePath(): string { return $this->cache; }
    /** Supply raw global manager-language values to the actual feed method. @since 1.5.0 */
    public function getConfig($key, $default = null): mixed { return $key === 'manager_language' ? $this->locale : $default; }
    /** Capture the registration boundary without touching manager persistence. @since 1.5.0 */
    public function registerRoutingModule($title, $path, $icon): string {
        $this->module = compact('title', 'path', 'icon');
        return md5($title);
    }
    public array $modulesFromFile = [];
}

$root = sys_get_temp_dir() . '/scommerce-language-files-' . bin2hex(random_bytes(8));
mkdir($root . '/outside', 0700, true);
$cleanup = static function (string $path) use (&$cleanup): void {
    if (is_link($path) || is_file($path)) { unlink($path); return; }
    foreach (new DirectoryIterator($path) as $entry) {
        if (!$entry->isDot()) { $cleanup($entry->getPathname()); }
    }
    rmdir($path);
};
register_shutdown_function(static fn () => $cleanup($root));
define('EVO_BASE_PATH', $root . '/site/');
$countryRoot = EVO_BASE_PATH . 'manager/includes/lang/country';
mkdir($countryRoot, 0700, true);
$app = new LanguageFileApplication(); $GLOBALS['languageFileApp'] = $app;
$app->cache = $root . '/siteCache.idx.php';
$provider = new sCommerceServiceProvider($app);
$register = new ReflectionMethod($provider, 'registerModule');
$package = dirname(__DIR__, 2);
$langRoot = realpath($package . '/lang');
$fallback = include $langRoot . '/en/global.php';
$checks = 0;
$check = static function (bool $ok, string $label) use (&$checks): void {
    if (!$ok) { throw new RuntimeException($label); }
    $checks++;
};
$assertModule = static function (array $expected) use ($provider, $register, $app, $package, $check): void {
    $register->invoke($provider);
    $check($app->module === ['title' => 'sCommerce', 'path' => $package . '/module/routes.php', 'icon' => $expected['icon']]
        && $app->modulesFromFile[md5('sCommerce')]['name'] === $expected['title'], 'Localized module title and icon with a stable route');
};

// Build a real relative escape into an owned sentinel directory, on any host path.
$escape = static fn (string $from, string $to): string => str_repeat('../', count(explode('/', trim(str_replace('\\', '/', $from), '/')))) . ltrim(str_replace('\\', '/', $to), '/');
$outside = $root . '/outside';
file_put_contents($outside . '/global.php', '<?php $GLOBALS["languageFileOutside"] = true; return ["title" => "OUTSIDE", "icon" => "outside"];');
$traversal = $escape($langRoot, $outside);
$invalid = [$traversal, '../en', '..\\en', 'uk/../en', 'en/../../outside', '/tmp/en', 'C:\\Windows',
    'https://example.invalid/en', 'file:///tmp/en', 'php://filter/resource=en', '//server/share', 'en%2f..',
    'missing-locale', 'english', '', "uk\n", "en\0", ' en', 'en ', ['uk'], (object)['lang' => 'uk'], 12, true, false, null, str_repeat('a', 65)];

// Session overrides global cache, including when an invalid personal value needs English.
file_put_contents($app->cache, '<?php' . "\n" . '$c[\'manager_language\']="uk";' . "\n");
foreach (['en', 'uk', 'ru', 'de', 'fr', 'pl'] as $locale) {
    $_SESSION = ['mgrUsrConfigSet' => ['manager_language' => $locale]];
    $assertModule(include $langRoot . '/' . $locale . '/global.php');
}
foreach ($invalid as $locale) {
    $_SESSION = ['mgrUsrConfigSet' => ['manager_language' => $locale]];
    // Null is absent according to the established isset() precedence.
    $assertModule($locale === null ? include $langRoot . '/uk/global.php' : $fallback);
    $check(!isset($GLOBALS['languageFileOutside']), 'Personal language never includes the outside sentinel');
}

// Global language is parsed as a complete quoted assignment, never evaluated.
$_SESSION = [];
foreach (['en', 'uk', 'ru', 'de', 'fr', 'pl'] as $locale) {
    foreach (['"', "'"] as $quote) {
        file_put_contents($app->cache, '<?php' . "\n" . '$c[\'manager_language\'] = ' . $quote . $locale . $quote . ';' . "\n" . '$GLOBALS["languageFileCacheExecuted"] = true;');
        $assertModule(include $langRoot . '/' . $locale . '/global.php');
        $check(!isset($GLOBALS['languageFileCacheExecuted']), 'Global cache is read as text without PHP execution');
    }
    file_put_contents($app->cache, '<?php $c=&$this->config;$c[\'site_name\']="fixture";$c[\'manager_language\']="' . $locale . '";$c[\'other\']="value";');
    $assertModule(include $langRoot . '/' . $locale . '/global.php');
}
foreach (array_filter($invalid, 'is_string') as $locale) {
    file_put_contents($app->cache, '<?php' . "\n" . '$c[\'manager_language\']="' . $locale . '";' . "\n");
    $assertModule($fallback);
}
file_put_contents($app->cache, '<?php $c[\'manager_language\']="uk";');
$assertModule(include $langRoot . '/uk/global.php');
foreach (['<?php', '<?php $c[\'manager_language\'] = ["uk"];', "<?php\n// \$c['manager_language']=\"uk\";", "<?php\n\$c['manager_language']=\"uk\" . \"/../en\";"] as $cache) {
    file_put_contents($app->cache, $cache); $assertModule($fallback);
}
unlink($app->cache); $assertModule($fallback);

// Filesystem confinement also covers symlinks, missing fallback and custom regional locales.
$local = $root . '/lang'; mkdir($local . '/en', 0700, true); mkdir($local . '/pt-BR');
file_put_contents($local . '/en/global.php', '<?php return [];');
file_put_contents($local . '/pt-BR/global.php', '<?php return [];');
symlink($outside, $local . '/evil');
symlink($local . '/en', $local . '/inside');
$check(LanguageFile::resolve($local, 'pt-BR') === realpath($local . '/pt-BR/global.php'), 'Existing regional locale identifiers remain supported');
$check(LanguageFile::resolve($local, 'evil') === realpath($local . '/en/global.php'), 'A locale symlink cannot escape the language root');
$check(LanguageFile::resolve($local, 'inside') === realpath($local . '/en/global.php'), 'Symlinks that remain in the language root are accepted');
mkdir($root . '/lang-neighbor');
file_put_contents($root . '/lang-neighbor/global.php', '<?php return [];');
symlink($root . '/lang-neighbor', $local . '/neighbor');
$check(LanguageFile::resolve($local, 'neighbor') === realpath($local . '/en/global.php'), 'A sibling directory sharing the root name is still outside the root');
unlink($local . '/en/global.php');
$check(LanguageFile::resolve($local, []) === null, 'Missing fallback returns null without an include warning');
symlink($outside . '/global.php', $local . '/en/global.php');
$check(LanguageFile::resolve($local, []) === null, 'The English fallback itself cannot be a symlink outside the root');
$check(LanguageFile::resolve($root . '/absent', 'en') === null, 'Missing language directory returns null');

// Actual feed loader with synthetic core-country files and no worker construction.
file_put_contents($countryRoot . '/en_country.inc.php', '<?php $_country_lang = ["220" => "Ukraine"];');
file_put_contents($countryRoot . '/uk_country.inc.php', '<?php $_country_lang = ["220" => "Україна"];');
file_put_contents($outside . '_country.inc.php', '<?php $GLOBALS["languageFileOutside"] = true; $_country_lang = ["220" => "OUTSIDE"];');
$feed = (new ReflectionClass(GoogleMerchantFeed::class))->newInstanceWithoutConstructor();
$countries = new ReflectionMethod($feed, 'loadCountriesFromLang');
foreach (['en', 'uk', ...$invalid, $escape($countryRoot, $outside)] as $locale) {
    $app->locale = $locale;
    $check($countries->invoke($feed) === ['UA' => $locale === 'uk' ? 'Україна' : 'Ukraine'], 'Country include validates the raw global manager setting and falls back to English');
    $check(!isset($GLOBALS['languageFileOutside']), 'Country language never includes the outside sentinel');
}
symlink($outside . '_country.inc.php', $countryRoot . '/evil_country.inc.php');
$app->locale = 'evil';
$check($countries->invoke($feed) === ['UA' => 'Ukraine'], 'Country-file symlink outside its root uses English');
unlink($countryRoot . '/en_country.inc.php');
$check($countries->invoke($feed) === [], 'Absent English country file yields an empty list without warnings');
$check(!isset($GLOBALS['languageFileOutside']), 'No outside PHP sentinel was executed');
echo "Passed $checks language-file checks (session, global cache, real provider/feed; temporary files only).\n";
