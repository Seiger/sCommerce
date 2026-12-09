<?php
// Explicit opt-in for the disposable tmpfs MariaDB fixture documented in README.review-write.md.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$port = getenv('SCOMMERCE_REVIEW_MYSQL_PORT');
if (!ctype_digit($port ?: '') || (int)$port < 1024 || !function_exists('pcntl_fork')) {
    throw new RuntimeException('Set SCOMMERCE_REVIEW_MYSQL_PORT of the disposable fixture and enable pcntl.');
}
$reviewParallelConnection = ['driver' => 'mysql', 'host' => '127.0.0.1', 'port' => (int)$port,
    'database' => 'scommerce_b17_fixture', 'username' => 'root', 'password' => 'b17-isolated-fixture',
    'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci', 'strict' => true, 'prefix' => 'b17_'];
require __DIR__ . '/fixtures/review-harness.php';

$checks = 0;
$check = static function (bool $passed, string $label) use (&$checks): void { if (!$passed) { throw new RuntimeException($label); } $checks++; };
// Load the actual model/controller/cache path before forking on a mounted vendor tree.
$check($call(['message' => 'warmup'])->getStatusCode() === 200, 'Warm real writer before fork');
$newPdo = static fn () => new PDO('mysql:host=127.0.0.1;port=' . $port . ';dbname=scommerce_b17_fixture',
    'root', 'b17-isolated-fixture', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
foreach (['same-save', 'two-reviews', 'cross-move', 'stale-move', 'cycle', 'save-delete'] as $scenario) {
    $reset();
    if ($scenario === 'cycle') { $db->table('s_reviews')->insert(['id' => 7, 'product' => 0, 'parent' => 0, 'lang' => 'base', 'rating' => 5]); }
    $inputs = match ($scenario) {
        'same-save' => [['i' => 1, 'rating' => 3], ['i' => 1, 'rating' => 3]],
        'two-reviews' => [['i' => 1, 'rating' => 3], ['i' => 2, 'rating' => 2]],
        'cross-move' => [['i' => 2, 'product' => 2], ['i' => 4, 'product' => 1]],
        'stale-move' => [['i' => 2, 'product' => 2], ['i' => 2, 'product' => 3]],
        'cycle' => [['i' => 6, 'parent' => 7], ['i' => 7, 'parent' => 6]],
        'save-delete' => [['i' => 2, 'rating' => 3], ['i' => 2]],
    };
    $table = $scenario === 'cycle' ? 's_reviews' : 's_products';
    $db->getDatabaseManager()->purge();
    Illuminate\Support\Facades\DB::clearResolvedInstance('db');
    $workers = [];
    for ($index = 0; $index < 2; $index++) {
        $pair = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
        $pid = pcntl_fork();
        if ($pid === 0) {
            fclose($pair[0]); fgets($pair[1]);
            $connection = $db->getConnection();
            $connection->setTransactionManager(new Illuminate\Database\DatabaseTransactionsManager());
            $connection->enableQueryLog();
            $announced = false;
            $connection->beforeExecuting(static function ($query, $bindings, $connection) use (&$announced, $pair, $table): void {
                if (!$announced && str_contains($query, $table) && str_contains($query, 'for update')) {
                    if (!$connection->getPdo()->inTransaction()) { throw new RuntimeException('Missing transaction'); }
                    $announced = true; fwrite($pair[1], "locking\n");
                }
            });
            $result = $call($inputs[$index], 'POST', $scenario === 'save-delete' && $index === 1 ? 'delete' : 'save');
            $locks = array_values(array_filter($connection->getQueryLog(), static fn ($q) => str_contains($q['query'], $table) && str_contains($q['query'], 'for update')));
            fwrite($pair[1], json_encode(['status' => $result->getStatusCode(), 'lock_ms' => $locks[0]['time'] ?? 0, 'logs' => $app['log']->records]) . "\n");
            fclose($pair[1]); exit(0);
        }
        fclose($pair[1]); $workers[] = [$pid, $pair[0]];
    }
    $gate = $newPdo(); $gate->beginTransaction();
    $gate->query('SELECT id FROM b17_' . $table . ' WHERE id IN (' . ($scenario === 'cycle' ? '6,7' : '1,2,3') . ') ORDER BY id FOR UPDATE')->fetchAll();
    foreach ($workers as [, $socket]) { fwrite($socket, "go\n"); }
    $ready = true;
    foreach ($workers as [, $socket]) { stream_set_timeout($socket, 30); $ready = fgets($socket) === "locking\n" && $ready; }
    usleep(200000);
    $gate->commit(); $gate = null;
    $reports = [];
    foreach ($workers as [$pid, $socket]) {
        $reports[] = json_decode(fgets($socket) ?: '', true); fclose($socket);
        pcntl_waitpid($pid, $status);
        $check(pcntl_wifexited($status) && pcntl_wexitstatus($status) === 0, 'Worker exits cleanly: ' . $scenario);
    }
    $check($ready, 'Both writers reached a real locked row: ' . $scenario);
    foreach ($reports as $report) { $check(($report['lock_ms'] ?? 0) >= 150, 'Measured row lock overlap: ' . $scenario); }
    $db->getDatabaseManager()->purge();
    Illuminate\Support\Facades\DB::clearResolvedInstance('db');
    $db->getConnection()->setTransactionManager(new Illuminate\Database\DatabaseTransactionsManager());
    $statuses = array_column($reports, 'status'); sort($statuses);
    $expected = match ($scenario) { 'stale-move' => [200, 409], 'cycle' => [200, 422], default => [200, 200] };
    if ($scenario === 'save-delete') {
        $check(in_array($reports[0]['status'], [200, 404], true) && $reports[1]['status'] === 200, 'Save/delete reports the actual committed outcome');
    } else { $check($statuses === $expected, 'Expected concurrent outcomes: ' . $scenario . ' ' . json_encode($reports)); }
    if ($scenario === 'same-save') { $check($votes(1)['total'] === 2 && $votes(1)['3'] === 1 && $votes(1)['4'] === 1, 'Duplicate save contributes once'); }
    if ($scenario === 'two-reviews') { $check($votes(1)['total'] === 2 && $votes(1)['3'] === 1 && $votes(1)['2'] === 1, 'Two simultaneous edits retain both deltas'); }
    if ($scenario === 'cross-move') { $check($votes(1)['total'] === 2 && $votes(1)['5'] === 1 && $votes(1)['2'] === 1 && $votes(2)['total'] === 1 && $votes(2)['4'] === 1, 'Cross-product moves conserve votes'); }
    if ($scenario === 'stale-move') {
        $target = (int)$row(2)->product;
        $check(in_array($target, [2, 3], true) && $votes(1)['total'] === 1 && $votes($target)['4'] === 1, 'A stale move cannot apply a second delta');
    }
    if ($scenario === 'cycle') { $check(!((int)$row(6)->parent === 7 && (int)$row(7)->parent === 6), 'Concurrent reparenting cannot form a cycle'); }
    if ($scenario === 'save-delete') { $check(!$row(2) && $votes(1)['total'] === 1 && $votes(1)['5'] === 1, 'Delete removes the latest review contribution exactly once'); }
}
echo "Passed $checks parallel review checks (two real processes and MariaDB/InnoDB row locks; disposable fixture only).\n";
