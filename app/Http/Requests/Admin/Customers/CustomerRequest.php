<?php

namespace App\Http\Requests\Admin\Customers;

use App\Enums\UserStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class CustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if ($user === null) {
            return false;
        }

        if ($this->is('vendor/*')) {
            return $this->isMethod('POST')
                ? $user->can('vendor.customers.create')
                : $user->can('vendor.customers.edit');
        }

        return $this->isMethod('POST')
            ? $user->can('customers.create')
            : $user->can('customers.edit');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $target = $this->route('customer');
        $isCreate = $this->isMethod('POST');

        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($target)],
            'phone' => ['nullable', 'string', 'max:25', Rule::unique('users', 'phone')->ignore($target)],
            'password' => [$isCreate ? 'nullable' : 'nullable', 'string', Password::defaults()],
            'status' => ['nullable', Rule::enum(UserStatus::class)],
        ];
    }
}
