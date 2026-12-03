<?php

namespace App\Actions\Fortify;

use App\Enums\OtpChannel;
use App\Enums\OtpPurpose;
use App\Enums\Panel;
use App\Enums\UserStatus;
use App\Models\Role;
use App\Models\User;
use App\Services\Access\OtpService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Validate and create a newly registered customer user.
     *
     * @param  array<string, mixed>  $input
     */
    public function create(array $input): User
    {
        abort_unless(config('fortify.registration.customer'), 403, __('New account registration is currently closed.'));

        Validator::make($input, [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'required_without:phone', 'string', 'email', 'max:191', 'unique:users,email'],
            'phone' => ['nullable', 'required_without:email', 'string', 'max:30', 'unique:users,phone'],
            'password' => $this->passwordRules(),
        ])->validate();

        $user = User::create([
            'name' => $input['name'],
            'email' => isset($input['email']) && $input['email'] !== '' ? strtolower((string) $input['email']) : null,
            'phone' => isset($input['phone']) && $input['phone'] !== '' ? (string) $input['phone'] : null,
            'password' => Hash::make((string) $input['password']),
            'status' => UserStatus::Active,
        ]);

        Role::firstOrCreate(
            ['name' => 'customer', 'guard_name' => 'web'],
            ['display_name' => 'Customer', 'panel' => Panel::Storefront, 'is_system' => true],
        );
        $user->assignRole('customer');

        $verifyWith = (string) (setting('auth.verify_with') ?? setting('verification.method', 'none'));

        if ($verifyWith === 'email' && $user->email !== null) {
            $user->sendEmailVerificationNotification();
        } elseif (in_array($verifyWith, ['phone', 'otp'], true)) {
            $destination = $user->phone ?? $user->email;
            $channel = $user->phone !== null ? OtpChannel::Sms : OtpChannel::Email;
            $purpose = $user->phone !== null ? OtpPurpose::VerifyPhone : OtpPurpose::VerifyEmail;

            if ($destination !== null) {
                app(OtpService::class)->send($destination, $channel, $purpose, $user);
            }
        }

        return $user;
    }
}
