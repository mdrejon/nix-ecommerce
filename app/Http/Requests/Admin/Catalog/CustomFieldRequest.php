<?php

namespace App\Http\Requests\Admin\Catalog;

use App\Enums\CustomFieldEntity;
use App\Enums\CustomFieldType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CustomFieldRequest extends FormRequest
{
    /**
     * Safe validation rule tokens permitted in admin-configured custom fields.
     *
     * @var list<string>
     */
    private const ALLOWED_RULES = [
        'required',
        'nullable',
        'string',
        'numeric',
        'integer',
        'boolean',
        'email',
        'url',
        'date',
    ];

    public function authorize(): bool
    {
        return $this->user()?->can('settings.edit') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $field = $this->route('customField');
        $entity = (string) $this->input('entity', '');

        return [
            'entity' => ['required', Rule::enum(CustomFieldEntity::class)],
            'name' => ['required', 'string', 'max:100'],
            'key' => [
                'required',
                'string',
                'max:100',
                'alpha_dash',
                Rule::unique('custom_fields', 'key')
                    ->where('entity', $entity)
                    ->ignore($field),
            ],
            'type' => ['required', Rule::enum(CustomFieldType::class)],
            'options' => ['nullable', 'array'],
            'options.*.value' => ['required', 'string', 'max:100'],
            'options.*.label' => ['required', 'string', 'max:100'],
            'default_value' => ['nullable', 'string', 'max:1000'],
            'rules' => [
                'nullable',
                'string',
                'max:255',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value === null || $value === '') {
                        return;
                    }

                    foreach (explode('|', (string) $value) as $token) {
                        $token = trim($token);
                        if ($token === '') {
                            continue;
                        }

                        if (in_array($token, self::ALLOWED_RULES, true)) {
                            continue;
                        }

                        if (preg_match('/^(min|max):\d+$/', $token) === 1 || preg_match('/^in:[a-zA-Z0-9_,.-]+$/', $token) === 1) {
                            continue;
                        }

                        $fail("Validation rule token [{$token}] is not in the allow-list.");

                        return;
                    }
                },
            ],
            'access' => ['nullable', 'array'],
            'show_in' => ['nullable', 'array'],
            'is_active' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
