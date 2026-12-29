<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndUserSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $superadminRole = Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);
        $satpamRole = Role::firstOrCreate(['name' => 'satpam', 'guard_name' => 'web']);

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

        $satpam = User::firstOrCreate(
            ['email' => 'satpam@dispuspa.magelangkab.go.id'],
            [
                'name' => 'Petugas Satpam DISPUSPA',
                'password' => Hash::make('password'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        $satpam->syncRoles([$satpamRole]);
    }
}
