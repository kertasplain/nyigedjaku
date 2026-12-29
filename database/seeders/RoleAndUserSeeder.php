<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\RoleService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndUserSeeder extends Seeder
{
    public function run(): void
    {
        $roleService = app(RoleService::class);
        $roleService->ensureSystemPermissions();

        $superadminRole = Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);
        $csRole = Role::firstOrCreate(['name' => 'cs', 'guard_name' => 'web']);
        $kasubbagRole = Role::firstOrCreate(['name' => 'kasubbag_umpeg', 'guard_name' => 'web']);
        $petugasLayananRole = Role::firstOrCreate(['name' => 'petugas_layanan', 'guard_name' => 'web']);
        $kabidRole = Role::firstOrCreate(['name' => 'kabid_perpustakaan', 'guard_name' => 'web']);
        $petugasRole = Role::firstOrCreate(['name' => 'petugas_lapangan', 'guard_name' => 'web']);

        // Sync default permissions on each non-superadmin system role.
        foreach (RoleService::DEFAULT_ROLE_PERMISSIONS as $roleName => $permissions) {
            $role = Role::where('name', $roleName)->where('guard_name', 'web')->first();
            $role?->syncPermissions($permissions);
        }

        // Migrate any legacy 'satpam' role/users cleanly to 'petugas_lapangan'.
        $legacySatpamRole = Role::where('name', 'satpam')->where('guard_name', 'web')->first();
        if ($legacySatpamRole) {
            User::role('satpam')->get()->each(function (User $user) use ($petugasRole): void {
                $user->syncRoles([$petugasRole]);
            });
            $legacySatpamRole->delete();
        }

        $superadmin = User::firstOrCreate(
            ['email' => 'superadmin@dispuspa.magelangkab.go.id'],
            [
                'name' => 'Superadmin DISPUSPA',
                'password' => Hash::make('password'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        $superadmin->syncRoles([$superadminRole]);

        $csUser = User::firstOrCreate(
            ['email' => 'cs@dispuspa.magelangkab.go.id'],
            [
                'name' => 'Customer Service DISPUSPA',
                'password' => Hash::make('password'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        $csUser->syncRoles([$csRole]);

        $kasubbag = User::firstOrCreate(
            ['email' => 'kasubbag.umpeg@dispuspa.magelangkab.go.id'],
            [
                'name' => 'Kasubbag Umpeg DISPUSPA',
                'password' => Hash::make('password'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        $kasubbag->syncRoles([$kasubbagRole]);

        $petugasLayanan = User::firstOrCreate(
            ['email' => 'petugas.layanan@dispuspa.magelangkab.go.id'],
            [
                'name' => 'Petugas Layanan DISPUSPA',
                'password' => Hash::make('password'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        $petugasLayanan->syncRoles([$petugasLayananRole]);

        $kabid = User::firstOrCreate(
            ['email' => 'kabid.perpustakaan@dispuspa.magelangkab.go.id'],
            [
                'name' => 'Kabid Perpustakaan DISPUSPA',
                'password' => Hash::make('password'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        $kabid->syncRoles([$kabidRole]);

        // Migrate legacy satpam default account if present.
        $legacySatpamUser = User::where('email', 'satpam@dispuspa.magelangkab.go.id')->first();
        $newPetugasExists = User::where('email', 'petugas.lapangan@dispuspa.magelangkab.go.id')->exists();

        if ($legacySatpamUser && ! $newPetugasExists) {
            $legacySatpamUser->update([
                'name' => 'Petugas Lapangan DISPUSPA',
                'email' => 'petugas.lapangan@dispuspa.magelangkab.go.id',
                'is_active' => true,
            ]);
            $legacySatpamUser->syncRoles([$petugasRole]);
        } else {
            if ($legacySatpamUser && $newPetugasExists) {
                $legacySatpamUser->update(['name' => 'Petugas Lapangan DISPUSPA']);
                $legacySatpamUser->syncRoles([$petugasRole]);
            }

            $petugas = User::firstOrCreate(
                ['email' => 'petugas.lapangan@dispuspa.magelangkab.go.id'],
                [
                    'name' => 'Petugas Lapangan DISPUSPA',
                    'password' => Hash::make('password'),
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );
            $petugas->syncRoles([$petugasRole]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
