<?php

use App\Models\SiteSetting;
use App\Models\User;
use App\Services\SiteSettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
    Cache::flush();
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    app(SiteSettingService::class)->forgetCache();

    Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'kasubbag_umpeg', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'petugas_layanan', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'kabid_perpustakaan', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'petugas_lapangan', 'guard_name' => 'web']);
});

it('restricts website settings access strictly to superadmin', function () {
    $this->get(route('admin.settings.edit'))->assertRedirect('/login');
    $this->put(route('admin.settings.update'), [])->assertRedirect('/login');

    foreach (['kasubbag_umpeg', 'petugas_layanan', 'kabid_perpustakaan', 'petugas_lapangan'] as $role) {
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('admin.settings.edit'))
            ->assertForbidden();

        $this->actingAs($user)
            ->put(route('admin.settings.update'), ['app_name' => 'Hacked'])
            ->assertForbidden();
    }
});

it('allows superadmin to update all website details including logo and renders them publicly', function () {
    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole('superadmin');

    $this->actingAs($admin);

    $this->get(route('admin.settings.edit'))
        ->assertOk()
        ->assertSee('Pengaturan Website');

    $payload = [
        'app_name' => 'SiPinjam Perpus',
        'app_tagline' => 'Booking Gedung & Wisata Literasi',
        'institution_full_name' => 'Dinas Perpustakaan Daerah Magelang',
        'app_url' => 'https://sipinjam.magelangkab.go.id',
        'address' => 'Jl. Soekarno Hatta No. 10, Mungkid',
        'contact_phone' => '0293-788123',
        'contact_email' => 'layanan@magelangkab.go.id',
        'operating_hours' => 'Senin - Jumat: 07.30 - 16.00 WIB',
        'hero_badge' => 'Portal Resmi Terbaru',
        'hero_title' => 'Sistem Reservasi Terpadu Baru',
        'hero_description' => 'Deskripsi banner baru untuk masyarakat.',
        'calendar_section_title' => 'Kalender Reservasi Baru',
        'calendar_section_subtitle' => 'Subjudul kalender baru.',
        'testimonial_section_title' => 'Kata Pengunjung Kami',
        'testimonial_section_subtitle' => 'Subjudul testimoni baru.',
        'faq_section_title' => 'Tanya Jawab Layanan',
        'faq_section_subtitle' => 'Subjudul FAQ baru.',
        'footer_note' => 'Catatan footer resmi terbaru.',
        'login_title' => 'Masuk Sistem SiPinjam',
        'login_subtitle' => 'Akses internal pegawai berwenang',
        'logo' => UploadedFile::fake()->image('logo-baru.png', 200, 200),
    ];

    $this->put(route('admin.settings.update'), $payload)
        ->assertRedirect(route('admin.settings.edit'))
        ->assertSessionHasNoErrors();

    $logoPath = SiteSetting::where('key', 'logo_path')->value('value');
    expect($logoPath)->toStartWith('branding/');
    Storage::disk('local')->assertExists($logoPath);

    // Public branding logo route serves the uploaded image
    $this->get(route('branding.logo'))->assertOk();

    // Cache stores plain array only (safe for Laravel 13 serializable_classes => false)
    app(SiteSettingService::class)->all();
    expect(Cache::get(SiteSettingService::CACHE_KEY))->toBeArray();

    // Internal panel shows new app_name & logo
    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('SiPinjam Perpus')
        ->assertSee(route('branding.logo'));

    // Public dashboard renders all updated fields
    $this->get(route('public.dashboard'))
        ->assertOk()
        ->assertSee('SiPinjam Perpus')
        ->assertSee('Booking Gedung &amp; Wisata Literasi', false)
        ->assertSee('Dinas Perpustakaan Daerah Magelang')
        ->assertSee('https://sipinjam.magelangkab.go.id')
        ->assertSee('Jl. Soekarno Hatta No. 10, Mungkid')
        ->assertSee('0293-788123')
        ->assertSee('layanan@magelangkab.go.id')
        ->assertSee('Senin - Jumat: 07.30 - 16.00 WIB')
        ->assertSee('Portal Resmi Terbaru')
        ->assertSee('Sistem Reservasi Terpadu Baru')
        ->assertSee('Deskripsi banner baru untuk masyarakat.')
        ->assertSee('Kalender Reservasi Baru')
        ->assertSee('Catatan footer resmi terbaru.')
        ->assertSee(route('branding.logo'));

    // Dedicated testimonials & FAQ pages render updated headings & logo
    $this->get(route('public.testimonials.page'))
        ->assertOk()
        ->assertSee('Kata Pengunjung Kami')
        ->assertSee('Subjudul testimoni baru.')
        ->assertSee(route('branding.logo'));

    $this->get(route('public.faqs.page'))
        ->assertOk()
        ->assertSee('Tanya Jawab Layanan')
        ->assertSee('Subjudul FAQ baru.')
        ->assertSee(route('branding.logo'));

    // Logout and verify login page reflects updated title, subtitle & logo
    $this->post('/logout');
    $this->get('/login')
        ->assertOk()
        ->assertSee('Masuk Sistem SiPinjam')
        ->assertSee('Akses internal pegawai berwenang')
        ->assertSee(route('branding.logo'));

    // Reject SVG uploads to prevent XSS
    $this->actingAs($admin)
        ->put(route('admin.settings.update'), array_merge($payload, [
            'logo' => UploadedFile::fake()->create('evil.svg', 10, 'image/svg+xml'),
        ]))
        ->assertSessionHasErrors('logo');

    // Remove logo deletes stored file and returns 404 on /branding/logo
    $this->actingAs($admin)
        ->put(route('admin.settings.update'), array_merge($payload, [
            'logo' => null,
            'remove_logo' => 1,
        ]))
        ->assertSessionHasNoErrors();

    Storage::disk('local')->assertMissing($logoPath);
    $this->get(route('branding.logo'))->assertNotFound();
});
