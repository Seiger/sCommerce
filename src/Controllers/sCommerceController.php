<?php namespace Seiger\sCommerce\Controllers;

use EvolutionCMS\Models\SiteContent;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Seiger\sCommerce\Facades\sCommerce;
use Seiger\sCommerce\Facades\sFilter;
use Seiger\sCommerce\Facades\sWishlist;
use Seiger\sCommerce\Models\sAttribute;
use Seiger\sCommerce\Models\sAttributeValue;
use Seiger\sCommerce\Models\sCategory;
use Seiger\sCommerce\Models\sProduct;
use Seiger\sCommerce\Services\MeasuredQuantity;
use Seiger\sLang\Models\sLangContent;

/**
 * Shared manager/catalogue helpers, including persistence of manager settings.
 *
 * Settings writers accept the package's request sections and store data-only PHP
 * arrays in the existing core custom-config files; callers authorize the action.
 */
class sCommerceController
{
    /**
     * Used as a static cache for product IDs.
     * Key format example: 'category_dept_correctingIds_filter'
     * to incorporate all relevant conditions.
     *
     * @var array
     */
    protected static array $staticProductIdsCache = [];

    /**
     * Static cache for category list trees produced by listCategories().
     *
     * @var array<string, array<int, string>>
     */
    protected static array $listCategoriesCache = [];

    protected $data = [];

    /** @var list<string> Translation keys of settings refused by the last save. */
    private array $settingsErrors = [];
    protected $categories = [];
    protected $productIds = [];
    protected array $categoryLangCache = [];
    protected ?bool $sLangEnabled = null;
    protected array $categoryTvNames = [];
    protected ?string $categoryLangCacheLocale = null;

    /**
     * Update database configurations
     *
     * This method updates various database configurations based on the values provided in the request data.
     *
     * @return bool Returns true
     */
    public function updateDBConfigs(): bool
    {
        $prf = 'scom_';
        $tbl = evo()->getDatabase()->getFullTableName('system_settings');

        if (request()->has('basic__catalog_root') && request()->input('basic__catalog_root') != evo()->getConfig($prf . 'catalog_root')) {
            $catalog_root = request()->input('basic__catalog_root');
            evo()->getDatabase()->query("REPLACE INTO {$tbl} (`setting_name`, `setting_value`) VALUES ('{$prf}catalog_root', '{$catalog_root}')");
            evo()->setConfig($prf . 'catalog_root', $catalog_root);
        }
        return true;
    }

    /**
     * Save submitted currency rates as PHP literals in the core custom config.
     *
     * Keeps the existing numeric conversions and fixed file name. Invalid data or
     * a failed atomic replacement raises an exception without truncating the old file.
     *
     * @return bool True after the complete configuration replaces the previous file.
     * @throws \InvalidArgumentException When no rates or unsupported values are supplied.
     * @throws \RuntimeException When the configuration cannot be replaced.
     */
    public function updateCurrenciesConfigs(): bool
    {
        $filters = ['currencies'];
        $all = $this->configRequestData($filters);
        $config = [];

        // Data array formation
        foreach ($filters as $filter) {
            foreach ($all as $key => $value) {
                if (str_starts_with($key, $filter . '__')) {
                    $key = str_replace($filter . '__', '', $key);
                    if (is_array($value)) {
                        $array = [];
                        foreach ($value as $k => $v) {
                            if (is_array($v)) {
                                foreach ($v as $k1 => $v1) {
                                    if ($this->isInteger($v1)) {
                                        $v1 = intval($v1);
                                    }
                                    $v[$k1] = $v1;
                                }
                            } elseif ($this->isInteger($v)) {
                                $v = intval($v);
                            }
                            $value[$k] = $v;
                        }
                    } elseif ($this->isInteger($value)) {
                        $value = intval($value);
                    } elseif ($this->isFloat($value)) {
                        $value = floatval($value);
                    }
                    $config[$filter][$key] = $value;
                }
            }
        }

        if (empty($config['currencies'])) {
            throw new \InvalidArgumentException('No currency rates were supplied.');
        }
        $this->writeConfigFile('sCommerceCurrencies.php', $config['currencies']);

        return true;
    }

