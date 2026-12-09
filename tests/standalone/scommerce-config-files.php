<?php

// Isolated file/serialization regressions; never bootstrap a site or write its config.
namespace Seiger\sCommerce\Controllers {
    /** Inject an incomplete temporary write while retaining the real filesystem. @since 1.5.0 */
    function file_put_contents(string $path, string $contents, int $flags = 0): int|false
    {
        if (($GLOBALS['configFileFailure'] ?? '') === 'write') {
            return \file_put_contents($path, substr($contents, 0, 7), $flags);
        }
        return \file_put_contents($path, $contents, $flags);
    }

    /** Simulate a permission failure before replacement. @since 1.5.0 */
    function chmod(string $path, int $permissions): bool
    {
        return ($GLOBALS['configFileFailure'] ?? '') !== 'permissions' && \chmod($path, $permissions);
    }

    /** Inspect the replacement boundary or refuse it without touching the old file. @since 1.5.0 */
    function rename(string $from, string $to): bool
    {
        if (isset($GLOBALS['configBeforeReplace'])) {
            ($GLOBALS['configBeforeReplace'])($from, $to);
        }
        return ($GLOBALS['configFileFailure'] ?? '') !== 'replace' && \rename($from, $to);
    }

    /** Exercise both allocation failure and tempnam's system-directory fallback. @since 1.5.0 */
    function tempnam(string $directory, string $prefix): string|false
    {
        return match ($GLOBALS['configFileFailure'] ?? '') {
            'temporary' => false,
            'fallback' => $GLOBALS['configFallbackFile'] = \tempnam(sys_get_temp_dir(), $prefix),
            default => \tempnam($directory, $prefix),
        };
    }
}

namespace {
    if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

    /** Return the test request without constructing a CMS. @since 1.5.0 */
    function request(): \Illuminate\Http\Request { return $GLOBALS['configFileRequest']; }

    $worker = ($argv[1] ?? '') === '--writer';
    $root = $worker ? $argv[2] : sys_get_temp_dir() . '/scommerce-config-test-' . bin2hex(random_bytes(8));
    if ($worker && (!str_starts_with($root, sys_get_temp_dir() . '/scommerce-config-test-') || !is_dir($root))) {
        throw new \RuntimeException('Unexpected concurrent test directory.');
    }
    $directory = $root . '/custom/config/seiger/settings';
    if (!$worker && !mkdir($directory, 0700, true)) {
        throw new \RuntimeException('Cannot create isolated configuration fixture.');
    }
    define('EVO_CORE_PATH', $root . '/');
    require __DIR__ . '/bootstrap.php';

    use Illuminate\Container\Container;
    use Illuminate\Http\Request;
    use Illuminate\Support\Facades\Facade;
    use Seiger\sCommerce\Controllers\sCommerceController;
    use Seiger\sCommerce\Facades\sCommerce;

    /** Expose persistence boundaries for isolated regression fixtures. @since 1.5.0 */
    final class ConfigFileFixture extends sCommerceController
    {
        /** Export a value through the production serializer. @since 1.5.0 */
        public function literal(mixed $value): string { return $this->dataToString($value); }

        /** Write a complete array to one of the two production file names. @since 1.5.0 */
        public function store(string $filename, array $value): void { $this->writeConfigFile($filename, $value); }
    }

    $controller = new ConfigFileFixture();
    if ($worker) {
        for ($sequence = 0; $sequence < 60; $sequence++) {
            $controller->store('sCommerce.php', [
                'writer' => (int)$argv[3], 'sequence' => $sequence, 'payload' => str_repeat('complete', 1000),
            ]);
        }
        exit;
    }

