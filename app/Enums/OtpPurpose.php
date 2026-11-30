<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum OtpPurpose: string
{
    use HasOptions;

    case VerifyEmail = 'verify_email';
    case VerifyPhone = 'verify_phone';
    case Login = 'login';
    case PasswordReset = 'password_reset';
    case ChangeEmail = 'change_email';
    case ChangePhone = 'change_phone';

    public function label(): string
    {
        return match ($this) {
            self::VerifyEmail => __('Verify Email'),
            self::VerifyPhone => __('Verify Phone'),
            self::Login => __('Login'),
            self::PasswordReset => __('Password Reset'),
            self::ChangeEmail => __('Change Email'),
            self::ChangePhone => __('Change Phone'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::VerifyEmail, self::VerifyPhone => 'info',
            self::Login => 'primary',
            self::PasswordReset => 'warning',
            self::ChangeEmail, self::ChangePhone => 'secondary',
        };
    }
}
