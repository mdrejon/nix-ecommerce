<?php

namespace App\Http\Controllers\Admin\Sales;

use App\Contracts\DeliveryDirectory;
use App\Enums\OrderChannel;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Orders\OrderDetailResource;
use App\Http\Resources\Orders\OrderResource;
use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderNote;
use App\Models\OrderStatus;
use App\Models\Product;
use App\Models\ShippingProvider;
use App\Models\SubOrder;
use App\Models\User;
use App\Models\Vendor;
use App\Services\Payments\PaymentManager;
use App\Services\Sales\CheckoutService;
use App\Services\Sales\OrderService;
use App\Support\Tables\TableQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Modules\GeoLocale\Models\Country;

class OrderController extends Controller
{
    public function __construct(
        protected OrderService $orders,
        protected CheckoutService $checkout,
        protected PaymentManager $payments,
    ) {}

    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('orders.view'), 403);

        $query = Order::query()->with(['status', 'user:id,name,email']);

        if ($vendorId = $request->query('vendor_id')) {
            $query->whereHas('subOrders', fn ($q) => $q->where('vendor_id', (int) $vendorId));
        }

        if ($statusId = $request->query('status')) {
            $query->where('order_status_id', (int) $statusId);
        }

        if ($paymentStatus = $request->query('payment_status')) {
            $query->where('payment_status', $paymentStatus);
        }

        if ($paymentMethod = $request->query('payment_method')) {
            $query->where('payment_method', $paymentMethod);
        }

        if ($dateFrom = $request->query('date_from')) {
            $query->whereDate('placed_at', '>=', (string) $dateFrom);
        }

        if ($dateTo = $request->query('date_to')) {
            $query->whereDate('placed_at', '<=', (string) $dateTo);
        }

        $orders = TableQuery::for($query, $request)
            ->search(['number', 'customer_name', 'customer_email', 'customer_phone'])
            ->sortable(['id', 'number', 'grand_total', 'placed_at', 'created_at'], 'id', 'desc')
            ->paginate();

        $countsByStatus = Order::query()
            ->selectRaw('order_status_id, COUNT(*) as cnt')
            ->groupBy('order_status_id')
            ->pluck('cnt', 'order_status_id')
            ->all();

        $statusCounts = OrderStatus::query()
            ->orderBy('sort_order')
            ->get()
            ->map(fn (OrderStatus $st): array => [
                'id' => $st->id,
                'name' => $st->name,
                'color' => $st->color,
                'count' => (int) ($countsByStatus[$st->id] ?? 0),
            ])
            ->values()
            ->all();

        return Inertia::render('Admin/Orders/Index', [
            'orders' => OrderResource::collection($orders),
            'status_counts' => $statusCounts,
            'filters' => $request->only(['search', 'status', 'payment_status', 'payment_method', 'vendor_id', 'date_from', 'date_to', 'sort']),
            'options' => [
                'statuses' => OrderStatus::query()->orderBy('sort_order')->get(['id', 'name', 'type', 'color']),
                'payment_statuses' => PaymentStatus::options(),
                'vendors' => Vendor::query()->orderBy('name')->get(['id', 'name']),
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        abort_unless($request->user()?->can('orders.create'), 403);

        return Inertia::render('Admin/Orders/Create', [
            'customers' => User::query()->role('customer')->orderBy('name')->limit(50)->get(['id', 'name', 'email', 'phone']),
            'products' => Product::query()->where('status', ProductStatus::Published)->orderBy('name')->limit(50)->get(['id', 'name', 'sku', 'regular_price', 'sale_price', 'type']),
            'countries' => Country::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'iso2']),
            'payment_methods' => $this->payments->availableForAmount(0),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('orders.create'), 403);

        $validated = $request->validate([
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.variation_id' => ['nullable', 'integer', 'exists:product_variations,id'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'billing' => ['required', 'array'],
            'billing.first_name' => ['required', 'string', 'max:100'],
            'billing.phone' => ['required', 'string', 'max:30'],
            'billing.email' => ['nullable', 'email', 'max:191'],
            'billing.address_1' => ['required', 'string', 'max:255'],
            'billing.country_id' => ['required', 'integer', 'exists:countries,id'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $customer = ! empty($validated['user_id']) ? User::query()->find($validated['user_id']) : null;

        $order = DB::transaction(function () use ($validated, $customer): Order {
            $tempCart = Cart::query()->create([
                'session_id' => 'admin-order-'.Str::uuid(),
                'currency' => (string) setting('general.default_currency', 'BDT'),
                'last_activity_at' => now(),
            ]);

            foreach ($validated['items'] as $row) {
                $product = Product::query()->findOrFail((int) $row['product_id']);
                $tempCart->items()->create([
                    'product_id' => $product->id,
                    'variation_id' => $row['variation_id'] ?? null,
                    'vendor_id' => $product->vendor_id,
                    'qty' => (int) $row['qty'],
                ]);
            }

            $payload = [
                'idempotency_key' => (string) Str::uuid(),
                'channel' => OrderChannel::Admin,
                'billing' => $validated['billing'],
                'same_as_billing' => true,
                'payment_method' => $validated['payment_method'] ?? 'cod',
                'note' => $validated['note'] ?? null,
            ];

            $placed = $this->checkout->place($payload, $tempCart, $customer);
            $tempCart->delete();

            return $placed;
        });

        return redirect()->route('admin.orders.show', $order->number)->with('success', __('Order created successfully.'));
    }

    public function show(Request $request, string $number): Response
    {
        abort_unless($request->user()?->can('orders.view'), 403);

        $order = $this->loadOrder($number);

        $options = [
            'statuses' => OrderStatus::query()->orderBy('sort_order')->get(['id', 'name', 'type', 'color']),
            'shipping_providers' => ShippingProvider::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'slug', 'tracking_url']),
        ];

        if (module_enabled('Delivery') && app()->bound(DeliveryDirectory::class)) {
            $delivery = app(DeliveryDirectory::class);
            $options['delivery_men'] = $delivery->availableDeliveryMen();
            $options['delivery_assignments'] = $delivery->assignmentsForOrder($order);
        }

        return Inertia::render('Admin/Orders/Show', [
            'order' => (new OrderDetailResource($order))->resolve($request),
            'options' => $options,
        ]);
    }

    public function updateStatus(Request $request, string $number): RedirectResponse
    {
        abort_unless($request->user()?->can('orders.edit'), 403);

        $validated = $request->validate([
            'order_status_id' => ['required', 'integer', 'exists:order_statuses,id'],
            'sub_order_id' => ['nullable', 'integer', 'exists:sub_orders,id'],
            'note' => ['nullable', 'string', 'max:500'],
            'notify_customer' => ['boolean'],
        ]);

        $order = Order::query()->where('number', $number)->firstOrFail();
        $toStatus = OrderStatus::query()->findOrFail((int) $validated['order_status_id']);

        if (! empty($validated['sub_order_id'])) {
            $subOrder = SubOrder::query()
                ->where('order_id', $order->id)
                ->where('id', (int) $validated['sub_order_id'])
                ->firstOrFail();

            $this->orders->changeSubOrderStatus(
                $subOrder,
                $toStatus,
                $request->user(),
                $validated['note'] ?? null,
                (bool) ($validated['notify_customer'] ?? false),
            );
        } else {
            $this->orders->changeOrderStatus(
                $order,
                $toStatus,
                $request->user(),
                $validated['note'] ?? null,
                (bool) ($validated['notify_customer'] ?? false),
            );
        }

        return back()->with('success', __('Order status updated.'));
    }

    public function markPaid(Request $request, string $number): RedirectResponse
    {
        abort_unless($request->user()?->can('orders.edit'), 403);

        $order = Order::query()->where('number', $number)->firstOrFail();
        $this->orders->markPaid($order, $request->user());

        return back()->with('success', __('Order marked as paid.'));
    }

    public function addNote(Request $request, string $number): RedirectResponse
    {
        abort_unless($request->user()?->can('orders.edit'), 403);

        $validated = $request->validate([
            'note' => ['required', 'string', 'max:1000'],
            'sub_order_id' => ['nullable', 'integer', 'exists:sub_orders,id'],
            'is_customer_visible' => ['boolean'],
        ]);

        $order = Order::query()->where('number', $number)->firstOrFail();

        OrderNote::query()->create([
            'order_id' => $order->id,
            'sub_order_id' => $validated['sub_order_id'] ?? null,
            'user_id' => $request->user()?->id,
            'note' => $validated['note'],
            'is_customer_visible' => (bool) ($validated['is_customer_visible'] ?? false),
        ]);

        return back()->with('success', __('Note added.'));
    }

    public function storeShipment(Request $request, string $number): RedirectResponse
    {
        abort_unless($request->user()?->can('orders.edit'), 403);

        $validated = $request->validate([
            'sub_order_id' => ['required', 'integer', 'exists:sub_orders,id'],
            'shipping_provider_id' => ['nullable', 'integer', 'exists:shipping_providers,id'],
            'provider_name' => ['nullable', 'string', 'max:100'],
            'tracking_number' => ['nullable', 'string', 'max:100'],
            'tracking_url' => ['nullable', 'url', 'max:500'],
            'note' => ['nullable', 'string', 'max:500'],
            'items' => ['nullable', 'array'],
            'items.*.order_item_id' => ['required_with:items', 'integer'],
            'items.*.qty' => ['required_with:items', 'integer', 'min:1'],
        ]);

        $order = Order::query()->where('number', $number)->firstOrFail();
        $subOrder = SubOrder::query()
            ->where('order_id', $order->id)
            ->where('id', (int) $validated['sub_order_id'])
            ->firstOrFail();

        $this->orders->createShipment($subOrder, $validated, $request->user());

        return back()->with('success', __('Shipment recorded.'));
    }

    public function invoice(Request $request, string $number): HttpResponse
    {
        abort_unless($request->user()?->can('orders.view'), 403);

        $order = Order::query()->where('number', $number)->firstOrFail();

        return $this->orders->invoiceResponse($order);
    }

    public function destroy(Request $request, string $number): RedirectResponse
    {
        abort_unless($request->user()?->can('orders.delete'), 403);

        $order = Order::query()->where('number', $number)->firstOrFail();
        $order->delete();

        return redirect()->route('admin.orders.index')->with('success', __('Order deleted.'));
    }

    protected function loadOrder(string $number): Order
    {
        return Order::query()
            ->where('number', $number)
            ->with([
                'status',
                'addresses',
                'subOrders.vendor:id,name,slug',
                'subOrders.status',
                'subOrders.items',
                'subOrders.shipments.items',
                'statusHistories.fromStatus',
                'statusHistories.toStatus',
                'statusHistories.user:id,name',
                'notes.user:id,name',
                'payments',
            ])
            ->firstOrFail();
    }
}
