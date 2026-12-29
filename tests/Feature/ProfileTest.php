<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'kasubbag_umpeg', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'petugas_layanan', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'kabid_perpustakaan', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'petugas_lapangan', 'guard_name' => 'web']);
});

it('redirects guests away from profile and password routes', function () {
    $this->get(route('profile.edit'))->assertRedirect('/login');
    $this->put(route('profile.update'), [])->assertRedirect('/login');
    $this->put(route('profile.password.update'), [])->assertRedirect('/login');
});

it('allows every authenticated active role to access the profile page', function () {
    foreach (['superadmin', 'kasubbag_umpeg', 'petugas_layanan', 'kabid_perpustakaan', 'petugas_lapangan'] as $role) {
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Informasi Profil')
            ->assertSee('Ubah Password')
            ->assertSee($user->email);
    }
});

it('updates user profile, normalizes phone, enforces unique email, and ignores privilege escalation fields', function () {
    $other = User::factory()->create(['email' => 'taken@dispuspa.test', 'is_active' => true]);
    $user = User::factory()->create([
        'name' => 'Petugas Lama',
        'email' => 'lama@dispuspa.test',
        'phone' => null,
        'is_active' => true,
    ]);
    $user->assignRole('petugas_lapangan');

    $this->actingAs($user);

    // Reject duplicate email
    $this->put(route('profile.update'), [
        'name' => 'Petugas Baru',
        'email' => $other->email,
        'phone' => '0812-3456-7890',
    ])->assertSessionHasErrors('email');

    // Update cleanly & attempt mass-assignment on is_active/role
    $this->put(route('profile.update'), [
        'name' => 'Petugas Baru',
        'email' => 'BARU@DISPUSPA.TEST',
        'phone' => '0812-3456-7890',
        'is_active' => false,
        'role' => 'superadmin',
    ])->assertRedirect(route('profile.edit'))
        ->assertSessionHas('success');

    $user->refresh();
    expect($user->name)->toBe('Petugas Baru');
    expect($user->email)->toBe('baru@dispuspa.test');
    expect($user->phone)->toBe('6281234567890');
    expect($user->is_active)->toBeTrue();
    expect($user->hasRole('superadmin'))->toBeFalse();
    expect($user->hasRole('petugas_lapangan'))->toBeTrue();
});

it('validates and updates the user password safely', function () {
    $user = User::factory()->create([
        'password' => Hash::make('oldpassword123'),
        'is_active' => true,
    ]);
    $user->assignRole('petugas_layanan');

    $this->actingAs($user);

    // Wrong current password
    $this->put(route('profile.password.update'), [
        'current_password' => 'wrongpassword',
        'password' => 'newpassword123',
        'password_confirmation' => 'newpassword123',
    ])->assertSessionHasErrors('current_password');

    // Reusing current password
    $this->put(route('profile.password.update'), [
        'current_password' => 'oldpassword123',
        'password' => 'oldpassword123',
        'password_confirmation' => 'oldpassword123',
    ])->assertSessionHasErrors('password');

    // Mismatched confirmation
    $this->put(route('profile.password.update'), [
        'current_password' => 'oldpassword123',
        'password' => 'newpassword123',
        'password_confirmation' => 'mismatch123',
    ])->assertSessionHasErrors('password');

    expect(Hash::check('oldpassword123', $user->refresh()->password))->toBeTrue();

    // Valid update
    $this->put(route('profile.password.update'), [
        'current_password' => 'oldpassword123',
        'password' => 'newpassword123',
        'password_confirmation' => 'newpassword123',
    ])->assertRedirect(route('profile.edit'))
        ->assertSessionHas('success');

    expect(Hash::check('newpassword123', $user->refresh()->password))->toBeTrue();

    // Confirm login works with new password
    $this->post('/logout');
    $this->post('/login', [
        'email' => $user->email,
        'password' => 'newpassword123',
    ])->assertRedirect('/dashboard');
    $this->assertAuthenticatedAs($user);
});

it('logs out deactivated users attempting to access profile routes', function () {
    $inactive = User::factory()->create(['is_active' => false]);
    $inactive->assignRole('petugas_lapangan');

    $this->actingAs($inactive)
        ->get(route('profile.edit'))
        ->assertRedirect('/login');

    $this->assertGuest();
});
