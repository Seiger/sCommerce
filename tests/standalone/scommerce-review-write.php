<?php
// Focused B17 regression: actual writer, controller, module, model events and prefixed SQLite.
require __DIR__ . '/fixtures/review-harness.php';

use Illuminate\Support\Facades\DB;
use Seiger\sCommerce\Models\sReview;

$checks = 0;
$check = static function (bool $passed, string $label) use (&$checks): void { if (!$passed) { throw new RuntimeException($label); } $checks++; };
$refuse = static function (array $input, int $status = 422) use ($call, $snapshot, $check): void {
    $before = $snapshot();
    $response = $call($input);
    $check($response->getStatusCode() === $status, 'Refuse invalid input: ' . implode(',', array_keys($input)) . ' got ' . $response->getContent());
    $check($snapshot() === $before, 'Invalid input preserves reviews, votes, session and cache effects');
};
foreach ([[], null, true, false, 0, -1, 6, '1.5', '5.0', '5e0', 5.0, INF, 'bogus'] as $value) { $refuse(['rating' => $value]); }
foreach ([[], null, -1, 2, 'true', 'false', '1.0', 'junk'] as $value) { $refuse(['published' => $value]); }
foreach ([[], null, true, -1, '1e0', '1.5', 'unknown', PHP_INT_MAX] as $value) { $refuse(['product' => $value]); }
foreach ([[], null, true, -1, '1.5', 'unknown', 1, 4, 5, PHP_INT_MAX] as $value) { $refuse(['parent' => $value]); }
foreach ([[], null, true, -1, '1.5', 'unknown'] as $value) { $refuse(['i' => $value]); }
$refuse(['i' => 999], 404);
foreach (['name', 'title', 'message', 'pros', 'cons'] as $field) {
    foreach ([[], null, 5, true, "invalid\xff", "null\0byte"] as $value) { $refuse([$field => $value]); }
    if ($field !== 'message') { $refuse([$field => str_repeat('Я', 256)]); }
}
foreach ([[], null, '/etc/passwd', '../secret', 'https://other.test/a.jpg', 'images/another.jpg'] as $value) { $refuse(['image' => $value]); }
$refuse(['product' => 2]); // Existing replies cannot be left behind by moving their parent.

// System and unknown fields remain inert even after a future DB column exists.
$before = $row();
$response = $call(['name' => 'Олена', 'user' => 999, 'lang' => '../../foreign', 'created_at' => '1999-01-01', 'updated_at' => '2099-01-01',
    'id' => 999, 'future_system' => 'forged', 'unknown' => ['nested' => true], 'votes' => ['total' => 999]]);
$check($response->getStatusCode() === 200, 'Valid fields save while forbidden fields are ignored');
$after = $row();
$check($after->name === 'Олена' && (int)$after->user === 77 && $after->lang === 'uk' && $after->future_system === 'safe', 'Only display name changed; author, language and future fields stayed protected');
$check($after->created_at === $before->created_at && str_starts_with($after->updated_at, '2026-12-09') && (int)$after->id === 1, 'Server owns target identity and timestamps');
$check($votes(1)['total'] === 2 && (float)$db->table('s_products')->where('id', 1)->value('rating') === 4.5, 'A text-only edit preserves the vote aggregate');
$check(count($app->effects) === 1, 'Visible text edit invalidates cache after commit');

$reset();
$check($call(['rating' => '3'])->getStatusCode() === 200, 'Valid string stars save');
$check($votes(1)['5'] === 0 && $votes(1)['3'] === 1 && $votes(1)['4'] === 1 && $votes(1)['total'] === 2, 'Rating edit moves exactly one existing vote');
$beforeVotes = $votes(1);
$call(['rating' => '3']);
$check($votes(1) === $beforeVotes, 'A replayed save cannot add a second vote');
$check($call(['published' => false])->getStatusCode() === 200 && $votes(1)['total'] === 1 && $votes(1)['4'] === 1, 'Unpublishing removes only this review vote');
$check($call(['published' => true])->getStatusCode() === 200 && $votes(1)['total'] === 2, 'Publication restores one vote');

