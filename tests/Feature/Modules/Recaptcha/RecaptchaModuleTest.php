<?php

namespace Tests\Feature\Modules\Recaptcha;

use App\Enums\FormType;
use App\Enums\FormVisibility;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;
use Modules\FormBuilder\Models\Form;
use Tests\TestCase;

class RecaptchaModuleTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');

        $this->customer = User::factory()->create([
            'email' => 'buyer@example.test',
            'password' => bcrypt('password123'),
        ]);
        $this->customer->assignRole('customer');
    }

    public function test_recaptcha_settings_storefront_prop_and_v3_token_enforcement(): void
    {
        // 1. Admin saves reCAPTCHA config (secret encrypted in settings table)
        $this->actingAs($this->admin)
            ->put(route('admin.settings.recaptcha.update'), [
                'enabled' => true,
                'site_key' => 'site-key-123',
                'secret_key' => 'secret-key-xyz',
                'score_threshold' => 0.5,
                'enabled_forms' => ['login', 'register', 'seller_signup', 'contact'],
            ])
            ->assertRedirect();

        $secretRow = Setting::query()
            ->where('group', 'recaptcha')
            ->where('key', 'secret_key')
            ->firstOrFail();
        $this->assertTrue((bool) $secretRow->is_encrypted);

        auth()->logout();

        // 2. Exposes settings.recaptcha_site_key to the storefront
        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Storefront/Home')
                ->where('settings.recaptcha_site_key', 'site-key-123')
            );

        // 3. Missing token blocks protected forms (login & contact form)
        $contactForm = Form::query()->create([
            'name' => 'Contact Us',
            'slug' => 'contact-us',
            'type' => FormType::Custom,
            'visibility' => FormVisibility::Public,
            'fields' => [
                ['name' => 'message', 'label' => 'Message', 'type' => 'textarea', 'required' => true],
            ],
            'is_active' => true,
        ]);

        $this->post('/login', [
            'email' => 'buyer@example.test',
            'password' => 'password123',
        ])->assertSessionHasErrors('recaptcha_token');

        $this->postJson(route('forms.submit', $contactForm->slug), [
            'message' => 'Hello!',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['recaptcha_token']);

        // 4. Low score (0.2 < 0.5 threshold) blocks, high score (0.9 >= 0.5) allows via mocked siteverify API
        Http::fake([
            'https://www.google.com/recaptcha/api/siteverify' => fn ($request) => Http::response([
                'success' => true,
                'score' => $request['response'] === 'good-score-token' ? 0.9 : 0.2,
                'action' => 'submit',
            ], 200),
        ]);

        $this->post('/seller/sign-up', [
            'name' => 'Seller Guy',
            'email' => 'seller@example.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'shop_name' => 'Seller Shop',
            'recaptcha_token' => 'low-score-token',
        ])->assertSessionHasErrors('recaptcha_token');

        // 5. High score (0.9 >= 0.5 threshold) allows request through
        $this->postJson(route('forms.submit', $contactForm->slug), [
            'message' => 'Legitimate inquiry',
            'recaptcha_token' => 'good-score-token',
        ])->assertCreated();

        // 6. Disabling 'login' from enabled_forms bypasses reCAPTCHA on login
        $this->actingAs($this->admin)
            ->put(route('admin.settings.recaptcha.update'), [
                'enabled' => true,
                'site_key' => 'site-key-123',
                'score_threshold' => 0.5,
                'enabled_forms' => ['contact'],
            ])
            ->assertRedirect();

        auth()->logout();

        $this->post('/login', [
            'email' => 'buyer@example.test',
            'password' => 'password123',
        ])->assertRedirect();

        $this->assertAuthenticatedAs($this->customer);
    }
}
