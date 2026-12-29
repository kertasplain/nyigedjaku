<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'satpam', 'guard_name' => 'web']);
});

it('renders the blade login screen', function () {
    $this->get('/login')->assertOk()->assertSee('Panel Internal DISPUSPA');
});

it('redirects superadmin to admin dashboard after login', function () {
    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole('superadmin');

    $this->post('/login', [
        'email' => $admin->email,
        'password' => 'password',
    ])->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($admin);
    $this->get('/dashboard')->assertRedirect(route('admin.dashboard'));
});

it('redirects satpam to pencatatan after login', function () {
    $satpam = User::factory()->create(['is_active' => true]);
    $satpam->assignRole('satpam');

    $this->post('/login', [
        'email' => $satpam->email,
        'password' => 'password',
    ])->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($satpam);
    $this->get('/dashboard')->assertRedirect(route('pencatatan.index'));
});

it('prevents inactive users from authenticating', function () {
    $inactive = User::factory()->create(['is_active' => false]);
    $inactive->assignRole('satpam');

    $this->post('/login', [
        'email' => $inactive->email,
        'password' => 'password',
    ]);

    $this->assertGuest();
});
