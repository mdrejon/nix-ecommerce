<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\Panel;
use App\Enums\UserStatus;
use App\Enums\VendorMemberRole;
use App\Enums\VendorStatus;
use App\Events\Vendors\VendorRegistered;
use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\Access\SellerSignupRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class SellerSignupController extends Controller
{
    public function create(): Response|RedirectResponse
    {
        if (! config('fortify.registration.seller')) {
            return redirect()->route('login')->with('error', __('Seller registration is currently closed.'));
        }

        return Inertia::render('Storefront/Auth/SellerSignup');
    }

    public function store(SellerSignupRequest $request): RedirectResponse
    {
        $data = $request->validated();

        [$user, $vendorId] = DB::transaction(function () use ($data): array {
            $user = User::create([
                'name' => trim($data['f_name'].' '.$data['l_name']),
                'email' => strtolower($data['email']),
                'phone' => $data['phone'],
                'password' => Hash::make($data['password']),
                'status' => UserStatus::Active,
            ]);

            Role::firstOrCreate(
                ['name' => 'vendor', 'guard_name' => 'web'],
                ['display_name' => 'Vendor', 'panel' => Panel::Vendor, 'is_system' => true],
            );
            $user->assignRole('vendor');

            $baseSlug = Str::slug($data['shop_name']) ?: 'shop';
            $slug = $baseSlug;
            $counter = 2;
            while (DB::table('vendors')->where('slug', $slug)->exists()) {
                $slug = "{$baseSlug}-{$counter}";
                $counter++;
            }

            $now = now();
            $vendorId = DB::table('vendors')->insertGetId([
                'name' => $data['shop_name'],
                'slug' => $slug,
                'email' => strtolower($data['email']),
                'phone' => $data['phone'],
                'address' => $data['address'],
                'country_id' => $data['country_id'] ?? null,
                'state_id' => $data['state_id'] ?? null,
                'city_id' => $data['city_id'] ?? null,
                'city_name' => $data['city_name'] ?? null,
                'zip' => $data['post_code'] ?? null,
                'status' => VendorStatus::Pending->value,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('vendor_user')->insert([
                'vendor_id' => $vendorId,
                'user_id' => $user->id,
                'role' => VendorMemberRole::Owner->value,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            return [$user, $vendorId];
        });

        event(new VendorRegistered($vendorId, $user->id));

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('vendor.dashboard')
            ->with('info', __('Your seller account has been created and is pending admin approval.'));
    }
}
