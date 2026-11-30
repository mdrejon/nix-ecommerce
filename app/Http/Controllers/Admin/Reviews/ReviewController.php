<?php

namespace App\Http\Controllers\Admin\Reviews;

use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Reviews\ReviewResource;
use App\Models\Review;
use App\Services\Reviews\ProductRatingAggregator;
use App\Support\Tables\TableQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReviewController extends Controller
{
    public function __construct(protected ProductRatingAggregator $aggregator) {}

    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('products.view'), 403);

        $query = Review::query()->with(['product:id,name,slug', 'user:id,name', 'vendor:id,name', 'media']);

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($rating = $request->query('rating')) {
            $query->where('rating', (int) $rating);
        }

        $reviews = TableQuery::for($query, $request)
            ->search(['title', 'comment', 'product.name', 'user.name'])
            ->sortable(['id', 'rating', 'status', 'created_at'], 'id', 'desc')
            ->paginate();

        return Inertia::render('Admin/Reviews/Index', [
            'reviews' => ReviewResource::collection($reviews),
            'filters' => $request->only(['search', 'status', 'rating']),
            'options' => [
                'statuses' => ReviewStatus::options(),
            ],
        ]);
    }

    public function show(Request $request, Review $review): Response
    {
        abort_unless($request->user()?->can('products.view'), 403);

        $review->load(['product:id,name,slug', 'user:id,name', 'vendor:id,name', 'media']);

        return Inertia::render('Admin/Reviews/Show', [
            'review' => (new ReviewResource($review))->resolve($request),
        ]);
    }

    public function approve(Request $request, Review $review): RedirectResponse
    {
        abort_unless($request->user()?->can('products.edit'), 403);

        $review->update(['status' => ReviewStatus::Approved]);
        $this->aggregator->recalculateForReview($review);

        return back()->with('success', __('Review approved.'));
    }

    public function reject(Request $request, Review $review): RedirectResponse
    {
        abort_unless($request->user()?->can('products.edit'), 403);

        $review->update(['status' => ReviewStatus::Rejected]);
        $this->aggregator->recalculateForReview($review);

        return back()->with('success', __('Review rejected.'));
    }

    public function destroy(Request $request, Review $review): RedirectResponse
    {
        abort_unless($request->user()?->can('products.delete'), 403);

        $review->delete();
        $this->aggregator->recalculateForReview($review);

        return redirect()->route('admin.reviews.index')->with('success', __('Review deleted.'));
    }
}
