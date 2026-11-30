<?php

namespace Tests\Feature\Access;

use App\Enums\OtpChannel;
use App\Enums\OtpPurpose;
use App\Models\OtpCode;
use App\Models\User;
use App\Services\Access\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OtpServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_otp_send_and_verify_marks_code_used_and_verifies_phone(): void
    {
        $user = User::factory()->create([
            'phone' => '+8801712345678',
            'phone_verified_at' => null,
        ]);

        $otp = OtpCode::create([
            'user_id' => $user->id,
            'channel' => OtpChannel::Sms,
            'destination' => '+8801712345678',
            'purpose' => OtpPurpose::VerifyPhone,
            'code_hash' => Hash::make('123456'),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(10),
        ]);

        $this->post('/otp/verify', [
            'destination' => '+8801712345678',
            'code' => '123456',
            'purpose' => OtpPurpose::VerifyPhone->value,
        ])->assertRedirect();

        $this->assertNotNull($otp->fresh()->used_at);
        $this->assertNotNull($user->fresh()->phone_verified_at);
    }

    public function test_otp_expires_after_ten_minutes(): void
    {
        OtpCode::create([
            'channel' => OtpChannel::Email,
            'destination' => 'expire@example.com',
            'purpose' => OtpPurpose::VerifyEmail,
            'code_hash' => Hash::make('654321'),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(10),
        ]);

        $this->travel(11)->minutes();

        $this->post('/otp/verify', [
            'destination' => 'expire@example.com',
            'code' => '654321',
            'purpose' => OtpPurpose::VerifyEmail->value,
        ])->assertSessionHasErrors('code');
    }

    public function test_otp_blocks_after_five_failed_attempts(): void
    {
        OtpCode::create([
            'channel' => OtpChannel::Sms,
            'destination' => '+8801900000000',
            'purpose' => OtpPurpose::Login,
            'code_hash' => Hash::make('111222'),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(10),
        ]);

        $service = app(OtpService::class);

        for ($i = 0; $i < 5; $i++) {
            try {
                $service->verify('+8801900000000', '999999', OtpPurpose::Login);
                $this->fail('Expected ValidationException on wrong OTP.');
            } catch (ValidationException) {
                // expected
            }
        }

        // Even the correct code is now blocked on the 6th attempt
        $this->expectException(ValidationException::class);
        $service->verify('+8801900000000', '111222', OtpPurpose::Login);
    }

    public function test_otp_send_is_rate_limited_to_one_per_minute(): void
    {
        $dest = 'ratelimit-otp@example.com';
        RateLimiter::clear("otp:minute:{$dest}");
        RateLimiter::clear("otp:hour:{$dest}");

        $this->postJson('/otp/send', [
            'destination' => $dest,
            'channel' => OtpChannel::Email->value,
            'purpose' => OtpPurpose::VerifyEmail->value,
        ])->assertOk();

        $this->postJson('/otp/send', [
            'destination' => $dest,
            'channel' => OtpChannel::Email->value,
            'purpose' => OtpPurpose::VerifyEmail->value,
        ])->assertStatus(422)->assertJsonValidationErrors('destination');
    }

    public function test_phone_password_reset_via_otp(): void
    {
        $user = User::factory()->create([
            'phone' => '+8801777777777',
            'password' => Hash::make('OldPassword1!'),
        ]);

        OtpCode::create([
            'user_id' => $user->id,
            'channel' => OtpChannel::Sms,
            'destination' => '+8801777777777',
            'purpose' => OtpPurpose::PasswordReset,
            'code_hash' => Hash::make('246810'),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(10),
        ]);

        $this->post('/reset-password/otp', [
            'phone' => '+8801777777777',
            'code' => '246810',
            'password' => 'NewPassword1!',
            'password_confirmation' => 'NewPassword1!',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('NewPassword1!', $user->fresh()->password));
    }
}
