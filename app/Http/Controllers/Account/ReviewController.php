<?php

namespace App\Http\Controllers\Account;

use App\Enums\OrderStatusType;
use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Reviews\ReviewResource;
use App\Models\OrderItem;
use App\Models\Review;
use App\Services\Reviews\ProductRatingAggregator;
use App\Support\Settings\SettingsRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Modules\MediaManager\Services\MediaService;

class ReviewController extends Controller
{
    public function __construct(
        protected ProductRatingAggregator $aggregator,
        protected MediaService $media,
        protected SettingsRepository $settings,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $myReviews = Review::query()
            ->where('user_id', $user->id)
            ->with(['product:id,name,slug', 'orderItem:id,order_id,product_name,sku', 'media:id,disk,directory,filename,conversions'])
            ->latest('id')
            ->paginate(15);

        $reviewedItemIds = Review::withTrashed()
            ->where('user_id', $user->id)
            ->whereNotNull('order_item_id')
            ->pluck('order_item_id');

        $pendingItems = OrderItem::query()
            ->whereHas('order', fn ($q) => $q->where('user_id', $user->id))
            ->whereHas('subOrder.status', fn ($q) => $q->whereIn('type', [
                OrderStatusType::Delivered->value,
                OrderStatusType::Completed->value,
            ]))
            ->whereNotIn('id', $reviewedItemIds)
            ->with(['order:id,number', 'product:id,name,slug'])
            ->latest('id')
            ->limit(25)
            ->get()
            ->map(fn (OrderItem $item): array => [
                'order_item_id' => $item->id,
                'order_number' => $item->order?->number,
                'product_id' => $item->product_id,
                'product_name' => $item->product_name,
                'product_slug' => $item->product?->slug,
                'sku' => $item->sku,
            ]);

        return Inertia::render('Storefront/Account/Reviews/Index', [
            'reviews' => ReviewResource::collection($myReviews),
            'pending_items' => $pendingItems,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless((bool) $this->settings->get('product.reviews_enabled', true), 403);

        $validated = $request->validate([
            'order_item_id' => ['required', 'integer', 'exists:order_items,id'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'title' => ['nullable', 'string', 'max:191'],
            'comment' => ['nullable', 'string', 'max:2000'],
            'images' => ['nullable', 'array', 'max:5'],
            'images.*' => ['file', 'image', 'max:5120'],
        ]);

        $user = $request->user();

        /** @var OrderItem $orderItem */
        $orderItem = OrderItem::query()
            ->with(['order', 'subOrder.status', 'product'])
            ->findOrFail((int) $validated['order_item_id']);

        // Verified purchaser check: must belong to user and sub-order reached delivered/completed
        abort_unless(
            $orderItem->order !== null
            && $orderItem->order->user_id !== null
            && (int) $orderItem->order->user_id === (int) $user->id,
            403,
            __('You can only review items you purchased.')
        );

        $subStatus = $orderItem->subOrder?->status?->type;
        abort_unless(
            in_array($subStatus, [OrderStatusType::Delivered, OrderStatusType::Completed], true),
            422,
            __('Only delivered or completed orders can be reviewed.')
        );

        abort_unless((bool) ($orderItem->product?->reviews_enabled ?? true), 403);

        $alreadyReviewed = Review::withTrashed()
            ->where('user_id', $user->id)
            ->where('order_item_id', $orderItem->id)
            ->exists();

        if ($alreadyReviewed) {
            return back()->withErrors(['order_item_id' => __('You have already reviewed this order item.')]);
        }

        $moderationOn = (bool) $this->settings->get('product.review_moderation', true);
        $status = $moderationOn ? ReviewStatus::Pending : ReviewStatus::Approved;

        $review = DB::transaction(function () use ($request, $validated, $user, $orderItem, $status): Review {
            $created = Review::query()->create([
                'product_id' => $orderItem->product_id,
                'variation_id' => $orderItem->variation_id,
                'user_id' => $user->id,
                'vendor_id' => $orderItem->vendor_id,
                'order_item_id' => $orderItem->id,
                'rating' => (int) $validated['rating'],
                'title' => $validated['title'] ?? null,
                'comment' => $validated['comment'] ?? null,
                'status' => $status,
                'is_verified_purchase' => true,
            ]);

            if ($request->hasFile('images')) {
                $mediaIds = [];
                foreach ((array) $request->file('images') as $imageFile) {
                    $uploaded = $this->media->store($imageFile, userId: $user->id);
                    $mediaIds[] = $uploaded->id;
                }
                if ($mediaIds !== []) {
                    $created->attachMedia($mediaIds, 'images');
                }
            }

            if ($status === ReviewStatus::Approved) {
                $this->aggregator->recalculateForReview($created);
            }

            return $created;
        });

        return back()->with('success', $review->status === ReviewStatus::Pending
            ? __('Review submitted and awaiting moderation.')
            : __('Review published.'));
    }
}
