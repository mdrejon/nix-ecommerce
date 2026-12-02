<?php

namespace Modules\CMS\Services;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Vendor;
use App\Support\SchemaState;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\CMS\Http\Resources\SliderResource;
use Modules\CMS\Models\Page;
use Modules\CMS\Models\PageSection;
use Modules\CMS\Models\Slider;
use Modules\MediaManager\Models\Media;

class HomePageService
{
    public function __construct(protected HtmlSanitizerService $sanitizer) {}

    /**
     * Resolve all active sections of a home page with their server-side data.
     *
     * @return list<array<string, mixed>>
     */
    public function resolve(Page $page): array
    {
        $resolved = Cache::remember("cms:home:{$page->id}", 600, function () use ($page): array {
            $sections = $page->sections()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get();

            return $sections->map(fn (PageSection $section): array => [
                'id' => $section->id,
                'component' => $section->component,
                'title' => $section->title,
                'settings' => $section->settings ?? [],
                'data' => $this->resolveSectionData($page, $section),
            ])->values()->all();
        });

        $registeredKeys = app(HomeSectionRegistry::class)->keys();

        return array_values(array_filter(
            $resolved,
            static fn (array $section): bool => in_array($section['component'], $registeredKeys, true),
        ));
    }

    public function forget(Page|int $page): void
    {
        $id = $page instanceof Page ? $page->id : $page;
        Cache::forget("cms:home:{$id}");
    }

    /**
     * Save ordered sections for a home page and invalidate its resolved cache.
     *
     * @param  list<array<string, mixed>>  $sections
     */
    public function saveSections(Page $page, array $sections, HomeSectionRegistry $registry, bool $vendorOnly = false): void
    {
        $allowedKeys = $registry->keys($vendorOnly);

        DB::transaction(function () use ($page, $sections, $allowedKeys): void {
            $existingIds = $page->sections()->pluck('id')->all();
            $keptIds = array_values(array_filter(array_map(
                fn (array $row): ?int => isset($row['id']) ? (int) $row['id'] : null,
                $sections,
            )));

            $toDelete = array_values(array_diff($existingIds, $keptIds));
            if ($toDelete !== []) {
                PageSection::query()->where('page_id', $page->id)->whereIn('id', $toDelete)->delete();
            }

            foreach ($sections as $index => $row) {
                $component = (string) $row['component'];
                if (! in_array($component, $allowedKeys, true)) {
                    throw ValidationException::withMessages([
                        "sections.{$index}.component" => "Component [{$component}] is not permitted here.",
                    ]);
                }

                $settings = is_array($row['settings'] ?? null) ? $row['settings'] : [];
                if (isset($settings['html'])) {
                    $settings['html'] = $this->sanitizer->clean((string) $settings['html']);
                }

                $payload = [
                    'page_id' => $page->id,
                    'component' => $component,
                    'title' => $row['title'] ?? null,
                    'settings' => $settings,
                    'sort_order' => (int) ($row['sort_order'] ?? $index),
                    'is_active' => (bool) ($row['is_active'] ?? true),
                ];

                $sectionId = isset($row['id']) ? (int) $row['id'] : null;
                if ($sectionId !== null && in_array($sectionId, $existingIds, true)) {
                    PageSection::query()->where('page_id', $page->id)->where('id', $sectionId)->update($payload);
                } else {
                    PageSection::query()->create($payload);
                }
            }
        });

        $this->forget($page);
    }

