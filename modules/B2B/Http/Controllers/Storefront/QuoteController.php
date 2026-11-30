<?php

namespace Modules\B2B\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\B2B\Http\Resources\QuoteRequestResource;
use Modules\B2B\Models\QuoteRequest;
use Modules\B2B\Services\B2bService;

class QuoteController extends Controller
{
    public function __construct(protected B2bService $b2b) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $quotes = QuoteRequest::query()
            ->with('product')
            ->where('user_id', $user->id)
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('B2B::Account/Quotes/Index', [
            'items' => QuoteRequestResource::collection($quotes),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'qty' => ['required', 'integer', 'min:1'],
            'message' => ['nullable', 'string', 'max:2000'],
        ]);

        $product = Product::query()->findOrFail((int) $validated['product_id']);
        $this->b2b->createQuote($user, $product, (int) $validated['qty'], $validated['message'] ?? null);

        return back()->with('success', __('Quote request submitted.'));
    }
}
