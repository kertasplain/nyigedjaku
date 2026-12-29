<?php

namespace App\Http\Requests\Admin;

use App\Services\RoleService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('superadmin') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => RoleService::normalizeRoleName((string) $this->input('name')),
            'permissions' => array_values((array) $this->input('permissions', [])),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'min:3',
                'max:60',
                'regex:/^[a-z][a-z0-9_]*$/',
                Rule::notIn(['superadmin']),
                Rule::unique('roles', 'name')->where('guard_name', 'web'),
            ],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(array_keys(RoleService::PERMISSION_OPTIONS))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama role wajib diisi.',
            'name.min' => 'Nama role minimal 3 karakter.',
            'name.regex' => 'Nama role harus diawali huruf dan hanya boleh mengandung huruf, angka, spasi, atau garis bawah.',
            'name.not_in' => 'Nama role superadmin tidak dapat digunakan.',
            'name.unique' => 'Role dengan nama tersebut sudah ada.',
        ];
    }
}
