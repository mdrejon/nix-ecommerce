<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Reviews\ReviewResource;
use App\Http\Resources\Storefront\ProductCardResource;
use App\Http\Resources\Storefront\ProductPageResource;
use App\Models\Product;
use App\Models\Review;
use App\Services\Reviews\ProductRatingAggregator;
use App\Support\Settings\SettingsRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function show(Request $request, string $slug, SettingsRepository $settings): Response
    {
        $product = $this->resolveVisibleProduct($request, $slug, allowPreview: true);

        $product->load([
            'thumbnail:id,disk,directory,filename,conversions,alt',
            'metaImage:id,disk,directory,filename',
            'media:id,disk,directory,filename,conversions,alt',
            'brand.logo:id,disk,directory,filename',
            'unit',
            'vendor.logo:id,disk,directory,filename',
            'categories',
            'tags',
            'productAttributes.attribute',
            'attributeValues',
            'variations.attributeValues',
            'variations.image:id,disk,directory,filename,conversions',
            'groupItems.childProduct.thumbnail:id,disk,directory,filename,conversions',
            'groupItems.childProduct.vendor:id,name,slug',
            'customFieldValues.customField',
        ]);

        if (module_enabled('B2B')) {
            $isB2bCustomer = (bool) $request->user()?->hasRole('b2b-customer');
            $product->load(['priceTiers' => fn ($query) => $query->where(function ($groups) use ($isB2bCustomer): void {
                $groups->whereNull('customer_group');
                if ($isB2bCustomer) {
                    $groups->orWhere('customer_group', 'b2b');
                }
            })]);
        }

        // Throttle view increments per session
        if ($product->status === ProductStatus::Published && $request->hasSession()) {
            $viewed = (array) $request->session()->get('viewed_products', []);
            if (! in_array($product->id, $viewed, true)) {
                $product->increment('views');
                $viewed[] = $product->id;
                $request->session()->put('viewed_products', array_slice($viewed, -100));
            }
        }

        $primaryCategory = $product->categories->firstWhere('pivot.is_primary', true)
            ?? $product->categories->first();

        $breadcrumbs = [
            ['label' => __('Home'), 'url' => route('home')],
        ];
        if ($primaryCategory !== null) {
            foreach ($primaryCategory->ancestors() as $ancestor) {
                $breadcrumbs[] = [
                    'label' => $ancestor->name,
                    'url' => route('search.products', ['categories' => $ancestor->slug]),
                ];
            }
            $breadcrumbs[] = [
                'label' => $primaryCategory->name,
                'url' => route('search.products', ['categories' => $primaryCategory->slug]),
            ];
        }
        $breadcrumbs[] = ['label' => $product->name, 'url' => null];

        $currency = (string) $settings->get('general.default_currency', 'BDT');
        $productPayload = (new ProductPageResource($product))->resolve($request);

        $reviewAggregator = app(ProductRatingAggregator::class);
        $initialReviews = Review::query()
            ->where('product_id', $product->id)
            ->approved()
            ->with(['user:id,name', 'media'])
            ->orderByDesc('id')
            ->paginate(10);

        return Inertia::render('Storefront/Product/Show', [
            'product' => $productPayload,
            // Below-the-fold recommendations load right after the page renders (skeleton shown meanwhile).
            'related' => Inertia::defer(fn (): array => $this->relatedCards($product, $request), 'recommendations'),
            'upsells' => Inertia::defer(fn (): array => $this->cardsFor($product->upsells(), $request), 'recommendations'),
            'reviews' => [
                'summary' => $reviewAggregator->productSummary($product),
                'data' => ReviewResource::collection($initialReviews)->resolve($request),
            ],
            'breadcrumbs' => $breadcrumbs,
            'seo' => [
                'title' => $product->meta_title ?: $product->name,
                'description' => $product->meta_description ?: strip_tags((string) $product->short_description),
                'canonical' => route('products.show', $product->slug),
                'og_image' => $product->metaImage?->url ?: $product->thumbnail?->url,
                'breadcrumb_json_ld' => [
                    '@context' => 'https://schema.org',
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => collect($breadcrumbs)
                        ->values()
                        ->map(fn (array $crumb, int $idx): array => [
                            '@type' => 'ListItem',
                            'position' => $idx + 1,
                            'name' => $crumb['label'],
                            'item' => $crumb['url'] ?? route('products.show', $product->slug),
                        ])
                        ->all(),
                ],
                'json_ld' => [
                    '@context' => 'https://schema.org',
                    '@type' => 'Product',
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'description' => strip_tags((string) ($product->short_description ?: $product->description)),
                    'image' => $product->thumbnail?->url ? url($product->thumbnail->url) : null,
                    'brand' => $product->brand ? ['@type' => 'Brand', 'name' => $product->brand->name] : null,
                    'offers' => [
                        '@type' => 'Offer',
                        'priceCurrency' => $currency,
                        'price' => $product->effective_price,
                        'availability' => $productPayload['stock']['in_stock']
                            ? 'https://schema.org/InStock'
                            : 'https://schema.org/OutOfStock',
                    ],
                ],
            ],
        ]);
    }

    public function quickView(Request $request, string $slug): JsonResponse
    {
        $product = $this->resolveVisibleProduct($request, $slug, allowPreview: false);
        $product->load([
            'thumbnail:id,disk,directory,filename,conversions,alt',
            'media:id,disk,directory,filename,conversions,alt',
            'brand.logo:id,disk,directory,filename',
            'vendor:id,name,slug',
            'categories',
            'productAttributes.attribute',
            'attributeValues',
            'variations.attributeValues',
            'variations.image:id,disk,directory,filename,conversions',
        ]);

        return response()->json([
            'product' => (new ProductPageResource($product))->resolve($request),
        ]);
    }

    public function compareData(Request $request): JsonResponse
    {
        $ids = array_slice(
            array_values(array_unique(array_map('intval', (array) $request->query('ids', [])))),
            0,
            4
        );

        if ($ids === []) {
            return response()->json(['products' => []]);
        }

        $products = Product::query()
            ->published()
            ->whereIn('id', $ids)
            ->with([
                'thumbnail:id,disk,directory,filename,conversions',
                'brand:id,name,slug',
                'vendor:id,name,slug',
                'productAttributes.attribute',
                'attributeValues',
            ])
            ->get();

        return response()->json([
            'products' => ProductPageResource::collection($products)->resolve($request),
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function cardsFor(BelongsToMany|Builder $query, Request $request, int $limit = 12): array
    {
        $products = $query->published()
            ->with(['thumbnail:id,disk,directory,filename,conversions', 'vendor:id,name,slug'])
            ->limit($limit)
            ->get();

        return ProductCardResource::collection($products)->resolve($request);
    }

    /**
     * Hand-picked related products, or other products from the same categories when none are set.
     *
     * @return list<array<string, mixed>>
     */
    protected function relatedCards(Product $product, Request $request): array
    {
        $picked = $this->cardsFor($product->relatedProducts(), $request);
        if ($picked !== []) {
            return $picked;
        }

        $categoryIds = $product->categories->pluck('id')->all();
        if ($categoryIds === []) {
            return [];
        }

        return $this->cardsFor(
            Product::query()
                ->whereKeyNot($product->id)
                ->whereHas('categories', fn (Builder $query) => $query->whereIn('categories.id', $categoryIds))
                ->orderByDesc('is_featured')
                ->latest('id'),
            $request,
            8,
        );
    }

    protected function resolveVisibleProduct(Request $request, string $slug, bool $allowPreview): Product
    {
        $published = Product::query()->published()->where('slug', $slug)->first();
        if ($published !== null) {
            return $published;
        }

        if ($allowPreview && $request->boolean('preview')) {
            $candidate = Product::query()->where('slug', $slug)->first();
            $user = $request->user();

            if ($candidate !== null && $user !== null) {
                $isAdmin = $user->isAdmin() || $user->can('products.view');
                $isOwnerVendor = $candidate->vendor_id !== null
                    && DB::table('vendor_user')
                        ->where('user_id', $user->id)
                        ->where('vendor_id', $candidate->vendor_id)
                        ->exists();

                if ($isAdmin || $isOwnerVendor) {
                    return $candidate;
                }
            }
        }

        // Explicitly ensure inactive vendor / draft products return 404
        abort(404);
    }
}
