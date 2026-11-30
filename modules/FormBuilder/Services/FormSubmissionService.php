<?php

namespace Modules\FormBuilder\Services;

use App\Enums\FormType;
use App\Enums\SubmissionStatus;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Modules\FormBuilder\Models\Form;
use Modules\FormBuilder\Models\FormSubmission;
use Modules\MediaManager\Services\MediaService;

class FormSubmissionService
{
    public const array FIELD_TYPES = [
        'text',
        'textarea',
        'number',
        'email',
        'select',
        'radio',
        'checkbox',
        'date',
        'file',
        'image',
    ];

    public function __construct(protected MediaService $media) {}

    /**
     * Build dynamic Laravel validation rules from a Form's schema and validate the request.
     *
     * @return array<string, mixed>
     */
    public function validate(Form $form, Request $request): array
    {
        $rules = [];
        $attributes = [];

        foreach ($form->fields ?? [] as $field) {
            if (! is_array($field) || empty($field['key'])) {
                continue;
            }

            $key = (string) $field['key'];
            $type = (string) ($field['type'] ?? 'text');
            $required = (bool) ($field['required'] ?? false);
            $options = array_values(array_filter(array_map('strval', (array) ($field['options'] ?? []))));
            $attributes[$key] = (string) ($field['label'] ?? $key);

            $fieldRules = $required ? ['required'] : ['nullable'];

            match ($type) {
                'text', 'textarea' => array_push($fieldRules, 'string', 'max:5000'),
                'number' => array_push($fieldRules, 'numeric'),
                'email' => array_push($fieldRules, 'email', 'max:191'),
                'date' => array_push($fieldRules, 'date'),
                'select', 'radio' => $options !== []
                    ? array_push($fieldRules, 'string', Rule::in($options))
                    : array_push($fieldRules, 'string', 'max:255'),
                'checkbox' => $options !== []
                    ? array_push($fieldRules, 'array')
                    : array_push($fieldRules, 'boolean'),
                'file' => array_push($fieldRules, 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp,pdf,zip'),
                'image' => array_push($fieldRules, 'file', 'image', 'max:5120'),
                default => array_push($fieldRules, 'string', 'max:1000'),
            };

            if ($type === 'checkbox' && $required && $options === []) {
                $fieldRules = ['accepted'];
            }

            $rules[$key] = $fieldRules;

            if ($type === 'checkbox' && $options !== []) {
                $rules["{$key}.*"] = ['string', Rule::in($options)];
            }
        }

        return Validator::make($request->all(), $rules, [], $attributes)->validate();
    }

    public function submit(
        Form $form,
        Request $request,
        ?User $user = null,
        ?int $vendorId = null,
    ): FormSubmission {
        $validated = $this->validate($form, $request);
        $isKyc = in_array($form->type, [FormType::KycVendor, FormType::KycCustomer], true);
        $disk = $isKyc ? 'local' : 'public';

        return DB::transaction(function () use ($form, $request, $validated, $user, $vendorId, $disk, $isKyc): FormSubmission {
            $existing = null;
            if ($form->type === FormType::KycVendor && $vendorId !== null) {
                $existing = FormSubmission::query()
                    ->where('form_id', $form->id)
                    ->where('vendor_id', $vendorId)
                    ->latest('id')
                    ->first();
            } elseif ($form->type === FormType::KycCustomer && $user !== null) {
                $existing = FormSubmission::query()
                    ->where('form_id', $form->id)
                    ->where('user_id', $user->id)
                    ->latest('id')
                    ->first();
            }

            if ($existing !== null) {
                if ($existing->status === SubmissionStatus::Approved && ! $form->allows_edit) {
                    throw ValidationException::withMessages([
                        'form' => __('Your verification is already approved and cannot be modified.'),
                    ]);
                }

                if ($existing->status === SubmissionStatus::Pending && ! $form->allows_edit) {
                    throw ValidationException::withMessages([
                        'form' => __('Your submission is currently under review.'),
                    ]);
                }
            }

            $storedData = [];
            $mediaIds = [];

            foreach ($form->fields ?? [] as $field) {
                if (! is_array($field) || empty($field['key'])) {
                    continue;
                }

                $key = (string) $field['key'];
                $type = (string) ($field['type'] ?? 'text');

                if (in_array($type, ['file', 'image'], true)) {
                    $file = $request->file($key);
                    if ($file instanceof UploadedFile) {
                        $media = $this->media->store($file, $vendorId, $user?->id, $disk);
                        $mediaIds[] = $media->id;
                        $storedData[$key] = [
                            'media_id' => $media->id,
                            'name' => $media->original_name,
                            'disk' => $disk,
                        ];
                    } elseif ($existing !== null && isset($existing->data[$key])) {
                        $storedData[$key] = $existing->data[$key];
                    }
                } else {
                    $storedData[$key] = $validated[$key] ?? null;
                }
            }

            if ($existing !== null) {
                $existing->forceFill([
                    'user_id' => $user?->id ?? $existing->user_id,
                    'data' => $storedData,
                    'status' => SubmissionStatus::Pending,
                    'reviewed_by' => null,
                    'reviewed_at' => null,
                    'note' => null,
                ])->save();

                if ($mediaIds !== []) {
                    $existing->attachMedia($mediaIds, 'attachments');
                }

                if ($isKyc && $form->type === FormType::KycVendor && $vendorId !== null) {
                    Vendor::query()->where('id', $vendorId)->update(['is_verified' => false]);
                }

                return $existing->fresh(['form', 'user', 'vendor', 'media']);
            }

            $submission = FormSubmission::query()->create([
                'form_id' => $form->id,
                'user_id' => $user?->id,
                'vendor_id' => $vendorId,
                'data' => $storedData,
                'status' => SubmissionStatus::Pending,
            ]);

            if ($mediaIds !== []) {
                $submission->attachMedia($mediaIds, 'attachments');
            }

            return $submission->fresh(['form', 'user', 'vendor', 'media']);
        });
    }

    public function review(
        FormSubmission $submission,
        User $reviewer,
        SubmissionStatus $status,
        ?string $note = null,
    ): FormSubmission {
        return DB::transaction(function () use ($submission, $reviewer, $status, $note): FormSubmission {
            $locked = FormSubmission::query()
                ->where('id', $submission->id)
                ->with('form')
                ->lockForUpdate()
                ->firstOrFail();

            $locked->forceFill([
                'status' => $status,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'note' => $note,
            ])->save();

            if ($locked->form?->type === FormType::KycVendor && $locked->vendor_id !== null) {
                Vendor::query()
                    ->where('id', $locked->vendor_id)
                    ->update(['is_verified' => $status === SubmissionStatus::Approved]);
            }

            return $locked->fresh(['form', 'user', 'vendor', 'reviewer']);
        });
    }
}
