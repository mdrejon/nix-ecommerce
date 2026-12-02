<?php

namespace App\Http\Controllers\Admin\Catalog;

use App\Enums\BackorderPolicy;
use App\Enums\CustomFieldEntity;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\StockStatus;
use App\Enums\WarrantyType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Catalog\ProductRequest;
use App\Http\Resources\Catalog\CustomFieldResource;
use App\Http\Resources\Catalog\ProductDetailResource;
use App\Http\Resources\Catalog\ProductResource;
use App\Models\Attribute;
use App\Models\Brand;
use App\Models\CustomField;
use App\Models\Product;
use App\Models\Unit;
use App\Notifications\Catalog\ProductApprovalNotification;
use App\Services\Catalog\CategoryTreeCache;
use App\Services\Catalog\ProductService;
use App\Support\Modules\ModuleManager;
use App\Support\SchemaState;
use App\Support\Tables\TableQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Modules\MediaManager\Services\MediaService;

class ProductController extends Controller
{
    public function __construct(
        protected ProductService $products,
        protected CategoryTreeCache $categoryTree,
    ) {}

    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('products.view'), 403);

        $items = TableQuery::for(Product::query()->with(['thumbnail:id,disk,directory,filename,conversions', 'vendor:id,name']), $request)
            ->search(['name', 'sku', 'code', 'barcode'])
            ->filters([
                'status' => 'status',
                'brand' => 'brand_id',
                'vendor' => 'vendor_id',
                'stock_status' => 'stock_status',
                'type' => 'type',
                'category' => fn ($query, $value) => $query->whereHas(
                    'categories',
                    fn ($q) => $q->where('categories.id', (int) $value),
                ),
            ])
            ->sortable(['id', 'name', 'min_price', 'stock_qty', 'status', 'created_at'], 'created_at', 'desc')
            ->paginate();

        return Inertia::render('Admin/Products/Index', [
            'items' => ProductResource::collection($items),
            'filters' => $request->only(['search', 'filter']),
            'options' => [
                'statuses' => ProductStatus::options(),
                'types' => ProductType::options(),
                'categories' => $this->categoryTree->tree(activeOnly: false),
                'brands' => Brand::query()->active()->orderBy('name')->get(['id', 'name']),
                'vendors' => SchemaState::hasTable('vendors')
                    ? DB::table('vendors')->whereNull('deleted_at')->orderBy('name')->get(['id', 'name'])
                    : [],
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        abort_unless($request->user()?->can('products.create'), 403);

        return Inertia::render('Admin/Products/Form', [
            'item' => null,
            'mode' => 'create',
            'options' => $this->formOptions(),
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = $this->products->create($request->validated());

        return redirect()
            ->route('admin.products.edit', $product->code)
            ->with('success', 'Product created.');
    }

    public function edit(Request $request, Product $product): Response
    {
        abort_unless($request->user()?->can('products.edit'), 403);

        $product->load([
            'thumbnail',
            'metaImage',
            'media',
            'categories',
            'tags',
            'productAttributes.attribute',
            'attributeValues',
            'variations.attributeValues',
            'variations.image',
            'relations',
            'groupItems',
            'downloads',
            'customFieldValues',
        ]);

        if (module_enabled('B2B')) {
            $product->load('priceTiers');
        }

        return Inertia::render('Admin/Products/Form', [
            'item' => new ProductDetailResource($product),
            'mode' => 'edit',
            'options' => $this->formOptions(),
        ]);
    }

    public function duplicate(Request $request, Product $product): Response
    {
        abort_unless($request->user()?->can('products.create'), 403);

        return Inertia::render('Admin/Products/Form', [
            'item' => ['data' => $this->products->duplicatePayload($product, $request)],
            'mode' => 'duplicate',
            'options' => $this->formOptions(),
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $term = trim((string) $request->input('search', ''));
        $vendor = $request->is('vendor/*') ? $request->user()?->currentVendor() : null;

        $products = Product::query()
            ->with('thumbnail:id,disk,directory,filename,conversions')
            ->when($vendor !== null, fn ($q) => $q->where('vendor_id', $vendor->id))
            ->when($term !== '', fn ($q) => $q->where(function ($sub) use ($term): void {
                $sub->where('name', 'like', "%{$term}%")
                    ->orWhere('sku', 'like', "%{$term}%")
                    ->orWhere('code', 'like', "%{$term}%");
            }))
            ->latest('id')
            ->limit(25)
            ->get(['id', 'code', 'name', 'sku', 'thumbnail_id', 'regular_price']);

        return response()->json([
            'data' => $products->map(fn (Product $p): array => [
                'id' => $p->id,
                'code' => $p->code,
                'name' => $p->name,
                'sku' => $p->sku,
                'thumb_url' => $p->thumbnail?->thumb_url,
                'regular_price' => (float) $p->regular_price,
            ]),
        ]);
    }

    public function uploadDownload(Request $request, MediaService $mediaService): JsonResponse
    {
        abort_unless($request->user()?->can('products.create') || $request->user()?->can('products.edit'), 403);

        $request->validate([
            'file' => ['required', 'file', 'max:51200'],
        ]);

        $media = $mediaService->store(
            $request->file('file'),
            vendorId: null,
            userId: $request->user()->id,
            disk: 'local',
        );

        return response()->json([
            'id' => $media->id,
            'original_name' => $media->original_name,
            'size' => $media->size,
            'disk' => $media->disk,
        ], 201);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $this->products->update($product, $request->validated());

        return back()->with('success', 'Product updated.');
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        abort_unless($request->user()?->can('products.delete'), 403);

        $product->delete();

        return redirect()->route('admin.products.index')->with('success', 'Product deleted.');
    }

    public function bulk(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in(['publish', 'unpublish', 'delete'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:products,id'],
        ]);

        if ($validated['action'] === 'delete') {
            abort_unless($request->user()?->can('products.delete'), 403);
            Product::query()->whereIn('id', $validated['ids'])->get()->each->delete();
        } else {
            abort_unless($request->user()?->can('products.edit'), 403);
            $status = $validated['action'] === 'publish'
                ? ProductStatus::Published->value
                : ProductStatus::Inactive->value;

            $payload = ['status' => $status];
            if ($status === ProductStatus::Published->value) {
                $payload['published_at'] = now();
            }

            Product::query()->whereIn('id', $validated['ids'])->update($payload);
        }

        return back()->with('success', 'Bulk action completed.');
    }

    public function pending(Request $request): Response
    {
        abort_unless($request->user()?->can('products.approve'), 403);

        $items = TableQuery::for(
            Product::query()
                ->where('status', ProductStatus::PendingReview)
                ->with(['thumbnail:id,disk,directory,filename,conversions', 'vendor:id,name']),
            $request,
        )
            ->search(['name', 'sku', 'code'])
            ->sortable(['id', 'name', 'created_at'], 'created_at', 'desc')
            ->paginate();

        return Inertia::render('Admin/Products/Pending', [
            'items' => ProductResource::collection($items),
            'filters' => $request->only(['search']),
        ]);
    }

    public function approve(Request $request, Product $product): RedirectResponse
    {
        abort_unless($request->user()?->can('products.approve'), 403);

        $product->update([
            'status' => ProductStatus::Published,
            'published_at' => $product->published_at ?? now(),
            'rejection_reason' => null,
        ]);

        if ($owner = $product->vendor?->ownerUser()) {
            Notification::send($owner, new ProductApprovalNotification($product, true));
        }

        return back()->with('success', 'Product approved.');
    }

    public function reject(Request $request, Product $product): RedirectResponse
    {
        abort_unless($request->user()?->can('products.approve'), 403);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $product->update([
            'status' => ProductStatus::Rejected,
            'rejection_reason' => $validated['reason'],
        ]);

        if ($owner = $product->vendor?->ownerUser()) {
            Notification::send($owner, new ProductApprovalNotification($product, false, $validated['reason']));
        }

        return back()->with('success', 'Product rejected.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formOptions(): array
    {
        return [
            'categories' => $this->categoryTree->flatOptions(),
            'brands' => Brand::query()->active()->orderBy('name')->get(['id', 'name']),
            'units' => Unit::query()->active()->orderBy('name')->get(['id', 'name', 'abbr']),
            'attributes' => Attribute::query()->active()->with('values:id,attribute_id,value,color_code')->orderBy('sort_order')->get(['id', 'name', 'type']),
            'tax_classes' => app(ModuleManager::class)->isEnabled('Tax') && SchemaState::hasTable('tax_classes')
                ? DB::table('tax_classes')->orderBy('name')->get(['id', 'name'])
                : [],
            'shipping_classes' => app(ModuleManager::class)->isEnabled('Shipping') && SchemaState::hasTable('shipping_classes')
                ? DB::table('shipping_classes')->orderBy('name')->get(['id', 'name'])
                : [],
            'statuses' => ProductStatus::options(),
            'types' => ProductType::options(),
            'stock_statuses' => StockStatus::options(),
            'backorders' => BackorderPolicy::options(),
            'warranty_types' => WarrantyType::options(),
            'custom_fields' => CustomFieldResource::collection(
                CustomField::query()->active()->forEntity(CustomFieldEntity::Product)->get(),
            ),
            'vendors' => SchemaState::hasTable('vendors') ? DB::table('vendors')->whereNull('deleted_at')->orderBy('name')->get(['id', 'name']) : [],
        ];
    }
}
