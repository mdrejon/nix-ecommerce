<?php

namespace Modules\MediaManager\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\MediaManager\Services\MediaService;

class StoreMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $maxKb = (int) setting('media.max_upload_kb', 5120);
        $mimes = implode(',', MediaService::ALLOWED_EXTENSIONS);

        return [
            'file' => ['required_without:files', 'file', "mimes:{$mimes}", "max:{$maxKb}"],
            'files' => ['required_without:file', 'array', 'min:1'],
            'files.*' => ['file', "mimes:{$mimes}", "max:{$maxKb}"],
        ];
    }
}
