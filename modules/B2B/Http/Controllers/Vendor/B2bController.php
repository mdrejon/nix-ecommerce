<?php

namespace Modules\B2B\Http\Controllers\Vendor;

use App\Enums\QuoteStatus;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\Tables\TableQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Modules\B2B\Http\Resources\QuoteRequestResource;
use Modules\B2B\Models\QuoteRequest;
use Modules\B2B\Services\B2bService;

class B2bController extends Controller
{
    public function __construct(protected B2bService $b2b) {}

    public function syncTiers(Request $request, Product $product): RedirectResponse
    {
        $user = $request->user();
        $vendor = $user?->currentVendor();
        abort_unless(
            $user !== null && $vendor !== null && $user->can('vendor.products.edit') && (int) $product->vendor_id === (int) $vendor->id,
            403
        );

        $validated = $request->validate([
            'tiers' => ['present', 'array'],
            'tiers.*.variation_id' => ['nullable', 'integer', Rule::exists('product_variations', 'id')->where('product_id', $product->id)],
            'tiers.*.min_qty' => ['required', 'integer', 'min:1'],
            'tiers.*.price' => ['required', 'numeric', 'min:0'],
            'tiers.*.customer_group' => ['nullable', 'string', 'max:30'],
        ]);

        $this->b2b->syncTiers($product, $validated['tiers']);

        return back()->with('success', __('Wholesale price tiers updated.'));
    }

    public function quotes(Request $request): Response
    {
        $user = $request->user();
        $vendor = $user?->currentVendor();
        abort_unless($user !== null && $vendor !== null && $user->can('vendor.products.view'), 403);

        $query = QuoteRequest::query()
            ->with(['user', 'product'])
            ->whereHas('product', fn (Builder $q) => $q->where('vendor_id', $vendor->id));

        $paginator = TableQuery::for($query, $request)
            ->search(['message', 'user.name', 'product.name'])
            ->sortable(['id', 'qty', 'status', 'created_at'], 'id', 'desc')
            ->filters(['status'])
            ->paginate();

        return Inertia::render('B2B::Vendor/Quotes/Index', [
            'items' => QuoteRequestResource::collection($paginator),
            'filters' => $request->only(['search', 'sort', 'direction', 'per_page', 'filter']),
            'options' => [
                'statuses' => QuoteStatus::options(),
            ],
        ]);
    }

    public function updateQuoteStatus(Request $request, QuoteRequest $quote): RedirectResponse
    {
        $user = $request->user();
        $vendor = $user?->currentVendor();
        $quote->loadMissing('product');

        abort_unless(
            $user !== null && $vendor !== null && $user->can('vendor.products.edit') && (int) $quote->product?->vendor_id === (int) $vendor->id,
            403
        );

        $validated = $request->validate([
            'status' => ['required', Rule::enum(QuoteStatus::class)],
        ]);

        $this->b2b->updateQuoteStatus($quote, QuoteStatus::from((string) $validated['status']));

        return back()->with('success', __('Quote request updated.'));
    }
}
