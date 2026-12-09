<?php namespace Seiger\sCommerce\Services;

use Illuminate\Support\Facades\DB;
use Seiger\sCommerce\Models\sReview;

/**
 * Persist validated manager review changes and their vote delta in one transaction.
 * Author, locale, timestamps and future schema columns are never request-writable.
 * The HTTP adapter must authorize the manager before calling this domain writer.
 * @since 1.5.0
 */
final class ReviewWriter
{
    public const FIELDS = ['product', 'parent', 'rating', 'published', 'name', 'title', 'message', 'pros', 'cons', 'image'];

    /**
     * Save only explicitly supported fields, retaining omitted values on an edit.
     * Products are locked in ID order before the review; a changed source product
     * asks the editor to reload. Parent chains are checked under locks for cycles,
     * missing ancestors and product/locale mismatch. No votes change before validation.
     * @param int $id Zero creates a review; a positive ID must already exist.
     * @param array<string, mixed> $input Body fields; unknown/system fields are ignored.
     * @return sReview Saved review, with server-generated timestamps.
     * @since 1.5.0
     */
    public function save(int $id, array $input): sReview
    {
        $input = array_intersect_key($input, array_flip(self::FIELDS));
        $hint = $this->find($id);
        $target = array_key_exists('product', $input) ? $this->integer($input['product'], 'product', 0) : (int)($hint?->product ?? 0);
        return DB::transaction(function () use ($id, $input, $hint, $target): sReview {
            $products = $this->lockProducts([(int)($hint?->product ?? 0), $target]);
            if ($target > 0 && !isset($products[$target])) { throw new ReviewWriteException('review_invalid_product', 422, 'product'); }
            $review = $this->current($id, $hint);
            $before = $review->exists ? $this->contribution($review) : null;
            $values = $this->values($review, $input);
            $this->relations($review, $values);
            foreach ($values as $field => $value) { $review->{$field} = $value; }
            if (!$review->exists) { $review->user = 0; $review->lang ??= 'base'; }
            if (!$review->save()) { throw new \RuntimeException('Review save canceled'); }
            $this->votes($products, $before, $this->contribution($review));
            return $review;
        }, 3);
    }

    /**
     * Delete a review and remove its published vote atomically; retain parents with replies.
     * The same lock order as save() serializes moderation of one product's reviews.
     * @since 1.5.0
     */
    public function delete(int $id): void
    {
        $hint = $this->find($id);
        if (!$hint) { throw new ReviewWriteException('review_not_found', 404); }
        DB::transaction(function () use ($id, $hint): void {
            $products = $this->lockProducts([(int)$hint->product]);
            $review = $this->current($id, $hint);
            if (sReview::where('parent', $id)->lockForUpdate()->first(['id'])) { throw new ReviewWriteException('review_has_replies', 422, 'parent'); }
            $before = $this->contribution($review);
            if (!$review->delete()) { throw new \RuntimeException('Review deletion canceled'); }
            $this->votes($products, $before, null);
        }, 3);
    }

    /** Read the source hint without granting a missing positive ID create semantics. @since 1.5.0 */
    private function find(int $id): ?sReview
    {
        if ($id < 0) { throw new ReviewWriteException('review_invalid', 422, 'i'); }
        $review = $id > 0 ? sReview::find($id) : null;
        if ($id > 0 && !$review) { throw new ReviewWriteException('review_not_found', 404); }
        return $review;
    }

    /** Lock the current row and reject a source-product race before touching aggregates. @since 1.5.0 */
    private function current(int $id, ?sReview $hint): sReview
    {
        if ($id === 0) { return new sReview(); }
        $review = sReview::whereKey($id)->lockForUpdate()->first();
        if (!$review) { throw new ReviewWriteException('review_not_found', 404); }
        if ((int)$review->product !== (int)$hint->product) { throw new ReviewWriteException('review_changed', 409); }
        return $review;
    }

    /** Lock raw product rows without loading translations or saving unrelated attributes. @since 1.5.0 */
    private function lockProducts(array $ids): array
    {
        $ids = array_values(array_unique(array_filter($ids, static fn (int $id): bool => $id > 0)));
        sort($ids, SORT_NUMERIC);
        return $ids ? DB::table('s_products')->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id')->all() : [];
    }

