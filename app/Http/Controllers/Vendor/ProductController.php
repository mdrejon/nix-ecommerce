<?php

namespace App\Http\Controllers\Vendor;

use App\Contracts\SubscriptionGuard;
use App\Enums\BackorderPolicy;
use App\Enums\CustomFieldEntity;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\StockStatus;
use App\Enums\WarrantyType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Vendor\VendorProductRequest;
use App\Http\Resources\Catalog\CustomFieldResource;
use App\Http\Resources\Catalog\ProductDetailResource;
use App\Http\Resources\Catalog\ProductResource;
use App\Models\Attribute;
use App\Models\Brand;
use App\Models\CustomField;
use App\Models\Product;
use App\Models\Unit;
use App\Services\Catalog\CategoryTreeCache;
use App\Services\Catalog\ProductService;
use App\Support\Modules\ModuleManager;
use App\Support\SchemaState;
use App\Support\Tables\TableQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function __construct(
        protected ProductService $products,
        protected CategoryTreeCache $categoryTree,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Product::class);
        $vendor = $request->user()?->currentVendor();

        $items = TableQuery::for(
            Product::query()->forVendor((int) $vendor->id)->with('thumbnail:id,disk,directory,filename,conversions'),
            $request,
        )
            ->search(['name', 'sku', 'code', 'barcode'])
            ->filters(['status', 'stock_status', 'type'])
            ->sortable(['id', 'name', 'min_price', 'stock_qty', 'status', 'created_at'], 'created_at', 'desc')
            ->paginate();

        return Inertia::render('Vendor/Products/Index', [
            'items' => ProductResource::collection($items),
            'filters' => $request->only(['search', 'filter']),
            'options' => [
                'statuses' => ProductStatus::options(),
                'types' => ProductType::options(),
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', Product::class);

        return Inertia::render('Vendor/Products/Form', [
            'item' => null,
            'mode' => 'create',
            'options' => $this->formOptions(),
        ]);
    }

    public function store(VendorProductRequest $request): RedirectResponse
    {
        $vendor = $request->user()?->currentVendor();
        abort_if($vendor === null, 403);

        app(SubscriptionGuard::class)->assertCanCreateProduct($vendor);

        app(SubscriptionGuard::class)->assertCanCreateProduct($vendor);

        $data = Arr::except($request->validated(), ['vendor_id', 'is_featured']);
        $data['is_featured'] = false;

        if (($data['status'] ?? null) !== ProductStatus::Draft->value
            && module_enabled('FormBuilder')
            && (bool) setting('vendor.kyc_required', false)
            && ! (bool) $vendor->is_verified) {
            throw ValidationException::withMessages([
                'status' => __('KYC verification is required before publishing products.'),
            ]);
        }

        if (setting('product.require_approval', true) && ($data['status'] ?? null) !== ProductStatus::Draft->value) {
            $data['status'] = ProductStatus::PendingReview->value;
        }

        $product = $this->products->create($data, (int) $vendor->id);

        return redirect()->route('vendor.products.edit', $product->code)->with('success', 'Product saved.');
    }

    public function edit(Request $request, Product $product): Response
    {
        $this->authorize('update', $product);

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

        return Inertia::render('Vendor/Products/Form', [
            'item' => new ProductDetailResource($product),
            'mode' => 'edit',
            'options' => $this->formOptions(),
        ]);
    }

    public function duplicate(Request $request, Product $product): Response
    {
        $this->authorize('update', $product);

        return Inertia::render('Vendor/Products/Form', [
            'item' => ['data' => $this->products->duplicatePayload($product, $request)],
            'mode' => 'duplicate',
            'options' => $this->formOptions(),
        ]);
    }

    public function update(VendorProductRequest $request, Product $product): RedirectResponse
    {
        $this->authorize('update', $product);

        $data = Arr::except($request->validated(), ['vendor_id', 'is_featured']);
        $vendor = $request->user()?->currentVendor();

        if (($data['status'] ?? null) !== ProductStatus::Draft->value
            && $vendor !== null
            && module_enabled('FormBuilder')
            && (bool) setting('vendor.kyc_required', false)
            && ! (bool) $vendor->is_verified) {
            throw ValidationException::withMessages([
                'status' => __('KYC verification is required before publishing products.'),
            ]);
        }

        $requireApproval = (bool) setting('product.require_approval', true);
        $reapproveOnEdit = (bool) setting('product.reapprove_on_edit', false);

        if ($product->status === ProductStatus::Published) {
            $sensitiveChanged = $data['name'] !== $product->name
                || ($data['description'] ?? null) !== $product->description
                || ($data['short_description'] ?? null) !== $product->short_description
                || (float) $data['regular_price'] !== (float) $product->regular_price
                || (isset($data['sale_price']) ? (float) $data['sale_price'] : null) !== ($product->sale_price !== null ? (float) $product->sale_price : null);

            if ($reapproveOnEdit && $sensitiveChanged) {
                $data['status'] = ProductStatus::PendingReview->value;
            }
        } elseif ($requireApproval && ($data['status'] ?? null) === ProductStatus::Published->value) {
            $data['status'] = ProductStatus::PendingReview->value;
        }

        $this->products->update($product, $data);

        return back()->with('success', 'Product updated.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->authorize('delete', $product);

        $product->delete();

        return redirect()->route('vendor.products.index')->with('success', 'Product deleted.');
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
        ];
    }
}
