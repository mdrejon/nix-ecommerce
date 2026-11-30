<?php

namespace App\Services\Access;

use App\Enums\OtpChannel;
use App\Enums\OtpPurpose;
use App\Models\OtpCode;
use App\Models\User;
use App\Services\Notifications\SmsManager;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class OtpService
{
    public const int EXPIRY_MINUTES = 10;

    public const int MAX_ATTEMPTS = 5;

    public function __construct(protected SmsManager $sms) {}

    /**
     * Generate, store, and dispatch a 6-digit OTP code with 1/min and 5/hour rate limits.
     */
    public function send(
        string $destination,
        OtpChannel $channel,
        OtpPurpose $purpose,
        ?User $user = null,
        ?string $ip = null,
    ): OtpCode {
        $normalized = strtolower(trim($destination));
        $minuteKey = "otp:minute:{$normalized}";
        $hourKey = "otp:hour:{$normalized}";

        if (RateLimiter::tooManyAttempts($minuteKey, 1)) {
            $seconds = RateLimiter::availableIn($minuteKey);

            throw ValidationException::withMessages([
                'destination' => [__('Please wait :seconds seconds before requesting another code.', ['seconds' => $seconds])],
            ]);
        }

        if (RateLimiter::tooManyAttempts($hourKey, 5)) {
            throw ValidationException::withMessages([
                'destination' => [__('Too many verification code requests. Please try again later.')],
            ]);
        }

        RateLimiter::hit($minuteKey, 60);
        RateLimiter::hit($hourKey, 3600);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $otp = OtpCode::create([
            'user_id' => $user?->id,
            'channel' => $channel,
            'destination' => $normalized,
            'purpose' => $purpose,
            'code_hash' => Hash::make($code),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(self::EXPIRY_MINUTES),
            'ip' => $ip,
        ]);

        $message = __('Your verification code is :code. It expires in :minutes minutes.', [
            'code' => $code,
            'minutes' => self::EXPIRY_MINUTES,
        ]);

        if ($channel === OtpChannel::Sms) {
            $this->sms->send($normalized, $message);
        } else {
            Mail::raw($message, static function ($mail) use ($normalized): void {
                $mail->to($normalized)->subject(__('Verification Code'));
            });
        }

        return $otp;
    }

    /**
     * Verify a 6-digit OTP code for the given destination and purpose.
     */
    public function verify(string $destination, string $code, OtpPurpose $purpose): OtpCode
    {
        $normalized = strtolower(trim($destination));

        $otp = OtpCode::query()
            ->where('destination', $normalized)
            ->where('purpose', $purpose->value)
            ->whereNull('used_at')
            ->latest('id')
            ->first();

        if ($otp === null || $otp->isExpired()) {
            throw ValidationException::withMessages([
                'code' => [__('The verification code is invalid or has expired.')],
            ]);
        }

        if ($otp->attempts >= self::MAX_ATTEMPTS) {
            throw ValidationException::withMessages([
                'code' => [__('Maximum verification attempts exceeded. Please request a new code.')],
            ]);
        }

        $otp->increment('attempts');

        if (! Hash::check($code, $otp->code_hash)) {
            throw ValidationException::withMessages([
                'code' => [__('The verification code is incorrect.')],
            ]);
        }

        $otp->forceFill(['used_at' => now()])->save();

        if ($otp->user !== null) {
            if ($purpose === OtpPurpose::VerifyEmail && $otp->user->email_verified_at === null) {
                $otp->user->forceFill(['email_verified_at' => now()])->save();
            }

            if ($purpose === OtpPurpose::VerifyPhone && $otp->user->phone_verified_at === null) {
                $otp->user->forceFill(['phone_verified_at' => now()])->save();
            }
        }

        return $otp;
    }
}
