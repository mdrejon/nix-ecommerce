<?php

namespace App\Http\Requests\Admin\Access;

use App\Enums\Panel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->isMethod('POST')
            ? ($this->user()?->can('roles.create') ?? false)
            : ($this->user()?->can('roles.edit') ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $role = $this->route('role');

        return [
            'name' => ['required', 'string', 'max:80', 'alpha_dash', Rule::unique('roles', 'name')->ignore($role)],
            'display_name' => ['required', 'string', 'max:100'],
            'panel' => ['required', Rule::enum(Panel::class)],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ];
    }
}
