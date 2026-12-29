<?php

use App\Models\BlackoutDate;
use App\Models\NotificationLog;
use App\Models\Room;
use App\Models\SubmissionLink;
use App\Models\User;
use App\Services\IndonesianHolidayService;
use App\Services\RoleService;
use App\Services\WhatsAppService;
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
        'cs' => RoleService::DEFAULT_ROLE_PERMISSIONS['cs'],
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

    // Generated link renders GOWA & wa.me share buttons on index
    $this->actingAs($layanan)
        ->get(route('admin.submission-links.index'))
        ->assertOk()
        ->assertSee('https://wa.me/', false)
        ->assertSee('Kirim via wa.me');

    // Customer Service can generate unified link (defaulting to type=all when omitted)
    $cs = User::factory()->create(['is_active' => true]);
    $cs->assignRole('cs');

    $this->actingAs($cs)
        ->get(route('admin.submission-links.index'))
        ->assertOk()
        ->assertSee('Formulir Terpadu (Peminjaman / Kunjungan)');

    $this->actingAs($cs)
        ->post(route('admin.submission-links.store'), [
            'recipient_name' => 'Tamu CS',
            'recipient_phone' => '081987654321',
            'expires_in_hours' => 48,
        ])
        ->assertRedirect(route('admin.submission-links.index', ['type' => 'all']))
        ->assertSessionHas('generated_link_id');

    $csLink = SubmissionLink::latest('id')->firstOrFail();
    expect($csLink->type)->toBe(SubmissionLink::TYPE_ALL);
    expect($csLink->isUsable())->toBeTrue();
});

