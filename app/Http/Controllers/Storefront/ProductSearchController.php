<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Resources\Storefront\ProductCardResource;
use App\Services\Storefront\ProductSearchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProductSearchController extends Controller
{
    public function index(Request $request, ProductSearchService $searchService): Response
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

        return Inertia::render('Storefront/Search', [
            'products' => ProductCardResource::collection($result['products']),
            'facets' => $result['facets'],
            'filters' => $result['applied'],
        ]);
    }

    /**
     * Redirect legacy path-style filter URLs such as `/search-products/categories=android`
     * to standard query-string form `/search-products?categories=android`.
     */
    public function redirectLegacy(Request $request, string $legacy): RedirectResponse
    {
        $query = $request->query();

        foreach (explode('/', trim($legacy, '/')) as $segment) {
            if (! str_contains($segment, '=')) {
                continue;
            }

            [$key, $val] = explode('=', $segment, 2);
            $key = trim($key);
            if ($key !== '') {
                $query[$key] = urldecode($val);
            }
        }

        return redirect()->route('search.products', $query, 301);
    }
}
