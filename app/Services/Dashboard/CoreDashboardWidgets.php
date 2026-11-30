<?php

namespace App\Services\Dashboard;

use App\Enums\OrderStatusType;
use App\Enums\ProductStatus;
use App\Enums\ReviewStatus;
use App\Enums\VendorStatus;
use App\Enums\WithdrawalStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatus;
use App\Models\Product;
use App\Models\Review;
use App\Models\SubOrder;
use App\Models\User;
use App\Models\Vendor;
use App\Models\Wallet;
use App\Models\Withdrawal;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CoreDashboardWidgets
{
    public static function register(DashboardWidgetRegistry $registry): void
    {
        self::registerAdminWidgets($registry);
        self::registerVendorWidgets($registry);
    }

    protected static function registerAdminWidgets(DashboardWidgetRegistry $registry): void
    {
        $registry->register([
            'key' => 'admin_totals',
            'title' => 'Overview Totals',
            'size' => 'full',
            'component' => 'StatsTotals',
            'permission' => null,
            'panel' => 'admin',
            'data' => function (int $range): array {
                $excludedStatusIds = self::excludedOrderStatusIds();

                $ordersQuery = Order::query()->whereNotIn('order_status_id', $excludedStatusIds);
                $sales = round((float) (clone $ordersQuery)->sum('grand_total'), 2);
                $orders = (int) Order::query()->count();
                $customers = (int) User::query()
                    ->whereHas('roles', fn ($q) => $q->where('name', 'customer'))
                    ->count();
                $vendors = (int) Vendor::query()->count();
                $products = (int) Product::query()->count();

                return [
                    'sales' => $sales,
                    'orders' => $orders,
                    'customers' => $customers,
                    'vendors' => $vendors,
                    'products' => $products,
                ];
            },
        ]);

        $registry->register([
            'key' => 'admin_sales_chart',
            'title' => 'Sales Overview',
            'size' => 'lg',
            'component' => 'SalesChart',
            'permission' => 'orders.view',
            'panel' => 'admin',
            'data' => function (int $range): array {
                return self::buildSalesChart($range, null);
            },
        ]);

        $registry->register([
            'key' => 'admin_orders_by_status',
            'title' => 'Orders by Status',
            'size' => 'md',
            'component' => 'OrdersByStatus',
            'permission' => 'orders.view',
            'panel' => 'admin',
            'data' => function (): array {
                $counts = Order::query()
                    ->select('order_status_id', DB::raw('COUNT(*) as aggregate'))
                    ->groupBy('order_status_id')
                    ->pluck('aggregate', 'order_status_id');

                $items = OrderStatus::query()
                    ->orderBy('sort_order')
                    ->get()
                    ->map(fn (OrderStatus $status): array => [
                        'id' => $status->id,
                        'name' => $status->name,
                        'type' => $status->type->value,
                        'color' => $status->color,
                        'count' => (int) ($counts[$status->id] ?? 0),
                    ])
                    ->values()
                    ->all();

                return ['items' => $items];
            },
        ]);

        $registry->register([
            'key' => 'admin_top_products',
            'title' => 'Top Selling Products',
            'size' => 'md',
            'component' => 'TopProducts',
            'permission' => 'products.view',
            'panel' => 'admin',
            'data' => fn (int $range): array => self::buildTopProducts($range, null),
        ]);

        $registry->register([
            'key' => 'admin_top_vendors',
            'title' => 'Top Vendors',
            'size' => 'md',
            'component' => 'TopVendors',
            'permission' => 'vendors.view',
            'panel' => 'admin',
            'data' => function (int $range): array {
                $since = now()->subDays($range)->startOfDay();
                $excludedStatusIds = self::excludedOrderStatusIds();

                $rows = SubOrder::query()
                    ->join('orders', 'orders.id', '=', 'sub_orders.order_id')
                    ->join('vendors', 'vendors.id', '=', 'sub_orders.vendor_id')
                    ->whereNotIn('sub_orders.order_status_id', $excludedStatusIds)
                    ->where('orders.placed_at', '>=', $since)
                    ->groupBy('vendors.id', 'vendors.name', 'vendors.slug')
                    ->select(
                        'vendors.id',
                        'vendors.name',
                        'vendors.slug',
                        DB::raw('COUNT(sub_orders.id) as orders_count'),
                        DB::raw('SUM(sub_orders.grand_total) as total_sales'),
                    )
                    ->orderByDesc('total_sales')
                    ->limit(5)
                    ->get()
                    ->map(fn (object $row): array => [
                        'id' => (int) $row->id,
                        'name' => (string) $row->name,
                        'slug' => (string) $row->slug,
                        'orders_count' => (int) $row->orders_count,
                        'total_sales' => round((float) $row->total_sales, 2),
                    ])
                    ->all();

                return ['items' => $rows];
            },
        ]);

        $registry->register([
            'key' => 'admin_latest_orders',
            'title' => 'Latest Orders',
            'size' => 'md',
            'component' => 'LatestOrders',
            'permission' => 'orders.view',
            'panel' => 'admin',
            'data' => function (): array {
                $orders = Order::query()
                    ->with(['user:id,name', 'status:id,name,color,type'])
                    ->latest('id')
                    ->limit(5)
                    ->get()
                    ->map(fn (Order $order): array => [
                        'id' => $order->id,
                        'number' => $order->number,
                        'customer_name' => $order->user?->name ?? __('Guest'),
                        'grand_total' => round((float) $order->grand_total, 2),
                        'currency' => $order->currency,
                        'payment_status' => $order->payment_status->value,
                        'status' => $order->status ? [
                            'name' => $order->status->name,
                            'color' => $order->status->color,
                        ] : null,
                        'placed_at' => $order->placed_at?->toIso8601String(),
                    ])
                    ->all();

                return ['items' => $orders];
            },
        ]);

        $registry->register([
            'key' => 'admin_latest_reviews',
            'title' => 'Latest Reviews',
            'size' => 'md',
            'component' => 'LatestReviews',
            'permission' => 'products.view',
            'panel' => 'admin',
            'data' => function (): array {
                $reviews = Review::query()
                    ->with(['product:id,name', 'user:id,name'])
                    ->latest('id')
                    ->limit(5)
                    ->get()
                    ->map(fn (Review $review): array => [
                        'id' => $review->id,
                        'product_name' => $review->product?->name,
                        'user_name' => $review->user?->name,
                        'rating' => (int) $review->rating,
                        'status' => $review->status instanceof ReviewStatus ? $review->status->value : (string) $review->status,
                        'created_at' => $review->created_at?->toIso8601String(),
                    ])
                    ->all();

                return ['items' => $reviews];
            },
        ]);

        $registry->register([
            'key' => 'admin_low_stock',
            'title' => 'Low Stock Products',
            'size' => 'md',
            'component' => 'LowStock',
            'permission' => 'products.view',
            'panel' => 'admin',
            'data' => fn (): array => self::buildLowStock(null),
        ]);

        $registry->register([
            'key' => 'admin_pending_approvals',
            'title' => 'Pending Approvals',
            'size' => 'md',
            'component' => 'PendingApprovals',
            'permission' => null,
            'panel' => 'admin',
            'data' => function (): array {
                $pendingRefunds = 0;
                if (module_enabled('Refund') && Schema::hasTable('refunds')) {
                    $pendingRefunds = (int) DB::table('refunds')->where('status', 'pending')->count();
                }

                return [
                    'products' => (int) Product::query()->where('status', ProductStatus::PendingReview->value)->count(),
                    'vendors' => (int) Vendor::query()->where('status', VendorStatus::Pending->value)->count(),
                    'withdrawals' => (int) Withdrawal::query()->where('status', WithdrawalStatus::Pending->value)->count(),
                    'refunds' => $pendingRefunds,
                ];
            },
        ]);
    }

    protected static function registerVendorWidgets(DashboardWidgetRegistry $registry): void
    {
        $registry->register([
            'key' => 'vendor_totals',
            'title' => 'Store Overview',
            'size' => 'full',
            'component' => 'VendorStatsTotals',
            'permission' => null,
            'panel' => 'vendor',
            'data' => function (int $range, ?int $vendorId): array {
                if ($vendorId === null) {
                    return ['sales' => 0.0, 'orders' => 0, 'products' => 0, 'balance' => 0.0, 'pending_balance' => 0.0];
                }

                $excludedStatusIds = self::excludedOrderStatusIds();

                $sales = round((float) SubOrder::query()
                    ->where('vendor_id', $vendorId)
                    ->whereNotIn('order_status_id', $excludedStatusIds)
                    ->sum('grand_total'), 2);

                $orders = (int) SubOrder::query()->where('vendor_id', $vendorId)->count();
                $products = (int) Product::query()->where('vendor_id', $vendorId)->count();
                $wallet = Wallet::query()
                    ->where('owner_type', 'vendor')
                    ->where('owner_id', $vendorId)
                    ->first();

                return [
                    'sales' => $sales,
                    'orders' => $orders,
                    'products' => $products,
                    'balance' => round((float) ($wallet?->balance ?? 0), 2),
                    'pending_balance' => round((float) ($wallet?->pending_balance ?? 0), 2),
                ];
            },
        ]);

        $registry->register([
            'key' => 'vendor_sales_chart',
            'title' => 'Sales Overview',
            'size' => 'lg',
            'component' => 'SalesChart',
            'permission' => 'vendor.orders.view',
            'panel' => 'vendor',
            'data' => function (int $range, ?int $vendorId): array {
                return self::buildSalesChart($range, $vendorId);
            },
        ]);

        $registry->register([
            'key' => 'vendor_top_products',
            'title' => 'Top Products',
            'size' => 'md',
            'component' => 'TopProducts',
            'permission' => 'vendor.products.view',
            'panel' => 'vendor',
            'data' => fn (int $range, ?int $vendorId): array => self::buildTopProducts($range, $vendorId),
        ]);

        $registry->register([
            'key' => 'vendor_latest_orders',
            'title' => 'Latest Orders',
            'size' => 'md',
            'component' => 'LatestOrders',
            'permission' => 'vendor.orders.view',
            'panel' => 'vendor',
            'data' => function (int $range, ?int $vendorId): array {
                if ($vendorId === null) {
                    return ['items' => []];
                }

                $subOrders = SubOrder::query()
                    ->where('vendor_id', $vendorId)
                    ->with(['order.user:id,name', 'status:id,name,color,type'])
                    ->latest('id')
                    ->limit(5)
                    ->get()
                    ->map(fn (SubOrder $sub): array => [
                        'id' => $sub->id,
                        'number' => $sub->number,
                        'order_number' => $sub->order?->number,
                        'customer_name' => $sub->order?->user?->name ?? __('Guest'),
                        'grand_total' => round((float) $sub->grand_total, 2),
                        'status' => $sub->status ? [
                            'name' => $sub->status->name,
                            'color' => $sub->status->color,
                        ] : null,
                        'created_at' => $sub->created_at?->toIso8601String(),
                    ])
                    ->all();

                return ['items' => $subOrders];
            },
        ]);

        $registry->register([
            'key' => 'vendor_low_stock',
            'title' => 'Low Stock Products',
            'size' => 'md',
            'component' => 'LowStock',
            'permission' => 'vendor.products.view',
            'panel' => 'vendor',
            'data' => fn (int $range, ?int $vendorId): array => self::buildLowStock($vendorId),
        ]);
    }

    /**
     * @return list<int>
     */
    protected static function excludedOrderStatusIds(): array
    {
        return OrderStatus::query()
            ->whereIn('type', [OrderStatusType::Cancelled->value, OrderStatusType::Failed->value])
            ->pluck('id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();
    }

    /**
     * @return array{range: int, labels: list<string>, revenue: list<float>, orders: list<int>}
     */
    protected static function buildSalesChart(int $range, ?int $vendorId): array
    {
        $days = max(1, min(365, $range));
        $start = now()->subDays($days - 1)->startOfDay();
        $excludedStatusIds = self::excludedOrderStatusIds();

        if ($vendorId !== null) {
            $rows = SubOrder::query()
                ->join('orders', 'orders.id', '=', 'sub_orders.order_id')
                ->where('sub_orders.vendor_id', $vendorId)
                ->whereNotIn('sub_orders.order_status_id', $excludedStatusIds)
                ->where('orders.placed_at', '>=', $start)
                ->get(['orders.placed_at', 'sub_orders.grand_total']);
        } else {
            $rows = Order::query()
                ->whereNotIn('order_status_id', $excludedStatusIds)
                ->where('placed_at', '>=', $start)
                ->get(['placed_at', 'grand_total']);
        }

        $buckets = [];
        foreach ($rows as $row) {
            $date = Carbon::parse($row->placed_at)->toDateString();
            if (! isset($buckets[$date])) {
                $buckets[$date] = ['revenue' => 0.0, 'orders' => 0];
            }
            $buckets[$date]['revenue'] += (float) $row->grand_total;
            $buckets[$date]['orders'] += 1;
        }

        $labels = [];
        $revenue = [];
        $orders = [];

        for ($i = 0; $i < $days; $i++) {
            $date = $start->copy()->addDays($i)->toDateString();
            $labels[] = $date;
            $revenue[] = round((float) ($buckets[$date]['revenue'] ?? 0), 2);
            $orders[] = (int) ($buckets[$date]['orders'] ?? 0);
        }

        return [
            'range' => $days,
            'labels' => $labels,
            'revenue' => $revenue,
            'orders' => $orders,
        ];
    }

    /**
     * @return array{items: list<array<string, mixed>>}
     */
    protected static function buildTopProducts(int $range, ?int $vendorId): array
    {
        $since = now()->subDays($range)->startOfDay();
        $excludedStatusIds = self::excludedOrderStatusIds();

        $rows = OrderItem::query()
            ->join('sub_orders', 'sub_orders.id', '=', 'order_items.sub_order_id')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereNotIn('sub_orders.order_status_id', $excludedStatusIds)
            ->where('orders.placed_at', '>=', $since)
            ->when($vendorId !== null, fn ($q) => $q->where('order_items.vendor_id', $vendorId))
            ->groupBy('order_items.product_id', 'order_items.product_name', 'order_items.sku')
            ->select(
                'order_items.product_id',
                'order_items.product_name',
                'order_items.sku',
                DB::raw('SUM(order_items.qty) as total_qty'),
                DB::raw('SUM(order_items.total) as total_revenue'),
            )
            ->orderByDesc('total_qty')
            ->limit(5)
            ->get()
            ->map(fn (object $row): array => [
                'product_id' => $row->product_id ? (int) $row->product_id : null,
                'name' => (string) $row->product_name,
                'sku' => $row->sku ? (string) $row->sku : null,
                'total_qty' => (int) $row->total_qty,
                'total_revenue' => round((float) $row->total_revenue, 2),
            ])
            ->all();

        return ['items' => $rows];
    }

    /**
     * @return array{items: list<array<string, mixed>>}
     */
    protected static function buildLowStock(?int $vendorId): array
    {
        $defaultThreshold = (int) setting('product.stock_threshold', 5);

        $products = Product::query()
            ->where('manage_stock', true)
            ->when($vendorId !== null, fn ($q) => $q->where('vendor_id', $vendorId))
            ->where(function ($q) use ($defaultThreshold): void {
                $q->where(function ($sub): void {
                    $sub->whereNotNull('low_stock_threshold')
                        ->whereColumn('stock_qty', '<=', 'low_stock_threshold');
                })->orWhere(function ($sub) use ($defaultThreshold): void {
                    $sub->whereNull('low_stock_threshold')
                        ->where('stock_qty', '<=', $defaultThreshold);
                });
            })
            ->orderBy('stock_qty')
            ->limit(10)
            ->get(['id', 'code', 'name', 'sku', 'stock_qty', 'low_stock_threshold'])
            ->map(fn (Product $product): array => [
                'id' => $product->id,
                'code' => $product->code,
                'name' => $product->name,
                'sku' => $product->sku,
                'stock_qty' => (int) $product->stock_qty,
                'threshold' => (int) ($product->low_stock_threshold ?? $defaultThreshold),
            ])
            ->all();

        return ['items' => $products];
    }
}