    /** Validate complete effective values; shape/type failures never reach SQL writes. @since 1.5.0 */
    private function values(sReview $review, array $input): array
    {
        $values = [];
        foreach (['product' => 0, 'parent' => 0, 'rating' => 5, 'published' => 0] as $field => $default) {
            $value = array_key_exists($field, $input) ? $input[$field] : ($review->{$field} ?? $default);
            // Stored decimal ratings such as "5.0" represent the same integer star.
            if ($field === 'rating' && !array_key_exists($field, $input) && is_numeric($value) && (float)$value === (float)(int)$value) { $value = (int)$value; }
            if ($field === 'published' && is_bool($value)) { $value = (int)$value; }
            $values[$field] = $this->integer($value, $field, $field === 'rating' ? 1 : 0);
            if (($field === 'rating' && $values[$field] > 5) || ($field === 'published' && $values[$field] > 1)) { throw new ReviewWriteException('review_invalid', 422, $field); }
        }
        foreach (['name', 'title', 'message', 'pros', 'cons'] as $field) {
            $value = array_key_exists($field, $input) ? $input[$field] : ($review->{$field} ?? '');
            if (!is_string($value) || !mb_check_encoding($value, 'UTF-8') || str_contains($value, "\0")
                || ($field === 'message' ? strlen($value) > 16777215 : mb_strlen($value, 'UTF-8') > 255)) {
                throw new ReviewWriteException('review_invalid', 422, $field);
            }
            $values[$field] = $value;
        }
        $image = $input['image'] ?? $review->image ?? '';
        if (array_key_exists('image', $input) && (!is_string($input['image']) || ($input['image'] !== '' && $input['image'] !== (string)$review->image))) {
            throw new ReviewWriteException('review_invalid_image', 422, 'image');
        }
        if (array_key_exists('image', $input)) { $values['image'] = $image; }
        return $values;
    }

    /** Validate integer identifiers/flags without array, boolean or float coercion. @since 1.5.0 */
    private function integer(mixed $value, string $field, int $min): int
    {
        $number = is_int($value) || is_string($value) ? filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min]]) : false;
        if ($number === false) { throw new ReviewWriteException('review_invalid', 422, $field); }
        return $number;
    }

    /** Validate the whole parent chain and prevent moving a parent away from its replies. @since 1.5.0 */
    private function relations(sReview $review, array $values): void
    {
        $seen = $review->exists ? [(int)$review->id => true] : [];
        $parent = $values['parent'];
        $depth = 0;
        while ($parent > 0) {
            if (isset($seen[$parent]) || ++$depth > 100) { throw new ReviewWriteException('review_invalid_parent', 422, 'parent'); }
            $seen[$parent] = true;
            $ancestor = sReview::whereKey($parent)->lockForUpdate()->first();
            // A new reply inherits its locked parent's locale, never a request locale.
            if (!$review->exists && $review->lang === null && $ancestor) { $review->lang = $ancestor->lang; }
            if (!$ancestor || (int)$ancestor->product !== $values['product'] || (string)$ancestor->lang !== (string)($review->lang ?? 'base')) {
                throw new ReviewWriteException('review_invalid_parent', 422, 'parent');
            }
            $parent = (int)$ancestor->parent;
        }
        if ($review->exists && (int)$review->product !== $values['product'] && sReview::where('parent', $review->id)->lockForUpdate()->first(['id'])) {
            throw new ReviewWriteException('review_has_replies', 422, 'product');
        }
    }

    /** Return the one canonical published star contributed by a stored review, or none. @since 1.5.0 */
    private function contribution(sReview $review): ?array
    {
        $rating = $review->rating;
        return (int)$review->product > 0 && (int)$review->published === 1 && is_numeric($rating)
            && (float)$rating === (float)(int)$rating && (int)$rating >= 1 && (int)$rating <= 5
            ? [(int)$review->product, (int)$rating] : null;
    }

    /**
     * Apply exactly one removal/addition to locked vote buckets, preserving other votes.
     * Text-only edits and replayed saves do not touch aggregates. Raw updates are
     * limited to derived rating/votes; the review model invalidates cache after commit.
     * @since 1.5.0
     */
    private function votes(array $products, ?array $before, ?array $after): void
    {
        if ($before === $after) { return; }
        $deltas = [];
        if ($before) { $deltas[$before[0]][$before[1]] = -1; }
        if ($after) { $deltas[$after[0]][$after[1]] = ($deltas[$after[0]][$after[1]] ?? 0) + 1; }
        foreach ($deltas as $id => $changes) {
            if (!isset($products[$id])) { continue; } // An old orphan may be repaired without recreating its product.
            $votes = json_decode((string)($products[$id]->votes ?? ''), true);
            $votes = is_array($votes) ? $votes : [];
            $total = $sum = 0;
            foreach (range(1, 5) as $star) {
                $votes[$star] = max(0, (int)($votes[$star] ?? 0) + ($changes[$star] ?? 0));
                $total += $votes[$star]; $sum += $star * $votes[$star];
            }
            $votes['total'] = $total;
            DB::table('s_products')->where('id', $id)->update(['votes' => json_encode($votes, JSON_THROW_ON_ERROR), 'rating' => $total ? round($sum / $total, 1) : 0]);
        }
    }
}
