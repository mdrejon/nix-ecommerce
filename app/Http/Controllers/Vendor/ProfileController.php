<?php

namespace App\Http\Controllers\Vendor;

use App\Enums\OtpChannel;
use App\Enums\OtpPurpose;
use App\Http\Controllers\Controller;
use App\Http\Requests\Vendor\ProfileRequest;
use App\Http\Resources\Vendors\VendorResource;
use App\Models\Vendor;
use App\Services\Access\OtpService;
use App\Support\Settings\SettingsRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;
use Modules\GeoLocale\Models\Country;

class ProfileController extends Controller
{
    public function __construct(
        protected SettingsRepository $settings,
        protected OtpService $otp,
    ) {}

    public function edit(Request $request): Response
    {
        $vendorRef = $request->user()?->currentVendor();
        abort_if($vendorRef === null, 403);

        $vendor = Vendor::query()->with(['logo', 'cover', 'owner'])->findOrFail($vendorRef->id);

        return Inertia::render('Vendor/Profile/Edit', [
            'vendor' => new VendorResource($vendor),
            'shopSettings' => $this->settings->group('shop', vendorId: $vendor->id),
            'options' => [
                'countries' => Country::query()->active()->orderBy('name')->get(['id', 'name', 'iso2']),
            ],
        ]);
    }

    public function update(ProfileRequest $request): RedirectResponse
    {
        $vendorRef = $request->user()?->currentVendor();
        abort_if($vendorRef === null, 403);

        $vendor = Vendor::query()->findOrFail($vendorRef->id);
        $data = $request->validated();

        $shopData = Arr::only($data, ['vacation_mode', 'policies']);
        $vendorData = Arr::except($data, ['vacation_mode', 'policies']);

        $vendor->update($vendorData);

        if (array_key_exists('vacation_mode', $shopData)) {
            $this->settings->set('shop.vacation_mode', (bool) $shopData['vacation_mode'], vendorId: $vendor->id);
        }

        if (array_key_exists('policies', $shopData)) {
            $this->settings->set('shop.policies', $shopData['policies'] ?? [], vendorId: $vendor->id);
        }

        return back()->with('success', 'Shop profile updated.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('success', 'Password updated.');
    }

    public function updateContact(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'channel' => ['required', Rule::in(['email', 'sms'])],
            'destination' => [
                'required',
                'string',
                'max:191',
                $request->input('channel') === 'email'
                    ? Rule::unique('users', 'email')->ignore($user->id)
                    : Rule::unique('users', 'phone')->ignore($user->id),
            ],
            'code' => ['required', 'string', 'size:6'],
        ]);

        $purpose = $validated['channel'] === 'email'
            ? OtpPurpose::ChangeEmail
            : OtpPurpose::ChangePhone;

        $verified = $this->otp->verify(
            OtpChannel::from($validated['channel']),
            $validated['destination'],
            $purpose,
            $validated['code'],
        );

        if (! $verified) {
            return back()->withErrors(['code' => 'Invalid or expired verification code.']);
        }

        if ($validated['channel'] === 'email') {
            $user->forceFill(['email' => $validated['destination'], 'email_verified_at' => now()])->save();
        } else {
            $user->forceFill(['phone' => $validated['destination'], 'phone_verified_at' => now()])->save();
        }

        return back()->with('success', 'Account contact updated.');
    }
}