    /**
     * Save the supported manager settings sections in the core custom config.
     *
     * Retains constructor, currency and measured-quantity normalization. Custom
     * keys inside supported sections remain data; unrelated request fields are ignored.
     * A failed write leaves the last complete file available to concurrent readers.
     *
     * @return bool True after the complete configuration replaces the previous file.
     * @throws \InvalidArgumentException When no settings or unsupported values are supplied.
     * @throws \RuntimeException When the configuration cannot be replaced.
     */
    public function updateFileConfigs(): bool
    {
        $filters = ['basic', 'cart', 'constructor', 'currencies', 'notifications', 'orders', 'product', 'products', 'shipping'];
        $all = $this->configRequestData($filters);

        if (isset($all['main_product_constructors']) && is_array($all['main_product_constructors']) && count($all['main_product_constructors'])) {
            $keys = array_keys($all['main_product_constructors']);
            if (count($keys)) {
                foreach ($all['main_product_constructors']['key'] as $idx => $keyname) {
                    $array = [];
                    $keyname = Str::slug($keyname, '_');
                    foreach ($keys as $key) {
                        if ($key == 'key') {
                            $array[$key] = $keyname;
                        } elseif ($key == 'options') {
                            $oldkey = $all['main_product_constructors']['oldkey'][$idx] ?? '';
                            $array['options'] = [];
                            if (trim($oldkey) && isset($all['main_product_constructors']['options'][$oldkey])) {
                                if (is_array($all['main_product_constructors']['options'][$oldkey]) && count($all['main_product_constructors']['options'][$oldkey])) {
                                    $array['options'] = $all['main_product_constructors']['options'][$oldkey];
                                }
                            }
                        } else {
                            $array[$key] = $all['main_product_constructors'][$key][$idx];
                        }
                    }
                    unset($array['oldkey']);
                    $all['constructor__main_product'][$keyname] = $array;
                }
            }
        }

        if (array_key_exists('basic__available_currencies', $all)) {
            $all['basic__available_currencies'] = static::uniqueCurrencyCodes($all['basic__available_currencies']);
        }

        if (isset($all['orders__marketing_fields'])) {
            $all['orders__marketing_fields'] = trim(preg_replace('/["\\\\$\[\]{}]/', '', str_replace(["\r\n", "\r", "\n"], '||', (string)$all['orders__marketing_fields'])), '| ');
        }

        ksort($all);
        $config = [];

        // Data array formation
        foreach ($filters as $filter) {
            foreach ($all as $key => $value) {
                if (str_starts_with($key, $filter . '__')) {
                    $key = str_replace($filter . '__', '', $key);
                    if (is_array($value)) {
                        $array = [];
                        foreach ($value as $k => $v) {
                            if (is_array($v)) {
                                foreach ($v as $k1 => $v1) {
                                    if ($this->isInteger($v1)) {
                                        $v1 = intval($v1);
                                    }
                                    $v[$k1] = $v1;
                                }
                            } elseif ($this->isInteger($v)) {
                                $v = intval($v);
                            }
                            $value[$k] = $v;
                        }
                    } elseif ($this->isInteger($value)) {
                        $value = intval($value);
                    } elseif ($this->isFloat($value)) {
                        $value = floatval($value);
                    }
                    $config[$filter][$key] = $value;
                }
            }
        }

        if ($config === []) {
            throw new \InvalidArgumentException('No supported settings were supplied.');
        }

        // Invalid measured quantity defaults keep their stored values.
        if (isset($config['product']) && is_array($config['product'])) {
            $previous = sCommerce::config('product', []);
            $config['product'] = MeasuredQuantity::sanitizeSettings($config['product'], is_array($previous) ? $previous : [], $this->settingsErrors);
        }

        $this->writeConfigFile('sCommerce.php', $config);

        return true;
    }

    /**
     * Available currency codes in submitted order, without blanks and repeats.
     *
     * @param mixed $codes
     * @return list<string>
     * @since 1.5.0
     */
    public static function uniqueCurrencyCodes(mixed $codes): array
    {
        $unique = [];
        foreach ((array)$codes as $code) {
            $code = is_scalar($code) ? trim((string)$code) : '';
            if ($code !== '' && !in_array($code, $unique, true)) {
                $unique[] = $code;
            }
        }
        return $unique;
    }

    /**
     * Translation keys of settings refused by the last {@see self::updateFileConfigs()}.
     *
     * @return list<string>
     * @since 1.5.0
     */
    public function settingsErrors(): array
    {
        return $this->settingsErrors;
    }

    /**
     * Retrieve the default language from the configuration.
     *
     * @return string The default language.
     */
    public function langDefault(): string
    {
        return evo()->getConfig('s_lang_default', 'base');
    }

    /**
     * Retrieve the list of languages configured in the system.
     *
     * @return array The list of languages.
     */
    public function langList(): array
    {
        $lang = evo()->getConfig('s_lang_config', '');
        if (trim($lang)) {
            $lang = explode(',', $lang);
        } else {
            $lang = ['base'];
        }
        return $lang;
    }

    /**
     * Retrieve the list of categories and their respective IDs.
     *
     * @param int $category The ID of the category to retrieve sub-categories for.
     * @param int $dept Max depth for descendants (1 = direct children only).
     * @return array An associative array where the keys are the category IDs and the values are breadcrumb titles.
     */
    public function listCategories(int $category = 0, int $dept = 10): array
    {
        $this->categories = [];
        $isArrayInput = ($category === 0 && evo()->getConfig('check_sMultisite', false));
        $rootCategories = $this->resolveCategoryRoots($category);
        $depth = max(0, $dept - 1);

        $cacheKey = md5(json_encode([
            'rootCategories' => $rootCategories,
            'depth' => $depth,
            'locale' => app()->getLocale(),
            'isArrayInput' => $isArrayInput,
        ]));
        if (isset(static::$listCategoriesCache[$cacheKey])) {
            $this->categories = static::$listCategoriesCache[$cacheKey];
            return $this->categories;
        }

        if (!count($rootCategories)) {
            return [];
        }

        $roots = SiteContent::withTrashed()
            ->select(['id', 'pagetitle'])
            ->whereIn('id', $rootCategories)
            ->get()
            ->keyBy('id');

        $childrenByParent = $this->loadCategoriesChildrenByDepth($rootCategories, $depth);

        foreach ($rootCategories as $rootId) {
            if (!isset($roots[$rootId])) {
                continue;
            }

            $root = $roots[$rootId];
            if ($isArrayInput) {
                $this->categories[$root->id] = __('sCommerce::global.catalog_root') . ' (' . $root->id . ')';
            } else {
                $this->categories[$root->id] = __('sCommerce::global.catalog_root') . ($root->id > 0 ? ' (' . $root->pagetitle . ')' : '');
            }

            $this->appendCategoryCrumbsFromMap($root->id, '', $depth, $childrenByParent);
        }

        static::$listCategoriesCache[$cacheKey] = $this->categories;
        return $this->categories;
    }