    $container = new Container();
    Container::setInstance($container);
    Facade::setFacadeApplication($container);
    sCommerce::swap(new class {
        /** Return fixture defaults; no site config or database is loaded. @since 1.5.0 */
        public function config(string $key, mixed $default = null): mixed { return $default; }
    });
    set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
        if (!(error_reporting() & $severity)) { return false; }
        throw new \ErrorException($message, 0, $severity, $file, $line);
    });
    $checks = 0;
    $check = static function (bool $condition, string $message) use (&$checks): void {
        if (!$condition) { throw new \RuntimeException($message); }
        $checks++;
    };
    $refused = static function (callable $action, string $exception) use ($check): void {
        try {
            $action();
        } catch (\Throwable $error) {
            $check($error instanceof $exception, 'Unexpected refusal: ' . $error::class . ': ' . $error->getMessage());
            return;
        }
        throw new \RuntimeException('Invalid settings unexpectedly accepted.');
    };
    $submit = static function (array $data): void {
        $GLOBALS['configFileRequest'] = Request::create('/isolated-settings', 'POST', $data);
    };
    $settings = $directory . '/sCommerce.php';
    $rates = $directory . '/sCommerceCurrencies.php';
    $processes = [];
    $resource = fopen('php://memory', 'r+');
    try {
        $payload = "quotes \" ' \\ " . '$value' . " [brackets] {braces}\nUnicode: Україна\r\n"
            . '"; $GLOBALS["configFileExecuted"] = true; // <?php ?> `literal`' . "\0tail";
        $values = [
            $payload => $payload,
            'nested' => ['null' => null, 'bool' => true, 'false' => false, 'empty' => [],
                'zero' => 0, 'negative' => -7, 'float' => 1.0, 'negativeFloat' => -12.5, 'small' => 1.2e-20, 'large' => 1.2e25],
        ];
        foreach (['sCommerce.php', 'sCommerceCurrencies.php'] as $filename) {
            $controller->store($filename, $values);
            $check((require $directory . '/' . $filename) === $values, 'PHP literals round-trip every key and value.');
            $check(!isset($GLOBALS['configFileExecuted']), 'PHP-looking values remain inert data.');
        }

        // Both public manager writers run with a test request and the real controller.
        $submit([
            'basic__label' => $payload, 'basic__catalog_root' => '12',
            'basic__available_currencies' => ['USD', 'EUR', 'USD'],
            'currencies__USD' => ['name' => $payload, 'show' => '1'],
            'cart__product_attributes_display' => ['sku', 'title'],
            'constructor__custom' => [$payload => ['label' => $payload]],
            'orders__reference' => ['pad_left' => '5'],
            'product__show_field_sku' => '1', 'products__attributes' => ['size'],
            'notifications__email_subject' => $payload, 'shipping__sync_order_status' => '0',
            '_token' => 'not-config', 'unknown__option' => 'not-config',
        ]);
        $check($controller->updateFileConfigs(), 'The manager settings writer succeeds.');
        $loaded = require $settings;
        $check($loaded['basic']['label'] === $payload && $loaded['basic']['catalog_root'] === 12, 'Text and existing integer normalization are preserved.');
        $check($loaded['basic']['available_currencies'] === ['USD', 'EUR'], 'Existing currency normalization is retained.');
        $check($loaded['constructor']['custom'][$payload]['label'] === $payload, 'Nested dynamic keys remain literal data.');
        $check(count($loaded) === 9 && !isset($loaded['_token'], $loaded['unknown']), 'Only the nine supported sections are persisted.');
        $check($loaded['orders']['reference']['pad_left'] === 5 && $loaded['shipping']['sync_order_status'] === 0, 'Existing nested and shipping values retain their types.');

        $submit(['main_product_constructors' => [
            'key' => ['Custom field'], 'oldkey' => ['previous'], 'type' => ['select'], 'title' => [$payload],
            'options' => ['previous' => [$payload => ['label' => $payload]]],
        ]]);
        $controller->updateFileConfigs();
        $constructor = (require $settings)['constructor']['main_product']['custom_field'];
        $check($constructor['title'] === $payload && $constructor['options'] === [$payload => ['label' => $payload]], 'The constructor form retains labels and option keys as data.');
        $check($constructor['key'] === 'custom_field' && !isset($constructor['oldkey']), 'Existing constructor slug/old-key normalization is preserved.');

        $submit(['currencies__EUR_USD' => '1.08', 'currencies__USD_EUR' => '2', 'ignored' => $payload]);
        $check($controller->updateCurrenciesConfigs(), 'The manager currency writer succeeds.');
        $check((require $rates) === ['EUR_USD' => 1.08, 'USD_EUR' => 2], 'Currency rates keep their flat structure and numeric conversions.');
        $submit(['currencies__' . $payload => $payload]);
        $controller->updateCurrenciesConfigs();
        $check((require $rates) === [$payload => $payload] && !isset($GLOBALS['configFileExecuted']), 'Currency request keys and strings are safely quoted.');

        $baselineSettings = file_get_contents($settings);
        $baselineRates = file_get_contents($rates);
        foreach ([new \stdClass(), $resource, INF, -INF, NAN] as $unsupported) {
            foreach (['updateFileConfigs' => 'basic__value', 'updateCurrenciesConfigs' => 'currencies__EUR_USD'] as $method => $key) {
                $submit([$key => $unsupported]);
                $refused(static fn () => $controller->{$method}(), \InvalidArgumentException::class);
                $check(file_get_contents($settings) === $baselineSettings && file_get_contents($rates) === $baselineRates, 'Unsupported values never replace either config.');
            }
        }
        $deep = 'leaf';
        for ($level = 0; $level < 35; $level++) { $deep = [$deep]; }
        $refused(static fn () => $controller->literal($deep), \InvalidArgumentException::class);
        $recursive = [];
        $recursive['self'] = &$recursive;
        $refused(static fn () => $controller->literal($recursive), \InvalidArgumentException::class);
        foreach (['updateFileConfigs', 'updateCurrenciesConfigs'] as $method) {
            $submit(['_token' => 'ignored', 'unknown__value' => 'ignored']);
            $refused(static fn () => $controller->{$method}(), \InvalidArgumentException::class);
        }
        $check(file_get_contents($settings) === $baselineSettings && file_get_contents($rates) === $baselineRates, 'Empty/unknown-only submissions retain both existing files.');
        $refused(static fn () => $controller->store('../outside.php', []), \InvalidArgumentException::class);

        rename($directory, $directory . '-unavailable');
        try {
            $refused(static fn () => $controller->store('sCommerce.php', []), \RuntimeException::class);
        } finally {
            rename($directory . '-unavailable', $directory);
        }

        // Failures after a temporary file exists must preserve the old complete file.
        foreach (['sCommerce.php', 'sCommerceCurrencies.php'] as $filename) {
            $path = $directory . '/' . $filename;
            $old = file_get_contents($path);
            foreach (['temporary', 'fallback', 'write', 'permissions', 'replace'] as $failure) {
                $GLOBALS['configFileFailure'] = $failure;
                $refused(static fn () => $controller->store($filename, ['replacement' => true]), \RuntimeException::class);
                $check(file_get_contents($path) === $old, 'A failed ' . $failure . ' leaves the last config unchanged.');
                $check(glob($directory . '/.scommerce-*') === [], 'A failed save cleans up its temporary file.');
                if ($failure === 'fallback') {
                    $check(!is_file($GLOBALS['configFallbackFile']), 'A system-directory fallback is rejected and cleaned up.');
                }
            }
        }
        unset($GLOBALS['configFileFailure']);
        $GLOBALS['configBeforeReplace'] = static function (string $temporary, string $target) use ($check, $baselineSettings): void {
            $check(file_get_contents($target) === $baselineSettings, 'The old config is readable until the replacement boundary.');
            $check((require $temporary) === ['complete' => true], 'The temporary replacement is already complete and readable.');
            $check(dirname($temporary) === dirname($target), 'Replacement stays on the same filesystem/directory.');
        };
        $controller->store('sCommerce.php', ['complete' => true]);
        unset($GLOBALS['configBeforeReplace']);

        // These fixtures live in the native temporary filesystem, where mode bits apply.
        if (DIRECTORY_SEPARATOR === '/') {
            chmod($settings, 0600);
            $controller->store('sCommerce.php', ['permissions' => 'private']);
            clearstatcache(true, $settings);
            $check((fileperms($settings) & 0777) === 0600, 'Existing stricter permissions are retained.');
            unlink($rates);
            $controller->store('sCommerceCurrencies.php', ['EUR_USD' => 1.08]);
            $check((fileperms($rates) & 0777) === 0640, 'New settings are not world-readable or world-writable.');
            $outside = $root . '/outside.php';
            file_put_contents($outside, 'unchanged');
            unlink($rates);
            symlink($outside, $rates);
            $refused(static fn () => $controller->store('sCommerceCurrencies.php', []), \RuntimeException::class);
            $check(file_get_contents($outside) === 'unchanged', 'A symlink destination cannot overwrite another file.');
            unlink($rates);
            mkdir($rates);
            $refused(static fn () => $controller->store('sCommerceCurrencies.php', []), \RuntimeException::class);
            rmdir($rates);
        }

        // Concurrent readers must never see a truncated or mixed PHP configuration.
        $controller->store('sCommerce.php', ['writer' => -1, 'sequence' => 0, 'payload' => str_repeat('complete', 1000)]);
        for ($writer = 0; $writer < 3; $writer++) {
            $process = proc_open([PHP_BINARY, __FILE__, '--writer', $root, (string)$writer],
                [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
            if (!is_resource($process)) { throw new \RuntimeException('Cannot start concurrent writer fixture.'); }
            fclose($pipes[0]);
            $processes[] = [$process, $pipes[1], $pipes[2]];
        }
        $reads = 0;
        $exitCodes = [];
        do {
            $data = require $settings;
            if (!is_array($data) || !isset($data['writer'], $data['sequence']) || $data['payload'] !== str_repeat('complete', 1000)) {
                throw new \RuntimeException('A concurrent reader observed an incomplete configuration.');
            }
            $reads++;
            $running = false;
            foreach ($processes as $index => [$process]) {
                $status = proc_get_status($process);
                if (!$status['running'] && $status['exitcode'] !== -1) {
                    $exitCodes[$index] = $status['exitcode'];
                }
                $running = $status['running'] || $running;
            }
            usleep(1000);
        } while ($running);
        foreach ($processes as $index => [$process, $stdout, $stderr]) {
            $output = stream_get_contents($stdout) . stream_get_contents($stderr);
            fclose($stdout);
            fclose($stderr);
            $exit = proc_close($process);
            $check($output === '' && ($exitCodes[$index] ?? $exit) === 0, 'Concurrent writer completes without PHP errors.');
        }
        $processes = [];
        $check($reads > 0 && glob($directory . '/.scommerce-*') === [], 'Concurrent writes leave only complete files and no temporary residue.');
        echo "Passed {$checks} configuration file checks ({$reads} concurrent reads).\n";
    } finally {
        foreach ($processes as [$process, $stdout, $stderr]) {
            proc_terminate($process);
            fclose($stdout);
            fclose($stderr);
            proc_close($process);
        }
        fclose($resource);
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($iterator as $entry) {
            if ($entry->isDir() && !$entry->isLink()) { rmdir($entry->getPathname()); }
            else { unlink($entry->getPathname()); }
        }
        rmdir($root);
    }
}
