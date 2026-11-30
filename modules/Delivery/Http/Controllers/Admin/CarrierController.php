<?php

namespace Modules\Delivery\Http\Controllers\Admin;

use App\Enums\Gender;
use App\Enums\LicenseStatus;
use App\Http\Controllers\Controller;
use App\Models\Vendor;
use App\Support\Tables\TableQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Delivery\Http\Resources\DeliveryManResource;
use Modules\Delivery\Models\DeliveryMan;
use Modules\Delivery\Services\DeliveryService;

class CarrierController extends Controller
{
    public function __construct(protected DeliveryService $delivery) {}

    public function index(Request $request): Response
    {
        $this->authorizeAdmin($request, 'delivery.view');

        $query = DeliveryMan::query()
            ->with(['user', 'vendor'])
            ->withCount('assignments');

        $paginator = TableQuery::for($query, $request)
            ->search(['user.name', 'user.email', 'user.phone', 'license_number'])
            ->sortable(['id', 'license_status', 'is_active', 'created_at'], 'id', 'desc')
            ->filters(['license_status', 'is_active', 'vendor_id'])
            ->paginate();

        return Inertia::render('Delivery::Admin/Carriers/Index', [
            'items' => DeliveryManResource::collection($paginator),
            'filters' => $request->only(['search', 'sort', 'direction', 'per_page', 'filter']),
            'options' => [
                'license_statuses' => LicenseStatus::options(),
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorizeAdmin($request, 'delivery.manage');

        return Inertia::render('Delivery::Admin/Carriers/Form', [
            'item' => null,
            'options' => $this->formOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeAdmin($request, 'delivery.manage');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:191', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'gender' => ['nullable', Rule::enum(Gender::class)],
            'password' => ['required', 'string', 'min:8'],
            'vendor_id' => ['nullable', 'integer', 'exists:vendors,id'],
            'address' => ['nullable', 'string', 'max:255'],
            'license_number' => ['nullable', 'string', 'max:100'],
            'license_status' => ['nullable', Rule::enum(LicenseStatus::class)],
            'commission_flat' => ['nullable', 'numeric', 'min:0'],
            'commission_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $this->delivery->createDeliveryMan($validated);

        return redirect()
            ->route('admin.delivery.carriers.index')
            ->with('success', __('Delivery man created.'));
    }

    public function edit(Request $request, DeliveryMan $carrier): Response
    {
        $this->authorizeAdmin($request, 'delivery.manage');
        $carrier->load(['user', 'vendor']);

        return Inertia::render('Delivery::Admin/Carriers/Form', [
            'item' => DeliveryManResource::make($carrier)->resolve($request),
            'options' => $this->formOptions(),
        ]);
    }

    public function update(Request $request, DeliveryMan $carrier): RedirectResponse
    {
        $this->authorizeAdmin($request, 'delivery.manage');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:191', Rule::unique('users', 'email')->ignore($carrier->user_id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'gender' => ['nullable', Rule::enum(Gender::class)],
            'password' => ['nullable', 'string', 'min:8'],
            'vendor_id' => ['nullable', 'integer', 'exists:vendors,id'],
            'address' => ['nullable', 'string', 'max:255'],
            'license_number' => ['nullable', 'string', 'max:100'],
            'license_status' => ['nullable', Rule::enum(LicenseStatus::class)],
            'commission_flat' => ['nullable', 'numeric', 'min:0'],
            'commission_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $this->delivery->updateDeliveryMan($carrier, $validated);

        return redirect()
            ->route('admin.delivery.carriers.index')
            ->with('success', __('Delivery man updated.'));
    }

    public function destroy(Request $request, DeliveryMan $carrier): RedirectResponse
    {
        $this->authorizeAdmin($request, 'delivery.manage');

        if ($carrier->assignments()->exists()) {
            throw ValidationException::withMessages([
                'carrier' => __('Cannot delete a delivery man with existing assignments.'),
            ]);
        }

        $carrier->delete();

        return redirect()
            ->route('admin.delivery.carriers.index')
            ->with('success', __('Delivery man deleted.'));
    }

    protected function authorizeAdmin(Request $request, string $permission): void
    {
        $user = $request->user();
        abort_unless($user !== null && ($user->hasAnyRole(['super-admin', 'admin']) || $user->can($permission)), 403);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formOptions(): array
    {
        return [
            'vendors' => Vendor::query()->orderBy('name')->get(['id', 'name']),
            'license_statuses' => LicenseStatus::options(),
            'genders' => Gender::options(),
        ];
    }
}