$reset();
$check($call(['i' => 2, 'product' => 2])->getStatusCode() === 200, 'An independent review can move to another existing product');
$check($votes(1)['total'] === 1 && $votes(1)['5'] === 1 && $votes(2)['total'] === 2 && $votes(2)['4'] === 1, 'Both product aggregates change in the same transaction');
$check($call(['i' => 3, 'parent' => 2, 'product' => 2])->getStatusCode() === 200, 'A reply can move with a valid new parent');
$check((int)$row(3)->parent === 2 && (int)$row(3)->product === 2, 'Valid reply identity is persisted');
$refuse(['i' => 2, 'parent' => 3]); // Cycle through the reply.
$reset();
$check($call(['i' => 3, 'parent' => 2])->getStatusCode() === 200, 'Reparent within one product and language works');
$refuse(['i' => 3, 'parent' => 5]);
$db->table('s_reviews')->insert(['id' => 7, 'parent' => 8, 'product' => 1, 'lang' => 'uk']);
$db->table('s_reviews')->insert(['id' => 8, 'parent' => 7, 'product' => 1, 'lang' => 'uk']);
$refuse(['parent' => 7]);

$reset();
$check($call(['image' => 'images/scommerce.svg'])->getStatusCode() === 200, 'Keeping the existing photo works');
$check($call(['image' => ''])->getStatusCode() === 200 && $row()->image === '', 'Photo removal clears only the stored reference');
$check($call(['message' => str_repeat('Відгук 🦅 ', 1000), 'pros' => str_repeat('Ї', 255), 'title' => 'New title'])->getStatusCode() === 200, 'Long Unicode content and schema-sized short fields work');
$check(strlen($row()->message) > 255 && $row()->title === 'New title', 'Long messages retain the medium-text contract');

$reset();
$response = $call(['i' => 0, 'name' => 'New', 'product' => 3, 'rating' => 5, 'published' => 1, 'user' => 999, 'lang' => 'uk', 'created_at' => '1999-01-01']);
$check($response->getStatusCode() === 200, 'A new review can be created');
$id = $response->getData(true)['review_id'];
$check((int)$row($id)->user === 0 && $row($id)->lang === 'base' && str_starts_with($row($id)->created_at, '2026-12-09'), 'New review author/locale/timestamp are server defaults');
$check($votes(3)['total'] === 1 && $votes(3)['5'] === 1, 'New published review contributes exactly once');
$check($call(['i' => $id, 'published' => 0])->getStatusCode() === 200 && $votes(3)['total'] === 0
    && (float)$db->table('s_products')->where('id', 3)->value('rating') === 0.0, 'Removing the last visible vote resets the actual stored rating to zero');
$response = $call(['i' => 0, 'product' => 1, 'parent' => 1, 'lang' => 'en', 'message' => 'New reply']);
$check($response->getStatusCode() === 200 && $row($response->getData(true)['review_id'])->lang === 'uk', 'A new reply inherits its parent locale rather than client input');
$response = $call(['i' => 0, 'product' => 0, 'message' => 'General review']);
$check($response->getStatusCode() === 200 && (int)$row($response->getData(true)['review_id'])->product === 0, 'Storewide review with product zero remains supported');
$refuse(['i' => 0, 'image' => 'new-unowned.jpg']);

