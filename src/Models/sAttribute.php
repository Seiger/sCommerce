<?php namespace Seiger\sCommerce\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use ReflectionClass;

/**
 * Class sAttribute
 * This class represents an attribute in the system.
 *
 * @package Seiger\sCommerce
 *
 * @method static Builder|sAttribute lang(string $locale)
 * @method Builder|sAttribute search()
 * @method Builder|sAttribute active()
 */
class sAttribute extends Model
{
    /**
     * Type of input the attribute constants
     */
    const TYPE_ATTR_NUMBER = 0;
    const TYPE_ATTR_CHECKBOX = 1;
    //const TYPE_ATTR_RADIO = 2;
    const TYPE_ATTR_SELECT = 3;
    const TYPE_ATTR_MULTISELECT = 4;
    const TYPE_ATTR_TEXT = 5;
    //const TYPE_ATTR_TEXTAREA = 6;
    //const TYPE_ATTR_RICHTEXT = 7;
    const TYPE_ATTR_COLOR = 8;
    //const TYPE_ATTR_DATE = 9;
    //const TYPE_ATTR_DATETIME = 10;
    //const TYPE_ATTR_IMAGE = 11;
    //const TYPE_ATTR_FILE = 12;
    //const TYPE_ATTR_GEOLOCATION = 13;
    //const TYPE_ATTR_CONSTRUCTOR = 14;
    const TYPE_ATTR_CUSTOM = 15;
    const TYPE_ATTR_PRICE_RANGE = 16;

    /**
     * Return list of type of input the attribute codes and labels
     *
     * @return array The array of types. The key of each element is the constant value, and the value of each element is the corresponding translation string.
     */
    public static function listType(): array
    {
        $list = [];
        $class = new ReflectionClass(__CLASS__);
        foreach ($class->getConstants() as $constant => $value) {
            if (str_starts_with($constant, 'TYPE_ATTR_')) {
                $const = strtolower($constant);
                $list[$value] = __('sCommerce::global.'.$const);
            }
        }
        return $list;
    }

    /**
     * Join the language translations table on the query based on the provided locale.
     *
     * Prefer the requested translation, falling back to base. Column comparison
     * uses query grammar quoting so table prefixes remain valid identifiers.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query The query builder instance.
     * @param string $locale The locale to filter the translations by.
     * @return \Illuminate\Database\Eloquent\Builder The modified query builder instance.
     */
    public static function scopeLang($query, string $locale)
    {
        return $query->leftJoin('s_attribute_translates', function ($leftJoin) use ($locale) {
            $leftJoin->on('s_attributes.id', '=', 's_attribute_translates.attribute')
                ->where('lang', function ($leftJoin) use ($locale) {
                    $leftJoin->select('lang')
                        ->from('s_attribute_translates')
                        ->whereColumn('s_attribute_translates.attribute', 's_attributes.id')
                        ->whereIn('lang', [$locale, 'base'])
                        ->orderByRaw("CASE lang WHEN ? THEN 0 WHEN 'base' THEN 1 ELSE 2 END", [$locale])
                        ->limit(1);
                });
        });
    }

    /**
     * Filter and rank attributes using bound word patterns.
     *
     * Search any of the four translated text fields with words longer than two
     * characters. Each matching word adds one point per field; repeated words
     * retain their weights and there is no phrase bonus. Percent/underscore keep
     * LIKE wildcard semantics. Present input with no retained words adds zero
     * points without filtering; absent input leaves the query unchanged.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query The query builder object
     *
     * @return \Illuminate\Database\Eloquent\Builder The modified query builder object
     */
    public function scopeSearch($query)
    {
        if (request()->has('search')) {
            $fields = collect(['pagetitle', 'longtitle', 'introtext', 'content']);

            $search = Str::of(request('search'))
                ->stripTags()
                ->replaceMatches('/[^\p{L}\p{N}\@\.!#$%&\'*+-\/=?^_`{|}~]/iu', ' ') // allowed symbol in email
                ->replaceMatches('/(\s){2,}/', '$1') // removing extra spaces
                ->trim()->explode(' ')
                ->filter(fn($word) => mb_strlen($word) > 2);

            $select = collect([0]);
            $bindings = [];

            foreach ($search as $word) {
                foreach ($fields as $field) {
                    $select->push('(CASE WHEN ' . $query->getGrammar()->wrap($field) . ' LIKE ? THEN 1 ELSE 0 END)');
                    $bindings[] = "%{$word}%";
                }
            }

            return $query->addSelect('*')->selectRaw('(' . $select->implode(' + ') . ') as points', $bindings)
                ->when($search->count(), fn($query) => $query->where(fn($query) => $search->map(fn($word) => $fields->map(fn($field) => $query->orWhere($field, 'like', "%{$word}%")))))
                ->orderByDesc('points');
        }
    }

    /**
     * Apply the active scope to the given query builder.
     *
     * @param \Illuminate\Database\Query\Builder $builder The query builder to apply the scope to.
     * @return \Illuminate\Database\Query\Builder The modified query builder.
     */
    public function scopeActive($builder)
    {
        return $builder->where('s_attributes.published', '1');
    }

    /**
     * Get the categories associated with the attribute.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany The relation representing the product's categories.
     */
    public function categories()
    {
        return $this->belongsToMany(sCategory::class, 's_attribute_category', 'attribute', 'category');
    }

    /**
     * Retrieve the translations associated with this attribute.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function texts()
    {
        return $this->hasMany(sAttributeTranslate::class, 'attribute', 'id');
    }

    /**
     * Get selected related atribute translate
     *
     * @return Illuminate\Database\Eloquent\Relations\HasMany The relation object for the attribute translations.
     */
    public function text($locale = '')
    {
        $locale = trim($locale) ? $locale : config('app.locale');
        return $this->hasOne(sAttributeTranslate::class, 'attribute', 'id')
            ->whereIn('lang', [$locale, 'base'])
            ->orderByRaw("CASE lang WHEN ? THEN 0 WHEN 'base' THEN 1 ELSE 2 END", [$locale]);
    }

    /**
     * Retrieve the translations associated with this attribute.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function values()
    {
        return $this->hasMany(sAttributeValue::class, 'attribute', 'id')->orderBy('position');
    }
}
