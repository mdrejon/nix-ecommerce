<?php

namespace Tests\Feature\Modules\FormBuilder;

use App\Enums\FormType;
use App\Enums\FormVisibility;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\SubmissionStatus;
use App\Enums\TransactionType;
use App\Enums\WithdrawalMethodType;
use App\Models\User;
use App\Models\Vendor;
use App\Models\WithdrawalMethod;
use App\Services\Finance\WalletService;
use App\Support\Settings\SettingsRepository;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\FormBuilder\Database\Seeders\FormBuilderSeeder;
use Modules\FormBuilder\Models\Form;
use Modules\FormBuilder\Models\FormSubmission;
use Tests\TestCase;

class FormBuilderTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $vendorUser;

    protected User $customer;

    protected Vendor $vendor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            FormBuilderSeeder::class,
        ]);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');

        $this->vendorUser = User::factory()->create();
        $this->vendorUser->assignRole('vendor');

        $this->customer = User::factory()->create();
        $this->customer->assignRole('customer');

        $this->vendor = Vendor::query()->create([
            'name' => 'Verified Electronics',
            'slug' => 'verified-electronics',
            'email' => 'kyc-vendor@example.com',
            'status' => 'active',
            'is_verified' => false,
        ]);
        $this->vendor->users()->attach($this->vendorUser->id, ['role' => 'owner']);
    }

    public function test_dynamic_form_validation_and_public_submission_with_honeypot(): void
    {
        // Admin creates a custom dynamic form with mixed field types
        $this->actingAs($this->admin)->post(route('admin.forms.store'), [
            'name' => 'Partner Inquiry',
            'type' => FormType::Custom->value,
            'visibility' => FormVisibility::Public->value,
            'is_active' => true,
            'fields' => [
                ['key' => 'company', 'label' => 'Company', 'type' => 'text', 'required' => true],
                ['key' => 'contact_email', 'label' => 'Email', 'type' => 'email', 'required' => true],
                ['key' => 'team_size', 'label' => 'Team Size', 'type' => 'number', 'required' => true],
                ['key' => 'tier', 'label' => 'Tier', 'type' => 'select', 'required' => true, 'options' => ['gold', 'silver']],
            ],
        ])->assertRedirect();

        $form = Form::query()->where('slug', 'partner-inquiry')->firstOrFail();

        // Missing required fields + invalid email + invalid option + non-numeric fails dynamically
        $this->postJson(route('forms.submit', $form->slug), [
            'contact_email' => 'not-an-email',
            'team_size' => 'abc',
            'tier' => 'platinum',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['company', 'contact_email', 'team_size', 'tier']);

        // Honeypot tripped -> rejected & nothing saved
        $this->postJson(route('forms.submit', $form->slug), [
            'company' => 'Bot Corp',
            'contact_email' => 'bot@example.com',
            'team_size' => 10,
            'tier' => 'gold',
            '_hp' => 'i-am-a-bot',
        ])->assertUnprocessable();
        $this->assertSame(0, $form->submissions()->count());

        // Valid public submission succeeds
        $this->postJson(route('forms.submit', $form->slug), [
            'company' => 'Acme Ltd',
            'contact_email' => 'acme@example.com',
            'team_size' => 25,
            'tier' => 'gold',
        ])->assertCreated();

        $this->assertSame(1, $form->submissions()->count());

        // Non-admin cannot view submissions
        $this->actingAs($this->customer)->get(route('admin.forms.submissions.index'))->assertForbidden();
    }

    public function test_vendor_kyc_submission_private_files_approval_toggles_verified_and_unblocks_actions(): void
    {
        Storage::fake('local');

        app(SettingsRepository::class)->set('vendor.kyc_required', true);
        app(SettingsRepository::class)->set('withdrawal.min_amount', 50);

        app(WalletService::class)->credit(
            $this->vendor,
            500.0,
            TransactionType::Adjustment,
            'Initial balance',
        );

        $method = WithdrawalMethod::query()->create([
            'vendor_id' => $this->vendor->id,
            'type' => WithdrawalMethodType::Bank,
            'details' => ['bank_name' => 'DBBL', 'account_no' => '123456'],
            'is_default' => true,
        ]);

        // Unverified vendor is blocked from publishing products and requesting withdrawals when KYC required
        $this->actingAs($this->vendorUser)
            ->post(route('vendor.products.store'), [
                'name' => 'Unverified Laptop',
                'type' => ProductType::Simple->value,
                'regular_price' => 1000,
                'manage_stock' => true,
                'stock_qty' => 5,
                'status' => ProductStatus::Published->value,
            ])
            ->assertSessionHasErrors('status');

        $this->actingAs($this->vendorUser)
            ->post(route('vendor.withdrawals.store'), [
                'withdrawal_method_id' => $method->id,
                'amount' => 100,
            ])
            ->assertSessionHasErrors('amount');

        // Vendor submits KYC with private image upload
        $this->actingAs($this->vendorUser)
            ->post(route('vendor.kyc.submit'), [
                'business_name' => 'Verified Electronics Ltd',
                'tax_id' => 'TIN-889900',
                'id_type' => 'trade_license',
                'document_image' => UploadedFile::fake()->image('license.jpg'),
            ])
            ->assertRedirect();

        $submission = FormSubmission::query()->where('vendor_id', $this->vendor->id)->firstOrFail();
        $this->assertSame(SubmissionStatus::Pending, $submission->status);
        $this->assertSame('local', $submission->data['document_image']['disk']);
        $mediaId = $submission->data['document_image']['media_id'];

        // Admin can download private KYC file
        $this->actingAs($this->admin)
            ->get(route('admin.forms.submissions.file', [$submission, $mediaId]))
            ->assertOk();

        // Admin rejects first -> vendor can resubmit
        $this->actingAs($this->admin)
            ->post(route('admin.forms.submissions.review', $submission), [
                'status' => SubmissionStatus::Rejected->value,
                'note' => 'License blurry, please re-upload.',
            ])
            ->assertRedirect();

        $this->assertFalse($this->vendor->fresh()->is_verified);

        $this->actingAs($this->vendorUser)
            ->post(route('vendor.kyc.submit'), [
                'business_name' => 'Verified Electronics Ltd',
                'tax_id' => 'TIN-889900',
                'id_type' => 'trade_license',
                'document_image' => UploadedFile::fake()->image('license-clear.jpg'),
            ])
            ->assertRedirect();

        $this->assertSame(SubmissionStatus::Pending, $submission->fresh()->status);

        // Admin approves -> vendors.is_verified flips to true
        $this->actingAs($this->admin)
            ->post(route('admin.forms.submissions.review', $submission), [
                'status' => SubmissionStatus::Approved->value,
                'note' => 'Verified.',
            ])
            ->assertRedirect();

        $this->assertTrue($this->vendor->fresh()->is_verified);

        // Now verified vendor can publish product & request withdrawal
        $this->actingAs($this->vendorUser)
            ->post(route('vendor.products.store'), [
                'name' => 'Verified Laptop',
                'type' => ProductType::Simple->value,
                'regular_price' => 1000,
                'manage_stock' => true,
                'stock_qty' => 5,
                'status' => ProductStatus::Published->value,
            ])
            ->assertRedirect();

        $this->actingAs($this->vendorUser)
            ->post(route('vendor.withdrawals.store'), [
                'withdrawal_method_id' => $method->id,
                'amount' => 100,
            ])
            ->assertRedirect(route('vendor.withdrawals.index'));
    }
}
