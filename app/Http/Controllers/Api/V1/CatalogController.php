<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Storefront\ProductCardResource;
use App\Http\Resources\Storefront\ProductPageResource;
use App\Models\Product;
use App\Services\Storefront\CategoryTreeService;
use App\Services\Storefront\ProductSearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CatalogController extends Controller
{
    public function categories(CategoryTreeService $trees): JsonResponse
    {
        return response()->json([
            'data' => $trees->tree(),
        ]);
    }

    public function products(Request $request, ProductSearchService $searchService): AnonymousResourceCollection
    {
        $filters = $request->only([
            'categories',
            'keyword',
            'brands',
            'attributes',
            'price_range',
            'rating',
            'sort_by',
            'vendor',
            'per_page',
            'page',
        ]);

        $result = $searchService->search($filters);

        return ProductCardResource::collection($result['products'])->additional([
            'facets' => $result['facets'],
            'filters' => $result['applied'],
        ]);
    }

    public function showProduct(Request $request, string $slug): ProductPageResource
    {
        $product = Product::query()
            ->published()
            ->where('slug', $slug)
            ->with([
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
            ])
            ->firstOrFail();

        return new ProductPageResource($product);
    }
}
