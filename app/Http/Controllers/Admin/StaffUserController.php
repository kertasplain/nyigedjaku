<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreStaffRequest;
use App\Http\Requests\Admin\UpdateStaffRequest;
use App\Models\User;
use App\Services\WhatsAppService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class StaffUserController extends Controller
{
    /**
     * @var array<string, string>
     */
    public const ROLE_OPTIONS = [
        'petugas_lapangan' => 'Petugas Lapangan',
        'kasubbag_umpeg' => 'Kasubbag Umpeg',
        'kabid_perpustakaan' => 'Kabid Perpustakaan',
    ];

    public function index(): View
    {
        $users = User::role(array_keys(self::ROLE_OPTIONS))
            ->with('roles')
            ->orderBy('name')
            ->paginate(15);

        return view('admin.petugas.index', [
            'users' => $users,
            'roleOptions' => self::ROLE_OPTIONS,
        ]);
    }

    public function create(): View
    {
        return view('admin.petugas.create', [
            'user' => new User(['is_active' => true]),
            'roleOptions' => self::ROLE_OPTIONS,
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
        abort_unless($petugas->hasAnyRole(array_keys(self::ROLE_OPTIONS)), 404);

        return view('admin.petugas.edit', [
            'user' => $petugas,
            'roleOptions' => self::ROLE_OPTIONS,
            'selectedRole' => $petugas->roles->first()?->name ?? 'petugas_lapangan',
        ]);
    }

    public function update(UpdateStaffRequest $request, User $petugas, WhatsAppService $whatsAppService): RedirectResponse
    {
        abort_unless($petugas->hasAnyRole(array_keys(self::ROLE_OPTIONS)), 404);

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
        abort_unless($petugas->hasAnyRole(array_keys(self::ROLE_OPTIONS)), 404);

        $petugas->delete();

        return redirect()
            ->route('admin.petugas.index')
            ->with('success', 'Akun petugas berhasil dihapus.');
    }
}