// Fail after a model save and during either aggregate update: the whole write rolls back.
foreach (['veto', 'throwSaved', 'first-product', 'second-product'] as $failure) {
    $reset();
    if ($failure === 'veto') { $app->veto = true; }
    if ($failure === 'throwSaved') { $app->throwSaved = true; }
    if (str_ends_with($failure, 'product')) {
        $failId = $failure === 'first-product' ? 1 : 2;
        $db->getConnection()->statement("CREATE TRIGGER b17_vote_failure BEFORE UPDATE OF votes ON b17_s_products WHEN NEW.id = $failId BEGIN SELECT RAISE(ABORT, 'private vote fixture'); END");
    }
    $before = $snapshot();
    $result = $call(['i' => 2, 'product' => 2, 'rating' => 5, 'message' => 'must roll back']);
    $check($result->getStatusCode() === 500, 'Persistence/listener failure is reported safely');
    $check($snapshot() === $before, 'Failure restores review, both aggregates and cache callbacks');
    $check(!str_contains($result->getContent() . json_encode($app['log']->records), 'private '), 'Diagnostics contain no exception text or submitted review content');
    if (str_ends_with($failure, 'product')) { $db->getConnection()->statement('DROP TRIGGER b17_vote_failure'); }
}
$reset();
$before = $snapshot();
DB::beginTransaction();
$check($call(['rating' => 2])->getStatusCode() === 200 && $app->effects === [], 'Nested save defers cache until the outer commit');
DB::rollBack();
$check($snapshot() === $before, 'Outer rollback discards review, vote delta and cache callback');
DB::beginTransaction();
$call(['rating' => 2]);
DB::commit();
$check($votes(1)['2'] === 1 && count($app->effects) === 1, 'Outer commit applies votes and runs invalidation');
$reset(); $app->cacheFailure = true;
$check($call(['rating' => 2])->getStatusCode() === 200 && (int)$row()->rating === 2, 'Post-commit cache failure does not falsely report a rolled-back review');

// Deletion uses the same transaction and parent validation as save.
$reset(); $before = $snapshot();
$check($call([], 'POST', 'delete')->getStatusCode() === 422 && $snapshot() === $before, 'Cannot delete a review with replies');
$check($call(['i' => 2], 'POST', 'delete')->getStatusCode() === 200 && !$row(2) && $votes(1)['total'] === 1, 'Independent review deletion removes exactly its vote');
$check($call(['i' => 2], 'POST', 'delete')->getStatusCode() === 404 && $votes(1)['total'] === 1, 'Repeated deletion cannot subtract twice');
$reset(); $app->veto = true; $before = $snapshot();
$check($call(['i' => 2], 'POST', 'delete')->getStatusCode() === 500 && $snapshot() === $before, 'Canceled delete cannot subtract a vote');
$reset(); $before = $snapshot();
$db->getConnection()->statement("CREATE TRIGGER b17_delete_vote_failure BEFORE UPDATE OF votes ON b17_s_products BEGIN SELECT RAISE(ABORT, 'private delete fixture'); END");
$check($call(['i' => 2], 'POST', 'delete')->getStatusCode() === 500, 'A failed aggregate write rejects deletion');
$check($snapshot() === $before, 'Failed deletion restores the review row, aggregate and cache callback');
$db->getConnection()->statement('DROP TRIGGER b17_delete_vote_failure');

// Execute actual module dispatch, not a copied save fragment.
$reset();
$check($moduleCall(['rating' => 2]) === 200 && (int)$row()->rating === 2, 'Actual module delegates an authorized save');
$before = $snapshot();
$check($moduleCall(['rating' => []]) === 422 && $snapshot() === $before, 'Actual module returns validation errors before session notices or votes change');
$check($moduleCall(['i' => 2], 'POST', 'reviewDelete') === 200 && !$row(2), 'Actual module delegates authorized deletion');
foreach (['GET', 'PUT', 'DELETE'] as $method) {
    $reset(); $before = $snapshot();
    $check($moduleCall(['rating' => 1], $method) === 405 && $snapshot() === $before, 'Actual module rejects non-POST review mutations');
}
foreach ([['exec_module'], ['scommerce_reviews_edit'], []] as $permissions) {
    $reset(); $app->permissions = $permissions; $before = $snapshot();
    $check($call(['rating' => 1])->getStatusCode() === 403 && $snapshot() === $before, 'Direct controller requires module and review permissions');
}
foreach ([null, '', [], 'stale'] as $token) {
    $reset(); $before = $snapshot();
    $check($call(['_token' => $token, 'rating' => 1])->getStatusCode() === 403 && $snapshot() === $before, 'Direct controller enforces CSRF without partial changes');
}
$reset();
$check($call(['message' => 'body content'], 'POST', 'save', 'rating=1&user=999')->getStatusCode() === 200
    && (int)$row()->rating === 5 && (int)$row()->user === 77, 'Query fields cannot be merged into the body allowlist');

echo "Passed $checks review write checks (actual controller/module/model/transactions; prefixed SQLite, no site database).\n";