    /**
     * Resolve root category IDs for category listing.
     *
     * When `$category` is not zero, returns it as a single-item array.
     * When `$category` is zero, resolves roots from sCommerce config:
     * - multisite mode: all `catalog_root*` values from `basic` config
     * - single-site mode: `basic.catalog_root` (or `site_start` fallback)
     *
     * @param int $category Requested category ID (0 means "default roots from config").
     * @return int[] Root category IDs.
     */
    protected function resolveCategoryRoots(int $category): array
    {
        if ($category !== 0) {
            return [$category];
        }

        if (evo()->getConfig('check_sMultisite', false)) {
            $categories = [];
            $basic = sCommerce::config('basic', ['basic.catalog_root' => evo()->getConfig('site_start', 1)]);
            foreach ($basic as $k => $v) {
                if (str_starts_with((string)$k, 'catalog_root')) {
                    $categories[] = (int)$v;
                }
            }
            return array_values(array_unique($categories));
        }

        return [(int)sCommerce::config('basic.catalog_root', evo()->getConfig('site_start', 1))];
    }

    /**
     * Load category descendants in batches, level by level, up to the provided depth.
     *
     * The returned structure groups loaded nodes by their parent ID and preserves
     * sibling ordering by `menuindex` and `id`.
     *
     * @param int[] $rootIds Root category IDs to start traversal from.
     * @param int $depth Number of descendant levels to fetch.
     * @return array<int, array<int, SiteContent>> Map: parentId => list of child SiteContent models.
     */
    protected function loadCategoriesChildrenByDepth(array $rootIds, int $depth): array
    {
        $childrenByParent = [];
        $parentIds = $rootIds;

        for ($level = 0; $level <= $depth && count($parentIds); $level++) {
            $children = SiteContent::withTrashed()
                ->select(['id', 'parent', 'pagetitle', 'menuindex'])
                ->whereIn('parent', $parentIds)
                ->orderBy('parent')
                ->orderBy('menuindex')
                ->orderBy('id')
                ->get();

            if (!$children->count()) {
                break;
            }

            $parentIds = [];
            foreach ($children as $child) {
                $childrenByParent[$child->parent][] = $child;
                $parentIds[] = (int)$child->id;
            }
        }

        return $childrenByParent;
    }

    /**
     * Build flat breadcrumb labels recursively using a preloaded children map.
     *
     * Appends entries to `$this->categories` in traversal order.
     *
     * @param int $parentId Current parent node ID.
     * @param string $crumb Current breadcrumb prefix.
     * @param int $depth Remaining traversal depth.
     * @param array<int, array<int, SiteContent>> $childrenByParent Map: parentId => list of child models.
     * @return void
     */
    protected function appendCategoryCrumbsFromMap(int $parentId, string $crumb, int $depth, array $childrenByParent): void
    {
        if (!isset($childrenByParent[$parentId])) {
            return;
        }

        foreach ($childrenByParent[$parentId] as $child) {
            $nextCrumb = trim($crumb) ? $crumb . ' > ' . $child->pagetitle : $child->pagetitle;
            $this->categories[$child->id] = $nextCrumb;
            if ($depth > 0) {
                $this->appendCategoryCrumbsFromMap((int)$child->id, $nextCrumb, $depth - 1, $childrenByParent);
            }
        }
    }

    /**
     * Retrieves a list of all active sub-categories within a specified category.
     *
     * @param int $category The ID of the category to retrieve sub-categories for.
     * @param int $dept The depth of sub-categories to retrieve (default: 10).
     * @return array An array of all active sub-category IDs within the specified category.
     */
    public function listAllActiveSubCategories(int $category, int $dept = 10): array
    {
        $this->categories = [];
        $result = $this->getActiveChildIds($category, $dept);
        $this->categories = [];

        return $result;
    }

    /**
     * Retrieves the parent IDs of a category.
     *
     * @param int $category The ID of the category.
     * @return array An array containing the parent IDs of the category.
     */
    public function categoryParentsIds(int $category): array
    {
        $this->categories = [];
        $this->categories[] = $category;
        $result = $this->getParentsIds($category);
        $this->categories = [];

        return $result;
    }

