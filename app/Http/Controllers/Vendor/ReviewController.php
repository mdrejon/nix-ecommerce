<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Http\Resources\Reviews\ReviewResource;
use App\Models\Review;
use App\Support\Tables\TableQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReviewController extends Controller
{
    public function index(Request $request): Response
    {
        $vendor = $this->authorizedVendor($request, 'vendor.reviews.view');

        $query = Review::query()
            ->where('vendor_id', $vendor->id)
            ->with(['product:id,name,slug', 'user:id,name', 'media']);

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $reviews = TableQuery::for($query, $request)
            ->search(['title', 'comment', 'product.name', 'user.name'])
            ->sortable(['id', 'rating', 'status', 'created_at'], 'id', 'desc')
            ->paginate();

        return Inertia::render('Vendor/Reviews/Index', [
            'reviews' => ReviewResource::collection($reviews),
            'filters' => $request->only(['search', 'status']),
        ]);
    }

    public function show(Request $request, Review $review): Response
    {
        $vendor = $this->authorizedVendor($request, 'vendor.reviews.view');
        abort_unless((int) $review->vendor_id === (int) $vendor->id, 403);

        $review->load(['product:id,name,slug', 'user:id,name', 'media']);

        return Inertia::render('Vendor/Reviews/Show', [
            'review' => (new ReviewResource($review))->resolve($request),
        ]);
    }

    public function reply(Request $request, Review $review): RedirectResponse
    {
        $vendor = $this->authorizedVendor($request, 'vendor.reviews.reply');
        abort_unless((int) $review->vendor_id === (int) $vendor->id, 403);

        $validated = $request->validate([
            'reply' => ['required', 'string', 'max:2000'],
        ]);

        $review->update([
            'reply' => $validated['reply'],
            'replied_by' => $request->user()?->id,
            'replied_at' => now(),
        ]);

        return back()->with('success', __('Reply saved.'));
    }

    protected function authorizedVendor(Request $request, string $permission): object
    {
        $user = $request->user();
        abort_unless($user !== null && ($user->can($permission) || $user->hasRole('vendor')), 403);

        $vendor = $user->currentVendor();
        abort_unless($vendor !== null, 403);

        return $vendor;
    }
}
