<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRoleRequest;
use App\Http\Requests\Admin\UpdateRoleRequest;
use App\Services\RoleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function __construct(private readonly RoleService $roleService) {}

    public function index(): View
    {
        $this->roleService->ensureSystemPermissions();

        $roles = Role::query()
            ->where('guard_name', 'web')
            ->with('permissions')
            ->withCount('users')
            ->orderBy('id')
            ->get();

        return view('admin.roles.index', [
            'roles' => $roles,
            'permissionOptions' => RoleService::PERMISSION_OPTIONS,
        ]);
    }

    public function create(): View
    {
        return view('admin.roles.create', [
            'role' => new Role,
            'permissionOptions' => RoleService::PERMISSION_OPTIONS,
            'selectedPermissions' => [],
            'isSystemRole' => false,
        ]);
    }

    public function store(StoreRoleRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $role = $this->roleService->createRole($validated['name'], $validated['permissions'] ?? []);

        return redirect()
            ->route('admin.roles.index')
            ->with('success', 'Role '.RoleService::labelFor($role->name).' berhasil ditambahkan.');
    }

    public function edit(Role $role): View
    {
        abort_if($role->name === 'superadmin', 403, 'Role superadmin tidak dapat diubah.');

        $role->load('permissions');

        return view('admin.roles.edit', [
            'role' => $role,
            'permissionOptions' => RoleService::PERMISSION_OPTIONS,
            'selectedPermissions' => $role->permissions->pluck('name')->all(),
            'isSystemRole' => RoleService::isSystemRole($role->name),
        ]);
    }

    public function update(UpdateRoleRequest $request, Role $role): RedirectResponse
    {
        abort_if($role->name === 'superadmin', 403, 'Role superadmin tidak dapat diubah.');

        $validated = $request->validated();
        $updated = $this->roleService->updateRole(
            $role,
            $validated['name'] ?? null,
            $validated['permissions'] ?? []
        );

        return redirect()
            ->route('admin.roles.index')
            ->with('success', 'Role '.RoleService::labelFor($updated->name).' berhasil diperbarui.');
    }

    public function destroy(Role $role): RedirectResponse
    {
        abort_if($role->name === 'superadmin', 403, 'Role superadmin tidak dapat dihapus.');

        try {
            $label = RoleService::labelFor($role->name);
            $this->roleService->deleteRole($role);
        } catch (ValidationException $exception) {
            return back()->with('error', collect($exception->errors())->flatten()->first());
        }

        return redirect()
            ->route('admin.roles.index')
            ->with('success', "Role {$label} berhasil dihapus.");
    }
}