    /**
     * @return array<string, mixed>
     */
    protected function resolveSectionData(Page $page, PageSection $section): array
    {
        $settings = $section->settings ?? [];
        $vendorId = $page->vendor_id;

        $resolver = app(HomeSectionRegistry::class)->resolverFor($section->component);
        if ($resolver !== null) {
            return (array) $resolver($settings, $page);
        }

        return match ($section->component) {
            'slider' => $this->resolveSlider($settings),
            'category_grid' => $this->resolveCategories($settings),
            'product_carousel', 'flash_sale' => $this->resolveProducts($settings, $vendorId, $section->component === 'flash_sale'),
            'product_tabs_grid' => $this->resolveProductTabs($settings, $vendorId),
            'banner', 'cta_banner' => $this->resolveBanners($settings),
            'brand_slider', 'brands' => $this->resolveBrands($settings),
            'vendor_list' => $this->resolveVendors($settings),
            'html', 'custom_block' => ['html' => $this->sanitizer->clean($settings['html'] ?? '')],
            default => ['items' => $settings['items'] ?? []],
        };
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    protected function resolveSlider(array $settings): array
    {
        if ((empty($settings['slider_id']) && empty($settings['slider_slug'])) || ! SchemaState::hasTable('sliders')) {
            return ['slides' => []];
        }

        $slider = Slider::query()
            ->active()
            ->when(! empty($settings['slider_id']), fn ($q) => $q->where('id', (int) $settings['slider_id']))
            ->when(empty($settings['slider_id']) && ! empty($settings['slider_slug']), fn ($q) => $q->where('slug', (string) $settings['slider_slug']))
            ->with(['slides' => fn ($q) => $q->scheduledActive()->with(['image', 'mobileImage'])])
            ->first();

        if ($slider === null) {
            return ['slides' => []];
        }

        return (new SliderResource($slider))->toArray(request());
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    protected function resolveCategories(array $settings): array
    {
        $ids = array_filter(array_map('intval', $settings['category_ids'] ?? []));

        $categories = Category::query()
            ->active()
            ->with('image:id,disk,directory,filename,conversions')
            ->when($ids !== [], fn ($q) => $q->whereIn('id', $ids), fn ($q) => $q->whereNull('parent_id'))
            ->orderBy('sort_order')
            ->limit((int) ($settings['limit'] ?? 12))
            ->get();

        return [
            'categories' => $categories->map(fn (Category $cat): array => [
                'id' => $cat->id,
                'name' => $cat->name,
                'slug' => $cat->slug,
                'image_url' => $cat->image?->url,
            ])->values()->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    protected function resolveProducts(array $settings, ?int $vendorId, bool $flashOnly = false): array
    {
        $limit = max(1, min(30, (int) ($settings['limit'] ?? 12)));
        $source = $flashOnly ? 'on_sale' : (string) ($settings['source'] ?? 'latest');

        $query = Product::query()
            ->published()
            ->with(['thumbnail:id,disk,directory,filename,conversions', 'vendor:id,name,slug'])
            ->when($vendorId !== null, fn ($q) => $q->where('vendor_id', $vendorId));

        if ($source === 'featured') {
            $query->where('is_featured', true);
        } elseif ($source === 'on_sale') {
            $now = now();
            $query->whereNotNull('sale_price')
                ->whereColumn('sale_price', '<', 'regular_price')
                ->where(fn ($q) => $q->whereNull('sale_starts_at')->orWhere('sale_starts_at', '<=', $now))
                ->where(fn ($q) => $q->whereNull('sale_ends_at')->orWhere('sale_ends_at', '>=', $now));
        } elseif ($source === 'best_selling') {
            $query->orderByDesc('total_sales');
        } elseif ($source === 'category' && ! empty($settings['category_id'])) {
            $catId = (int) $settings['category_id'];
            $query->whereHas('categories', fn ($q) => $q->where('categories.id', $catId));
        } elseif ($source === 'manual' && ! empty($settings['product_ids'])) {
            $query->whereIn('id', array_map('intval', $settings['product_ids']));
        }

        $products = $query->latest('id')->limit($limit)->get();

        return [
            'products' => $products->map(fn (Product $p): array => [
                'id' => $p->id,
                'name' => $p->name,
                'slug' => $p->slug,
                'thumb_url' => $p->thumbnail?->thumb_url,
                'regular_price' => (float) $p->regular_price,
                'sale_price' => $p->sale_price !== null ? (float) $p->sale_price : null,
                'effective_price' => $p->effective_price,
                'min_price' => (float) $p->min_price,
                'max_price' => (float) $p->max_price,
                'discount_percent' => $p->discount_percent,
                'rating_avg' => (float) $p->rating_avg,
                'vendor' => $p->vendor ? ['name' => $p->vendor->name, 'slug' => $p->vendor->slug] : null,
            ])->values()->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    protected function resolveProductTabs(array $settings, ?int $vendorId): array
    {
        $tabs = [];
        foreach ($settings['tabs'] ?? [] as $tab) {
            $resolved = $this->resolveProducts($tab, $vendorId);
            $tabs[] = [
                'label' => $tab['label'] ?? 'Products',
                'products' => $resolved['products'],
            ];
        }

        return ['tabs' => $tabs];
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    protected function resolveBanners(array $settings): array
    {
        $items = $settings['items'] ?? [];
        $imageIds = array_filter(array_map(fn ($i) => $i['image_id'] ?? null, $items));
        $mediaMap = $imageIds !== [] ? Media::query()->whereIn('id', $imageIds)->get()->keyBy('id') : collect();

        return [
            'items' => array_map(fn (array $item): array => [
                'title' => $item['title'] ?? null,
                'link' => $item['link'] ?? null,
                'image_url' => isset($item['image_id']) ? $mediaMap->get((int) $item['image_id'])?->url : null,
            ], $items),
        ];
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    protected function resolveBrands(array $settings): array
    {
        $brands = Brand::query()
            ->active()
            ->with('logo:id,disk,directory,filename')
            ->orderBy('sort_order')
            ->limit((int) ($settings['limit'] ?? 12))
            ->get();

        return [
            'brands' => $brands->map(fn (Brand $b): array => [
                'id' => $b->id,
                'name' => $b->name,
                'slug' => $b->slug,
                'logo_url' => $b->logo?->url,
            ])->values()->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    protected function resolveVendors(array $settings): array
    {
        $vendors = Vendor::query()
            ->active()
            ->with('logo:id,disk,directory,filename')
            ->orderByDesc('is_featured')
            ->limit((int) ($settings['limit'] ?? 8))
            ->get();

        return [
            'vendors' => $vendors->map(fn (Vendor $v): array => [
                'id' => $v->id,
                'name' => $v->name,
                'slug' => $v->slug,
                'logo_url' => $v->logo?->url,
            ])->values()->all(),
        ];
    }
}
