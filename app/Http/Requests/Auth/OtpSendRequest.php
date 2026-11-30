<?php

namespace App\Http\Requests\Auth;

use App\Enums\OtpChannel;
use App\Enums\OtpPurpose;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OtpSendRequest extends FormRequest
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
        return [
            'destination' => ['required', 'string', 'max:191'],
            'channel' => ['required', 'string', Rule::enum(OtpChannel::class)],
            'purpose' => ['required', 'string', Rule::enum(OtpPurpose::class)],
        ];
    }
}