    /**
     * Retrieves and assigns the subcategories of a given category recursively.
     *
     * Load active children once per visited level; leaves and depth boundaries
     * use an empty model collection without a sentinel ID query. Translation
     * hooks and menuindex ordering remain in their original traversal order.
     *
     * @param object $category A reference to the category object.
     * @param int $dept Remaining depth; zero stops traversal, negative values retain legacy recursion.
     * @return object The modified category object with the "subcategories" property assigned.
     */
    public function listSubCategories(object &$category, int $dept): object
    {
        $this->applyCategoryTranslation($category);

        if ($dept !== 0) {
            $children = $category->children()->active()->orderBy('menuindex')->get();
            $this->applyCategoriesTranslations($children);
            $children->map(function ($item) use ($dept) {
                return $this->listSubCategories($item, $dept - 1);
            });
            $category->subcategories = $children;
        } else {
            $category->subcategories = new \Illuminate\Database\Eloquent\Collection();
        }

        return $category;
    }

    /**
     * Apply localized fields to each category in the collection when sLang is available.
     */
    protected function applyCategoriesTranslations(Collection $categories): void
    {
        if (!$this->isSLangEnabled() || $categories->isEmpty()) {
            return;
        }

        $ids = $categories->pluck('id')->filter()->unique()->values()->all();
        if (empty($ids)) {
            return;
        }

        $this->warmCategoryLangCache($ids);

        foreach ($categories as $category) {
            if (!isset($category->id)) {
                continue;
            }

            $translation = $this->categoryLangCache[$category->id] ?? null;
            if ($translation) {
                $this->fillCategoryFromTranslation($category, $translation);
            }
        }
    }

    /**
     * Apply localized fields to a single category instance.
     */
    protected function applyCategoryTranslation(object $category): void
    {
        if (!$this->isSLangEnabled() || !isset($category->id)) {
            return;
        }

        $this->warmCategoryLangCache([$category->id]);

        $translation = $this->categoryLangCache[$category->id] ?? null;
        if ($translation) {
            $this->fillCategoryFromTranslation($category, $translation);
        }
    }

    /**
     * Fetch translation rows for the provided category identifiers and store them in cache.
     */
    protected function warmCategoryLangCache(array $ids): void
    {
        $localeKey = $this->currentLocaleKey();
        if ($this->categoryLangCacheLocale !== $localeKey) {
            $this->categoryLangCache = [];
            $this->categoryLangCacheLocale = $localeKey;
        }

        $missing = array_values(array_diff($ids, array_keys($this->categoryLangCache)));
        if (empty($missing)) {
            return;
        }

        $query = sLangContent::whereIn('resource', $missing);
        if (!empty($this->categoryTvNames)) {
            $query = $query->withTVs($this->categoryTvNames);
        }
        $translations = $query->get();
        foreach ($translations as $translation) {
            $this->categoryLangCache[$translation->resource] = $translation;
        }

        foreach ($missing as $id) {
            if (!isset($this->categoryLangCache[$id])) {
                $this->categoryLangCache[$id] = null;
            }
        }
    }

    /**
     * Copy translated fields onto the category instance.
     */
    protected function fillCategoryFromTranslation(object $category, sLangContent $translation): void
    {
        $fields = [
            'pagetitle',
            'longtitle',
            'description',
            'introtext',
            'content',
            'menutitle',
        ];

        foreach ($fields as $field) {
            $value = $translation->{$field} ?? null;
            if ($value !== null && $value !== '') {
                $category->{$field} = $value;
            }
        }

        if (!empty($this->categoryTvNames)) {
            $attributes = $translation->getAttributes();
            foreach ($this->categoryTvNames as $tvName) {
                if (array_key_exists($tvName, $attributes)) {
                    $category->{$tvName} = $attributes[$tvName];
                }
            }
        }
    }

    /**
     * Determine whether sLang translations should be applied.
     */
    protected function isSLangEnabled(): bool
    {
        if ($this->sLangEnabled !== null) {
            return $this->sLangEnabled;
        }

        $enabled = (bool)evo()->getConfig('check_sLang', false);

        if ($enabled && !class_exists(sLangContent::class)) {
            $enabled = false;
        }

        return $this->sLangEnabled = $enabled;
    }

    /**
     * Define TV names that should be fetched together with category translations.
     */
    public function setCategoryTvNames(array $tvNames): void
    {
        $normalized = array_values(array_filter($tvNames, fn($name) => is_string($name) && $name !== ''));
        sort($normalized);

        if ($this->categoryTvNames !== $normalized) {
            $this->categoryLangCache = [];
            $this->categoryLangCacheLocale = null;
        }

        $this->categoryTvNames = $normalized;
    }

    /**
     * Resolve the current locale key for caching purposes.
     */
    protected function currentLocaleKey(): string
    {
        $locale = '';

        if (function_exists('evo')) {
            $locale = (string)evo()->getLocale();
            if ($locale === '') {
                $locale = (string)evo()->getConfig('lang', 'uk');
            }
        }

        if ($locale === '') {
            $locale = 'uk';
        }

        $underscorePos = strpos($locale, '_');
        if ($underscorePos !== false) {
            $locale = substr($locale, 0, $underscorePos);
        }

        return strtolower($locale);
    }

