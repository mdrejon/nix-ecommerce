<?php

namespace App\Http\Controllers\Vendor;

use App\Enums\UserStatus;
use App\Enums\VendorMemberRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Vendor\StaffRequest;
use App\Models\User;
use App\Models\Vendor;
use App\Support\Permissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class StaffController extends Controller
{
    public function index(Request $request): Response
    {
        $vendorRef = $request->user()?->currentVendor();
        abort_if($vendorRef === null, 403);

        $vendor = Vendor::query()->findOrFail($vendorRef->id);
        $staff = $vendor->staff()
            ->with('permissions:id,name')
            ->get()
            ->map(fn (User $member): array => [
                'id' => $member->id,
                'name' => $member->name,
                'email' => $member->email,
                'phone' => $member->phone,
                'status' => $member->status?->value,
                'permissions' => $member->getAllPermissions()->pluck('name')->values()->all(),
            ]);

        return Inertia::render('Vendor/Staff/Index', [
            'staff' => $staff,
            'availablePermissions' => array_values(array_filter(
                Permissions::all(),
                fn (string $perm): bool => str_starts_with($perm, 'vendor.'),
            )),
        ]);
    }

    public function store(StaffRequest $request): RedirectResponse
    {
        $vendorRef = $request->user()?->currentVendor();
        abort_if($vendorRef === null, 403);

        $data = $request->validated();

        DB::transaction(function () use ($vendorRef, $data): void {
            $user = User::query()->where('email', $data['email'])->first();

            if ($user === null) {
                $user = User::query()->create([
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'phone' => $data['phone'] ?? null,
                    'password' => Hash::make(Str::random(16)),
                    'status' => UserStatus::Active,
                ]);
            }

            if (! $user->hasAnyRole(['vendor', 'vendor-staff'])) {
                $user->assignRole('vendor-staff');
            }

            if (array_key_exists('permissions', $data)) {
                $user->syncPermissions($data['permissions'] ?? []);
            }

            DB::table('vendor_user')->updateOrInsert(
                ['vendor_id' => $vendorRef->id, 'user_id' => $user->id],
                [
                    'role' => VendorMemberRole::Staff->value,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            );
        });

        return back()->with('success', 'Staff member added.');
    }

    public function update(StaffRequest $request, User $user): RedirectResponse
    {
        $vendorRef = $request->user()?->currentVendor();
        abort_if($vendorRef === null, 403);

        $pivot = DB::table('vendor_user')
            ->where('vendor_id', $vendorRef->id)
            ->where('user_id', $user->id)
            ->first();

        abort_if($pivot === null || $pivot->role !== VendorMemberRole::Staff->value, 403);

        $user->syncPermissions($request->validated('permissions') ?? []);

        return back()->with('success', 'Staff permissions updated.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $vendorRef = $request->user()?->currentVendor();
        abort_if($vendorRef === null, 403);

        $pivot = DB::table('vendor_user')
            ->where('vendor_id', $vendorRef->id)
            ->where('user_id', $user->id)
            ->first();

        abort_if($pivot === null, 404);

        if ($pivot->role === VendorMemberRole::Owner->value) {
            return back()->withErrors(['staff' => 'Shop owner cannot be removed.']);
        }

        DB::table('vendor_user')
            ->where('vendor_id', $vendorRef->id)
            ->where('user_id', $user->id)
            ->delete();

        return back()->with('success', 'Staff member removed.');
    }
}
