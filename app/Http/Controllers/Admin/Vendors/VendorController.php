<?php

namespace App\Http\Controllers\Admin\Vendors;

use App\Enums\UserStatus;
use App\Enums\VendorMemberRole;
use App\Enums\VendorStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Vendors\VendorRequest;
use App\Http\Resources\Vendors\VendorResource;
use App\Models\User;
use App\Models\Vendor;
use App\Notifications\Vendors\VendorStatusChangedNotification;
use App\Support\Tables\TableQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use Inertia\Response;
use Modules\GeoLocale\Models\Country;

class VendorController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('vendors.view'), 403);

        $vendors = TableQuery::for(Vendor::query()->with(['owner', 'logo']), $request)
            ->search(['name', 'formal_name', 'slug', 'email', 'phone'])
            ->filters(['status', 'is_featured', 'is_verified'])
            ->sortable(['id', 'name', 'status', 'rating_avg', 'products_count', 'created_at'], 'created_at', 'desc')
            ->paginate();

        return Inertia::render('Admin/Vendors/Index', [
            'items' => VendorResource::collection($vendors),
            'filters' => $request->only(['search', 'filter']),
            'statuses' => VendorStatus::options(),
        ]);
    }

    public function create(Request $request): Response
    {
        abort_unless($request->user()?->can('vendors.create'), 403);

        return Inertia::render('Admin/Vendors/Form', [
            'item' => null,
            'options' => $this->formOptions(),
        ]);
    }

    public function store(VendorRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $vendor = DB::transaction(function () use ($data): Vendor {
            if (! empty($data['owner_id'])) {
                $owner = User::query()->findOrFail((int) $data['owner_id']);
            } else {
                $owner = User::query()->create([
                    'name' => $data['owner_name'],
                    'email' => $data['owner_email'],
                    'phone' => $data['owner_phone'] ?? null,
                    'password' => Hash::make((string) $data['owner_password']),
                    'status' => UserStatus::Active,
                ]);
            }

            if (! $owner->hasRole('vendor')) {
                $owner->assignRole('vendor');
            }

            $vendorFields = Arr::except($data, ['owner_name', 'owner_email', 'owner_phone', 'owner_password', 'owner_id']);
            if ($vendorFields['status'] === VendorStatus::Active->value) {
                $vendorFields['approved_at'] = now();
            }

            $vendor = Vendor::query()->create($vendorFields);
            $vendor->users()->attach($owner->id, ['role' => VendorMemberRole::Owner->value]);

            return $vendor;
        });

        return redirect()->route('admin.vendors.edit', $vendor)->with('success', 'Vendor created.');
    }

    public function edit(Request $request, Vendor $vendor): Response
    {
        abort_unless($request->user()?->can('vendors.edit'), 403);

        $vendor->load(['owner', 'logo', 'cover']);

        return Inertia::render('Admin/Vendors/Form', [
            'item' => new VendorResource($vendor),
            'options' => $this->formOptions(),
        ]);
    }

    public function update(VendorRequest $request, Vendor $vendor): RedirectResponse
    {
        $data = Arr::except($request->validated(), ['owner_name', 'owner_email', 'owner_phone', 'owner_password', 'owner_id']);

        if ($data['status'] === VendorStatus::Active->value && $vendor->approved_at === null) {
            $data['approved_at'] = now();
        }

        $vendor->update($data);

        return back()->with('success', 'Vendor updated.');
    }

    public function approve(Request $request, Vendor $vendor): RedirectResponse
    {
        abort_unless($request->user()?->can('vendors.approve'), 403);

        $vendor->update([
            'status' => VendorStatus::Active,
            'approved_at' => $vendor->approved_at ?? now(),
        ]);

        $this->notifyOwner($vendor, VendorStatus::Active->value);

        return back()->with('success', 'Vendor approved.');
    }

    public function reject(Request $request, Vendor $vendor): RedirectResponse
    {
        abort_unless($request->user()?->can('vendors.approve'), 403);

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $vendor->update(['status' => VendorStatus::Rejected]);

        $this->notifyOwner($vendor, VendorStatus::Rejected->value, $validated['reason'] ?? null);

        return back()->with('success', 'Vendor rejected.');
    }

    public function suspend(Request $request, Vendor $vendor): RedirectResponse
    {
        abort_unless($request->user()?->can('vendors.approve'), 403);

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $vendor->update(['status' => VendorStatus::Suspended]);

        $this->notifyOwner($vendor, VendorStatus::Suspended->value, $validated['reason'] ?? null);

        return back()->with('success', 'Vendor suspended.');
    }

    public function destroy(Request $request, Vendor $vendor): RedirectResponse
    {
        abort_unless($request->user()?->can('vendors.delete'), 403);

        $vendor->delete();

        return redirect()->route('admin.vendors.index')->with('success', 'Vendor deleted.');
    }

    protected function notifyOwner(Vendor $vendor, string $status, ?string $reason = null): void
    {
        $owner = $vendor->ownerUser();
        if ($owner !== null) {
            Notification::send($owner, new VendorStatusChangedNotification($vendor, $status, $reason));
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function formOptions(): array
    {
        return [
            'statuses' => VendorStatus::options(),
            'countries' => Country::query()->active()->orderBy('name')->get(['id', 'name', 'iso2']),
        ];
    }
}
