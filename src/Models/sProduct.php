<?php namespace Seiger\sCommerce\Models;

use EvolutionCMS\Facades\UrlProcessor;
use EvolutionCMS\Models\SiteContent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use ReflectionClass;
use Seiger\sCommerce\Controllers\sCommerceController;
use Seiger\sCommerce\Events\DomainEventRecorder;
use Seiger\sCommerce\Events\EventScope;
use Seiger\sCommerce\Events\ProductStockChanged;
use Seiger\sCommerce\Facades\sCommerce;
use Seiger\sCommerce\Services\MeasuredQuantity;
use Seiger\sCommerce\Services\QuantityRules;
use Seiger\sCommerce\Services\VatDisplay;
use Seiger\sGallery\sGallery;

/**
 * Class sProduct
 *
 * This class represents a product in the sCommerce application.
 * Physical measurements use numeric attributes. Positive legacy columns are consumed
 * atomically when a product is saved; new installations do not contain these columns.
 *
 * @package Seiger\sCommerce
 *
 * @method static Builder|sProduct lang(string $locale)
 * @method Builder|sProduct search()
 * @method Builder|sProduct active()
 * @method Builder|sProduct extractConstructor()
 * @property-read string $attrValues The attributes associated with the product.
 * @property-read string $attribute The attribute associated with the product by alias.
 * @property-read string $title The Title of the product.
 * @property-read int $category The Category of the product.
 * @property-read string $link The URL of the product.
 * @property-read string $coverSrc The URL of the cover image source attribute.
 * @property-read string $price The formatted price of the product.
 * @property-read string $oldPrice The formatted old price of the product.
 * @property-read string $specialPrice The formatted special price of the product.
 * @property-read int $reviewsCount The count of reviews for the product.
 */
class sProduct extends Model
{
    use \Seiger\sCommerce\Models\Concerns\HasPhysicalAttributes;

    /**
     * Static cache for friendly URL suffix configuration.
     * Loaded once per request to avoid multiple config lookups.
     *
     * @var string|null
     */
    protected static ?string $friendlyUrlSuffix = null;

    /**
     * Visible category URL cache by original category ID.
     *
     * @var array<int, string>
     */
    protected static array $visibleCategoryUrlCache = [];

    /**
     * Active dynamic price amounts keyed by price-type code.
     *
     * @var array<string, array{amount: float, currency: string}|null>
     */
    protected array $activePricingPriceCache = [];

    /**
     * Request-scoped effective storefront pricing applied after a cached
     * product collection has been restored.
     *
     * @var array{currency: string, price: float, old_price: float}|null
     */
    protected ?array $resolvedPricing = null;

    /**
     * The accessors to append to the model's array form.
     *
     * @var array
     */
    protected $appends = [
        'title',
        'category',
        'link',
        'coverSrc',
        'price',
        'oldPrice',
        'specialPrice',
        'reviewsCount',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'inventory' => 'integer',
        'price_regular' => 'decimal:3',
        'price_special' => 'decimal:3',
        'price_opt_regular' => 'decimal:3',
        'price_opt_special' => 'decimal:3',
        'weight' => 'decimal:4',
        'width' => 'decimal:4',
        'height' => 'decimal:4',
        'length' => 'decimal:4',
        'volume' => 'decimal:4',
        'measure' => 'integer',
        'quantity_step' => 'integer',
        'quantity_min' => 'integer',
        'quantity_tolerance' => 'integer',
    ];

    protected $fillable = ['uuid'];

    /**
     * Writer reported by the next `sCommerce.ProductStockChanged` of this instance, e.g. `manager`
     * or `import`; the event scope source when null. Not persisted.
     *
     * @since 1.4.0
     */
    public ?string $stockSource = null;

    /** New products start unrated, including on databases with the old default. */
    protected $attributes = ['rating' => 0];

    /** Do not display the legacy five-star default when there are no votes. */
    public function getRatingAttribute(mixed $value): float
    {
        if (array_key_exists('votes', $this->attributes)) {
            $raw = $this->attributes['votes'];
            $votes = is_array($raw) ? $raw : json_decode((string) $raw, true);
            if (!is_array($votes) || (int) ($votes['total'] ?? 0) === 0) {
                return 0.0;
            }
        }
        return (float) ($value ?? 0);
    }

    /**
     * Availability constants
     */
    const AVAILABILITY_NOT_AVAILABLE = 0;
    const AVAILABILITY_IN_STOCK = 1;
    const AVAILABILITY_ON_ORDER = 2;

    /**
     * Type Product constants
     */
    const MODE_SIMPLE = 0;       // Standard product type without variations. Ideal for straightforward items.
    const MODE_GROUP = 1;        // A collection of related products displayed as a group.
    // const MODE_BUNDLE = 2;       // A package of multiple products sold together at a discounted price.
    // const MODE_VARIABLE = 3;     // Products with variations, such as size or color.
    // const MODE_OPTIONAL = 4;     // Additional items that can complement a purchase (e.g., accessories).
    // const MODE_DOWNLOADABLE = 5; // Digital products, such as software, eBooks, or media files.
    const MODE_VIRTUAL = 6;      // Non-physical products, including services or licenses.
    const MODE_SERVICE = 7;      // Offerings like installation, consulting, or maintenance.
    // const MODE_SUBSCRIPTION = 8; // Products with recurring billing (e.g., memberships or digital content).
    // const MODE_PREORDER = 9;     // Products not yet available but open for early purchase.
    // const MODE_CUSTOM = 10;      // Personalized or tailor-made products created upon request.