    /**
     * Retrieves product IDs associated with a specified category and its active subcategories.
     *
     * This method identifies all products linked to a given category and its subcategories
     * up to the specified depth level. If the category is not provided,
     * the current document identifier is used as the default category.
     *
     * @param int|null $category The ID of the category to fetch products for.
     *                            Defaults to the current document identifier if not specified.
     * @param int $dept           The depth level for traversing subcategories.
     *                            Determines how deep into the category hierarchy the search extends.
     *                            Defaults to 10.
     *
     * @return array An array of product IDs related to the specified category and its subcategories.
     *
     * @since 1.2.0 Supports unchecked checkbox filters through the shared sFilter query logic.
     */
    public function productIds(?int $category = null, int $dept = 10): array
    {
        $category = $category ? $category : evo()->documentIdentifier;
        $filters = sFilter::getValidatedFiltersIds() ?? [];
        $filtersKey = md5(json_encode($filters));
        $cacheKey = implode('_', [$category, $dept, $filtersKey]);

        if (isset(self::$staticProductIdsCache[$cacheKey])) {
            return self::$staticProductIdsCache[$cacheKey];
        }

        $foundIds = $this->buildProductIdsQuery($category, $dept, $filters)
            ->get()
            ->pluck('product')
            ->toArray();

        self::$staticProductIdsCache[$cacheKey] = $foundIds;
        return $foundIds;
    }

    /**
     * Build a product ID subquery for category product listings.
     *
     * Keeping the IDs in SQL prevents large categories from exceeding the
     * prepared statement placeholder limit when products are paginated.
     *
     * @since 1.4.0
     */
    public function productIdsQuery(?int $category = null, int $dept = 10): Builder
    {
        $category = $category ?: evo()->documentIdentifier;
        $filters = sFilter::getValidatedFiltersIds() ?? [];

        return $this->buildProductIdsQuery($category, $dept, $filters);
    }

    /**
     * Build the shared product-category query used by array and subquery APIs.
     *
     * @since 1.4.0
     */
    protected function buildProductIdsQuery(int $category, int $dept, array $filters): Builder
    {
        $categories = array_merge([$category], $this->listAllActiveSubCategories($category, $dept));

        $query = DB::table('s_product_category')->select(['product'])->whereIn('category', $categories);
        $query->whereIn('product', function ($subQuery) {
            $subQuery->select('id')->from('s_products')->where('published', 1);
        });

        if (!empty(evo()->getPlaceholder('checkAsSearch')) && evo()->getPlaceholder('checkAsSearch')) {
            $correctingProductIds = sProduct::search()->pluck('id')->toArray();
            $query->whereIn('product', $correctingProductIds);
        } elseif (!empty(evo()->getPlaceholder('checkAsWishlist')) && evo()->getPlaceholder('checkAsWishlist')) {
            $correctingProductIds = sProduct::whereIn('id', sWishlist::getWishlist())->pluck('id')->toArray();
            $query->whereIn('product', $correctingProductIds);
        }

        if (isset($filters['priceRange'])) {
            $values = $filters['priceRange'];
            $query->whereIn('product', function ($subQuery) use ($values) {
                $subQuery->select(['id'])
                    ->from('s_products')
                    ->where('published', 1)
                    ->whereRaw(
                        '(CASE WHEN price_special > 0 AND price_special < price_regular THEN price_special ELSE price_regular END) BETWEEN ? AND ?',
                        [(float)($values[0] ?? 0), (float)($values[1] ?? 999999999)]
                    );
            });
        }

        sFilter::applyAttributeFilters($query, $filters);

        return $query;
    }

    /**
     * Initializes and returns a rich text editor for the specified elements.
     *
     * @param string $ids A comma-separated list of element IDs.
     * @param string $height The height of the editor (default: '500px').
     * @param string $editor The name of the editor to use (default: empty, will retrieve from configuration).
     * @return string The HTML markup of the initialized rich text editor.
     */
    public function textEditor(string $ids, string $height = '500px', string $editor = ''): string
    {
        $theme = null;
        $elements = [];
        $options = [];
        $ids = explode(",", $ids);

        if (!trim($editor)) {
            $editor = evo()->getConfig('which_editor', 'TinyMCE5');
        }

        foreach ($ids as $id) {
            $elements[] = trim($id);
            if ($theme) {
                $options[trim($id)]['theme'] = $theme;
            }
        }

        return implode("", (array)evo()->invokeEvent('OnRichTextEditorInit', [
            'editor' => $editor,
            'elements' => $elements,
            'height' => $height,
            'contentType' => 'htmlmixed',
            'options' => $options
        ]));
    }

