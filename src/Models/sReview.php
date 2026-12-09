<?php namespace Seiger\sCommerce\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

/**
 * Store product reviews, invalidate visible data after commit and rank bound text searches.
 *
 * @package Seiger\sCommerce
 */
class sReview extends Model
{
    /** Invalidate visible review details/counts only after their transaction commits. */
    protected static function booted(): void
    {
        static::saved(function (self $review): void {
            if (((int)$review->published === 1 || (int)$review->getOriginal('published') === 1)
                && ($review->wasRecentlyCreated || $review->wasChanged(['published', 'product', 'parent', 'rating', 'name', 'title', 'message', 'pros', 'cons', 'image']))) {
                self::invalidateAfterCommit($review);
            }
        });
        static::deleted(function (self $review): void {
            if ((int) $review->published === 1) {
                self::invalidateAfterCommit($review);
            }
        });
    }

    /**
     * Defer cache invalidation until committed data and its vote delta are visible.
     * Minimal bootstraps without a transaction manager retain immediate invalidation.
     * Cache/log failures cannot turn an already committed write into a reported failure.
     * @since 1.5.0
     */
    private static function invalidateAfterCommit(self $review): void
    {
        $task = static function (): void {
            try { evo()->clearCache('full'); }
            catch (\Throwable $error) {
                try { Log::warning('Review cache invalidation failed', ['exception' => get_class($error)]); }
                catch (\Throwable) { /* Cache and diagnostic transports may both be unavailable. */ }
            }
        };
        try { $review->getConnection()->afterCommit($task); }
        catch (\RuntimeException) { $task(); }
    }

    /**
     * Filter and rank reviews without interpolating search values into SQL.
     *
     * @param \Illuminate\Database\Eloquent\Builder $builder The query builder object
     *
     * @return \Illuminate\Database\Eloquent\Builder The modified query builder object
     */
    public function scopeSearch($builder)
    {
        if (request()->has('search')) {
            $fields = collect(['product', 'name', 'message']);

            $search = Str::of(request('search'))
                ->stripTags()
                ->replaceMatches('/[^\p{L}\p{N}\@\.!#$%&\'*+-\/=?^_`{|}~]/iu', ' ') // allowed symbol in email
                ->replaceMatches('/(\s){2,}/', '$1') // removing extra spaces
                ->trim()->explode(' ')
                ->filter(fn($word) => mb_strlen($word) > 2);

            $select = collect([0]);
            $bindings = [];

            foreach ($fields as $field) {
                $select->push('(CASE WHEN ' . $builder->getGrammar()->wrap($field) . ' LIKE ? THEN 10 ELSE 0 END)');
                $bindings[] = '%' . $search->implode(' ') . '%';
            }
            foreach ($search as $word) {
                foreach ($fields as $field) {
                    $select->push('(CASE WHEN ' . $builder->getGrammar()->wrap($field) . ' LIKE ? THEN 1 ELSE 0 END)');
                    $bindings[] = "%{$word}%";
                }
            }

            return $builder->addSelect('*')->selectRaw('(' . $select->implode(' + ') . ') as points', $bindings)
                ->when($search->count(), fn($query) => $query->where(fn($query) => $search->map(fn($word) => $fields->map(fn($field) => $query->orWhere($field, 'like', "%{$word}%")))))
                ->orderByDesc('points');
        }
    }

    /**
     * Retrieve the related product for this model.
     *
     * @return \Product The related product model.
     */
    public function toProduct()
    {
        return $this->belongsTo(sProduct::class, 'product');
    }

    /**
     * Apply the active scope to the given query builder.
     *
     * @param \Illuminate\Database\Query\Builder $builder The query builder to apply the scope to.
     * @return \Illuminate\Database\Query\Builder The modified query builder.
     */
    public function scopeActive($builder)
    {
        return $builder->where('s_reviews.published', '1');
    }
}
