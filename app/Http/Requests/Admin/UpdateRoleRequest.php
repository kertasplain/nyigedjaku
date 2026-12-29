<?php

namespace App\Http\Requests\Admin;

use App\Services\RoleService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class UpdateRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('superadmin') ?? false;
    }

    protected function prepareForValidation(): void
    {
        /** @var Role|null $role */
        $role = $this->route('role');
        $name = ($role && RoleService::isSystemRole($role->name))
            ? $role->name
            : RoleService::normalizeRoleName((string) $this->input('name'));

        $this->merge([
            'name' => $name,
            'permissions' => array_values((array) $this->input('permissions', [])),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $roleId = $this->route('role')?->id ?? $this->route('role');

        return [
            'name' => [
                'required',
                'string',
                'min:3',
                'max:60',
                'regex:/^[a-z][a-z0-9_]*$/',
                Rule::notIn(['superadmin']),
                Rule::unique('roles', 'name')->where('guard_name', 'web')->ignore($roleId),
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
