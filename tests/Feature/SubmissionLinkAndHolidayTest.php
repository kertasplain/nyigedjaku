<?php

use App\Models\BlackoutDate;
use App\Models\Room;
use App\Models\SubmissionLink;
use App\Models\User;
use App\Services\IndonesianHolidayService;
use App\Services\RoleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    Queue::fake();
    Storage::fake('local');
    Cache::flush();
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    app(RoleService::class)->ensureSystemPermissions();

    $roles = [
        'superadmin' => [],
        'kasubbag_umpeg' => RoleService::DEFAULT_ROLE_PERMISSIONS['kasubbag_umpeg'],
        'petugas_layanan' => RoleService::DEFAULT_ROLE_PERMISSIONS['petugas_layanan'],
        'kabid_perpustakaan' => RoleService::DEFAULT_ROLE_PERMISSIONS['kabid_perpustakaan'],
        'petugas_lapangan' => RoleService::DEFAULT_ROLE_PERMISSIONS['petugas_lapangan'],
    ];

    foreach ($roles as $roleName => $perms) {
        $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        $role->syncPermissions($perms);
    }
});

it('enforces officer role permissions when generating submission links and blocks kabid perpustakaan', function () {
    $kabid = User::factory()->create(['is_active' => true]);
    $kabid->assignRole('kabid_perpustakaan');

    $this->actingAs($kabid)
        ->get(route('admin.submission-links.index'))
        ->assertForbidden();

    $this->actingAs($kabid)
        ->post(route('admin.submission-links.store'), [
            'type' => 'visit',
            'expires_in_hours' => 48,
        ])
        ->assertForbidden();

    // Kasubbag Umpeg: booking only
    $kasubbag = User::factory()->create(['is_active' => true]);
    $kasubbag->assignRole('kasubbag_umpeg');

    $this->actingAs($kasubbag)
        ->post(route('admin.submission-links.store'), [
            'type' => 'visit',
            'expires_in_hours' => 48,
        ])
        ->assertSessionHasErrors('type');

    $this->actingAs($kasubbag)
        ->post(route('admin.submission-links.store'), [
            'type' => 'booking',
            'recipient_name' => 'Pak Joko',
            'recipient_phone' => '081234567890',
            'expires_in_hours' => 48,
            'notes' => 'Silakan isi untuk tanggal 20.',
        ])
        ->assertRedirect(route('admin.submission-links.index', ['type' => 'booking']))
        ->assertSessionHas('generated_link_id');

    $link = SubmissionLink::latest()->firstOrFail();
    expect($link->type)->toBe('booking');
    expect($link->recipient_phone)->toBe('6281234567890');
    expect($link->isUsable())->toBeTrue();

    // Petugas Layanan: visit only
    $layanan = User::factory()->create(['is_active' => true]);
    $layanan->assignRole('petugas_layanan');

    $this->actingAs($layanan)
        ->post(route('admin.submission-links.store'), [
            'type' => 'booking',
            'expires_in_hours' => 24,
        ])
        ->assertSessionHasErrors('type');

    $this->actingAs($layanan)
        ->post(route('admin.submission-links.store'), [
            'type' => 'visit',
            'recipient_name' => 'SDN 1 Mungkid',
            'expires_in_hours' => 24,
        ])
        ->assertSessionHas('generated_link_id');

    // Generated link renders wa.me share button on index
    $this->actingAs($layanan)
        ->get(route('admin.submission-links.index'))
        ->assertOk()
        ->assertSee('https://wa.me/', false)
        ->assertSee('Kirim via WhatsApp');
});

it('serves dedicated form for active link, blocks reuse after submit, and rejects expired links', function () {
    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole('superadmin');

    $room = Room::factory()->create(['name' => 'Aula Utama', 'is_active' => true]);

    $this->actingAs($admin)->post(route('admin.submission-links.store'), [
        'type' => 'booking',
        'recipient_name' => 'Bu Sari',
        'recipient_phone' => '081200009999',
        'expires_in_hours' => 48,
        'notes' => 'Jadwal disiapkan.',
    ]);

    $link = SubmissionLink::firstOrFail();
    $this->post('/logout');

    // Active link opens dedicated standalone form page
    $this->get(route('public.submission.form', $link->token))
        ->assertOk()
        ->assertSee('Formulir Pengajuan Peminjaman Gedung')
        ->assertSee('Bu Sari')
        ->assertSee('Jadwal disiapkan.')
        ->assertSee('Upload Surat Permohonan');

    // Submit once -> succeeds & marks link used
    $this->post(route('public.submission.token.store', $link->token), [
        'room_id' => $room->id,
        'borrower_name' => 'Bu Sari',
        'organization' => 'Komunitas Baca',
        'phone' => '081200009999',
        'event_title' => 'Kelas Menulis',
        'booking_date' => now()->addDays(5)->toDateString(),
        'start_time' => '09:00',
        'end_time' => '11:00',
        'letter' => UploadedFile::fake()->create('surat.pdf', 80, 'application/pdf'),
    ])->assertRedirect(route('public.submission.success', $link->token));

    $this->get(route('public.submission.success', $link->token))
        ->assertOk()
        ->assertSee('Pengajuan Berhasil Dikirim')
        ->assertSee('Pantau Pengajuanmu');

    // Reusing the same link shows invalid/used page
    $this->get(route('public.submission.form', $link->token))
        ->assertOk()
        ->assertSee('Tautan Formulir Sudah Digunakan');

    // Expired link shows expired page
    $expired = SubmissionLink::query()->create([
        'token' => str_repeat('x', 40),
        'type' => SubmissionLink::TYPE_VISIT,
        'expires_at' => now()->subHour(),
    ]);

    $this->get(route('public.submission.form', $expired->token))
        ->assertOk()
        ->assertSee('Tautan Formulir Sudah Kedaluwarsa');
});

it('syncs Indonesian national holidays from remote API with fallback into blackout_dates', function () {
    config(['services.holidays.remote_enabled' => true]);

    Http::fake([
        'https://api-harilibur.vercel.app/*' => Http::response([
            [
                'holiday_date' => '2026-08-17',
                'holiday_name' => 'Hari Kemerdekaan Republik Indonesia',
                'is_national_holiday' => true,
            ],
            [
                'holiday_date' => '2026-12-25',
                'holiday_name' => 'Hari Raya Natal',
                'is_national_holiday' => true,
            ],
            [
                'holiday_date' => '2026-03-20',
                'holiday_name' => 'Bukan Libur Nasional',
                'is_national_holiday' => false,
            ],
        ], 200),
    ]);

    $result = app(IndonesianHolidayService::class)->syncToBlackoutDates(2026);
    expect($result['synced'])->toBe(2);
    expect($result['source'])->toBe('api-harilibur');
    expect(BlackoutDate::whereDate('date', '2026-08-17')->exists())->toBeTrue();
    expect(BlackoutDate::whereDate('date', '2026-12-25')->exists())->toBeTrue();
    expect(BlackoutDate::whereDate('date', '2026-03-20')->exists())->toBeFalse();

    // Superadmin can trigger sync from panel; non-superadmin is forbidden
    $petugas = User::factory()->create(['is_active' => true]);
    $petugas->assignRole('petugas_layanan');
    $this->actingAs($petugas)
        ->post(route('admin.blackout-dates.sync-holidays'), ['year' => 2026])
        ->assertForbidden();

    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole('superadmin');
    $this->actingAs($admin)
        ->post(route('admin.blackout-dates.sync-holidays'), ['year' => 2026])
        ->assertRedirect(route('admin.blackout-dates.index'))
        ->assertSessionHas('success');
});
