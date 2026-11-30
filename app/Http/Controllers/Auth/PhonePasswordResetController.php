<?php

namespace App\Http\Controllers\Auth;

use App\Enums\OtpChannel;
use App\Enums\OtpPurpose;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\PhonePasswordResetRequest;
use App\Models\User;
use App\Services\Access\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class PhonePasswordResetController extends Controller
{
    public function __construct(protected OtpService $otpService) {}

    public function send(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:30', 'exists:users,phone'],
        ]);

        $user = User::where('phone', $data['phone'])->first();

        $this->otpService->send(
            $data['phone'],
            OtpChannel::Sms,
            OtpPurpose::PasswordReset,
            $user,
            $request->ip(),
        );

        return back()->with('success', __('Password reset code sent to your phone.'));
    }

    public function reset(PhonePasswordResetRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $this->otpService->verify($data['phone'], $data['code'], OtpPurpose::PasswordReset);

        $user = User::where('phone', $data['phone'])->firstOrFail();
        $user->forceFill(['password' => Hash::make($data['password'])])->save();

        return redirect()->route('login')->with('success', __('Your password has been reset.'));
    }
}
