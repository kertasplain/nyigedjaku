<?php

namespace App\Services;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleService
{
    /**
     * @var array<string, string>
     */
    public const SYSTEM_ROLES = [
        'superadmin' => 'Superadmin',
        'cs' => 'Customer Service',
        'kasubbag_umpeg' => 'Kasubbag Umpeg',
        'petugas_layanan' => 'Petugas Layanan',
        'kabid_perpustakaan' => 'Kabid Perpustakaan',
        'petugas_lapangan' => 'Petugas Lapangan',
    ];

    /**
     * @var array<string, string>
     */
    public const PERMISSION_OPTIONS = [
        'submission_links.manage' => 'Generate & Kelola Link Formulir Pengajuan',
        'bookings.view' => 'Lihat Daftar & Surat Peminjaman Gedung',
        'bookings.verify' => 'Verifikasi Peminjaman Gedung (Setujui / Tolak / Batalkan)',
        'visits.view' => 'Lihat Daftar & Surat Jadwal Kunjungan',
        'visits.verify' => 'Verifikasi Jadwal Kunjungan (Setujui / Tolak / Batalkan)',
        'attendance.record' => 'Pencatatan Lapangan (Check-in / Check-out)',
        'reports.view' => 'Lihat Laporan & Rekap',
    ];

    /**
     * @var array<string, array<int, string>>
     */
    public const DEFAULT_ROLE_PERMISSIONS = [
        'cs' => ['submission_links.manage'],
        'kasubbag_umpeg' => ['bookings.view', 'bookings.verify'],
        'petugas_layanan' => ['visits.view', 'visits.verify'],
        'kabid_perpustakaan' => ['visits.view'],
        'petugas_lapangan' => ['attendance.record'],
    ];

    public function ensureSystemPermissions(): void
    {
        foreach (array_keys(self::PERMISSION_OPTIONS) as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public static function normalizeRoleName(string $raw): string
    {
        return Str::of($raw)
            ->trim()
            ->lower()
            ->replaceMatches('/[^a-z0-9]+/', '_')
            ->trim('_')
            ->toString();
    }

    public static function labelFor(string $roleName): string
    {
        return self::SYSTEM_ROLES[$roleName] ?? Str::headline($roleName);
    }

    public static function isSystemRole(string $roleName): bool
    {
        return array_key_exists($roleName, self::SYSTEM_ROLES);
    }

    /**
     * Return all assignable roles (excluding superadmin), system roles first then custom roles.
     *
     * @return array<string, string>
     */
    public function assignableRoleOptions(): array
    {
        $roleNames = Role::query()
            ->where('guard_name', 'web')
            ->where('name', '!=', 'superadmin')
            ->orderBy('name')
            ->pluck('name')
            ->all();

        $options = [];

        foreach (array_keys(self::SYSTEM_ROLES) as $systemRole) {
            if ($systemRole === 'superadmin') {
                continue;
            }
            if (in_array($systemRole, $roleNames, true)) {
                $options[$systemRole] = self::labelFor($systemRole);
            }
        }

        foreach ($roleNames as $name) {
            if (! isset($options[$name])) {
                $options[$name] = self::labelFor($name);
            }
        }

        return $options;
    }

    /**
     * @param  array<int, string>  $permissions
     * @return array<int, string>
     */
    public function expandImpliedPermissions(array $permissions): array
    {
        $allowed = array_keys(self::PERMISSION_OPTIONS);
        $filtered = array_values(array_intersect($permissions, $allowed));

        if (in_array('bookings.verify', $filtered, true) && ! in_array('bookings.view', $filtered, true)) {
            $filtered[] = 'bookings.view';
        }

        if (in_array('visits.verify', $filtered, true) && ! in_array('visits.view', $filtered, true)) {
            $filtered[] = 'visits.view';
        }

        return array_values(array_unique($filtered));
    }

    /**
     * @param  array<int, string>  $permissions
     */
    public function createRole(string $rawName, array $permissions): Role
    {
        $this->ensureSystemPermissions();

        $normalized = self::normalizeRoleName($rawName);
        $expanded = $this->expandImpliedPermissions($permissions);

        $role = Role::query()->create([
            'name' => $normalized,
            'guard_name' => 'web',
        ]);

        $role->syncPermissions($expanded);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $role->fresh('permissions');
    }

    /**
     * @param  array<int, string>  $permissions
     */
    public function updateRole(Role $role, ?string $rawName, array $permissions): Role
    {
        abort_if($role->name === 'superadmin', 403, 'Role superadmin tidak dapat diubah.');

        $this->ensureSystemPermissions();

        if (! self::isSystemRole($role->name) && $rawName !== null && $rawName !== '') {
            $role->update([
                'name' => self::normalizeRoleName($rawName),
            ]);
        }

        $role->syncPermissions($this->expandImpliedPermissions($permissions));
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $role->fresh('permissions');
    }

    /**
     * @throws ValidationException
     */
    public function deleteRole(Role $role): void
    {
        abort_if($role->name === 'superadmin', 403, 'Role superadmin tidak dapat dihapus.');

        if (self::isSystemRole($role->name)) {
            throw ValidationException::withMessages([
                'role' => 'Role bawaan sistem tidak dapat dihapus.',
            ]);
        }

        if ($role->users()->exists()) {
            throw ValidationException::withMessages([
                'role' => 'Role ini masih digunakan oleh akun petugas. Pindahkan role pengguna terlebih dahulu sebelum menghapus.',
            ]);
        }

        $role->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