    /**
     * Copy a directory and all its contents recursively.
     *
     * @param string $dir The path to the directory to be removed.
     * @return void
     */
    public function copyDirRecursive(string $sourceDirectory, string $destinationDirectory): void
    {
        $directory = opendir($sourceDirectory);

        if (is_dir($destinationDirectory) === false) {
            mkdir($destinationDirectory);
        }

        chmod($destinationDirectory, octdec(evo()->getConfig('new_folder_permissions', '777')));

        while (($file = readdir($directory)) !== false) {
            if ($file === '.' || $file === '..') {
                continue;
            }

            if (is_dir($sourceDirectory . '/' . $file) === true) {
                recurseCopy($sourceDirectory. '/' .$file, $destinationDirectory . '/' . $file);
            } else {
                copy($sourceDirectory . '/' . $file, $destinationDirectory . '/' . $file);
            }
        }

        closedir($directory);
    }

    /**
     * Removes a directory and all its contents recursively.
     *
     * @param string $dir The path to the directory to be removed.
     * @return void
     */
    public function removeDirRecursive(string $dir): void
    {
        if ($objs = glob($dir . "/*")) {
            foreach($objs as $obj) {
                if (is_dir($obj)) {
                    $this->removeDirRecursive($obj, $keep_file);
                } else {
                    unlink($obj);
                }
            }
        }

        rmdir($dir);
    }

    /**
     * Validate and sanitize a number value.
     *
     * @param mixed $number The number value to be validated.
     * @return int|float The validated and sanitized price value.
     */
    public function validateNumber(mixed $number): int|float
    {
        $validateNumber = 0;
        $number = str_replace(',', '.', $number);

        if (is_numeric($number)) {
            $number = intval($number) == floatval($number) ? intval($number) : floatval($number);
        }

        return $number;
    }

    /**
     * Validate and sanitize a price value.
     *
     * @param mixed $price The price value to be validated.
     * @return float The validated and sanitized price value.
     */
    public function validatePrice(mixed $price): float
    {
        return round(floatval(str_replace(',', '.', $price)), 3);
    }

    /**
     * Validate an alias and ensure its uniqueness.
     *
     * @param string $string The string to be used for generating the alias.
     * @param int $id The ID of the item for which the alias is being generated.
     * @param string $key The key representing the entity type for which the alias is being generated. (Default: 'product')
     * @return string The valid and unique alias.
     */
    public function validateAlias(string $string, int $id, string $key = 'product'): string
    {
        if (trim($string)) {
            $alias = Str::slug(trim($string), '-');
        } else {
            $alias = $id;
        }

        switch ($key) {
            default :
                $aliases = sProduct::whereNot('id', $id)->get('alias')->pluck('alias')->toArray();
                break;
            case "attribute":
                $aliases = sAttribute::whereNot('id', $id)->get('alias')->pluck('alias')->toArray();
                break;
        }

        if (in_array($alias, $aliases)) {
            $cnt = 1;
            $tempAlias = $alias;
            while (in_array($tempAlias, $aliases)) {
                $tempAlias = $alias . $cnt;
                $cnt++;
            }
            $alias = $tempAlias;
        }

        return $alias;
    }

    /**
     * Validates and returns a unique alias value.
     *
     * @param string $string The string to be converted into an alias.
     * @param int $id The unique identifier.
     * @param int $parent The parent identifier.
     * @param string $key The key to determine the alias value (default: 'attrvalues').
     * @return string The validated and unique alias value.
     */
    public function validateAliasValues(string $string, int $id, int $parent, string $key = 'attrvalues'): string
    {
        if (trim($string)) {
            $alias = Str::slug(trim($string), '-');
        } else {
            $alias = $id;
        }

        switch ($key) {
            default :
                $aliases = sAttributeValue::whereNot('avid', $id)->whereNot('attribute', $parent)->get('alias')->pluck('alias')->toArray();
                break;
        }

        if (in_array($alias, $aliases)) {
            $cnt = 1;
            $tempAlias = $alias;
            while (in_array($tempAlias, $aliases)) {
                $tempAlias = $alias . $cnt;
                $cnt++;
            }
            $alias = $tempAlias;
        }

        return $alias;
    }

