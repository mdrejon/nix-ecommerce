<?php

namespace App\Http\Requests\Admin\Marketing;

use App\Enums\PopupFrequency;
use App\Enums\PopupPosition;
use App\Enums\PopupType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\CMS\Services\HtmlSanitizerService;

class PopupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('pages')) {
            $this->merge(['pages' => ['*']]);
        }

        if ($this->input('delay_seconds') === null) {
            $this->merge(['delay_seconds' => 3]);
        }

        if ($this->filled('content') && class_exists(HtmlSanitizerService::class)) {
            $this->merge([
                'content' => app(HtmlSanitizerService::class)->clean((string) $this->input('content')),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::enum(PopupType::class)],
            'title' => ['nullable', 'string', 'max:191'],
            'content' => ['nullable', 'string'],
            'image_id' => ['nullable', 'integer', 'exists:media,id'],
            'logo_id' => ['nullable', 'integer', 'exists:media,id'],
            'button_title' => ['nullable', 'string', 'max:100'],
            'button_link' => ['nullable', 'string', 'max:500'],
            'page_link' => ['nullable', 'string', 'max:500'],
            'pages' => ['nullable', 'array'],
            'pages.*' => ['string', 'max:50'],
            'position' => ['required', Rule::enum(PopupPosition::class)],
            'width' => ['nullable', 'integer', 'min:100', 'max:2000'],
            'height' => ['nullable', 'integer', 'min:100', 'max:2000'],
            'delay_seconds' => ['nullable', 'integer', 'min:0', 'max:3600'],
            'frequency' => ['required', Rule::enum(PopupFrequency::class)],
            'login_enabled' => ['boolean'],
            'design' => ['nullable', 'array'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['boolean'],
        ];
    }
}
