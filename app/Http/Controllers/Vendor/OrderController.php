<?php

namespace App\Http\Controllers\Vendor;

use App\Contracts\DeliveryDirectory;
use App\Http\Controllers\Controller;
use App\Http\Resources\Orders\SubOrderDetailResource;
use App\Models\OrderNote;
use App\Models\OrderStatus;
use App\Models\ShippingProvider;
use App\Models\SubOrder;
use App\Services\Sales\OrderService;
use App\Support\Tables\TableQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function __construct(protected OrderService $orders) {}

    public function index(Request $request): Response
    {
        $vendor = $this->authorizedVendor($request, 'vendor.orders.view');

        $query = SubOrder::query()
            ->where('vendor_id', $vendor->id)
            ->whereHas('order')
            ->with(['order:id,number,customer_name,customer_email,customer_phone,payment_status,payment_method,currency,placed_at', 'status', 'items', 'shipments']);

        if ($statusId = $request->query('status')) {
            $query->where('order_status_id', (int) $statusId);
        }

        $subOrders = TableQuery::for($query, $request)
            ->search(['number', 'order.number', 'order.customer_name'])
            ->sortable(['id', 'number', 'grand_total', 'created_at'], 'id', 'desc')
            ->paginate();

        return Inertia::render('Vendor/Orders/Index', [
            'sub_orders' => SubOrderDetailResource::collection($subOrders),
            'filters' => $request->only(['search', 'status', 'sort']),
            'options' => [
                'statuses' => OrderStatus::query()->orderBy('sort_order')->get(['id', 'name', 'type', 'color']),
            ],
        ]);
    }

    public function show(Request $request, string $number): Response
    {
        $vendor = $this->authorizedVendor($request, 'vendor.orders.view');
        $subOrder = $this->resolveVendorSubOrder($number, (int) $vendor->id);

        $options = [
            'statuses' => OrderStatus::query()->orderBy('sort_order')->get(['id', 'name', 'type', 'color']),
            'shipping_providers' => ShippingProvider::query()
                ->where('is_active', true)
                ->where(fn ($q) => $q->whereNull('vendor_id')->orWhere('vendor_id', $vendor->id))
                ->orderBy('name')
                ->get(['id', 'name', 'slug', 'tracking_url']),
        ];

        if (module_enabled('Delivery') && app()->bound(DeliveryDirectory::class) && (bool) setting('delivery.vendor_can_assign', false)) {
            $delivery = app(DeliveryDirectory::class);
            $options['delivery_men'] = $delivery->availableDeliveryMen((int) $vendor->id);
            $options['delivery_assignments'] = $delivery->assignmentsForOrder($subOrder->order);
        }

        return Inertia::render('Vendor/Orders/Show', [
            'sub_order' => (new SubOrderDetailResource($subOrder))->resolve($request),
            'options' => $options,
        ]);
    }

    public function updateStatus(Request $request, string $number): RedirectResponse
    {
        $vendor = $this->authorizedVendor($request, 'vendor.orders.edit');
        $subOrder = $this->resolveVendorSubOrder($number, (int) $vendor->id);

        $validated = $request->validate([
            'order_status_id' => ['required', 'integer', 'exists:order_statuses,id'],
            'note' => ['nullable', 'string', 'max:500'],
            'notify_customer' => ['boolean'],
        ]);

        $toStatus = OrderStatus::query()->findOrFail((int) $validated['order_status_id']);

        $this->orders->changeSubOrderStatus(
            $subOrder,
            $toStatus,
            $request->user(),
            $validated['note'] ?? null,
            (bool) ($validated['notify_customer'] ?? false),
        );

        return back()->with('success', __('Order status updated.'));
    }

    public function storeShipment(Request $request, string $number): RedirectResponse
    {
        $vendor = $this->authorizedVendor($request, 'vendor.orders.edit');
        $subOrder = $this->resolveVendorSubOrder($number, (int) $vendor->id);

        $validated = $request->validate([
            'shipping_provider_id' => ['nullable', 'integer', 'exists:shipping_providers,id'],
            'provider_name' => ['nullable', 'string', 'max:100'],
            'tracking_number' => ['nullable', 'string', 'max:100'],
            'tracking_url' => ['nullable', 'url', 'max:500'],
            'note' => ['nullable', 'string', 'max:500'],
            'items' => ['nullable', 'array'],
            'items.*.order_item_id' => ['required_with:items', 'integer'],
            'items.*.qty' => ['required_with:items', 'integer', 'min:1'],
        ]);

        $this->orders->createShipment($subOrder, $validated, $request->user());

        return back()->with('success', __('Shipment created.'));
    }

    public function addNote(Request $request, string $number): RedirectResponse
    {
        $vendor = $this->authorizedVendor($request, 'vendor.orders.edit');
        $subOrder = $this->resolveVendorSubOrder($number, (int) $vendor->id);

        $validated = $request->validate([
            'note' => ['required', 'string', 'max:1000'],
            'is_customer_visible' => ['boolean'],
        ]);

        OrderNote::query()->create([
            'order_id' => $subOrder->order_id,
            'sub_order_id' => $subOrder->id,
            'user_id' => $request->user()?->id,
            'note' => $validated['note'],
            'is_customer_visible' => (bool) ($validated['is_customer_visible'] ?? false),
        ]);

        return back()->with('success', __('Note added.'));
    }

    public function invoice(Request $request, string $number): HttpResponse
    {
        $vendor = $this->authorizedVendor($request, 'vendor.orders.view');
        $subOrder = $this->resolveVendorSubOrder($number, (int) $vendor->id);

        return $this->orders->invoiceResponse($subOrder->order, $subOrder);
    }

    protected function authorizedVendor(Request $request, string $permission): object
    {
        $user = $request->user();
        abort_unless($user !== null && ($user->can($permission) || $user->hasRole('vendor')), 403);

        $vendor = $user->currentVendor();
        abort_unless($vendor !== null, 403);

        return $vendor;
    }

    protected function resolveVendorSubOrder(string $number, int $vendorId): SubOrder
    {
        $subOrder = SubOrder::query()
            ->where('number', $number)
            ->with(['order', 'status', 'items', 'shipments.items'])
            ->firstOrFail();

        abort_unless((int) $subOrder->vendor_id === $vendorId, 403);

        return $subOrder;
    }
}
