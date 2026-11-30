<?php

namespace App\Http\Controllers\Account;

use App\Enums\Gender;
use App\Enums\OrderStatusType;
use App\Enums\OtpChannel;
use App\Enums\OtpPurpose;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Account\UpdateProfileRequest;
use App\Models\Order;
use App\Models\User;
use App\Services\Access\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Modules\MediaManager\Services\MediaService;

class ProfileController extends Controller
{
    public function __construct(
        protected MediaService $media,
        protected OtpService $otp,
    ) {}

    public function edit(Request $request): Response
    {
        $user = $request->user();
        abort_if($user === null, 403);
        $user->load('avatar:id,disk,directory,filename');

        return Inertia::render('Storefront/Account/Profile', [
            'profile' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'gender' => $user->gender?->value,
                'birthday' => $user->birthday?->format('Y-m-d'),
                'avatar_url' => $user->avatar?->url,
                'email_verified' => $user->email_verified_at !== null,
                'phone_verified' => $user->phone_verified_at !== null,
            ],
            'gender_options' => Gender::options(),
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $attributes = [
            'name' => $validated['name'],
            'gender' => $validated['gender'] ?? null,
            'birthday' => $validated['birthday'] ?? null,
        ];

        if ($request->hasFile('avatar')) {
            $uploaded = $this->media->store($request->file('avatar'), userId: $user->id);
            $attributes['avatar_id'] = $uploaded->id;
        }

        $user->forceFill($attributes)->save();

        return back()->with('success', __('Profile updated successfully.'));
    }

    public function editPassword(Request $request): Response
    {
        return Inertia::render('Storefront/Account/Password');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $validated = $request->validate([
            'current_password' => ['required', 'string', 'current_password:web'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user->forceFill([
            'password' => Hash::make((string) $validated['password']),
        ])->save();

        return back()->with('success', __('Password updated successfully.'));
    }

    public function sendContactOtp(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $validated = $request->validate([
            'type' => ['required', 'string', 'in:email,phone'],
            'destination' => ['required', 'string', 'max:191'],
        ]);

        $type = $validated['type'];
        $destination = trim((string) $validated['destination']);

        if ($type === 'email') {
            $request->validate([
                'destination' => ['email', Rule::unique(User::class, 'email')->ignore($user->id)],
            ]);
            $channel = OtpChannel::Email;
            $purpose = OtpPurpose::ChangeEmail;
        } else {
            $request->validate([
                'destination' => ['string', 'max:30', Rule::unique(User::class, 'phone')->ignore($user->id)],
            ]);
            $channel = OtpChannel::Sms;
            $purpose = OtpPurpose::ChangePhone;
        }

        $this->otp->send($destination, $channel, $purpose, $user, $request->ip());

        return back()->with('success', __('Verification code sent to your new :type.', ['type' => $type]));
    }

    public function updateContact(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $validated = $request->validate([
            'type' => ['required', 'string', 'in:email,phone'],
            'destination' => ['required', 'string', 'max:191'],
            'code' => ['required', 'string', 'max:10'],
        ]);

        $type = $validated['type'];
        $destination = trim((string) $validated['destination']);

        if ($type === 'email') {
            $request->validate([
                'destination' => ['email', Rule::unique(User::class, 'email')->ignore($user->id)],
            ]);

            $this->otp->verify($destination, (string) $validated['code'], OtpPurpose::ChangeEmail);

            $user->forceFill([
                'email' => strtolower($destination),
                'email_verified_at' => now(),
            ])->save();
        } else {
            $request->validate([
                'destination' => ['string', 'max:30', Rule::unique(User::class, 'phone')->ignore($user->id)],
            ]);

            $this->otp->verify($destination, (string) $validated['code'], OtpPurpose::ChangePhone);

            $user->forceFill([
                'phone' => $destination,
                'phone_verified_at' => now(),
            ])->save();
        }

        return back()->with('success', __('Contact information updated.'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $request->validate([
            'current_password' => ['required', 'string', 'current_password:web'],
        ]);

        $hasOpenOrders = Order::query()
            ->where('user_id', $user->id)
            ->whereHas('status', fn ($q) => $q->whereNotIn('type', [
                OrderStatusType::Delivered->value,
                OrderStatusType::Completed->value,
                OrderStatusType::Cancelled->value,
                OrderStatusType::Refunded->value,
                OrderStatusType::Failed->value,
            ]))
            ->exists();

        if ($hasOpenOrders) {
            throw ValidationException::withMessages([
                'account' => __('Your account cannot be deleted while you have open orders.'),
            ]);
        }

        DB::transaction(function () use ($user): void {
            $user->forceFill([
                'name' => 'Deleted User #'.$user->id,
                'email' => 'deleted_'.$user->id.'_'.time().'@deleted.local',
                'phone' => null,
                'gender' => null,
                'birthday' => null,
                'avatar_id' => null,
                'status' => UserStatus::Inactive,
            ])->save();

            $user->delete();
        });

        Auth::guard('web')->logout();
        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect()->route('home')->with('success', __('Your account has been deleted.'));
    }
}