it('serves unified form with booking and visit choice, blocks reuse after submit, and rejects expired links', function () {
    $cs = User::factory()->create(['is_active' => true]);
    $cs->assignRole('cs');

    $room = Room::factory()->create(['name' => 'Aula Utama', 'is_active' => true]);

    $this->actingAs($cs)->post(route('admin.submission-links.store'), [
        'type' => 'all',
        'recipient_name' => 'Bu Sari',
        'recipient_phone' => '081200009999',
        'expires_in_hours' => 48,
        'notes' => 'Jadwal disiapkan.',
    ]);

    $link = SubmissionLink::firstOrFail();
    $this->post('/logout');

    // Active link opens unified standalone form page with BOTH choices
    $this->get(route('public.submission.form', $link->token))
        ->assertOk()
        ->assertSee('Formulir Pengajuan Layanan')
        ->assertSee('Peminjaman Gedung')
        ->assertSee('Jadwal Kunjungan')
        ->assertSee('Bu Sari')
        ->assertSee('Jadwal disiapkan.')
        ->assertSee('Upload Surat Permohonan');

    // Submit booking via unified link -> succeeds & marks link used
    $this->post(route('public.submission.token.store', $link->token), [
        'form_type' => 'booking',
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
        ->assertSee('Peminjaman Gedung')
        ->assertSee('Pantau Pengajuanmu');

    // Second unified link can submit a visit choice
    $visitLink = SubmissionLink::query()->create([
        'token' => str_repeat('v', 40),
        'type' => SubmissionLink::TYPE_ALL,
        'expires_at' => now()->addHours(24),
        'created_by' => $cs->id,
    ]);

    $this->post(route('public.submission.token.store', $visitLink->token), [
        'form_type' => 'visit',
        'institution_name' => 'SDN 1 Mungkid',
        'pic_name' => 'Bu Ani',
        'phone' => '081233339999',
        'visit_date' => now()->addDays(6)->toDateString(),
        'start_time' => '09:00',
        'end_time' => '11:00',
        'estimated_visitors' => 30,
        'purpose' => 'Kunjungan literasi.',
        'letter' => UploadedFile::fake()->create('surat-kunjungan.pdf', 80, 'application/pdf'),
    ])->assertRedirect(route('public.submission.success', $visitLink->token));

    $this->get(route('public.submission.success', $visitLink->token))
        ->assertOk()
        ->assertSee('Pengajuan Berhasil Dikirim')
        ->assertSee('Jadwal Kunjungan');

    // Reusing the same link shows invalid/used page
    $this->get(route('public.submission.form', $link->token))
        ->assertOk()
        ->assertSee('Tautan Formulir Sudah Digunakan');

    // Expired link shows expired page
    $expired = SubmissionLink::query()->create([
        'token' => str_repeat('x', 40),
        'type' => SubmissionLink::TYPE_ALL,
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

it('routes all public wa.me inquiries to role cs and removes room card wa button', function () {
    Room::factory()->create(['name' => 'Aula Uji CS', 'is_active' => true]);

    $cs = User::factory()->create(['is_active' => true, 'phone' => '081555555555']);
    $cs->assignRole('cs');

    $layanan = User::factory()->create(['is_active' => true, 'phone' => '081111111111']);
    $layanan->assignRole('petugas_layanan');

    $lapangan = User::factory()->create(['is_active' => true, 'phone' => '082222222222']);
    $lapangan->assignRole('petugas_lapangan');

    $kasubbag = User::factory()->create(['is_active' => true, 'phone' => '083333333333']);
    $kasubbag->assignRole('kasubbag_umpeg');

    $wa = app(WhatsAppService::class);

    expect($wa->resolvePublicContactPhone(SubmissionLink::TYPE_VISIT))->toBe('6281555555555');
    $visitUrl = $wa->buildPublicInquiryWaUrl(SubmissionLink::TYPE_VISIT);
    expect($visitUrl)->toStartWith('https://wa.me/6281555555555?text=');
    expect(rawurldecode($visitUrl))->toContain('Customer Service');

    expect($wa->resolvePublicContactPhone(SubmissionLink::TYPE_BOOKING))->toBe('6281555555555');
    $bookingUrl = $wa->buildPublicInquiryWaUrl(SubmissionLink::TYPE_BOOKING);
    expect($bookingUrl)->toStartWith('https://wa.me/6281555555555?text=');
    expect(rawurldecode($bookingUrl))->toContain('Customer Service');

    $this->get('/')
        ->assertOk()
        ->assertSee('https://wa.me/6281555555555', false)
        ->assertSee('Ajukan via Whatsapp')
        ->assertSee('"requestLinkUrl":"\/pengajuan\/kirim-link"', false)
        ->assertDontSee('Ajukan Kunjungan via WhatsApp')
        ->assertDontSee('Ajukan Peminjaman via WhatsApp')
        ->assertDontSee('Ajukan Peminjaman via WA')
        ->assertDontSee('Hubungi Petugas via WA')
        ->assertDontSee('6281111111111', false)
        ->assertDontSee('6282222222222', false)
        ->assertDontSee('6283333333333', false)
        ->assertDontSee('Ajukan Ruangan via WA')
        ->assertSee('Customer Service');
});

it('auto-generates unified link and sends via GOWA from frontend request endpoint with cooldown', function () {
    config([
        'services.whatsapp.enabled' => true,
        'services.whatsapp.driver' => 'gowa',
        'services.whatsapp.api_url' => 'http://192.168.3.121:3000',
        'services.whatsapp.basic_auth_user' => 'admin',
        'services.whatsapp.basic_auth_pass' => 'secret',
    ]);

    Http::fake([
        'http://192.168.3.121:3000/send/message' => Http::response(['code' => 'SUCCESS', 'message' => 'ok'], 200),
    ]);

    $response = $this->postJson(route('public.submission.request-link'), [
        'name' => 'Bu Dewi SDN 2',
        'phone' => '0812-3333-4444',
        'preferred_date' => now()->addDays(3)->toDateString(),
    ]);

    $response->assertOk()
        ->assertJsonPath('ok', true);

    $link = SubmissionLink::latest('id')->firstOrFail();
    expect($link->type)->toBe(SubmissionLink::TYPE_ALL);
    expect($link->created_by)->toBeNull();
    expect($link->recipient_phone)->toBe('6281233334444');
    // Raw token must NOT be returned in JSON response
    expect($response->getContent())->not->toContain($link->token);

    $log = NotificationLog::where('event', NotificationLog::EVENT_SUBMISSION_LINK)->firstOrFail();
    expect($log->status)->toBe(NotificationLog::STATUS_SENT);
    expect($log->recipient_phone)->toBe('6281233334444');
    expect($log->message)->toContain($link->publicUrl());

    Http::assertSent(fn ($req) => $req->url() === 'http://192.168.3.121:3000/send/message'
        && ($req->data()['phone'] ?? '') === '6281233334444@s.whatsapp.net'
        && str_contains((string) ($req->data()['message'] ?? ''), $link->publicUrl()));

    // Immediate repeat request to same number hits 429 cooldown
    $this->postJson(route('public.submission.request-link'), [
        'name' => 'Bu Dewi',
        'phone' => '081233334444',
    ])->assertStatus(429);
});

it('auto-generates and replies with unified link via GOWA incoming webhook', function () {
    config([
        'services.whatsapp.enabled' => true,
        'services.whatsapp.driver' => 'gowa',
        'services.whatsapp.api_url' => 'http://192.168.3.121:3000',
        'services.whatsapp.webhook_secret' => 'rahasia-webhook',
        'services.whatsapp.webhook_keywords' => 'ajukan,kunjungan,pinjam',
        'services.whatsapp.webhook_cooldown_seconds' => 120,
    ]);

    Http::fake([
        'http://192.168.3.121:3000/send/message' => Http::response(['code' => 'SUCCESS'], 200),
    ]);

    $payload = json_encode([
        'event' => 'message',
        'payload' => [
            'from' => '6281277778888:12@s.whatsapp.net',
            'from_name' => 'Pak Anton',
            'body' => 'Halo, saya mau ajukan kunjungan sekolah minggu depan',
            'is_from_me' => false,
        ],
    ]);

    // Wrong signature rejected with 401
    $this->call('POST', '/api/webhooks/gowa', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_HUB_SIGNATURE_256' => 'sha256=invalid',
    ], $payload)->assertStatus(401);

    // Valid HMAC-SHA256 signature creates unified link and sends reply via GOWA
    $sig = 'sha256='.hash_hmac('sha256', $payload, 'rahasia-webhook');
    $this->call('POST', '/api/webhooks/gowa', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_HUB_SIGNATURE_256' => $sig,
    ], $payload)->assertOk()
        ->assertJsonPath('status', 'sent');

    $link = SubmissionLink::where('recipient_phone', '6281277778888')->firstOrFail();
    expect($link->type)->toBe(SubmissionLink::TYPE_ALL);
    expect($link->recipient_name)->toBe('Pak Anton');

    Http::assertSentCount(1);

    // Same sender during cooldown is ignored
    $this->call('POST', '/api/webhooks/gowa', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_HUB_SIGNATURE_256' => $sig,
    ], $payload)->assertOk()
        ->assertJsonPath('status', 'ignored')
        ->assertJsonPath('reason', 'cooldown');

    // Group message & from_me message & non-keyword message ignored
    $ignoredPayloads = [
        ['event' => 'message', 'payload' => ['from' => '6281211112222@s.whatsapp.net', 'chat_id' => '120363999@g.us', 'body' => 'ajukan']],
        ['event' => 'message', 'payload' => ['from' => '6281211112222@s.whatsapp.net', 'is_from_me' => true, 'body' => 'ajukan']],
        ['event' => 'message', 'payload' => ['from' => '6281211112222@s.whatsapp.net', 'body' => 'terima kasih min']],
    ];

    foreach ($ignoredPayloads as $raw) {
        $json = json_encode($raw);
        $this->call('POST', '/api/webhooks/gowa', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $json, 'rahasia-webhook'),
        ], $json)->assertOk()
            ->assertJsonPath('status', 'ignored');
    }

    Http::assertSentCount(1);
});

it('auto-sends generated link via GOWA from CS panel and allows manual resend', function () {
    config([
        'services.whatsapp.enabled' => true,
        'services.whatsapp.driver' => 'gowa',
        'services.whatsapp.api_url' => 'http://192.168.3.121:3000',
    ]);

    Http::fake([
        'http://192.168.3.121:3000/send/message' => Http::response(['code' => 'SUCCESS'], 200),
    ]);

    $cs = User::factory()->create(['is_active' => true]);
    $cs->assignRole('cs');

    $this->actingAs($cs)
        ->post(route('admin.submission-links.store'), [
            'type' => 'all',
            'recipient_name' => 'SDN 3 Muntilan',
            'recipient_phone' => '081355556666',
            'expires_in_hours' => 48,
            'send_via_gowa' => '1',
        ])
        ->assertRedirect(route('admin.submission-links.index', ['type' => 'all']))
        ->assertSessionHas('success');

    $link = SubmissionLink::where('recipient_phone', '6281355556666')->firstOrFail();
    Http::assertSentCount(1);

    $this->actingAs($cs)
        ->post(route('admin.submission-links.send-wa', $link))
        ->assertSessionHas('success');

    Http::assertSentCount(2);
});

it('allows superadmin to edit webhook keywords used by GOWA auto-link webhook', function () {
    config([
        'services.whatsapp.enabled' => true,
        'services.whatsapp.driver' => 'gowa',
        'services.whatsapp.api_url' => 'http://192.168.3.121:3000',
        'services.whatsapp.webhook_secret' => '',
        'services.whatsapp.webhook_keywords' => 'ajukan,kunjungan',
    ]);

    Http::fake([
        'http://192.168.3.121:3000/send/message' => Http::response(['code' => 'SUCCESS'], 200),
    ]);

    // Non-superadmin forbidden
    $cs = User::factory()->create(['is_active' => true]);
    $cs->assignRole('cs');
    $this->actingAs($cs)
        ->put(route('admin.notifications.webhook-keywords.update'), [
            'webhook_keywords' => 'bookingbaru',
        ])
        ->assertForbidden();

    // Superadmin updates keywords (normalized, deduplicated, lowercased)
    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole('superadmin');

    $this->actingAs($admin)
        ->put(route('admin.notifications.webhook-keywords.update'), [
            'webhook_keywords' => '  BookingBaru, mintaform , bookingbaru ',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->actingAs($admin)
        ->get(route('admin.notifications.index'))
        ->assertOk()
        ->assertSee('bookingbaru, mintaform');

    // Old keyword no longer triggers auto-reply
    $this->postJson('/api/webhooks/gowa', [
        'event' => 'message',
        'payload' => [
            'from' => '6281288889999@s.whatsapp.net',
            'body' => 'mau ajukan dong',
            'is_from_me' => false,
        ],
    ])->assertOk()
        ->assertJsonPath('status', 'ignored')
        ->assertJsonPath('reason', 'no_keyword_match');

    // New keyword triggers auto-reply
    $this->postJson('/api/webhooks/gowa', [
        'event' => 'message',
        'payload' => [
            'from' => '6281288889999@s.whatsapp.net',
            'body' => 'Halo mintaform ya',
            'is_from_me' => false,
        ],
    ])->assertOk()
        ->assertJsonPath('status', 'sent');

    Http::assertSentCount(1);
});
