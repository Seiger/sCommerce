<?php
// Two independent SQLite connections/processes, never a CMS or real gateway.
if (PHP_SAPI !== 'cli' || !function_exists('pcntl_fork')) { throw new RuntimeException('CLI with pcntl and SQLite required.'); }
ob_start();
try { require __DIR__ . '/scommerce-checkout-submissions.php'; } finally { ob_end_clean(); }

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Facade;
use Seiger\sCommerce\Models\sOrder;

/** Coordinate actual provider boundaries across worker processes without external calls. @since 1.5.0 */
final class ConcurrentSubmissionPayment extends SubmissionPayment
{
    public static $pipe;
    public static string $boundary = 'normal';
    /** Assert no open transaction spans payment; optionally stop after saved order binding. @since 1.5.0 */
    public function processPayment(array $data): array|bool {
        $connection = (new sOrder())->getConnection();
        if ($connection->transactionLevel() !== 0) { throw new RuntimeException('Transaction spans provider call'); }
        if (self::$boundary === 'crash') {
            fwrite(self::$pipe, json_encode(['saved' => $data['id']]) . "\n");
            exit(0);
        }
        $connection->table('submission_probe')->insert(['type' => 'payment']);
        return parent::processPayment($data);
    }
}
$migration->up();
$schema->create('submission_probe', static function ($t): void { $t->string('type'); });
$root = sys_get_temp_dir() . '/scommerce-submission-race-' . bin2hex(random_bytes(8));
mkdir($root, 0700); $file = $root . '/db.sqlite'; $ownerPid = getmypid();
$db->getConnection()->statement('VACUUM INTO ?', [$file]);
$connect = static function () use ($db, $app, $file): void {
    $db->getDatabaseManager()->purge();
    $db->addConnection(['driver' => 'sqlite', 'database' => $file]);
    $db->getConnection()->statement('PRAGMA busy_timeout = 10000');
    $app->instance('db.schema', $db->schema()); Facade::clearResolvedInstance('db.schema');
};
register_shutdown_function(static function () use ($root, $file, $ownerPid): void {
    if (getmypid() !== $ownerPid || dirname(realpath($root) ?: '') !== realpath(sys_get_temp_dir()) || !str_starts_with(basename($root), 'scommerce-submission-race-')) { return; }
    foreach ([$file, $file . '-wal', $file . '-shm', $file . '-journal'] as $path) { if (is_file($path)) { unlink($path); } }
    rmdir($root);
});
$connect(); $checks = 0;
Event::listen('sCommerce.OrderCreated', static function (): void { (new sOrder())->getConnection()->table('submission_probe')->insert(['type' => 'event']); });
$worker = static function ($pipe, string $operation, string $boundary) use ($connect, $submit, $newCheckout, $shop): never {
    $connect(); stream_set_timeout($pipe, 20); ConcurrentSubmissionPayment::$pipe = $pipe; ConcurrentSubmissionPayment::$boundary = $boundary;
    $shop->mails = []; $submit($operation);
    if ($boundary === 'race') {
        (new sOrder())->getConnection()->beforeExecuting(static function ($query) use ($pipe): void {
            if (str_starts_with($query, 'insert or ignore into "s_checkout_submissions"')) { fwrite($pipe, "ready\n"); if (trim(fgets($pipe) ?: '') !== 'go') { throw new RuntimeException('Missing race gate'); } }
        });
    }
    $instance = $newCheckout(); $instance->registerPaymentMethod(new ConcurrentSubmissionPayment());
    $result = $instance->processOrder();
    fwrite($pipe, json_encode(['success' => $result['success'], 'order' => $result['order']->id ?? null, 'error' => $result['error_code'] ?? null, 'mails' => count($shop->mails)]) . "\n");
    fclose($pipe); exit(0);
};

// Force both requests past the initial missing-row SELECT before either INSERT executes.
$operation = $key(); $before = sOrder::count(); $children = [];
for ($i = 0; $i < 2; $i++) {
    $pair = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP); $pid = pcntl_fork();
    if ($pid === 0) { fclose($pair[0]); $worker($pair[1], $operation, 'race'); }
    fclose($pair[1]); stream_set_timeout($pair[0], 25); $children[] = [$pid, $pair[0]];
}
foreach ($children as [$pid, $pipe]) { $check(trim(fgets($pipe) ?: '') === 'ready', 'Each worker independently reached the insert race'); }
foreach ($children as [$pid, $pipe]) { fwrite($pipe, "go\n"); }
$results = [];
foreach ($children as [$pid, $pipe]) {
    $results[] = json_decode(fgets($pipe) ?: '', true); fclose($pipe); pcntl_waitpid($pid, $status);
    $check(pcntl_wifexited($status) && pcntl_wexitstatus($status) === 0, 'Concurrent worker exited cleanly');
}
$check(sOrder::count() === $before + 1, 'Unique receipt serializes concurrent submit into one order');
$check($db->table('submission_probe')->where('type', 'payment')->count() === 1, 'Concurrent submit executes one gateway attempt');
$check($db->table('submission_probe')->where('type', 'event')->count() === 1, 'Concurrent submit dispatches one OrderCreated');
$check(array_sum(array_column($results, 'mails')) === 2, 'Only the creator sends the admin/customer notifications');
$submit($operation); $replay = $newCheckout()->processOrder();
$check($replay['success'] && $replay['idempotent_replay'], 'Settled concurrent receipt replays the creator response');
$check($db->table('submission_probe')->where('type', 'payment')->count() === 1, 'Settled replay never invokes provider again');

// Simulate a worker stopping after order commit, immediately before the provider side effect.
$operation = $key(); $before = sOrder::count(); $paymentCount = $db->table('submission_probe')->where('type', 'payment')->count();
$pair = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP); $pid = pcntl_fork();
if ($pid === 0) { fclose($pair[0]); $worker($pair[1], $operation, 'crash'); }
fclose($pair[1]); stream_set_timeout($pair[0], 25); $saved = json_decode(fgets($pair[0]) ?: '', true); fclose($pair[0]); pcntl_waitpid($pid, $status);
$check(pcntl_wifexited($status) && pcntl_wexitstatus($status) === 0 && isset($saved['saved']), 'Worker stopped at the real post-save provider boundary');
$submit($operation); $retry = $newCheckout()->processOrder();
$check($retry['error_code'] === 'checkout_submission_reconcile' && $retry['order']->id === $saved['saved'], 'Post-save process loss returns the linked order for reconciliation');
$check(sOrder::count() === $before + 1 && $db->table('submission_probe')->where('type', 'payment')->count() === $paymentCount, 'Process-loss retry creates neither order nor provider attempt');
$db->getDatabaseManager()->purge();
echo "Passed $checks checkout concurrency checks (two processes, file SQLite; no gateway/site DB).\n";
