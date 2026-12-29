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

it('redirects guests away from internal routes', function () {
    $this->get('/admin')->assertRedirect('/login');
    $this->get('/admin/rooms')->assertRedirect('/login');
    $this->get('/pencatatan')->assertRedirect('/login');
});

it('forbids satpam from accessing superadmin routes', function () {
    $satpam = User::factory()->create(['is_active' => true]);
    $satpam->assignRole('satpam');

    $this->actingAs($satpam);

    $this->get('/admin')->assertForbidden();
    $this->get('/admin/rooms')->assertForbidden();
    $this->get('/admin/bookings')->assertForbidden();
    $this->get('/admin/notifications')->assertForbidden();
    $this->get('/admin/satpam')->assertForbidden();
    $this->get('/pencatatan')->assertOk();
});

it('allows superadmin to access both admin and pencatatan routes', function () {
    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole('superadmin');

    $this->actingAs($admin);

    $this->get('/admin')->assertOk();
    $this->get('/admin/rooms')->assertOk();
    $this->get('/admin/bookings')->assertOk();
    $this->get('/admin/visits')->assertOk();
    $this->get('/admin/blackout-dates')->assertOk();
    $this->get('/admin/testimonials')->assertOk();
    $this->get('/admin/faqs')->assertOk();
    $this->get('/admin/satpam')->assertOk();
    $this->get('/admin/notifications')->assertOk();
    $this->get('/admin/reports')->assertOk();
    $this->get('/pencatatan')->assertOk();
});

it('logs out deactivated users on protected routes', function () {
    $user = User::factory()->create(['is_active' => false]);
    $user->assignRole('satpam');

    $this->actingAs($user)
        ->get('/pencatatan')
        ->assertRedirect('/login');

    $this->assertGuest();
});
