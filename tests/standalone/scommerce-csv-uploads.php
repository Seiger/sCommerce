<?php
// Actual CSV admission + sTask upload controller; temporary files and in-memory SQLite only.
require __DIR__ . '/bootstrap.php';
$taskSource = getenv('STASK_TEST_SOURCE') ?: dirname(__DIR__, 3) . '/sTask/src';
spl_autoload_register(static function (string $class) use ($taskSource): void {
    if (str_starts_with($class, 'Seiger\\sTask\\')) {
        $file = $taskSource . '/' . str_replace('\\', '/', substr($class, strlen('Seiger\\sTask\\'))) . '.php';
        if (is_file($file)) { require $file; }
    }
}, true, true);

use Illuminate\Container\Container;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Facade;
use Seiger\sCommerce\Integration\ImportExportCSV;
use Seiger\sTask\Controllers\sTaskActionController;
use Seiger\sTask\Models\sTaskModel;
use Seiger\sTask\Services\TaskUploadStorage;
use Seiger\sTask\Services\WorkerService;
use Seiger\sTask\Workers\BaseWorker;

function evo() { return Container::getInstance(); }
function request() { return evo()->make('request'); }
function storage_path($path = '') { return $GLOBALS['csvUploadRoot'] . ($path === '' ? '' : '/' . $path); }
function __($key, $replace = []) { return $key; }
function response() { return new class {
    /** Produce a real JSON response without booting a CMS. @since 1.5.0 */
    public function json($data, $status = 200): JsonResponse { return new JsonResponse($data, $status); }
}; }
function now() { return \Illuminate\Support\Carbon::now(); }

/** Explicit manager identity for the isolated admission/controller fixture. @since 1.5.0 */
class CsvUploadApplication extends Container
{
    public int $actor = 7;
    public bool $permission = true;
    /** Return only the fixture manager. @since 1.5.0 */
    public function getLoginUserID($context = '') { return $this->actor; }
    /** Deny or allow only the fixture's task permission. @since 1.5.0 */
    public function hasPermission($name, $context = '') { return $this->permission && $name === 'stask'; }
}
/** Retain the real CSV admission/import methods without filesystem progress output. @since 1.5.0 */
class CsvUploadWorker extends ImportExportCSV
{
    /** The fixture observes tasks directly instead of writing progress logs. @since 1.5.0 */
    protected function pushProgress(sTaskModel $task, array $delta = []): void {}
}
/** Existing third-party worker without an uploadDirectory opt-in. @since 1.5.0 */
class LegacyUploadWorker extends BaseWorker
{
    /** Fixture worker ID. @since 1.5.0 */
    public function identifier(): string { return 'legacy'; }
    /** Fixture scope. @since 1.5.0 */
    public function scope(): string { return 'fixture'; }
    /** No icon is rendered. @since 1.5.0 */
    public function icon(): string { return ''; }
    /** No title is rendered. @since 1.5.0 */
    public function title(): string { return 'fixture'; }
    /** No description is rendered. @since 1.5.0 */
    public function description(): string { return 'fixture'; }
}
/** Keep real controller actions but never launch background processes. @since 1.5.0 */
class CsvUploadController extends sTaskActionController
{
    public int $launches = 0;
    /** Record admission success without executing a queue or payment. @since 1.5.0 */
    protected function launchTaskWorker(): void { $this->launches++; }
}