    /**
     * How a product is sold: in pieces, or by weight (grams), length (millimetres), volume
     * (millilitres) or count (items, e.g. impressions). See {@see MeasuredQuantity}.
     *
     * @since 1.4.0
     */
    const MEASURE_PIECE = 0;
    const MEASURE_WEIGHT = 1;
    const MEASURE_LENGTH = 2;
    const MEASURE_VOLUME = 3;
    const MEASURE_COUNT = 4;
    const MEASURE_ALIASES = [
        self::MEASURE_WEIGHT => 'weight',
        self::MEASURE_LENGTH => 'length',
        self::MEASURE_VOLUME => 'volume',
        self::MEASURE_COUNT => 'count',
    ];

    /** @var array{0: string, 1: QuantityRules}|null Rules memoized with the attributes they came from. */
    private ?array $quantityRulesCache = null;

    /**
     * Return list of availability codes and labels
     *
     * @return array The array of availability. The key of each element is the constant value, and the value of each element is the corresponding translation string.
     */
    public static function listAvailability(): array
    {
        $list = [];
        $class = new ReflectionClass(__CLASS__);
        foreach ($class->getConstants() as $constant => $value) {
            if (str_starts_with($constant, 'AVAILABILITY_')) {
                $const = strtolower(str_replace('AVAILABILITY_', '', $constant));
                $list[$value] = __('sCommerce::global.'.$const);
            }
        }
        return $list;
    }

    /**
     * Return list of type Product codes and labels
     *
     * @return array The array of types. The key of each element is the constant value, and the value of each element is the corresponding translation string.
     */
    public static function listMode(): array
    {
        $list = [];
        $class = new ReflectionClass(__CLASS__);
        foreach ($class->getConstants() as $constant => $value) {
            if (str_starts_with($constant, 'MODE_')) {
                $const = strtolower($constant);
                $list[$value] = __('sCommerce::global.'.$const);
            }
        }
        return $list;
    }

    /**
     * Whether a line of this product is shipped and counted against inventory.
     *
     * Virtual and service products need neither. The first array returned by a
     * `sCommerce.ResolveProductFulfilment` listener replaces the default.
     *
     * @param int $optionId Cart option id; 0 = none.
     * @return array{shipping: bool, inventory: bool}
     * @since 1.4.0
     */
    public function fulfilment(int $optionId = 0): array
    {
        $physical = !in_array((int)$this->mode, [self::MODE_VIRTUAL, self::MODE_SERVICE], true);
        $fulfilment = ['shipping' => $physical, 'inventory' => $physical];

        foreach (Event::dispatch('sCommerce.ResolveProductFulfilment', [[
            'product' => $this,
            'optionId' => $optionId,
            'fulfilment' => $fulfilment,
        ]]) as $override) {
            if (is_array($override)) {
                return [
                    'shipping' => (bool)($override['shipping'] ?? $fulfilment['shipping']),
                    'inventory' => (bool)($override['inventory'] ?? $fulfilment['inventory']),
                ];
            }
        }

        return $fulfilment;
    }

    /**
     * Whether the product is sold by weight, length, volume or count.
     *
     * @since 1.4.0
     */
    public function isMeasured(): bool
    {
        return isset(self::MEASURE_ALIASES[(int)($this->attributes['measure'] ?? 0)]);
    }

    /**
     * Effective quantity rules: product columns, then the site defaults. Memoized per instance.
     *
     * @since 1.4.0
     */
    public function quantityRules(): QuantityRules
    {
        $key = implode('|', array_map(fn ($column) => (string)($this->attributes[$column] ?? ''), [...MeasuredQuantity::PRODUCT_COLUMNS, 'mode']));
        if ($this->quantityRulesCache === null || $this->quantityRulesCache[0] !== $key) {
            $this->quantityRulesCache = [$key, MeasuredQuantity::resolve($this)];
        }

        return $this->quantityRulesCache[1];
    }

