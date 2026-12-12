<?php

// Run: php tests/standalone/scommerce-notify-email.php
// The real sCommerce::notifyEmail() renders Blade files from a temporary directory; no CMS boot or mail transport.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

function evo()
{
    return Illuminate\Container\Container::getInstance();
}

require __DIR__ . '/bootstrap.php';

use Illuminate\Container\Container;
use Illuminate\Events\Dispatcher;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Facade;
use Illuminate\View\Compilers\BladeCompiler;
use Illuminate\View\Engines\CompilerEngine;
use Illuminate\View\Engines\EngineResolver;
use Illuminate\View\Factory;
use Illuminate\View\FileViewFinder;
use Seiger\sCommerce\sCommerce;

$app = new class extends Container {
    public array $mails = [];
    /** Supply only the site name used in the default subject. @since 1.5.0 */
    public function getConfig($key, $default = null) { return $key === 'site_name' ? 'Test shop' : $default; }
    /** Record the message instead of sending it. @since 1.5.0 */
    public function sendMail($params) { $this->mails[] = $params; return true; }
};
Container::setInstance($app);
Facade::setFacadeApplication($app);
$app->instance('log', new class {
    public array $errors = [];
    /** Use this logger for every channel. @since 1.5.0 */
    public function channel($name) { return $this; }
    /** Record failures that notifyEmail() would otherwise swallow. @since 1.5.0 */
    public function __call($level, $arguments) { $this->errors[] = $level . ': ' . ($arguments[0] ?? ''); return $this; }
});
if (!class_exists('View', false)) { class_alias(Illuminate\Support\Facades\View::class, 'View'); }

$checks = 0;
$check = static function (bool $condition, string $message) use (&$checks): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
    ++$checks;
};

$files = new Filesystem();
$root = sys_get_temp_dir() . '/scommerce-notify-email-' . bin2hex(random_bytes(8));
$files->makeDirectory($root . '/views/emails', 0777, true);
$files->makeDirectory($root . '/cache');
try {
    $compiler = new BladeCompiler($files, $root . '/cache');
    $engines = new EngineResolver();
    $engines->register('blade', fn () => new CompilerEngine($compiler, $files));
    $view = new Factory($engines, new FileViewFinder($files, [$root . '/views']), new Dispatcher($app));
    $view->setContainer($app);
    $view->share('__env', $view);
    $app->instance('view', $view);

    // Each name ends in a character of ".blade.php", which a character-mask trim would also strip.
    foreach (['order-shop', 'paid', 'sale', 'html', 'b', 'label'] as $name) {
        $files->put($root . "/views/emails/{$name}.blade.php",
            "@section('subject')\nSubject {$name}\n@endsection\nBody {$name} #{{ \$order }}");
        $app->mails = [];
        $app['log']->errors = [];
        sCommerce::notifyEmail('shop@example.test, owner@example.test', "emails.{$name}.blade.php", ['order' => 7]);
        $check($app['log']->errors === [], "Render emails.{$name} without errors");
        $check(count($app->mails) === 1, "Send one message for emails.{$name}");
        $mail = $app->mails[0];
        $check($mail['to'] === 'shop@example.test,owner@example.test', 'Trim and join recipients');
        $check($mail['subject'] === "Subject {$name}", "Use the subject section of emails.{$name}");
        $check(str_contains($mail['body'] ?? '', "Body {$name} #7"), "Render the body of emails.{$name}");
    }

    $app->mails = [];
    sCommerce::notifyEmail('shop@example.test', 'Plain text paid', []);
    $check(($app->mails[0]['body'] ?? null) === 'Plain text paid' && $app->mails[0]['subject'] === 'sCommerce notify - Test shop',
        'Send a non-view template as the message text');
} finally {
    // Delete only this test-created directory.
    $files->deleteDirectory($root);
}

echo "OK: {$checks} notification template checks; temporary Blade files, no mail transport.\n";
