<?php

namespace App\Http\Requests\Storefront\Access;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class SellerSignupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) config('fortify.registration.seller');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'f_name' => ['required', 'string', 'max:75'],
            'l_name' => ['required', 'string', 'max:75'],
            'email' => ['required', 'string', 'email', 'max:191', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:30', 'unique:users,phone'],
            'address' => ['required', 'string', 'max:255'],
            'country_id' => ['nullable', 'integer', 'exists:countries,id'],
            'state_id' => ['nullable', 'integer', 'exists:states,id'],
            'city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'city_name' => ['nullable', 'string', 'max:100'],
            'post_code' => ['nullable', 'string', 'max:20'],
            'shop_name' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string', Password::default(), 'confirmed'],
        ];
    }
}
