<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'cs', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'kasubbag_umpeg', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'petugas_layanan', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'kabid_perpustakaan', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'petugas_lapangan', 'guard_name' => 'web']);
});

it('renders the blade login screen without satpam wording and with working theme toggle scope', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee('Panel Internal DISPUSPA')
        ->assertSee('Petugas')
        ->assertDontSee('Satpam')
        ->assertSee('<body x-data', false)
        ->assertSee('$store.theme.toggle()', false)
        ->assertSee('dark:bg-slate-900', false)
        ->assertSee('dark:bg-slate-800', false);
});

it('redirects each role to its designated home page after login', function () {
    $cases = [
        ['role' => 'superadmin', 'route' => 'admin.dashboard'],
        ['role' => 'cs', 'route' => 'admin.submission-links.index'],
        ['role' => 'kasubbag_umpeg', 'route' => 'admin.bookings.index'],
        ['role' => 'petugas_layanan', 'route' => 'admin.visits.index'],
        ['role' => 'kabid_perpustakaan', 'route' => 'admin.visits.index'],
        ['role' => 'petugas_lapangan', 'route' => 'pencatatan.index'],
    ];

    foreach ($cases as $case) {
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole($case['role']);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
        $this->get('/dashboard')->assertRedirect(route($case['route']));
        $this->post('/logout');
    }
});

it('prevents inactive users from authenticating', function () {
    $inactive = User::factory()->create(['is_active' => false]);
    $inactive->assignRole('petugas_lapangan');

    $this->post('/login', [
        'email' => $inactive->email,
        'password' => 'password',
    ]);

    $this->assertGuest();
});