    /**
     * This method is called when the sProduct class is booted.
     * It adds a global scope to the query that joins the s_product_translates table and selects the product attributes.
     * The join condition is on the product id and the lang column is filtered based on the current locale and 'base'.
     * The lang column is ordered based on the current locale and 'base' to prioritize the current locale.
     * Only one result is selected.
     * Inventory and availability changes record `sCommerce.ProductStockChanged` after commit.
     *
     * @return void
     */
    protected static function booted()
    {
        /*static::creating(function ($model) {
            if (empty($model->uuid)) {
                $model->uuid = (string)Str::uuid();
            }
        });*/

        static::updated(function (sProduct $product) {
            if (!$product->wasChanged(['inventory', 'availability'])) {
                return;
            }
            $attributes = $product->getAttributes();
            DomainEventRecorder::instance()->record(ProductStockChanged::from((int)$product->getKey(), (string)($attributes['sku'] ?? ''),
                (int)$product->getRawOriginal('inventory'), (int)($attributes['inventory'] ?? 0),
                (int)$product->getRawOriginal('availability'), (int)($attributes['availability'] ?? 0),
                $product->stockSource ?? EventScope::current()['source']), $product->getConnection());
        });

        static::addGlobalScope('translate', function (Builder $builder) {
            if (!isset($builder->getQuery()->columns)) {
                $builder->select('*');
            }

            $locale = app()->getLocale();
            foreach ($builder->getQuery()->columns as $key => $column) {
                if (is_string($column) && str_starts_with($column, 'locale.')) {
                    $locale = explode('.', $column)[1];
                    unset($builder->getQuery()->columns[$key]);
                }
            }

            $builder->leftJoin('s_product_translates as spt', function ($leftJoin) use ($builder, $locale) {
                $leftJoin->on('s_products.id', '=', 'spt.product')
                    ->where('spt.lang', function ($leftJoin) use ($builder, $locale) {
                        $leftJoin->select('lang')
                            ->from('s_product_translates as t')
                            ->whereColumn('t.product', 's_products.id')
                            ->whereIn('t.lang', [$locale, 'base'])
                            ->orderByRaw("
                                CASE lang
                                    WHEN ? THEN 0
                                    WHEN 'base' THEN 1
                                    ELSE 2
                                END
                            ", [$locale])
                            ->limit(1);
                    });
            });
        });
    }

    /**
     * Join the language translations table on the query based on the provided locale.
     *
     * @param \Illuminate\Database\Query\Builder $builder Builder The query builder instance.
     * @param string $locale The locale to filter the translations by.
     * @return \Illuminate\Database\Query\Builder The modified query builder instance.
     */
    public static function scopeLang($builder, $locale = '')
    {
        if (!isset($builder->getQuery()->columns)) {
            $builder->select('*');
        }

        if (empty($locale)) {
            $locale = app()->getLocale();
        }

        return $builder->addSelect('locale.' . $locale);
    }

    /**
     * Filter and rank product matches with bound search values.
     *
     * Keep the exact-phrase and word weights while treating punctuation in
     * user input as data in both the score expression and the WHERE clause.
     * Phrase matches score 10 per field; each matching word adds 1 per field.
     * Percent/underscore retain LIKE wildcard semantics. An absent search leaves
     * the query unchanged; normalized empty input adds phrase scores without filtering.
     *
     * @since 1.0.0
     * @param \Illuminate\Database\Eloquent\Builder $builder The query builder object
     * @return \Illuminate\Database\Eloquent\Builder The modified query builder object
     */
    public function scopeSearch($builder)
    {
        if (request()->has('search')) {
            if (!isset($builder->getQuery()->columns)) {
                $builder->select('*');
            }

            $fields = collect([
                'sku',
                'spt.pagetitle',
                'spt.longtitle',
                'spt.introtext',
                'spt.content',
            ]);

            $search = Str::of(request('search'))
                ->stripTags()
                ->replaceMatches('/[^\p{L}\p{N}\@\.!#$%&\'*+-\/=?^_`{|}~]/iu', ' ') // allowed symbol in email
                ->replaceMatches('/(\s){2,}/', '$1') // removing extra spaces
                ->trim()->explode(' ')
                ->filter(fn($word) => mb_strlen($word) > 0);
            $searchMode = sCommerce::config('basic.search', 'blurred');
            $searchPhrase = $search->implode(' ');

            $select = collect([0]);
            $bindings = [];

            foreach ($fields as $field) {
                $select->push('(CASE WHEN ' . $builder->getGrammar()->wrap($field) . ' LIKE ? THEN 10 ELSE 0 END)');
                $bindings[] = "%{$searchPhrase}%";
            }
            foreach ($search as $word) {
                foreach ($fields as $field) {
                    $select->push('(CASE WHEN ' . $builder->getGrammar()->wrap($field) . ' LIKE ? THEN 1 ELSE 0 END)');
                    $bindings[] = "%{$word}%";
                }
            }

            $s = $builder->selectRaw('(' . $select->implode(' + ') . ') as points', $bindings);
            $s->when($search->count(), function ($query) use ($fields, $search, $searchMode, $searchPhrase) {
                if ($searchMode === 'focused') {
                    $query->where(function ($query) use ($fields, $searchPhrase) {
                        $fields->map(fn($field) => $query->orWhere($field, 'like', "%{$searchPhrase}%"));
                    });
                    return;
                }

                if ($searchMode === 'all_words') {
                    $query->where(function ($query) use ($fields, $search) {
                        $search->each(function ($word) use ($query, $fields) {
                            $query->where(function ($query) use ($fields, $word) {
                                $fields->map(fn($field) => $query->orWhere($field, 'like', "%{$word}%"));
                            });
                        });
                    });
                    return;
                }

                $query->where(function ($query) use ($fields, $search) {
                    $search->map(fn($word) => $fields->map(fn($field) => $query->orWhere($field, 'like', "%{$word}%")));
                });
            });
            return $s->orderByDesc('points');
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
        return $builder->where('s_products.published', '1');
    }

    /**
     * Apply the active scope to the given query builder.
     *
     * @param \Illuminate\Database\Query\Builder $builder The query builder to apply the scope to.
     * @return \Illuminate\Database\Query\Builder The modified query builder.
     */
    public function scopeExtractConstructor($builder)
    {
        if (!isset($builder->getQuery()->columns)) {
            $builder->select('*');
        }

        foreach (sCommerce::config('constructor', []) as $constructor) {
            foreach ($constructor as $field => $item) {
                $builder->addSelect([
                    'constructor_' . $field => sProductTranslate::query()
                        ->select('constructor->' . $field)
                        ->whereLang('base')
                        ->whereColumn('product', 's_products.id')
                        ->take(1)
                ]);
            }
        }

        return $builder;
    }

    /**
     * Get the categories associated with the product.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany The relation representing the product's categories.
     */
    public function categories()
    {
        return $this->belongsToMany(sCategory::class, 's_product_category', 'product', 'category')->withPivot('position', 'scope');
    }

    /**
     * Get all related product translations
     *
     * @return Illuminate\Database\Eloquent\Relations\HasMany The relation object for the product translations.
     */
    public function texts()
    {
        return $this->hasMany(sProductTranslate::class, 'product', 'id');
    }

    /**
     * Get selected related product translate
     *
     * @return Illuminate\Database\Eloquent\Relations\HasMany The relation object for the product translations.
     */
    public function text($locale = '')
    {
        $locale = trim($locale) ? $locale : config('app.locale');
        return $this->hasOne(sProductTranslate::class, 'product', 'id')
            ->whereIn('lang', [$locale, 'base'])
            ->orderByRaw("CASE lang WHEN ? THEN 0 WHEN 'base' THEN 1 ELSE 2 END", [$locale]);
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     *
     * Relationship method for retrieving the reviews of a product.
     * Returns a collection of sReview instances associated with the product.
     * The reviews are ordered in descending order by their creation timestamp.
     */
    public function reviews()
    {
        return $this->hasMany(sReview::class, 'product')->orderByDesc('created_at');
    }

    /**
     * Method activeReviews
     *
     * Retrieve the active reviews for a product.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     *
     * @see sProduct
     * @see sReview
     * @see sProduct::hasMany
     */
    public function activeReviews()
    {
        return $this->hasMany(sReview::class, 'product')->wherePublished(1)->orderByDesc('created_at');
    }

    /**
     * Get the attributes associated with the product.
     *
     * This method returns a BelongsToMany relationship with the sAttributeValue model.
     * The intermediate table used for the relationship is 's_product_attribute_values'.
     * The foreign key on the s_product_attribute_values table for the attribute model is 'attribute'.
     * The foreign key on the s_product_attribute_values table for the product model is 'product'.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function attrValues()
    {
        return $this->belongsToMany(sAttribute::class, 's_product_attribute_values', 'product', 'attribute')
            ->withPivot('valueid', 'value')
            ->orderBy('position');
    }

    /**
     * Retrieve attributes that are visible for this product's categories.
     *
     * @since 1.3.0
     *
     * @return \Illuminate\Support\Collection<int, sAttribute>
     */
    public function characteristics()
    {
        $controller = new sCommerceController();
        $categoryIds = $this->categories
            ->flatMap(fn(sCategory $category) => $controller->categoryParentsIds((int)$category->id))
            ->unique()
            ->values();

        if ($categoryIds->isEmpty()) {
            return collect();
        }

        return $this->attrValues()
            ->active()
            ->whereHas('categories', fn($query) => $query->whereIn('category', $categoryIds))
            ->get();
    }

    /**
     * Get the localized attribute associated with the product by alias.
     * Numeric values retain fractions; physical measurements are whole numbers labelled with units.
     *
     * @param $alias
     * @return mixed
     */
    public function attribute($alias)
    {
        $attribute = $this->attrValues()->whereAlias($alias)->first();

        if ($attribute) {
            $locale = evo()->getLocale();
            $text = $attribute->text;
            $title = trim((string)($text?->pagetitle ?? ''));
            if ($title === '') {
                $title = trim((string)($attribute->texts()->where('pagetitle', '!=', '')->orderByRaw("FIELD(lang, ?, 'base', 'uk', 'ru')", [$locale])->first()?->pagetitle ?? ''));
            }
            $attribute->title = $title !== '' ? $title : $attribute->alias;

            switch ($attribute->type) {
                case sAttribute::TYPE_ATTR_NUMBER:
                    $value = (new sCommerceController())->validateNumber($attribute->pivot->value ?? 0);
                    $attribute->value = $value;
                    $attribute->label = $value;
                    if (in_array($alias, self::PHYSICAL_ATTRIBUTES, true)) {
                        try {
                            $attribute->value = self::normalizePhysicalValue($attribute->pivot->value ?? 0);
                            $attribute->label = self::physicalLabel($alias, $attribute->value);
                        } catch (\InvalidArgumentException) {
                            // A fractional value stored before measurements became whole numbers is shown as is.
                        }
                    }
                    break;
                case sAttribute::TYPE_ATTR_CHECKBOX:
                    $value = intval($attribute->pivot->value ?? 0);
                    $attribute->value = $value;
                    $attribute->label = $value;
                    break;
                case sAttribute::TYPE_ATTR_SELECT:
                case sAttribute::TYPE_ATTR_MULTISELECT:
                    $avid = intval($attribute->pivot->valueid ?? 0);
                    $value = $attribute->values()->whereAvid($avid)->first();
                    $attribute->value = $value?->alias ?? '';
                    $attribute->label = $value?->{$locale} ?: ($value?->base ?: ($value?->alias ?? ''));
                    break;
                case sAttribute::TYPE_ATTR_TEXT:
                    $value = json_decode($attribute->pivot->value ?? '', true) ?: [];
                    $attribute->value = $value[$locale] ?? $value['base'] ?? reset($value) ?: '';
                    $attribute->label = $attribute->value;
                    break;
                case sAttribute::TYPE_ATTR_COLOR:
                    $avid = intval($attribute->pivot->valueid ?? 0);
                    $value = $attribute->values()->whereAvid($avid)->first();
                    $attribute->value = $value?->alias ?? '';
                    $attribute->code = $value?->code ?? '';
                    $attribute->label = $value?->{$locale} ?: ($value?->base ?: ($value?->alias ?? ''));
                    break;
                case sAttribute::TYPE_ATTR_CUSTOM:
                    $value = trim($attribute->pivot->value ?? '');
                    $attribute->value = $value;
                    $attribute->label = $value;
                    break;
            }
        }

        return $attribute;
    }

    /**
     * Build SEO-ready placeholders from product attributes.
     *
     * Returns a flat key/value array that can be merged into a template context.
     * Explicit aliases are exposed directly as placeholders (e.g. [*skus*]).
     *
     * @param array<int, string> $aliases
     * @return array<string, string>
     */
    public function seoAttributePlaceholders(array $aliases = []): array
    {
        $placeholders = [];

        foreach ($aliases as $alias) {
            $alias = trim((string)$alias);
            if ($alias === '') {
                continue;
            }

            $attribute = $this->attribute($alias);
            if (!$attribute) {
                continue;
            }

            $placeholders[$alias] = trim((string)($attribute->label ?? ''));
            $placeholders[$alias . '_value'] = trim((string)($attribute->value ?? ''));
            $placeholders[$alias . '_title'] = trim((string)($attribute->title ?? ''));
        }

        return $placeholders;
    }

    /**
     * Retrieves the category attribute for the product.
     *
     * @param string|int|null $key The key for the site scope (string) or category ID (int). If null, the default site key is used.
     * @return int|null The category ID of the product or the catalog root ID.
     */
    public function getCategoryAttribute($key = null): int
    {
        // If $key is an integer, it's a category ID - return it directly (optimization)
        if (is_int($key) && $key > 0) {
            return $key;
        }

        if (evo()->getConfig('check_sMultisite', false)) {
            $key = $key ?? evo()->getConfig('site_key', 'default');
            $category = $this->categories()->whereScope('primary_' . $key)->first()->id ?? null;
        } else {
            $category = $this->categories()->whereScope('primary')->first()->id ?? null;
        }
        $cateroot = sCommerce::config('basic.catalog_root', evo()->getConfig('site_start', 1));
        return $category ?? $cateroot;
    }

    /**
     * Get the title attribute of the sProduct instance.
     *
     * @return string The title attribute value. If the value is not found, an empty string is returned.
     */
    public function getTitleAttribute(): string
    {
        return $this->texts()->whereLang(evo()->getConfig('lang', 'base'))->first()->pagetitle ?? '';
    }

    /**
     * Get the link attribute for the current object
     *
     * Returns the URL of the object based on the configured link rule in the sCommerce module.
     * If the link rule is set to "catalog", the URL is based on the catalog root URL.
     * If the link rule is set to "category", the URL is based on the current category or the catalog root URL.
     * Otherwise, the URL is based on the site start URL.
     *
     * @param string|int $key The site scope (string) or category ID (int) for optimization
     * @return string The URL of the object.
     */
    public function getLinkAttribute($key = ''): string
    {
        switch (sCommerce::config('product.link_rule', 'root')) {
            case "catalog" :
                $category = sCommerce::config('basic.catalog_root' . $key, evo()->getConfig('site_start', 1));
                $base_url = UrlProcessor::makeUrl($category);
                break;
            case "category" :
                $category = intval($this->getCategoryAttribute(trim($key ?? '') ? $key : null) ?: sCommerce::config('basic.catalog_root' . $key, evo()->getConfig('site_start', 1)));
                $base_url = $this->makeVisibleCategoryUrl($category);
                break;
            default :
                $base_url = UrlProcessor::makeUrl(evo()->getConfig('site_start', 1));
                break;
        }

        $suffix = static::getFriendlyUrlSuffix();
        if ($suffix !== '' && str_ends_with($base_url, $suffix)) {
            $base_url = substr($base_url, 0, -strlen($suffix));
        }

        if (!str_ends_with($base_url, '/')) {
            $base_url .= '/';
        }

        $alias = trim((string)$this->alias, '/');

        return $base_url . $alias . $suffix;
    }

    /**
     * Build a category URL that respects hidden category aliases.
     *
     * Products are not site_content children, so Evolution CMS cannot skip a hidden
     * current category alias automatically while appending the product alias.
     *
     * @param int $category The product category resource ID.
     * @return string The nearest visible category URL.
     */
    protected function makeVisibleCategoryUrl(int $category): string
    {
        if (isset(static::$visibleCategoryUrlCache[$category])) {
            return static::$visibleCategoryUrlCache[$category];
        }

        $visibleCategory = $category;

        while ($visibleCategory > 0) {
            $resource = SiteContent::query()
                ->select(['id', 'parent', 'alias_visible'])
                ->find($visibleCategory);

            if (!$resource || (int)$resource->alias_visible === 1 || (int)$resource->parent <= 0) {
                break;
            }

            $visibleCategory = (int)$resource->parent;
        }

        return static::$visibleCategoryUrlCache[$category] = UrlProcessor::makeUrl($visibleCategory);
    }

    /**
     * Retrieve the source attribute of the cover image.
     *
     * This method checks if the 'cover' property is not empty and the file exists. If it does, it returns the URL of the cover image.
     * If the 'cover' property is empty or the file does not exist, it returns the URL of a default placeholder image.
     *
     * @return string The URL of the cover image source attribute.
     */
    public function getCoverSrcAttribute(): string
    {
        if (!empty($this->cover) && is_file(EVO_BASE_PATH . $this->cover)) {
            $coverSrc = EVO_SITE_URL . $this->cover;
        }  elseif (!empty($this->cover) && sGallery::hasLink($this->cover)) {
            $coverSrc = $this->cover;
        } else {
            $coverSrc = EVO_SITE_URL . 'assets/images/noimage.png';
        }

        return $coverSrc;
    }

    /**
     * Gets the price attribute of the sProduct.
     * Formats the price based on configuration values.
     *
     * @since 1.0.0
     * @return string The formatted price of the product.
     * @throws ErrorException if configuration values are not set.
     */
    public function getPriceAttribute(): string
    {
        return $this->formatPriceValue($this->getPriceAsFloatAttribute(), sCommerce::currentCurrency());
    }

    /**
     * Get the numerical price of the product in the current currency.
     *
     * This accessor computes the effective product price as a float, based on
     * the active currency. If a special price is available and lower than
     * the regular price, it takes precedence. Otherwise, the regular price is used.
     *
     * Internally, the method calls `priceToNumber()` which uses the `sCommerce::convertPriceNumber`
     * method to perform the currency conversion.
     *
     * @return float The converted numeric price of the product.
     */
    public function getPriceAsFloatAttribute(): float
    {
        return $this->priceToNumber(sCommerce::currentCurrency());
    }

    /**
     * Convert the price to the specified currency and format it as a string.
     *
     * @since 1.0.0
     * @param string $currency The target currency.
     * @return string The formatted price.
     */
    public function priceTo($currency, string $priceMode = 'auto'): string
    {
        return $this->formatPriceValue($this->priceToNumber($currency, $priceMode), $currency);
    }

    /**
     * The price of the manager product list ({@see activePricingPriceToNumber()} or {@see priceToNumber()})
     * without VAT and the included retail excise, formatted in `$currency`.
     *
     * @since 1.4.0
     */
    public function priceNetTo(string $currency): string
    {
        $gross = $this->activePricingPriceToNumber($currency, 'price') ?? $this->priceToNumber($currency);

        return $this->formatPriceValue(VatDisplay::net($gross, VatDisplay::rate($this), VatDisplay::exciseRate($this)), $currency);
    }

    /**
     * Convert the effective storefront price to a number in a specified currency.
     *
     * A request-scoped resolved price is reused when available; otherwise the
     * optional pricing listener chain is resolved lazily before legacy fields
     * are used as the fallback.
     *
     * @param string $currency The desired currency to convert to.
     *
     * @return float The converted price in the specified currency.
     */
    public function priceToNumber($currency, string $priceMode = 'auto'): float
    {
        if ($priceMode === 'auto') {
            $resolved = $this->resolvedPricingValue((string)$currency, 'price');
            if ($resolved !== null) {
                return $resolved;
            }

            $pricing = sCommerce::resolveProductPricing($this, (string)$currency);
            $this->applyResolvedPricing($pricing, (string)$currency);

            return (float)$pricing['priceAsFloat'];
        }

        return $this->legacyPriceToNumber($currency, $priceMode);
    }

    /**
     * Return the historical sCommerce price without a storefront override.
     *
     * @param string $currency The desired currency to convert to.
     * @param string $priceMode The historical price mode.
     * @return float
     */
    public function legacyPriceToNumber($currency, string $priceMode = 'auto'): float
    {
        [$regularPrice, $specialPrice] = $this->getPricePair($priceMode);
        $price = $specialPrice > 0 && $specialPrice < $regularPrice ? $specialPrice : $regularPrice;
        return sCommerce::convertPriceNumber($price, $this->currency, $currency);
    }

    /**
     * Gets the price special attribute of the sProduct.
     * Formats the price based on configuration values.
     *
     * @since 1.0.0
     * @return string The formatted price of the product.
     * @throws ErrorException if configuration values are not set.
     */
    public function getSpecialPriceAttribute(): string
    {
        return $this->formatPriceValue($this->specialPriceToNumber(sCommerce::currentCurrency()), sCommerce::currentCurrency());
    }

    /**
     * Convert the price special to the specified currency and format it as a string.
     *
     * @since 1.0.0
     * @param string $currency The target currency.
     * @return string The formatted price.
     */
    public function specialPriceTo($currency): string
    {
        return $this->formatPriceValue($this->specialPriceToNumber($currency), $currency);
    }

    /**
     * Convert the product special price to a number in a specified currency.
     *
     * @param string $currency The desired currency to convert to.
     *
     * @return float The converted price in the specified currency.
     */
    public function specialPriceToNumber($currency): float
    {
        return sCommerce::convertPriceNumber($this->price_special, $this->currency, $currency);
    }

    /**
     * Return an active sPricing amount for a system price type, when sPricing
     * is installed. A missing dynamic value deliberately returns null so the
     * caller can retain the legacy product-field fallback.
     *
     * @param string $currency The desired currency to convert to.
     * @param string $priceTypeCode The dynamic price-type code.
     * @return float|null
     */
    public function activePricingPriceToNumber(string $currency, string $priceTypeCode): ?float
    {
        $price = $this->activePricingPrice($priceTypeCode);

        return $price === null
            ? null
            : sCommerce::convertPriceNumber($price['amount'], $price['currency'], $currency);
    }

    /**
     * Format an active sPricing amount for a system price type.
     *
     * @param string $currency The desired currency to convert to.
     * @param string $priceTypeCode The dynamic price-type code.
     * @return string|null
     */
    public function activePricingPriceTo(string $currency, string $priceTypeCode): ?string
    {
        $price = $this->activePricingPriceToNumber($currency, $priceTypeCode);

        return $price === null ? null : $this->formatPriceValue($price, $currency);
    }

    /**
     * Resolve one currently active sPricing row for the product and type.
     *
     * The optional package is referenced dynamically so sCommerce continues
     * to work independently when sPricing is not installed.
     *
     * @param string $priceTypeCode The dynamic price-type code.
     * @return array{amount: float, currency: string}|null
     */
    protected function activePricingPrice(string $priceTypeCode): ?array
    {
        if (array_key_exists($priceTypeCode, $this->activePricingPriceCache)) {
            return $this->activePricingPriceCache[$priceTypeCode];
        }

        $productPriceModel = 'Seiger\\sPricing\\Models\\ProductPrice';
        if (!class_exists($productPriceModel)) {
            return $this->activePricingPriceCache[$priceTypeCode] = null;
        }

        $now = now();
        $price = $productPriceModel::query()
            ->where('product_id', $this->id)
            ->where('is_active', true)
            ->where(fn (Builder $query) => $query->whereNull('valid_from')->orWhere('valid_from', '<=', $now))
            ->where(fn (Builder $query) => $query->whereNull('valid_to')->orWhere('valid_to', '>=', $now))
            ->whereHas('priceType', fn (Builder $query) => $query
                ->where('code', $priceTypeCode)
                ->where('is_active', true))
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->first();

        if ($price === null) {
            return $this->activePricingPriceCache[$priceTypeCode] = null;
        }

        return $this->activePricingPriceCache[$priceTypeCode] = [
            'amount' => (float)$price->amount,
            'currency' => (string)$price->currency,
        ];
    }

    /**
     * Gets the old price attribute of the sProduct.
     * Formats the price based on configuration values.
     *
     * @since 1.0.0
     * @return string The formatted price of the product.
     * @throws ErrorException if configuration values are not set.
     */
    public function getOldPriceAttribute(): string
    {
        return $this->formatPriceValue($this->getOldPriceAsFloatAttribute(), sCommerce::currentCurrency());
    }

    /**
     * Get the numerical old price of the product in the current currency.
     *
     * This accessor computes the effective product old price as a float, based on
     * the active currency. If a special price is available and lower than
     * the regular price, it takes precedence. Otherwise, the regular price is used.
     *
     * Internally, the method calls `priceToNumber()` which uses the `sCommerce::convertPriceNumber`
     * method to perform the currency conversion.
     *
     * @return float The converted numeric price of the product.
     */
    public function getOldPriceAsFloatAttribute(): float
    {
        return $this->oldPriceToNumber(sCommerce::currentCurrency());
    }

    /**
     * Display prices with and without VAT, see {@see VatDisplay}. Stored prices include VAT;
     * the price that is charged is still `priceAsFloat`.
     *
     * @param string|null $currency Display currency; the current currency by default.
     * @param int $optionId Cart option id; 0 = none.
     * @return array<string, float|string> Keys such as `priceNet`, `priceGross`, `displayPrice` and `vatRate`.
     * @since 1.4.0
     */
    public function vatPricing(?string $currency = null, int $optionId = 0): array
    {
        $currency = $currency ?? sCommerce::currentCurrency();

        return VatDisplay::pricing($this, $this->priceToNumber($currency), $this->oldPriceToNumber($currency), $currency, $optionId);
    }

    /** VAT rate in percent. @since 1.4.0 */
    public function getVatRateAttribute(): float
    {
        return VatDisplay::rate($this);
    }

    /** Formatted price without VAT. @since 1.4.0 */
    public function getPriceNetAttribute(): string
    {
        return $this->vatPricing()['priceNet'];
    }

    /** Price without VAT in the current currency. @since 1.4.0 */
    public function getPriceNetAsFloatAttribute(): float
    {
        return $this->vatPricing()['priceNetAsFloat'];
    }

    /** Formatted price with VAT (the stored price). @since 1.4.0 */
    public function getPriceGrossAttribute(): string
    {
        return $this->vatPricing()['priceGross'];
    }

    /** Price with VAT in the current currency. @since 1.4.0 */
    public function getPriceGrossAsFloatAttribute(): float
    {
        return $this->vatPricing()['priceGrossAsFloat'];
    }

    /** Formatted price in the visitor's VAT display mode. @since 1.4.0 */
    public function getDisplayPriceAttribute(): string
    {
        return $this->vatPricing()['displayPrice'];
    }

    /** Price in the visitor's VAT display mode. @since 1.4.0 */
    public function getDisplayPriceAsFloatAttribute(): float
    {
        return $this->vatPricing()['displayPriceAsFloat'];
    }

    /** Formatted old price without VAT; empty without an old price. @since 1.4.0 */
    public function getOldPriceNetAttribute(): string
    {
        return $this->vatPricing()['oldPriceNet'];
    }

    /** Formatted old price in the visitor's VAT display mode; empty without an old price. @since 1.4.0 */
    public function getDisplayOldPriceAttribute(): string
    {
        return $this->vatPricing()['displayOldPrice'];
    }

    /**
     * Convert the old price to the specified currency and format it as a string.
     *
     * @since 1.0.0
     * @param string $currency The target currency.
     * @return string The formatted price.
     */
    public function oldPriceTo($currency, string $priceMode = 'auto'): string
    {
        return $this->formatPriceValue($this->oldPriceToNumber($currency, $priceMode), $currency);
    }

    /**
     * Convert the effective storefront old price to a number in a specified currency.
     *
     * A request-scoped resolved price is reused when available; otherwise the
     * optional pricing listener chain is resolved lazily before legacy fields
     * are used as the fallback.
     *
     * @param string $currency The desired currency to convert to.
     *
     * @return float The converted price in the specified currency.
     */
    public function oldPriceToNumber($currency, string $priceMode = 'auto'): float
    {
        if ($priceMode === 'auto') {
            $resolved = $this->resolvedPricingValue((string)$currency, 'old_price');
            if ($resolved !== null) {
                return $resolved;
            }

            $pricing = sCommerce::resolveProductPricing($this, (string)$currency);
            $this->applyResolvedPricing($pricing, (string)$currency);

            return (float)$pricing['oldPriceAsFloat'];
        }

        return $this->legacyOldPriceToNumber($currency, $priceMode);
    }

    /**
     * Return the historical sCommerce old price without a storefront override.
     *
     * @param string $currency The desired currency to convert to.
     * @param string $priceMode The historical price mode.
     * @return float
     */
    public function legacyOldPriceToNumber($currency, string $priceMode = 'auto'): float
    {
        [$regularPrice, $specialPrice] = $this->getPricePair($priceMode);
        $oldPrice = $specialPrice > 0 && $specialPrice < $regularPrice ? $regularPrice : $specialPrice;
        return sCommerce::convertPriceNumber($oldPrice, $this->currency, $currency);
    }

    /**
     * Apply a request-scoped effective price without persisting it to the
     * product model. This keeps shared catalogue cache entries user-neutral.
     *
     * @param array{priceAsFloat: float|int, oldPriceAsFloat: float|int} $pricing
     * @param string $currency Currency used by the resolved amounts.
     * @return $this
     */
    public function applyResolvedPricing(array $pricing, string $currency): static
    {
        $this->resolvedPricing = [
            'currency' => strtoupper($currency),
            'price' => (float)$pricing['priceAsFloat'],
            'old_price' => max(0, (float)$pricing['oldPriceAsFloat']),
        ];

        return $this;
    }

    /**
     * Resolve one request-scoped pricing component in the requested currency.
     *
     * @param string $currency The desired currency to convert to.
     * @param 'price'|'old_price' $field The effective pricing component.
     * @return float|null
     */
    protected function resolvedPricingValue(string $currency, string $field): ?float
    {
        if ($this->resolvedPricing === null) {
            return null;
        }

        return sCommerce::convertPriceNumber(
            $this->resolvedPricing[$field],
            $this->resolvedPricing['currency'],
            strtoupper($currency),
        );
    }

    /**
     * Get regular and special prices for the requested pricing mode.
     *
     * The default mode keeps the historical retail behavior. Wholesale pricing
     * uses the same special-over-regular rule, but with the opt price fields.
     *
     * @since 1.1.1
     */
    protected function getPricePair(string $priceMode = 'auto'): array
    {
        return match ($this->normalizePriceMode($priceMode)) {
            'wholesale' => [
                (float)($this->price_opt_regular ?? 0),
                (float)($this->price_opt_special ?? 0),
            ],
            default => [
                (float)($this->price_regular ?? 0),
                (float)($this->price_special ?? 0),
            ],
        };
    }

    /**
     * Normalize external pricing mode aliases to internal values.
     *
     * @since 1.1.1
     */
    protected function normalizePriceMode(string $priceMode = 'auto'): string
    {
        $priceMode = strtolower(trim($priceMode));

        return in_array($priceMode, ['wholesale', 'opt'], true) ? 'wholesale' : 'auto';
    }

    /**
     * Format an already converted price with reusable, mutation-aware currency parameters.
     *
     * @since 1.0.12
     */
    protected function formatPriceValue(float $price, ?string $currency = null): string
    {
        $currency = $currency ?? sCommerce::currentCurrency();
        $curr = sCommerce::getCurrencyFormat($currency);

        $formatted = number_format(
            $price,
            ($curr['exp'] ?? 2),
            ($curr['decimals'] ?? '.'),
            $curr['thousands']
        );

        if ($curr['show'] ?? 1) {
            $symbol = $curr['symbol'];
            $formatted = ($curr['position'] ?? 'before') === 'after'
                ? $formatted . $symbol
                : $symbol . $formatted;
        }

        return $formatted;
    }

    /**
     * Gets the reviews count attribute of the sProduct.
     * Returns the number of published reviews visible on the storefront.
     * Uses eager loading to avoid N+1 queries when possible.
     *
     * @return int The count of reviews for the product.
     */
    public function getReviewsCountAttribute(): int
    {
        // Only trust an aggregate explicitly scoped to published reviews.
        if (isset($this->attributes['published_reviews_count'])) {
            return (int) $this->attributes['published_reviews_count'];
        }

        if ($this->relationLoaded('activeReviews')) {
            return $this->activeReviews->count();
        }

        if ($this->relationLoaded('reviews')) {
            return $this->reviews->where('published', 1)->count();
        }

        return $this->activeReviews()->count();
    }

    /**
     * Get cached friendly URL suffix configuration.
     *
     * Loads the value once per request and caches it statically to avoid
     * multiple config lookups, significantly improving performance when
     * rendering product lists.
     *
     * @return string The friendly URL suffix (e.g., '.html')
     */
    protected static function getFriendlyUrlSuffix(): string
    {
        if (static::$friendlyUrlSuffix === null) {
            static::$friendlyUrlSuffix = evo()->getConfig('friendly_url_suffix', '');
        }

        return static::$friendlyUrlSuffix;
    }
}
