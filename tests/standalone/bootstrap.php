<?php

// Use installed dependencies without bootstrapping a CMS or its database.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$autoload = getenv('SCOMMERCE_TEST_AUTOLOAD') ?: dirname(__DIR__, 2) . '/vendor/autoload.php';
if (!is_file($autoload)) {
    throw new RuntimeException('Set SCOMMERCE_TEST_AUTOLOAD to an Evolution CMS core/vendor/autoload.php.');
}
require $autoload;
$packageSource = dirname(__DIR__, 2) . '/src/';
// MethodDiscovery also needs Composer to locate unloaded ancestors in this checkout.
// Prepend the local mapping so it takes priority over an installed package classmap.
$packageLoader = new Composer\Autoload\ClassLoader($packageSource);
$packageLoader->addPsr4('Seiger\\sCommerce\\', $packageSource);
$packageLoader->register(true);
