<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class PhonePasswordResetRequest extends FormRequest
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
            'phone' => ['required', 'string', 'max:30', 'exists:users,phone'],
            'code' => ['required', 'string', 'digits:6'],
            'password' => ['required', 'string', Password::default(), 'confirmed'],
        ];
    }
}
