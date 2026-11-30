<?php

namespace App\Http\Controllers\Admin\Sales;

use App\Enums\OrderStatusType;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\SubOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class OrderStatusController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('orders.view'), 403);

        return Inertia::render('Admin/OrderStatuses/Index', [
            'statuses' => OrderStatus::query()->orderBy('sort_order')->orderBy('id')->get(),
            'types' => OrderStatusType::options(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('orders.edit'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'slug' => ['nullable', 'string', 'max:100', 'unique:order_statuses,slug'],
            'type' => ['required', Rule::enum(OrderStatusType::class)],
            'color' => ['nullable', 'string', 'max:20'],
            'sort_order' => ['integer', 'min:0'],
            'is_default' => ['boolean'],
            'is_final' => ['boolean'],
            'notify_customer' => ['boolean'],
            'customer_can_cancel' => ['boolean'],
        ]);

        $slug = trim((string) ($validated['slug'] ?? '')) ?: Str::slug($validated['name']);
        if (OrderStatus::query()->where('slug', $slug)->exists()) {
            $slug .= '-'.Str::lower(Str::random(4));
        }

        DB::transaction(function () use ($validated, $slug): void {
            if (! empty($validated['is_default'])) {
                OrderStatus::query()->update(['is_default' => false]);
            }

            OrderStatus::query()->create([
                'name' => $validated['name'],
                'slug' => $slug,
                'type' => $validated['type'],
                'color' => $validated['color'] ?? 'secondary',
                'sort_order' => (int) ($validated['sort_order'] ?? 0),
                'is_default' => (bool) ($validated['is_default'] ?? false),
                'is_final' => (bool) ($validated['is_final'] ?? false),
                'notify_customer' => (bool) ($validated['notify_customer'] ?? true),
                'customer_can_cancel' => (bool) ($validated['customer_can_cancel'] ?? false),
                'is_system' => false,
            ]);
        });

        return back()->with('success', __('Order status created.'));
    }

    public function update(Request $request, OrderStatus $orderStatus): RedirectResponse
    {
        abort_unless($request->user()?->can('orders.edit'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'color' => ['nullable', 'string', 'max:20'],
            'sort_order' => ['integer', 'min:0'],
            'is_default' => ['boolean'],
            'is_final' => ['boolean'],
            'notify_customer' => ['boolean'],
            'customer_can_cancel' => ['boolean'],
        ]);

        DB::transaction(function () use ($orderStatus, $validated): void {
            if (! empty($validated['is_default'])) {
                OrderStatus::query()->where('id', '!=', $orderStatus->id)->update(['is_default' => false]);
            }

            $orderStatus->update([
                'name' => $validated['name'],
                'color' => $validated['color'] ?? $orderStatus->color,
                'sort_order' => (int) ($validated['sort_order'] ?? $orderStatus->sort_order),
                'is_default' => (bool) ($validated['is_default'] ?? $orderStatus->is_default),
                'is_final' => (bool) ($validated['is_final'] ?? $orderStatus->is_final),
                'notify_customer' => (bool) ($validated['notify_customer'] ?? $orderStatus->notify_customer),
                'customer_can_cancel' => (bool) ($validated['customer_can_cancel'] ?? $orderStatus->customer_can_cancel),
            ]);
        });

        return back()->with('success', __('Order status updated.'));
    }

    public function destroy(Request $request, OrderStatus $orderStatus): RedirectResponse
    {
        abort_unless($request->user()?->can('orders.edit'), 403);

        if ($orderStatus->is_system) {
            return back()->withErrors(['status' => __('System order statuses cannot be deleted.')]);
        }

        $inUse = Order::query()->where('order_status_id', $orderStatus->id)->exists()
            || SubOrder::query()->where('order_status_id', $orderStatus->id)->exists();

        if ($inUse) {
            return back()->withErrors(['status' => __('Order status is currently assigned to orders.')]);
        }

        $orderStatus->delete();

        return back()->with('success', __('Order status deleted.'));
    }
}
