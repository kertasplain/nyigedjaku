<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSatpamRequest;
use App\Http\Requests\Admin\UpdateSatpamRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class SatpamUserController extends Controller
{
    public function index(): View
    {
        $users = User::role('satpam')
            ->orderBy('name')
            ->paginate(15);

        return view('admin.satpam.index', compact('users'));
    }

    public function create(): View
    {
        return view('admin.satpam.create', ['user' => new User(['is_active' => true])]);
    }

    public function store(StoreSatpamRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'is_active' => $validated['is_active'],
            'email_verified_at' => now(),
        ]);

        Role::firstOrCreate(['name' => 'satpam', 'guard_name' => 'web']);
        $user->assignRole('satpam');

        return redirect()
            ->route('admin.satpam.index')
            ->with('success', 'Akun petugas satpam berhasil dibuat.');
    }

    public function edit(User $satpam): View
    {
        abort_unless($satpam->hasRole('satpam'), 404);

        return view('admin.satpam.edit', ['user' => $satpam]);
    }

    public function update(UpdateSatpamRequest $request, User $satpam): RedirectResponse
    {
        abort_unless($satpam->hasRole('satpam'), 404);

        $validated = $request->validated();
        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'is_active' => $validated['is_active'],
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $satpam->update($payload);

        return redirect()
            ->route('admin.satpam.index')
            ->with('success', 'Akun petugas satpam berhasil diperbarui.');
    }

    public function destroy(User $satpam): RedirectResponse
    {
        abort_unless($satpam->hasRole('satpam'), 404);

        $satpam->delete();

        return redirect()
            ->route('admin.satpam.index')
            ->with('success', 'Akun petugas satpam berhasil dihapus.');
    }
}