    /**
     * Validates and processes sorting parameters.
     *
     * This method ensures the sorting parameters are valid and returns a structured array
     * containing the sort field, order direction, and any related table for advanced sorting.
     * If no parameters are provided, it attempts to fetch sorting data from the HTTP request.
     *
     * @param array|string|null $params Sorting parameters provided as an array or a string.
     *                                   If null, parameters are taken from request()->input('sort').
     *                                   Example string format: "price,desc" or "attribute.name".
     *                                   Example array format: ['sort' => 'price', 'order' => 'desc'].
     *
     * @return array|null Returns an array containing:
     *               - 'sort' (string|null): The field to sort by.
     *               - 'order' (string|null): The sorting direction ('asc' or 'desc').
     *               - 'table' (string|null): The related table for advanced sorting, if applicable.
     */
    public function validateSort(array|string|null $params = null): array|null
    {
        $sort = null;
        $order = null;
        $table = null;
        $allowed = ['attribute']; // Allowed tables for advanced sorting
        $params = $params ?? request()->input('sort'); // Default to request input if no parameters provided

        if ($params) {
            if (is_scalar($params)) {
                $params = preg_split('/(,|;|:)/', $params); // Convert string parameters to an array
            }

            if (is_array($params)) {
                $sortParameter = $params['sort'] ?? ($params[0] ?? 'position');
                $order = $params['order'] ?? ($params[1] ?? 'asc');
                $order = strtolower($order) == 'desc' ? 'desc' : 'asc';

                switch ($sortParameter) {
                    case "name":
                        $sort = 'spt.pagetitle'; // Product name in the requested locale (with base fallback)
                        break;
                    case "cheap":
                        $sort = 'price_regular'; // Sort by product price (low to high)
                        break;
                    case "expensive":
                        $sort = 'price_regular'; // Sort by product price (high to low)
                        $order = 'desc';
                        break;
                    case "popularity":
                        $sort = 'views'; // Sort by product views (most popular)
                        $order = 'desc';
                        break;
                    case "rating":
                        $sort = 'rating'; // Sort by product rating (highest first)
                        $order = 'desc';
                        break;
                    case "position":
                        $sort = 'position'; // Default category position sorting
                        break;
                    default:
                        // Handle advanced sorting with related tables
                        $sortParameterArray = explode('.', $sortParameter);
                        if (count($sortParameterArray) === 1) {
                            $sort = $sortParameterArray[0];
                        } else {
                            if (in_array($sortParameterArray[0], $allowed)) {
                                $table = $sortParameterArray[0];
                                $sort = $sortParameterArray[1];
                            }
                        }

                        if ($table) {
                            //
                        } else {
                            if (!Schema::hasColumn('s_products', $sort)) {
                                $sort = null;
                                $order = null;
                                $table = null;
                            }
                        }
                        break;
                }
            }
        }

        if ($sort) {
            return compact('sort', 'order', 'table');
        }

        return null;
    }

    /**
     * Retrieves the data array.
     *
     * @return array The data array.
     */
    public function getData(): array
    {
        return $this->data;
    }

    /**
     * Render a view using a template and data.
     *
     * @param string $tpl The template to render.
     * @param array $data The data to pass to the view (optional).
     * @return \View The rendered view.
     */
    public function view(string $tpl, array $data = [])
    {
        $this->data = $data;
        return \View::make('sCommerce::'.$tpl, $data);
    }

    /**
     * Generates the breadcrumb for a given category and its children recursively.
     *
     * @param mixed $resource The category resource object.
     * @param string $crumb The existing breadcrumb to append to.
     *
     * @return void
     */
    protected function categoryCrumb($resource, $crumb = '', $dept = 10): void
    {
        $crumb = trim($crumb) ? $crumb . ' > ' . $resource->pagetitle : $resource->pagetitle;
        $this->categories[$resource->id] = $crumb;
        if ($dept) {
            if ($resource->hasChildren()) {
                foreach ($resource->children as $item) {
                    $this->categoryCrumb($item, $crumb, $dept - 1);
                }
            }
        }
    }

    /**
     * Retrieves the active child IDs of the specified ID(s).
     *
     * @param int|array $id The ID(s) of the parent element(s).
     * @param int $dept The maximum depth to traverse when retrieving child IDs (default: 10).
     * @return array The array of active child IDs.
     */
    protected function getActiveChildIds(int|array $id, int $dept = 10): array
    {
        $id = is_array($id) ? $id : [$id];
        $res = SiteContent::select(['id'])->whereIn('parent', $id)->active()->get()->pluck('id')->toArray();

        if (count($res)) {
            $this->categories = array_merge($this->categories, $res);
            if ($dept) {
                $this->getActiveChildIds($res, $dept - 1);
            }
        }

        return $this->categories;
    }

    /**
     * Retrieves the IDs of the parent categories for the specified category.
     *
     * Reuse each resolved parent on the next iteration instead of loading it again.
     * A zero parent terminates the chain without a lookup, while the returned IDs
     * retain the legacy terminal zero and catalog-root stopping behavior.
     *
     * @param int $categoryId The ID of the category for which to retrieve parent IDs.
     * @return array An array containing the IDs of the parent categories.
     */
    protected function getParentsIds(int $categoryId): array
    {
        $root = evo()->getConfig('catalog_root', evo()->getConfig('site_start', 1));
        if ($categoryId > 0 && $categoryId != $root) {
            $category = sCategory::find($categoryId);
            while (true) {
                $parent = (int)$category->parent === 0 ? null : $category->getParent();
                $this->categories[] = $parent->id ?? 0;
                if (!$parent || $parent->id <= 0 || $parent->id == $root) {
                    break;
                }
                $category = $parent;
            }
        }
        return $this->categories;
    }

    /**
     * Check if the given input is an integer.
     *
     * @param mixed $input The input to be checked.
     * @return bool Returns true if the input is an integer, otherwise false.
     */
    protected function isInteger(mixed $input): bool
    {
        return is_scalar($input) && ctype_digit(strval($input));
    }

    /**
     * Check if the given input is a float.
     *
     * @param mixed $input The input to be checked.
     * @return bool Returns true if the input is an float, otherwise false.
     */
    protected function isFloat(mixed $input): bool
    {
        return is_scalar($input) && filter_var(strval($input), FILTER_VALIDATE_FLOAT);
    }

