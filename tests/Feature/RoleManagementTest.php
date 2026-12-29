<?php

use App\Models\User;
use App\Services\RoleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    app(RoleService::class)->ensureSystemPermissions();
    Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'kasubbag_umpeg', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'petugas_layanan', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'kabid_perpustakaan', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'petugas_lapangan', 'guard_name' => 'web']);
});

it('restricts role management strictly to superadmin', function () {
    $this->get(route('admin.roles.index'))->assertRedirect('/login');

    foreach (['kasubbag_umpeg', 'petugas_layanan', 'kabid_perpustakaan', 'petugas_lapangan'] as $role) {
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('admin.roles.index'))
            ->assertForbidden();

        $this->actingAs($user)
            ->post(route('admin.roles.store'), ['name' => 'Role Ilegal'])
            ->assertForbidden();
    }
});

it('allows superadmin to create custom role, assign it to staff, update permissions, and enforce access', function () {
    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole('superadmin');

    $this->actingAs($admin);

    // Create custom role with reports.view and visits.verify (should auto-include visits.view)
    $this->post(route('admin.roles.store'), [
        'name' => 'Kepala Seksi Layanan',
        'permissions' => ['reports.view', 'visits.verify'],
    ])->assertRedirect(route('admin.roles.index'))
        ->assertSessionHasNoErrors();

    $customRole = Role::where('name', 'kepala_seksi_layanan')->firstOrFail();
    expect($customRole->hasPermissionTo('reports.view'))->toBeTrue();
    expect($customRole->hasPermissionTo('visits.verify'))->toBeTrue();
    expect($customRole->hasPermissionTo('visits.view'))->toBeTrue();

    // Assign new custom role via /admin/petugas
    $this->post(route('admin.petugas.store'), [
        'name' => 'Bu Dewi',
        'email' => 'dewi@dispuspa.test',
        'phone' => '081233334444',
        'role' => 'kepala_seksi_layanan',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'is_active' => 1,
    ])->assertRedirect(route('admin.petugas.index'))
        ->assertSessionHasNoErrors();

    $customUser = User::where('email', 'dewi@dispuspa.test')->firstOrFail();
    expect($customUser->hasRole('kepala_seksi_layanan'))->toBeTrue();
    expect($customUser->roleLabel())->toBe('Kepala Seksi Layanan');

    // Custom role user can access granted routes, denied on ungranted routes
    $this->actingAs($customUser);
    $this->get(route('admin.visits.index'))->assertOk()->assertSee('Verifikasi Jadwal Kunjungan');
    $this->get(route('admin.reports.index'))->assertOk();
    $this->get(route('admin.bookings.index'))->assertForbidden();
    $this->get(route('admin.roles.index'))->assertForbidden();

    // Cannot delete role while still assigned to a user
    $this->actingAs($admin);
    $this->delete(route('admin.roles.destroy', $customRole))
        ->assertSessionHas('error');
    expect(Role::where('name', 'kepala_seksi_layanan')->exists())->toBeTrue();

    // Cannot delete system role
    $systemRole = Role::where('name', 'petugas_layanan')->firstOrFail();
    $this->delete(route('admin.roles.destroy', $systemRole))
        ->assertSessionHas('error');
    expect(Role::where('name', 'petugas_layanan')->exists())->toBeTrue();

    // Update custom role permissions
    $this->put(route('admin.roles.update', $customRole), [
        'name' => 'Kasi Arsip',
        'permissions' => ['reports.view'],
    ])->assertRedirect(route('admin.roles.index'))
        ->assertSessionHasNoErrors();

    $customRole->refresh();
    expect($customRole->name)->toBe('kasi_arsip');
    expect($customRole->hasPermissionTo('reports.view'))->toBeTrue();
    expect($customRole->hasPermissionTo('visits.verify'))->toBeFalse();

    // Reassign user to petugas_lapangan, then delete custom role cleanly
    $customUser->syncRoles(['petugas_lapangan']);
    $this->delete(route('admin.roles.destroy', $customRole))
        ->assertRedirect(route('admin.roles.index'))
        ->assertSessionHas('success');
    expect(Role::where('name', 'kasi_arsip')->exists())->toBeFalse();
});