$app = new CsvUploadApplication();
Container::setInstance($app);
Facade::setFacadeApplication($app);
$app->instance('log', new class {
    /** No production log is opened. @since 1.5.0 */
    public function channel($channel) { return $this; }
    /** Discard fixture diagnostics. @since 1.5.0 */
    public function __call($name, $args) {}
});
$app->instance(WorkerService::class, new class extends WorkerService {
    /** Resolve only local fixture workers without cache/site access. @since 1.5.0 */
    public function resolveWorker(string $identifier, bool $forceRefresh = false): \Seiger\sTask\Contracts\TaskInterface
    { return $identifier === 'legacy' ? new LegacyUploadWorker() : new CsvUploadWorker(); }
});
$db = new Capsule($app);
$db->addConnection(['driver' => 'sqlite', 'database' => ':memory:']);
$db->setAsGlobal();
$db->bootEloquent();
$db->schema()->create('s_workers', static function ($t): void {
    $t->increments('id'); $t->string('identifier')->unique(); $t->string('class'); $t->boolean('active')->default(true); $t->timestamps();
});
$db->table('s_workers')->insert([
    ['identifier' => 'sImportExportCSV', 'class' => CsvUploadWorker::class],
    ['identifier' => 'legacy', 'class' => LegacyUploadWorker::class],
]);
$db->schema()->create('s_tasks', static function ($t): void {
    $t->increments('id'); $t->string('identifier'); $t->string('action'); $t->integer('status'); $t->text('meta');
    $t->text('message')->nullable(); $t->integer('started_by')->default(0); $t->string('priority');
    $t->dateTime('finished_at')->nullable(); $t->timestamps();
});
$temporary = sys_get_temp_dir() . '/scommerce-csv-upload-' . bin2hex(random_bytes(8));
mkdir($temporary, 0700);
$GLOBALS['csvUploadRoot'] = $temporary;
$controller = new CsvUploadController();
$uploads = new TaskUploadStorage();
$checks = 0;
$check = static function (bool $condition, string $message) use (&$checks): void {
    if (!$condition) { throw new RuntimeException($message); }
    $checks++;
};
$submit = static function (array $body = [], ?string $bytes = null, string $name = 'products.csv') use ($app, $temporary): void {
    $files = [];
    if ($bytes !== null) {
        $path = tempnam($temporary, 'incoming-');
        file_put_contents($path, $bytes);
        $files['file'] = new UploadedFile($path, $name, null, null, true);
    }
    $app->instance('request', Request::create('/isolated-csv-upload', 'POST', $body, [], $files));
};
$denied = static function (callable $action) use ($check): void {
    try { $action(); } catch (\RuntimeException $e) { $check(true, 'Admission was refused.'); return; }
    throw new RuntimeException('Untrusted admission was accepted.');
};
try {
    $submit();
    foreach ([[0, true], [7, false]] as [$actor, $permission]) {
        $app->actor = $actor; $app->permission = $permission;
        $db->getConnection()->enableQueryLog(); $db->getConnection()->flushQueryLog();
        foreach ([fn () => $controller->run('sImportExportCSV', 'import'), fn () => $controller->uploadFile('sImportExportCSV'), fn () => $controller->upload(1)] as $call) {
            try { $call(); throw new RuntimeException('Missing permission was accepted'); }
            catch (\Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException) { $check($db->getConnection()->getQueryLog() === [], 'Anonymous/no-stask requests stop before querying task/worker rows.'); }
        }
    }
    $app->actor = 7; $app->permission = true;
    $submit([], "id;name\n1;CSV fixture\n");
    $uploaded = $controller->uploadFile('sImportExportCSV')->getData(true);
    $check($uploaded['success'] && isset($uploaded['upload_id']) && str_starts_with($uploaded['file_path'], $temporary . '/uploads/'), 'New CSV uploads use the primary directory and return a receipt.');
    $worker = new CsvUploadWorker();
    $app->actor = 8;
    $denied(fn () => $worker->createTask('import', ['upload_id' => $uploaded['upload_id']]));
    $check(sTaskModel::count() === 0, 'Another manager cannot create a task for this upload.');
    $app->actor = 7;
    foreach ([['filename' => $uploaded['file_path']], ['filename' => '../../secret.csv'], ['upload_id' => ['bad']]] as $options) {
        $denied(fn () => $worker->createTask('import', $options));
    }
    $task = $worker->createTask('import', ['upload_id' => $uploaded['upload_id'], 'filename' => '../../ignored.csv']);
    $check($task->started_by === 7 && $task->meta === ['upload_id' => $uploaded['upload_id']], 'Admission stores the receipt and strips path selectors.');
    $check($worker->createTask('import', ['upload_id' => $uploaded['upload_id']])->id === $task->id, 'Duplicate admission keeps the same task/receipt binding.');
    $denied(fn () => $worker->createTask('import', ['upload_id' => $uploaded['upload_id'], 'other' => 'new-task']));
    $check(sTaskModel::count() === 1, 'Reusing one receipt for another task rolls back admission.');
    $fh = $uploads->openForTask($task);
    $check(fgetcsv($fh, 0, ';', '"', '\\') === ['id', 'name'], 'The admitted CSV is readable through its verified descriptor.'); fclose($fh);
    $submit(['upload_id' => $uploaded['upload_id']]);
    $run = $controller->run('sImportExportCSV', 'import')->getData(true);
    $check($run['success'] && (int)$run['id'] === $task->id && $controller->launches === 1, 'An authorized controller request admits the bound task without a real background launch.');

    $submit([], "\xEF\xBB\xBF");
    $bomUpload = $controller->uploadFile('sImportExportCSV')->getData(true);
    $bomTask = $worker->createTask('import', ['upload_id' => $bomUpload['upload_id']]);
    $app->actor = 0; // Queue execution has no browser manager session.
    $worker->taskImport($bomTask);
    $check($bomTask->fresh()->message === 'Cannot read CSV header', 'The real parser reads the authorized stream in a sessionless worker and reports a missing header.');
    $app->actor = 7;

    $legacyRoot = $uploads->directory(TaskUploadStorage::LEGACY_ROOT);
    file_put_contents($legacyRoot . '/trusted-old.csv', "id\n1\n");
    $old = $uploads->register('trusted-old.csv', TaskUploadStorage::LEGACY_ROOT, 7, 'sImportExportCSV');
    $oldTask = $worker->createTask('import', ['upload_id' => $old['upload_id']]);
    $fh = $uploads->openForTask($oldTask);
    $check(stream_get_contents($fh) === "id\n1\n", 'Explicitly registered legacy files remain supported.'); fclose($fh);

    $submit([], "id\n1\n");
    $legacy = $controller->uploadFile('legacy')->getData(true);
    $check($legacy['success'] && str_starts_with($legacy['file_path'], $temporary . '/stask/uploads/'), 'Third-party workers keep the legacy root until they opt in.');

    $chunk = ['session_id' => 'fixture-session', 'original_filename' => 'products.csv', 'total_chunks' => '2'];
    $submit($chunk + ['chunk_index' => '0'], "id;name\n");
    $check($controller->uploadFile('sImportExportCSV')->getData(true)['success'], 'The first chunk is staged.');
    $app->actor = 8;
    $submit($chunk + ['chunk_index' => '1'], "1;Other owner\n");
    $other = $controller->uploadFile('sImportExportCSV');
    $check($other->getStatusCode() === 500 && !str_contains($other->getContent(), $temporary), 'A second manager cannot finish the first manager\'s chunks.');
    $app->actor = 7;
    $submit($chunk + ['chunk_index' => '1'], "1;Chunked\n");
    $combined = $controller->uploadFile('sImportExportCSV')->getData(true);
    $check($combined['success'] && isset($combined['upload_id']) && file_get_contents($combined['file_path']) === "id;name\n1;Chunked\n", 'Complete chunks produce one registered primary-root file.');
    foreach ([['session_id' => '../../escape'], ['session_id' => ['bad']], ['chunk_index' => '-1'], ['total_chunks' => '1001'], ['total_chunks' => true]] as $bad) {
        $submit(array_merge($chunk, ['chunk_index' => '0'], $bad), 'fixture');
        $badResponse = $controller->uploadFile('sImportExportCSV');
        $check($badResponse->getStatusCode() === 500 && !str_contains($badResponse->getContent(), $temporary), 'Malformed chunk selectors never select a filesystem path.');
    }
    $app->actor = 8;
    $submit([], "id\n2\n");
    $check($controller->upload($task->id)->getStatusCode() === 403, 'Uploading directly to another manager\'s task is denied.');
    $app->actor = 7;
    $submit([], "id\n2\n");
    $replacement = $controller->upload($task->id)->getData(true);
    $check($replacement['success'] && $task->fresh()->meta['upload_id'] === $replacement['upload_id'], 'Task-specific uploads bind their receipt and update task metadata.');
    $view = file_get_contents(dirname(__DIR__, 2) . '/views/partials/widgetImportExportCSV.blade.php');
    $check(str_contains($view, '{upload_id: upload.upload_id}') && !str_contains($view, '{filename:'), 'The widget sends the upload receipt instead of a path.');
    echo "Passed {$checks} CSV/sTask upload integration checks (temporary files and SQLite only).\n";
} finally {
    $db->getDatabaseManager()->disconnect();
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($temporary, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($files as $file) { $file->isDir() && !$file->isLink() ? rmdir($file->getPathname()) : unlink($file->getPathname()); }
    rmdir($temporary);
}
