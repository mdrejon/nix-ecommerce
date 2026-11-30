<?php

namespace Modules\FormBuilder\Database\Seeders;

use App\Enums\FormType;
use App\Enums\FormVisibility;
use Illuminate\Database\Seeder;
use Modules\FormBuilder\Models\Form;

class FormBuilderSeeder extends Seeder
{
    public function run(): void
    {
        Form::query()->firstOrCreate(
            ['slug' => 'vendor-kyc'],
            [
                'name' => 'Vendor KYC Verification',
                'type' => FormType::KycVendor,
                'visibility' => FormVisibility::Vendor,
                'allows_edit' => true,
                'is_active' => true,
                'fields' => [
                    [
                        'key' => 'business_name',
                        'label' => 'Legal Business Name',
                        'type' => 'text',
                        'required' => true,
                        'options' => [],
                        'placeholder' => 'Registered business name',
                        'help' => 'Must match your trade license or tax registration.',
                        'width' => 'half',
                    ],
                    [
                        'key' => 'tax_id',
                        'label' => 'Tax / BIN Number',
                        'type' => 'text',
                        'required' => true,
                        'options' => [],
                        'placeholder' => 'TIN / BIN',
                        'help' => '',
                        'width' => 'half',
                    ],
                    [
                        'key' => 'id_type',
                        'label' => 'Document Type',
                        'type' => 'select',
                        'required' => true,
                        'options' => ['national_id', 'passport', 'trade_license'],
                        'placeholder' => '',
                        'help' => '',
                        'width' => 'half',
                    ],
                    [
                        'key' => 'document_image',
                        'label' => 'Identity / License Scan',
                        'type' => 'image',
                        'required' => true,
                        'options' => [],
                        'placeholder' => '',
                        'help' => 'Clear photo or scan (max 5 MB).',
                        'width' => 'full',
                    ],
                ],
                'settings' => ['success_message' => 'Your KYC documents have been submitted for review.'],
            ],
        );

        Form::query()->firstOrCreate(
            ['slug' => 'contact-us'],
            [
                'name' => 'Contact Us',
                'type' => FormType::Contact,
                'visibility' => FormVisibility::Public,
                'allows_edit' => false,
                'is_active' => true,
                'fields' => [
                    [
                        'key' => 'name',
                        'label' => 'Your Name',
                        'type' => 'text',
                        'required' => true,
                        'options' => [],
                        'placeholder' => 'John Doe',
                        'help' => '',
                        'width' => 'half',
                    ],
                    [
                        'key' => 'email',
                        'label' => 'Email Address',
                        'type' => 'email',
                        'required' => true,
                        'options' => [],
                        'placeholder' => 'you@example.com',
                        'help' => '',
                        'width' => 'half',
                    ],
                    [
                        'key' => 'message',
                        'label' => 'Message',
                        'type' => 'textarea',
                        'required' => true,
                        'options' => [],
                        'placeholder' => 'How can we help?',
                        'help' => '',
                        'width' => 'full',
                    ],
                ],
                'settings' => ['success_message' => 'Thank you for contacting us.'],
            ],
        );
    }
}
