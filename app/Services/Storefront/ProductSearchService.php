<?php

namespace App\Services\Storefront;

use App\Enums\BrandStatus;
use App\Enums\VendorStatus;
use App\Models\Attribute;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Vendor;
use App\Support\Settings\SettingsRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ProductSearchService
{
    public function __construct(protected SettingsRepository $settings) {}

    /**
     * Search published products with filters, sorting, and catalog facets.
     *
     * @param  array<string, mixed>  $filters
     * @return array{products: LengthAwarePaginator, facets: array<string, mixed>, applied: array<string, mixed>}
     */
    public function search(array $filters, ?Vendor $scopedVendor = null): array
    {
        $baseQuery = $this->baseCatalogQuery($filters, $scopedVendor);
        $filteredQuery = clone $baseQuery;

        $this->applyCategoryFilter($filteredQuery, $filters['categories'] ?? null);
        $this->applyBrandFilter($filteredQuery, $filters['brands'] ?? null);
        $this->applyAttributeFilter($filteredQuery, $filters['attributes'] ?? null);
        $this->applyPriceFilter($filteredQuery, $filters['price_range'] ?? null);
        $this->applyRatingFilter($filteredQuery, $filters['rating'] ?? null);
        $this->applySorting($filteredQuery, (string) ($filters['sort_by'] ?? 'latest'));

        $perPage = max(1, min(60, (int) ($filters['per_page'] ?? 24)));

        $paginator = $filteredQuery
            ->with([
                'thumbnail:id,disk,directory,filename,conversions',
                'media:id,disk,directory,filename,conversions',
                'vendor:id,name,slug',
            ])
            ->paginate($perPage)
            ->withQueryString();

        return [
            'products' => $paginator,
            'facets' => $this->buildFacets(clone $baseQuery),
            'applied' => [
                'categories' => $filters['categories'] ?? null,
                'keyword' => $filters['keyword'] ?? null,
                'brands' => $filters['brands'] ?? null,
                'attributes' => $filters['attributes'] ?? null,
                'price_range' => $filters['price_range'] ?? null,
                'rating' => $filters['rating'] ?? null,
                'sort_by' => $filters['sort_by'] ?? 'latest',
                'vendor' => $scopedVendor?->slug ?? ($filters['vendor'] ?? null),
                'per_page' => $perPage,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function baseCatalogQuery(array $filters, ?Vendor $scopedVendor): Builder
    {
        $query = Product::query()->published();

        if (! (bool) $this->settings->get('product.out_of_stock_visibility', true)) {
            $query->inStock();
        }

        if ($scopedVendor !== null) {
            $query->where('products.vendor_id', $scopedVendor->id);
        } elseif (! empty($filters['vendor'])) {
            $vendorFilter = (string) $filters['vendor'];
            $query->whereHas('vendor', function (Builder $v) use ($vendorFilter): void {
                $v->where('status', VendorStatus::Active);
                if (is_numeric($vendorFilter)) {
                    $v->where('id', (int) $vendorFilter);
                } else {
                    $v->where('slug', $vendorFilter);
                }
            });
        }

        $keyword = trim((string) ($filters['keyword'] ?? ''));
        if ($keyword !== '') {
            $this->applyKeywordFilter($query, $keyword);
        }

        return $query;
    }

    protected function applyKeywordFilter(Builder $query, string $keyword): void
    {
        $driver = DB::connection()->getDriverName();

        $query->where(function (Builder $q) use ($keyword, $driver): void {
            if ($driver === 'mysql' && strlen($keyword) >= 3) {
                $q->whereRaw('MATCH(products.name, products.short_description) AGAINST(? IN BOOLEAN MODE)', [$keyword.'*'])
                    ->orWhere('products.sku', 'like', '%'.$keyword.'%')
                    ->orWhere('products.description', 'like', '%'.$keyword.'%');
            } else {
                $like = '%'.$keyword.'%';
                $q->where('products.name', 'like', $like)
                    ->orWhere('products.sku', 'like', $like)
                    ->orWhere('products.short_description', 'like', $like)
                    ->orWhere('products.description', 'like', $like);
            }

            $q->orWhereHas('tags', fn (Builder $t) => $t->where('tags.name', 'like', '%'.$keyword.'%'));
        });
    }

    protected function applyCategoryFilter(Builder $query, mixed $categoriesParam): void
    {
        $tokens = $this->parseTokens($categoriesParam);
        if ($tokens === []) {
            return;
        }

        $numericIds = array_map('intval', array_filter($tokens, 'is_numeric'));
        $slugs = array_values(array_filter($tokens, fn (string $t): bool => ! is_numeric($t)));

        $matchedCategories = Category::query()
            ->active()
            ->where(function (Builder $q) use ($numericIds, $slugs): void {
                if ($numericIds !== []) {
                    $q->whereIn('id', $numericIds);
                }
                if ($slugs !== []) {
                    $numericIds !== [] ? $q->orWhereIn('slug', $slugs) : $q->whereIn('slug', $slugs);
                }
            })
            ->get();

        if ($matchedCategories->isEmpty()) {
            $query->whereRaw('1 = 0');

            return;
        }

        $expandedIds = [];
        foreach ($matchedCategories as $category) {
            foreach ($category->descendantIds(includeSelf: true) as $id) {
                $expandedIds[] = $id;
            }
        }
        $expandedIds = array_values(array_unique($expandedIds));

        $query->whereHas('categories', fn (Builder $c) => $c->whereIn('categories.id', $expandedIds));
    }

    protected function applyBrandFilter(Builder $query, mixed $brandsParam): void
    {
        $tokens = $this->parseTokens($brandsParam);
        if ($tokens === []) {
            return;
        }

        $numericIds = array_map('intval', array_filter($tokens, 'is_numeric'));
        $slugs = array_values(array_filter($tokens, fn (string $t): bool => ! is_numeric($t)));

        $brandIds = Brand::query()
            ->where('status', BrandStatus::Active)
            ->where(function (Builder $q) use ($numericIds, $slugs): void {
                if ($numericIds !== []) {
                    $q->whereIn('id', $numericIds);
                }
                if ($slugs !== []) {
                    $numericIds !== [] ? $q->orWhereIn('slug', $slugs) : $q->whereIn('slug', $slugs);
                }
            })
            ->pluck('id')
            ->all();

        if ($brandIds === []) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->whereIn('products.brand_id', $brandIds);
    }

    protected function applyAttributeFilter(Builder $query, mixed $attributesParam): void
    {
        if (empty($attributesParam)) {
            return;
        }

        $valueIds = [];
        $valueSlugs = [];

        if (is_array($attributesParam)) {
            foreach ($attributesParam as $group) {
                foreach ($this->parseTokens($group) as $token) {
                    if (is_numeric($token)) {
                        $valueIds[] = (int) $token;
                    } else {
                        $valueSlugs[] = $token;
                    }
                }
            }
        } else {
            foreach ($this->parseTokens($attributesParam) as $token) {
                if (is_numeric($token)) {
                    $valueIds[] = (int) $token;
                } else {
                    $valueSlugs[] = $token;
                }
            }
        }

        if ($valueIds === [] && $valueSlugs === []) {
            return;
        }

        $resolvedIds = DB::table('attribute_values')
            ->when($valueIds !== [] && $valueSlugs !== [], function ($q) use ($valueIds, $valueSlugs): void {
                $q->whereIn('id', $valueIds)->orWhereIn('slug', $valueSlugs);
            })
            ->when($valueIds !== [] && $valueSlugs === [], fn ($q) => $q->whereIn('id', $valueIds))
            ->when($valueIds === [] && $valueSlugs !== [], fn ($q) => $q->whereIn('slug', $valueSlugs))
            ->pluck('id')
            ->all();

        if ($resolvedIds === []) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->where(function (Builder $q) use ($resolvedIds): void {
            $q->whereHas('attributeValues', fn (Builder $av) => $av->whereIn('attribute_values.id', $resolvedIds))
                ->orWhereHas('variations.attributeValues', fn (Builder $vav) => $vav->whereIn('attribute_values.id', $resolvedIds));
        });
    }

    protected function applyPriceFilter(Builder $query, mixed $priceRange): void
    {
        if (! is_string($priceRange) || ! str_contains($priceRange, '-')) {
            return;
        }

        [$rawMin, $rawMax] = array_pad(explode('-', $priceRange, 2), 2, '');
        $min = is_numeric($rawMin) ? (float) $rawMin : null;
        $max = is_numeric($rawMax) ? (float) $rawMax : null;

        if ($min !== null) {
            $query->whereRaw('(COALESCE(products.max_price, products.sale_price, products.regular_price) + 0) >= (? + 0)', [$min]);
        }

        if ($max !== null) {
            $query->whereRaw('(COALESCE(products.min_price, products.sale_price, products.regular_price) + 0) <= (? + 0)', [$max]);
        }
    }

    protected function applyRatingFilter(Builder $query, mixed $rating): void
    {
        if (! is_numeric($rating)) {
            return;
        }

        $minRating = max(0, min(5, (float) $rating));
        $query->where('products.rating_avg', '>=', $minRating);
    }

    protected function applySorting(Builder $query, string $sortBy): void
    {
        match ($sortBy) {
            'price_asc' => $query->orderByRaw('(COALESCE(products.min_price, products.sale_price, products.regular_price) + 0) ASC'),
            'price_desc' => $query->orderByRaw('(COALESCE(products.max_price, products.sale_price, products.regular_price) + 0) DESC'),
            'popular' => $query->orderByDesc('products.total_sales')->orderByDesc('products.views'),
            'top_rated' => $query->orderByDesc('products.rating_avg')->orderByDesc('products.rating_count'),
            default => $query->orderByDesc('products.id'),
        };
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildFacets(Builder $baseQuery): array
    {
        $productIds = (clone $baseQuery)->pluck('products.id')->all();

        $maxCategories = (int) $this->settings->get('product.filter_max_category_show', 10);
        $maxBrands = (int) $this->settings->get('product.filter_max_brand_show', 10);
        $maxAttributes = (int) $this->settings->get('product.filter_max_attribute_show', 10);

        $categories = [];
        if ((bool) $this->settings->get('product.filter_show_category', true) && $productIds !== []) {
            $catCounts = DB::table('category_product')
                ->whereIn('product_id', $productIds)
                ->selectRaw('category_id, COUNT(DISTINCT product_id) as cnt')
                ->groupBy('category_id')
                ->pluck('cnt', 'category_id')
                ->all();

            if ($catCounts !== []) {
                $categories = Category::query()
                    ->active()
                    ->whereIn('id', array_keys($catCounts))
                    ->orderBy('sort_order')
                    ->limit($maxCategories)
                    ->get(['id', 'name', 'slug', 'parent_id'])
                    ->map(fn (Category $cat): array => [
                        'id' => $cat->id,
                        'name' => $cat->name,
                        'slug' => $cat->slug,
                        'count' => (int) ($catCounts[$cat->id] ?? 0),
                    ])
                    ->values()
                    ->all();
            }
        }

        $brands = [];
        if ((bool) $this->settings->get('product.filter_show_brand', true) && $productIds !== []) {
            $brandCounts = Product::query()
                ->whereIn('id', $productIds)
                ->whereNotNull('brand_id')
                ->selectRaw('brand_id, COUNT(*) as cnt')
                ->groupBy('brand_id')
                ->pluck('cnt', 'brand_id')
                ->all();

            if ($brandCounts !== []) {
                $brands = Brand::query()
                    ->where('status', BrandStatus::Active)
                    ->whereIn('id', array_keys($brandCounts))
                    ->orderBy('sort_order')
                    ->limit($maxBrands)
                    ->get(['id', 'name', 'slug'])
                    ->map(fn (Brand $brand): array => [
                        'id' => $brand->id,
                        'name' => $brand->name,
                        'slug' => $brand->slug,
                        'count' => (int) ($brandCounts[$brand->id] ?? 0),
                    ])
                    ->values()
                    ->all();
            }
        }

        $attributes = [];
        if ((bool) $this->settings->get('product.filter_show_attribute', true) && $productIds !== []) {
            $valCounts = DB::table('product_attribute_values')
                ->whereIn('product_id', $productIds)
                ->selectRaw('attribute_value_id, COUNT(DISTINCT product_id) as cnt')
                ->groupBy('attribute_value_id')
                ->pluck('cnt', 'attribute_value_id')
                ->all();

            $filterableAttributes = Attribute::query()
                ->where('is_active', true)
                ->where('is_filterable', true)
                ->with(['values' => fn ($q) => $q->orderBy('sort_order')->orderBy('value')])
                ->orderBy('sort_order')
                ->limit($maxAttributes)
                ->get();

            $attributes = $filterableAttributes
                ->map(function (Attribute $attr) use ($valCounts): ?array {
                    $values = $attr->values
                        ->map(fn ($val): array => [
                            'id' => $val->id,
                            'value' => $val->value,
                            'slug' => $val->slug,
                            'color_code' => $val->color_code,
                            'count' => (int) ($valCounts[$val->id] ?? 0),
                        ])
                        ->filter(fn (array $v): bool => $v['count'] > 0)
                        ->values()
                        ->all();

                    if ($values === []) {
                        return null;
                    }

                    return [
                        'id' => $attr->id,
                        'name' => $attr->name,
                        'slug' => $attr->slug,
                        'type' => $attr->type?->value ?? 'select',
                        'values' => $values,
                    ];
                })
                ->filter()
                ->values()
                ->all();
        }

        $priceStats = $productIds !== []
            ? Product::query()
                ->whereIn('id', $productIds)
                ->selectRaw('MIN(COALESCE(min_price, sale_price, regular_price)) as min_p, MAX(COALESCE(max_price, sale_price, regular_price)) as max_p')
                ->first()
            : null;

        $ratings = [];
        if ((bool) $this->settings->get('product.filter_show_rating', true)) {
            foreach ([5, 4, 3, 2, 1] as $star) {
                $count = $productIds !== []
                    ? Product::query()->whereIn('id', $productIds)->where('rating_avg', '>=', $star)->count()
                    : 0;
                $ratings[] = ['stars' => $star, 'count' => $count];
            }
        }

        return [
            'categories' => $categories,
            'brands' => $brands,
            'attributes' => $attributes,
            'price' => [
                'min' => (float) ($priceStats?->min_p ?? 0),
                'max' => (float) ($priceStats?->max_p ?? 0),
            ],
            'ratings' => $ratings,
        ];
    }

    /**
     * @return list<string>
     */
    protected function parseTokens(mixed $value): array
    {
        if (is_array($value)) {
            $raw = $value;
        } elseif (is_string($value)) {
            $raw = explode(',', $value);
        } elseif (is_numeric($value)) {
            $raw = [(string) $value];
        } else {
            return [];
        }

        return array_values(array_filter(array_map(fn ($v): string => trim((string) $v), $raw), fn (string $v): bool => $v !== ''));
    }
}