    /**
     * Export settings as PHP literals without interpolation or object reconstruction.
     *
     * Strings and array keys are preserved, including quotes, Unicode and line breaks.
     * Only arrays, null, strings, booleans, integers and finite floats may be persisted.
     *
     * @param mixed $data Settings data, never objects or resources.
     * @return string A PHP expression containing only the supplied data.
     * @throws \InvalidArgumentException When a value cannot be safely persisted.
     */
    protected function dataToString(mixed $data): string
    {
        $this->validateConfigData($data);
        return var_export($data, true);
    }

    /**
     * Select supported request sections and reject unsupported types before coercion.
     *
     * Constructor form data is accepted only by the general settings writer. Other
     * request fields, including uploads and CSRF/routing fields, are not config data.
     *
     * @param list<string> $sections Allowed settings prefixes without the double underscore.
     * @return array<string, mixed> Literal-data request values for the selected sections.
     * @throws \InvalidArgumentException For unsupported values inside a selected section.
     * @since 1.5.0
     */
    private function configRequestData(array $sections): array
    {
        $data = [];
        foreach (request()->all() as $key => $value) {
            if (!is_string($key)) {
                continue;
            }
            $supported = $key === 'main_product_constructors' && in_array('constructor', $sections, true);
            foreach ($sections as $section) {
                $supported = $supported || str_starts_with($key, $section . '__');
            }
            if ($supported) {
                $this->validateConfigData($value);
                $data[$key] = $value;
            }
        }
        return $data;
    }

    /**
     * Refuse executable/object values and bound recursion before exporting settings.
     *
     * The depth limit also rejects recursive arrays supplied by an internal caller.
     * Dynamic constructor/currency keys are deliberately preserved as literal data.
     *
     * @param mixed $data A settings value or nested array.
     * @param int $depth Current array nesting depth, at most 32.
     * @return void
     * @throws \InvalidArgumentException For unsupported values or excessive nesting.
     * @since 1.5.0
     */
    private function validateConfigData(mixed $data, int $depth = 0): void
    {
        if ($depth > 32) {
            throw new \InvalidArgumentException('Settings exceed the supported nesting depth.');
        }
        if (is_array($data)) {
            foreach ($data as $value) {
                $this->validateConfigData($value, $depth + 1);
            }
            return;
        }
        if ($data === null || is_string($data) || is_bool($data) || is_int($data)
            || (is_float($data) && is_finite($data))) {
            return;
        }
        throw new \InvalidArgumentException('Settings must contain only arrays and scalar data.');
    }

    /**
     * Replace one of the package config files after a complete same-directory write.
     *
     * Readers see the old or the new PHP array, never an intentionally truncated file.
     * New files allow owner read/write and group read; existing stricter permissions
     * are retained. Failures remove only the temporary file and propagate to the caller.
     *
     * @param string $filename sCommerce.php or sCommerceCurrencies.php, never request input.
     * @param array<array-key, mixed> $data Complete configuration to persist.
     * @return void
     * @throws \InvalidArgumentException For an unsupported file name or data value.
     * @throws \RuntimeException When writing, permissions or atomic replacement fail.
     * @since 1.5.0
     */
    protected function writeConfigFile(string $filename, array $data): void
    {
        if (!in_array($filename, ['sCommerce.php', 'sCommerceCurrencies.php'], true)) {
            throw new \InvalidArgumentException('Unsupported settings file.');
        }
        $contents = "<?php\n\nreturn " . $this->dataToString($data) . ";\n";
        $directory = realpath(EVO_CORE_PATH . 'custom/config/seiger/settings');
        if ($directory === false || !is_dir($directory)) {
            throw new \RuntimeException('The settings directory is unavailable.');
        }
        $path = $directory . DIRECTORY_SEPARATOR . $filename;
        clearstatcache(true, $path);
        if (is_link($path) || (file_exists($path) && !is_file($path))) {
            throw new \RuntimeException('The settings target must be a regular file.');
        }
        $permissions = 0640;
        if (is_file($path)) {
            $previous = @fileperms($path);
            if ($previous === false) {
                throw new \RuntimeException('Unable to read settings file permissions.');
            }
            $permissions &= $previous;
        }

        $temporary = @tempnam($directory, '.scommerce-');
        if ($temporary === false) {
            throw new \RuntimeException('Unable to create a temporary settings file.');
        }
        try {
            // tempnam may silently fall back to the system directory on failure.
            if (dirname($temporary) !== $directory) {
                throw new \RuntimeException('Unable to create a same-directory settings file.');
            }
            if (@file_put_contents($temporary, $contents, LOCK_EX) !== strlen($contents)) {
                throw new \RuntimeException('Unable to write the complete settings file.');
            }
            if (!@chmod($temporary, $permissions)) {
                throw new \RuntimeException('Unable to restrict settings file permissions.');
            }
            if (!@rename($temporary, $path)) {
                throw new \RuntimeException('Unable to replace the settings file.');
            }
            clearstatcache(true, $path);
            if (function_exists('opcache_invalidate')) {
                @opcache_invalidate($path, true);
            }
        } finally {
            if (is_file($temporary)) {
                @unlink($temporary);
            }
        }
    }
}
