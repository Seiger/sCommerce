<?php

// Run: php tests/standalone/scommerce-manager-menu.php
// Dispatches the real OnManagerMenuPrerender listener with a synthetic manager; no CMS boot or database.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

/** Return the isolated container used by CMS helpers in this regression. @since 1.5.0 */
function evo() { return $GLOBALS['menuTestContainer']; }

require __DIR__ . '/bootstrap.php';
define('EVO_MANAGER_URL', 'https://shop.test/demo/admin/');

use Illuminate\Container\Container;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Facades\Facade;

$container = new class extends Container {
    public array $permissions = [];
    /** Match explicit mgr grants only, like a role without an admin bypass. @since 1.5.0 */
    public function hasPermission($permission, $context = '') { return $context === 'mgr' && in_array($permission, $this->permissions, true); }
};
$GLOBALS['menuTestContainer'] = $container;
Container::setInstance($container);
$events = new Dispatcher($container);
$container->instance('events', $events);
$container->instance('translator', new Illuminate\Translation\Translator(new Illuminate\Translation\ArrayLoader(), 'en'));
Facade::setFacadeApplication($container);
$settings = new class {
    public int $inMainMenu = 1;
    /** Return the menu setting under test and defaults for the rest. @since 1.5.0 */
    public function config($key, $default = null) { return $key === 'basic.in_main_menu' ? $this->inMainMenu : $default; }
    /** Use the real module URL in a subdirectory. @since 1.5.0 */
    public function moduleUrl() { return (new \Seiger\sCommerce\sCommerce())->moduleUrl(); }
};
$container->instance('sCommerce', $settings);
require dirname(__DIR__, 2) . '/plugins/sCommercePlugin.php';

$checks = 0;
$check = static function (bool $condition, string $message) use (&$checks): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
    ++$checks;
};
$existing = ['site' => ['site', 'main', 'Site']];
$render = static function () use ($events, $existing): ?array {
    $results = array_filter($events->dispatch('evolution.OnManagerMenuPrerender', [['menu' => $existing]]), 'is_string');
    return $results === [] ? null : unserialize(end($results));
};

foreach ([[1, ['exec_module'], true], [1, [], false], [1, ['settings', 'view_document'], false], [0, ['exec_module'], false]]
    as [$inMainMenu, $permissions, $shown]) {
    $settings->inMainMenu = $inMainMenu;
    $container->permissions = $permissions;
    $menu = $render();
    $label = 'menu setting ' . $inMainMenu . ' with [' . implode(', ', $permissions) . ']';
    if ($shown) {
        $check(is_array($menu) && isset($menu['scommerce']), "Show Commerce for {$label}");
        $check(array_intersect_key($menu, $existing) === $existing, "Keep existing menu items for {$label}");
        $check($menu['scommerce'][3] === '/demo/admin/modules/' . md5('sCommerce') . '?id=' . md5('sCommerce'), "Link Commerce to the module for {$label}");
    } else {
        $check($menu === null, "Leave the menu unchanged for {$label}");
    }
}

echo "OK: {$checks} manager menu checks; synthetic manager, no CMS database.\n";
