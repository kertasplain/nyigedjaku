<?php

use App\Models\Room;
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
});

it('allows superadmin to upload, replace, and remove room images and rejects svg uploads', function () {
    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole('superadmin');

    $this->actingAs($admin);

    // Reject SVG
    $this->post(route('admin.rooms.store'), [
        'name' => 'Aula SVG',
        'code' => 'SVG-01',
        'capacity' => 50,
        'location' => 'Lantai 1',
        'image' => UploadedFile::fake()->create('evil.svg', 10, 'image/svg+xml'),
        'is_active' => 1,
    ])->assertSessionHasErrors('image');

    // Create with PNG image
    $this->post(route('admin.rooms.store'), [
        'name' => 'Aula Nusantara',
        'code' => 'NSR-01',
        'capacity' => 120,
        'location' => 'Lantai 2',
        'facilities_text' => 'AC, Proyektor',
        'image' => UploadedFile::fake()->image('aula.png', 800, 600),
        'is_active' => 1,
    ])->assertRedirect(route('admin.rooms.index'))->assertSessionHasNoErrors();

    $room = Room::where('code', 'NSR-01')->firstOrFail();
    $firstImage = $room->image_path;

    expect($firstImage)->toStartWith('rooms/');
    Storage::disk('local')->assertExists($firstImage);

    // Public image endpoint & public dashboard display the room image
    $this->get(route('public.rooms.image', $room))->assertOk();
    $this->get(route('public.dashboard'))
        ->assertOk()
        ->assertSee($room->imageUrl());

    // Replace image on update — old file deleted
    $this->put(route('admin.rooms.update', $room), [
        'name' => 'Aula Nusantara',
        'code' => 'NSR-01',
        'capacity' => 120,
        'location' => 'Lantai 2',
        'facilities_text' => 'AC, Proyektor',
        'image' => UploadedFile::fake()->image('aula-baru.jpg', 800, 600),
        'is_active' => 1,
    ])->assertRedirect(route('admin.rooms.index'))->assertSessionHasNoErrors();

    $room->refresh();
    $secondImage = $room->image_path;
    expect($secondImage)->not->toBe($firstImage);
    Storage::disk('local')->assertMissing($firstImage);
    Storage::disk('local')->assertExists($secondImage);

    // Remove image deletes file and returns 404 on image route
    $this->put(route('admin.rooms.update', $room), [
        'name' => 'Aula Nusantara',
        'code' => 'NSR-01',
        'capacity' => 120,
        'location' => 'Lantai 2',
        'facilities_text' => 'AC, Proyektor',
        'remove_image' => 1,
        'is_active' => 1,
    ])->assertRedirect(route('admin.rooms.index'))->assertSessionHasNoErrors();

    $room->refresh();
    expect($room->image_path)->toBeNull();
    Storage::disk('local')->assertMissing($secondImage);
    $this->get(route('public.rooms.image', $room))->assertNotFound();
});

it('serves dynamic favicon that automatically follows the uploaded application logo', function () {
    // Default fallback SVG favicon when no logo is uploaded
    $this->get('/favicon.ico')
        ->assertOk()
        ->assertHeader('Content-Type', 'image/svg+xml');

    $this->get(route('public.dashboard'))
        ->assertOk()
        ->assertSee('rel="icon" href="'.route('branding.favicon').'"', false);

    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole('superadmin');

    $defaults = SiteSettingService::defaults();
    $this->actingAs($admin)
        ->put(route('admin.settings.update'), [
            'app_name' => $defaults['app_name'],
            'app_tagline' => $defaults['app_tagline'],
            'institution_full_name' => $defaults['institution_full_name'],
            'app_url' => $defaults['app_url'],
            'address' => $defaults['address'],
            'contact_email' => $defaults['contact_email'],
            'hero_title' => $defaults['hero_title'],
            'hero_description' => $defaults['hero_description'],
            'calendar_section_title' => $defaults['calendar_section_title'],
            'testimonial_section_title' => $defaults['testimonial_section_title'],
            'faq_section_title' => $defaults['faq_section_title'],
            'login_title' => $defaults['login_title'],
            'logo' => UploadedFile::fake()->image('app-logo.png', 128, 128),
        ])
        ->assertSessionHasNoErrors();

    $logoUrl = app(SiteSettingService::class)->get('logo_url');
    expect($logoUrl)->not->toBeNull();

    // /favicon.ico now serves the uploaded PNG logo
    $this->get('/favicon.ico')
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png');

    // Public, internal, and login pages all link favicon to the logo URL
    $this->get(route('public.dashboard'))
        ->assertOk()
        ->assertSee('rel="icon" href="'.$logoUrl.'"', false)
        ->assertSee('rel="apple-touch-icon" href="'.$logoUrl.'"', false);

    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('rel="icon" href="'.$logoUrl.'"', false);

    $this->post('/logout');
    $this->get('/login')
        ->assertOk()
        ->assertSee('rel="icon" href="'.$logoUrl.'"', false);
});
