<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreStaffRequest;
use App\Http\Requests\Admin\UpdateStaffRequest;
use App\Models\User;
use App\Services\RoleService;
use App\Services\WhatsAppService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class StaffUserController extends Controller
{
    public function __construct(private readonly RoleService $roleService) {}

    public function index(): View
    {
        $users = User::query()
            ->whereDoesntHave('roles', fn ($q) => $q->where('name', 'superadmin'))
            ->with('roles')
            ->orderBy('name')
            ->paginate(15);

        return view('admin.petugas.index', [
            'users' => $users,
            'roleOptions' => $this->roleService->assignableRoleOptions(),
        ]);
    }

    public function create(): View
    {
        return view('admin.petugas.create', [
            'user' => new User(['is_active' => true]),
            'roleOptions' => $this->roleService->assignableRoleOptions(),
            'selectedRole' => 'petugas_lapangan',
        ]);
    }

    public function store(StoreStaffRequest $request, WhatsAppService $whatsAppService): RedirectResponse
    {
        $validated = $request->validated();
        $phone = $whatsAppService->normalizePhone($validated['phone'] ?? null);

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $phone !== '' ? $phone : null,
            'password' => Hash::make($validated['password']),
            'is_active' => $validated['is_active'],
            'email_verified_at' => now(),
        ]);

        Role::firstOrCreate(['name' => $validated['role'], 'guard_name' => 'web']);
        $user->syncRoles([$validated['role']]);

        return redirect()
            ->route('admin.petugas.index')
            ->with('success', 'Akun petugas berhasil dibuat.');
    }

    public function edit(User $petugas): View
    {
        abort_if($petugas->hasRole('superadmin'), 404);

        return view('admin.petugas.edit', [
            'user' => $petugas,
            'roleOptions' => $this->roleService->assignableRoleOptions(),
            'selectedRole' => $petugas->roles->first()?->name ?? 'petugas_lapangan',
        ]);
    }

    public function update(UpdateStaffRequest $request, User $petugas, WhatsAppService $whatsAppService): RedirectResponse
    {
        abort_if($petugas->hasRole('superadmin'), 404);

        $validated = $request->validated();
        $phone = $whatsAppService->normalizePhone($validated['phone'] ?? null);
        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $phone !== '' ? $phone : null,
            'is_active' => $validated['is_active'],
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $petugas->update($payload);

        Role::firstOrCreate(['name' => $validated['role'], 'guard_name' => 'web']);
        $petugas->syncRoles([$validated['role']]);

        return redirect()
            ->route('admin.petugas.index')
            ->with('success', 'Akun petugas berhasil diperbarui.');
    }

    public function destroy(User $petugas): RedirectResponse
    {
        abort_if($petugas->hasRole('superadmin'), 404);

        $petugas->delete();

        return redirect()
            ->route('admin.petugas.index')
            ->with('success', 'Akun petugas berhasil dihapus.');
    }
}
