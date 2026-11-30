<?php

namespace App\Http\Controllers\Admin\Catalog;

use App\Enums\BrandStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Catalog\BrandRequest;
use App\Http\Resources\Catalog\BrandResource;
use App\Models\Brand;
use App\Support\Tables\TableQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class BrandController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('products.view'), 403);

        $brands = TableQuery::for(Brand::query()->with('logo:id,disk,directory,filename'), $request)
            ->search(['name', 'slug'])
            ->filters(['status', 'is_featured'])
            ->sortable(['id', 'name', 'sort_order', 'status', 'created_at'], 'sort_order', 'asc')
            ->paginate();

        return Inertia::render('Admin/Brands/Index', [
            'items' => BrandResource::collection($brands),
            'filters' => $request->only(['search', 'filter']),
            'statuses' => BrandStatus::options(),
        ]);
    }

    public function create(Request $request): Response
    {
        abort_unless($request->user()?->can('products.create'), 403);

        return Inertia::render('Admin/Brands/Form', [
            'item' => null,
            'statuses' => BrandStatus::options(),
        ]);
    }

    public function store(BrandRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        Brand::query()->create($data);

        return redirect()->route('admin.brands.index')->with('success', 'Brand created.');
    }

    public function edit(Request $request, Brand $brand): Response
    {
        abort_unless($request->user()?->can('products.edit'), 403);

        $brand->load('logo:id,disk,directory,filename');

        return Inertia::render('Admin/Brands/Form', [
            'item' => new BrandResource($brand),
            'statuses' => BrandStatus::options(),
        ]);
    }

    public function update(BrandRequest $request, Brand $brand): RedirectResponse
    {
        $brand->update($request->validated());

        return back()->with('success', 'Brand updated.');
    }

    public function destroy(Request $request, Brand $brand): RedirectResponse
    {
        abort_unless($request->user()?->can('products.delete'), 403);

        $inUse = DB::table('products')
            ->where('brand_id', $brand->id)
            ->whereNull('deleted_at')
            ->exists();

        if ($inUse && ! $request->boolean('confirm')) {
            return back()->withErrors([
                'brand' => 'Brand is used by products. Pass confirm=1 to detach products and delete.',
            ]);
        }

        DB::transaction(function () use ($brand, $inUse): void {
            if ($inUse) {
                DB::table('products')
                    ->where('brand_id', $brand->id)
                    ->update(['brand_id' => null]);
            }

            $brand->delete();
        });

        return redirect()->route('admin.brands.index')->with('success', 'Brand deleted.');
    }

    public function search(Request $request): JsonResponse
    {
        $term = trim((string) $request->input('search', ''));

        $brands = Brand::query()
            ->active()
            ->when($term !== '', fn ($q) => $q->where('name', 'like', "%{$term}%"))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->limit(25)
            ->get(['id', 'name', 'slug']);

        return response()->json(['data' => $brands]);
    }
}
