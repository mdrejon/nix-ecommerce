<?php

namespace Modules\Pos\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Http\Resources\Orders\OrderDetailResource;
use App\Models\Order;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Inventory\Models\InventoryLocation;
use Modules\Pos\Http\Resources\PosSessionResource;
use Modules\Pos\Models\PosSession;
use Modules\Pos\Services\PosService;

abstract class BasePosController extends Controller
{
    public function __construct(protected PosService $pos) {}

    abstract protected function isVendorPanel(): bool;

    protected function authorizePos(Request $request): ?int
    {
        $user = $request->user();
        abort_if($user === null, 403);

        if ($this->isVendorPanel()) {
            $vendor = $user->currentVendor();
            abort_unless($vendor !== null && $user->can('vendor.pos.access'), 403);

            return (int) $vendor->id;
        }

        abort_unless($user->hasAnyRole(['super-admin', 'admin']) || $user->can('pos.access'), 403);

        return null;
    }

    public function index(Request $request): Response
    {
        $vendorId = $this->authorizePos($request);
        $user = $request->user();

        $activeSession = $this->pos->activeSession($user, $vendorId);
        $locations = InventoryLocation::query()
            ->when($vendorId === null, fn ($q) => $q->whereNull('vendor_id'), fn ($q) => $q->where('vendor_id', $vendorId))
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'is_default']);

        $customers = User::query()
            ->whereHas('roles', fn ($q) => $q->where('name', 'customer'))
            ->orderBy('name')
            ->limit(50)
            ->get(['id', 'name', 'email', 'phone']);

        $page = $this->isVendorPanel() ? 'Pos::Vendor/Index' : 'Pos::Admin/Index';

        return Inertia::render($page, [
            'session' => $activeSession ? PosSessionResource::make($activeSession)->resolve($request) : null,
            'locations' => $locations,
            'customers' => $customers,
            'products' => $this->pos->searchProducts(
                locationId: $activeSession?->location_id,
                vendorId: $vendorId,
            ),
        ]);
    }

    public function products(Request $request): JsonResponse
    {
        $vendorId = $this->authorizePos($request);
        $activeSession = $this->pos->activeSession($request->user(), $vendorId);

        $locationId = $request->filled('location_id')
            ? (int) $request->input('location_id')
            : $activeSession?->location_id;

        $products = $this->pos->searchProducts(
            search: $request->input('search'),
            barcode: $request->input('barcode'),
            locationId: $locationId,
            vendorId: $vendorId,
        );

        return response()->json(['data' => $products]);
    }

    public function openSession(Request $request): RedirectResponse
    {
        $vendorId = $this->authorizePos($request);

        $validated = $request->validate([
            'location_id' => ['required', 'integer', 'exists:inventory_locations,id'],
            'opening_cash' => ['required', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->pos->openSession(
            $request->user(),
            (int) $validated['location_id'],
            (float) $validated['opening_cash'],
            $vendorId,
            $validated['note'] ?? null,
        );

        return back()->with('success', __('POS session opened.'));
    }

    public function closeSession(Request $request, PosSession $session): RedirectResponse
    {
        $vendorId = $this->authorizePos($request);
        abort_unless(
            (int) $session->user_id === (int) $request->user()->id
            && (int) ($session->vendor_id ?? 0) === (int) ($vendorId ?? 0),
            403
        );

        $validated = $request->validate([
            'closing_cash' => ['required', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->pos->closeSession($session, (float) $validated['closing_cash'], $validated['note'] ?? null);

        return back()->with('success', __('POS session closed.'));
    }

    public function storeCustomer(Request $request): JsonResponse|RedirectResponse
    {
        $vendorId = $this->authorizePos($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:191', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        $customer = $this->pos->createCustomer($validated, $vendorId);

        if ($request->expectsJson()) {
            return response()->json(['customer' => $customer->only(['id', 'name', 'email', 'phone'])], 201);
        }

        return back()->with('success', __('POS customer created.'));
    }

    public function checkout(Request $request): RedirectResponse
    {
        $vendorId = $this->authorizePos($request);
        $session = $this->pos->activeSession($request->user(), $vendorId);
        abort_if($session === null, 422, __('Open a POS session before checking out.'));

        $validated = $request->validate([
            'idempotency_key' => ['nullable', 'string', 'max:100'],
            'customer_id' => ['nullable', 'integer', 'exists:users,id'],
            'customer_name' => ['nullable', 'string', 'max:150'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
            'payment_method' => ['required', 'string', 'in:cash,card'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.variation_id' => ['nullable', 'integer', 'exists:product_variations,id'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
        ]);

        $order = $this->pos->checkout($session, $request->user(), $validated);
        $routeName = $this->isVendorPanel() ? 'vendor.pos.receipt' : 'admin.pos.receipt';

        return redirect()
            ->route($routeName, $order->number)
            ->with('success', __('POS order :number completed.', ['number' => $order->number]));
    }

    public function receipt(Request $request, string $number): HttpResponse|Response
    {
        $vendorId = $this->authorizePos($request);
        $order = Order::query()
            ->with(['items', 'subOrders', 'posSession.location', 'user:id,name'])
            ->where('number', $number)
            ->firstOrFail();

        if ($vendorId !== null) {
            abort_unless($order->subOrders->contains('vendor_id', $vendorId), 403);
        }

        if ($request->boolean('pdf')) {
            $pdf = Pdf::loadView('pos::pdf.receipt', [
                'order' => $order,
                'siteName' => (string) setting('general.site_name', config('app.name', 'NIX eCommerce')),
            ]);

            return $pdf->stream($order->number.'-receipt.pdf');
        }

        $page = $this->isVendorPanel() ? 'Pos::Vendor/Receipt' : 'Pos::Admin/Receipt';

        return Inertia::render($page, [
            'order' => (new OrderDetailResource($order))->resolve($request),
        ]);
    }
}
