<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\PageType;
use App\Enums\VendorStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Storefront\ProductCardResource;
use App\Http\Resources\Storefront\ShopResource;
use App\Models\Vendor;
use App\Services\Storefront\ProductSearchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\CMS\Models\Page;
use Modules\CMS\Services\HomePageService;

class ShopController extends Controller
{
    public function show(
        Request $request,
        string $slug,
        ProductSearchService $searchService,
        HomePageService $homePages,
    ): Response {
        $vendor = Vendor::query()
            ->where('slug', $slug)
            ->where('status', VendorStatus::Active)
            ->with(['logo:id,disk,directory,filename', 'cover:id,disk,directory,filename', 'country', 'state', 'city'])
            ->firstOrFail();

        $shopHome = Page::query()
            ->where('vendor_id', $vendor->id)
            ->where('type', PageType::Home)
            ->where('is_active', true)
            ->orderByDesc('is_default_home')
            ->first();

        $filters = $request->only([
            'categories',
            'keyword',
            'brands',
            'attributes',
            'price_range',
            'rating',
            'sort_by',
            'per_page',
            'page',
        ]);

        $search = $searchService->search($filters, $vendor);

        return Inertia::render('Storefront/Shop/Show', [
            'vendor' => (new ShopResource($vendor))->resolve($request),
            'sections' => $shopHome ? $homePages->resolve($shopHome) : [],
            'products' => ProductCardResource::collection($search['products']),
            'facets' => $search['facets'],
            'filters' => $search['applied'],
        ]);
    }

    public function profile(Request $request, string $slug): Response
    {
        $vendor = Vendor::query()
            ->where('slug', $slug)
            ->where('status', VendorStatus::Active)
            ->with(['logo:id,disk,directory,filename', 'cover:id,disk,directory,filename', 'country', 'state', 'city'])
            ->firstOrFail();

        return Inertia::render('Storefront/Shop/Profile', [
            'vendor' => (new ShopResource($vendor))->resolve($request),
        ]);
    }

    public function redirectLegacyProfile(string $slug): RedirectResponse
    {
        return redirect()->route('shop.profile', $slug, 301);
    }
}
