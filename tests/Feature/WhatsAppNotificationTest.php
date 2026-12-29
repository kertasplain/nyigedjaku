<?php

use App\Jobs\SendWhatsAppNotificationJob;
use App\Models\NotificationLog;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\User;
use App\Models\VisitSchedule;
use App\Services\RoleService;
use App\Services\RoomBookingService;
use App\Services\VisitScheduleService;
use App\Services\WhatsAppService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    Cache::flush();
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'petugas_lapangan', 'guard_name' => 'web']);

    config([
        'services.whatsapp.enabled' => true,
        'services.whatsapp.driver' => 'gowa',
        'services.whatsapp.api_url' => 'http://10.10.10.50:3000',
        'services.whatsapp.basic_auth_user' => 'admin',
        'services.whatsapp.basic_auth_pass' => 'secret123',
        'services.whatsapp.device_id' => '628111222333',
        'services.whatsapp.api_token' => '',
        'services.whatsapp.admin_phone' => '628999999999',
        'services.whatsapp.field_officer_phones' => '',
        'services.whatsapp.min_delay_seconds' => 8,
        'services.whatsapp.max_delay_seconds' => 15,
        'services.whatsapp.rate_limit_per_minute' => 5,
    ]);
});

it('dispatches staggered whatsapp notifications to admin, PIC, and active petugas lapangan on submit and status transitions', function () {
    Queue::fake();

    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole('superadmin');

    $activeOfficer = User::factory()->create(['is_active' => true, 'phone' => '081411112222']);
    $activeOfficer->assignRole('petugas_lapangan');

    // Duplicate number as activeOfficer should not receive duplicate message
    config(['services.whatsapp.field_officer_phones' => '6281411112222, 120363000111222333@g.us']);

    // Inactive officer must be skipped
    $inactiveOfficer = User::factory()->create(['is_active' => false, 'phone' => '081499998888']);
    $inactiveOfficer->assignRole('petugas_lapangan');

    $room = Room::factory()->create(['is_active' => true]);
    $service = app(RoomBookingService::class);

    $booking = $service->create([
        'room_id' => $room->id,
        'borrower_name' => 'Budi',
        'organization' => 'Dinas Pendidikan',
        'phone' => '081234567890',
        'event_title' => 'Rapat Literasi',
        'booking_date' => now()->addDays(3)->toDateString(),
        'start_time' => '09:00',
        'end_time' => '11:00',
    ]);

    // Submission notifies: admin + PIC + active officer + field officer group (4 unique)
    expect(NotificationLog::where('event', NotificationLog::EVENT_SUBMITTED)->where('recipient_phone', '628999999999')->exists())->toBeTrue();
    expect(NotificationLog::where('event', NotificationLog::EVENT_SUBMITTED_PIC)->where('recipient_phone', '6281234567890')->exists())->toBeTrue();
    expect(NotificationLog::where('event', NotificationLog::EVENT_SUBMITTED_OFFICER)->where('recipient_phone', '6281411112222')->count())->toBe(1);
    expect(NotificationLog::where('event', NotificationLog::EVENT_SUBMITTED_OFFICER)->where('recipient_phone', '120363000111222333@g.us')->count())->toBe(1);
    expect(NotificationLog::where('recipient_phone', '6281499998888')->exists())->toBeFalse();

    // Anti-suspend pacing: consecutive scheduled_at timestamps must be spaced by >= min_delay_seconds (ceil(60/5)=12s)
    $logs = NotificationLog::orderBy('id')->get();
    expect($logs)->toHaveCount(4);
    for ($i = 1; $i < $logs->count(); $i++) {
        $gap = $logs[$i]->scheduled_at->timestamp - $logs[$i - 1]->scheduled_at->timestamp;
        expect($gap)->toBeGreaterThanOrEqual(12);
    }

    // Job middleware enforces single-flight sending via WithoutOverlapping
    $job = new SendWhatsAppNotificationJob($logs->first()->id);
    expect($job->middleware()[0])->toBeInstanceOf(WithoutOverlapping::class);

    // Approved notifies PIC + 2 officer recipients (3 logs)
    $service->updateStatus($booking, RoomBooking::STATUS_APPROVED, $admin);
    expect(NotificationLog::where('event', NotificationLog::EVENT_APPROVED)->where('recipient_phone', '6281234567890')->exists())->toBeTrue();
    expect(NotificationLog::where('event', NotificationLog::EVENT_APPROVED_OFFICER)->count())->toBe(2);

    // Cancelled notifies PIC + 2 officer recipients (3 logs)
    $service->updateStatus($booking, RoomBooking::STATUS_CANCELLED, $admin);
    expect(NotificationLog::where('event', NotificationLog::EVENT_CANCELLED)->exists())->toBeTrue();
    expect(NotificationLog::where('event', NotificationLog::EVENT_CANCELLED_OFFICER)->count())->toBe(2);

    // Visit submission (4 logs) + rejected (PIC only = 1 log)
    $visitService = app(VisitScheduleService::class);
    $visit = $visitService->create([
        'institution_name' => 'SDN 1 Mungkid',
        'pic_name' => 'Siti',
        'phone' => '081355556666',
        'visit_date' => now()->addDays(3)->toDateString(),
        'start_time' => '09:00',
        'end_time' => '11:00',
        'estimated_visitors' => 30,
        'purpose' => 'Kunjungan',
    ]);
    $visitService->updateStatus($visit, VisitSchedule::STATUS_REJECTED, $admin, 'Jadwal kunjungan bentrok dengan agenda dinas.');
    $rejectedLog = NotificationLog::where('event', NotificationLog::EVENT_REJECTED)->where('recipient_phone', '6281355556666')->first();
    expect($rejectedLog)->not->toBeNull();
    expect($rejectedLog->message)->toContain('Catatan Penolakan: Jadwal kunjungan bentrok dengan agenda dinas.');
    expect(NotificationLog::where('notifiable_type', VisitSchedule::class)->where('event', NotificationLog::EVENT_CANCELLED_OFFICER)->exists())->toBeFalse();

    // Total: 4 + 3 + 3 + 4 + 1 = 15 queued jobs
    Queue::assertPushed(SendWhatsAppNotificationJob::class, 15);
});

it('sends GOWA payload with Basic Auth, X-Device-Id, personal JID, and group JID', function () {
    Http::fake([
        'http://10.10.10.50:3000/send/message' => Http::response([
            'code' => 'SUCCESS',
            'message' => 'Success send message',
            'results' => ['message_id' => '3EB0TEST'],
        ], 200),
    ]);

    $booking = RoomBooking::factory()->approved()->create([
        'phone' => '6281234567890',
    ]);

    $personalLog = NotificationLog::query()->create([
        'notifiable_type' => RoomBooking::class,
        'notifiable_id' => $booking->id,
        'recipient_phone' => '6281234567890',
        'event' => NotificationLog::EVENT_APPROVED,
        'message' => 'Pesan uji personal',
        'status' => NotificationLog::STATUS_PENDING,
    ]);

    (new SendWhatsAppNotificationJob($personalLog->id))->handle(app(WhatsAppService::class));

    $personalLog->refresh();
    expect($personalLog->status)->toBe(NotificationLog::STATUS_SENT);
    expect($personalLog->sent_at)->not->toBeNull();

    $expectedAuth = 'Basic '.base64_encode('admin:secret123');
    Http::assertSent(fn (Request $request) => $request->url() === 'http://10.10.10.50:3000/send/message'
        && $request->hasHeader('Authorization', $expectedAuth)
        && $request->hasHeader('X-Device-Id', '628111222333')
        && $request['phone'] === '6281234567890@s.whatsapp.net'
        && $request['message'] === 'Pesan uji personal'
    );

    // Group JID preserved cleanly without appending @s.whatsapp.net
    $groupLog = NotificationLog::query()->create([
        'notifiable_type' => RoomBooking::class,
        'notifiable_id' => $booking->id,
        'recipient_phone' => app(WhatsAppService::class)->normalizePhone('120363024512399999@g.us'),
        'event' => NotificationLog::EVENT_SUBMITTED,
        'message' => 'Pesan uji grup',
        'status' => NotificationLog::STATUS_PENDING,
    ]);

    (new SendWhatsAppNotificationJob($groupLog->id))->handle(app(WhatsAppService::class));

    $groupLog->refresh();
    expect($groupLog->status)->toBe(NotificationLog::STATUS_SENT);
    Http::assertSent(fn (Request $request) => $request['phone'] === '120363024512399999@g.us');
});

it('marks GOWA log as failed when response code is not SUCCESS', function () {
    Http::fake([
        'http://10.10.10.50:3000/send/message' => Http::response([
            'code' => 'ERROR',
            'message' => 'Device disconnected',
        ], 200),
    ]);

    $booking = RoomBooking::factory()->approved()->create();
    $log = NotificationLog::query()->create([
        'notifiable_type' => RoomBooking::class,
        'notifiable_id' => $booking->id,
        'recipient_phone' => '6281234567890',
        'event' => NotificationLog::EVENT_APPROVED,
        'message' => 'Pesan uji gagal',
        'status' => NotificationLog::STATUS_PENDING,
    ]);

    (new SendWhatsAppNotificationJob($log->id))->handle(app(WhatsAppService::class));

    $log->refresh();
    expect($log->status)->toBe(NotificationLog::STATUS_FAILED);
    expect($log->response_body)->toContain('Device disconnected');
});

it('supports legacy generic Bearer token driver when configured', function () {
    config([
        'services.whatsapp.driver' => 'generic',
        'services.whatsapp.api_url' => 'https://wa.test/send',
        'services.whatsapp.api_token' => 'bearer-token',
    ]);

    Http::fake([
        'https://wa.test/send' => Http::response(['ok' => true], 200),
    ]);

    $booking = RoomBooking::factory()->approved()->create(['phone' => '6281234567890']);
    $log = NotificationLog::query()->create([
        'notifiable_type' => RoomBooking::class,
        'notifiable_id' => $booking->id,
        'recipient_phone' => '6281234567890',
        'event' => NotificationLog::EVENT_APPROVED,
        'message' => 'Pesan generic',
        'status' => NotificationLog::STATUS_PENDING,
    ]);

    (new SendWhatsAppNotificationJob($log->id))->handle(app(WhatsAppService::class));

    expect($log->refresh()->status)->toBe(NotificationLog::STATUS_SENT);
    Http::assertSent(fn (Request $request) => $request->url() === 'https://wa.test/send'
        && $request->hasHeader('Authorization', 'Bearer bearer-token')
        && $request['target'] === '6281234567890'
    );
});

it('allows only superadmin to send a GOWA test message from the notifications panel', function () {
    Http::fake([
        'http://10.10.10.50:3000/send/message' => Http::response([
            'code' => 'SUCCESS',
            'message' => 'Success send message',
        ], 200),
    ]);

    $petugas = User::factory()->create(['is_active' => true]);
    $petugas->assignRole('petugas_lapangan');

    $this->actingAs($petugas)
        ->post(route('admin.notifications.test'), ['phone' => '081234567890'])
        ->assertForbidden();

    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole('superadmin');

    $this->actingAs($admin)
        ->get(route('admin.notifications.index'))
        ->assertOk()
        ->assertSee('GOWA')
        ->assertSee('http://10.10.10.50:3000/send/message')
        ->assertDontSee('secret123');

    $this->actingAs($admin)
        ->post(route('admin.notifications.test'), [
            'phone' => '081234567890',
            'message' => 'Tes dari panel admin',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(NotificationLog::where('event', NotificationLog::EVENT_TEST)->where('status', NotificationLog::STATUS_SENT)->exists())->toBeTrue();
});

it('notifies active kabid perpustakaan on visit submission, approval, and cancellation only', function () {
    Queue::fake();

    Role::firstOrCreate(['name' => 'kabid_perpustakaan', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'petugas_layanan', 'guard_name' => 'web']);

    $layanan = User::factory()->create(['is_active' => true]);
    $layanan->assignRole('petugas_layanan');

    $kabid = User::factory()->create(['is_active' => true, 'phone' => '081511112222']);
    $kabid->assignRole('kabid_perpustakaan');

    $room = Room::factory()->create(['is_active' => true]);
    app(RoomBookingService::class)->create([
        'room_id' => $room->id,
        'borrower_name' => 'Rina',
        'organization' => 'Komunitas Uji',
        'phone' => '081366667777',
        'event_title' => 'Seminar Ruangan',
        'booking_date' => now()->addDays(5)->toDateString(),
        'start_time' => '09:00',
        'end_time' => '11:00',
    ]);

    // Kabid Perpustakaan does not receive room booking notifications
    expect(NotificationLog::where('recipient_phone', '6281511112222')->exists())->toBeFalse();

    $visitService = app(VisitScheduleService::class);
    $visit = $visitService->create([
        'institution_name' => 'SDN Uji Kabid',
        'pic_name' => 'Bu Ani',
        'phone' => '081377778888',
        'visit_date' => now()->addDays(4)->toDateString(),
        'start_time' => '09:00',
        'end_time' => '11:00',
        'estimated_visitors' => 25,
        'purpose' => 'Kunjungan literasi',
    ]);

    $submittedKabidLog = NotificationLog::where('event', NotificationLog::EVENT_SUBMITTED_KABID)
        ->where('recipient_phone', '6281511112222')
        ->first();
    expect($submittedKabidLog)->not->toBeNull();
    expect($submittedKabidLog->message)->toContain('Yth. Kabid Perpustakaan');

    $visitService->updateStatus($visit, VisitSchedule::STATUS_APPROVED, $layanan);
    expect(NotificationLog::where('event', NotificationLog::EVENT_APPROVED_KABID)->where('recipient_phone', '6281511112222')->exists())->toBeTrue();

    $visitService->updateStatus($visit, VisitSchedule::STATUS_CANCELLED, $layanan);
    expect(NotificationLog::where('event', NotificationLog::EVENT_CANCELLED_KABID)->where('recipient_phone', '6281511112222')->exists())->toBeTrue();
});

it('notifies all active staff roles matching each new submission type with formal Indonesian templates and pacing', function () {
    Queue::fake();

    $roleService = app(RoleService::class);
    $roleService->ensureSystemPermissions();

    $kasubbagRole = Role::firstOrCreate(['name' => 'kasubbag_umpeg', 'guard_name' => 'web']);
    $layananRole = Role::firstOrCreate(['name' => 'petugas_layanan', 'guard_name' => 'web']);
    $kabidRole = Role::firstOrCreate(['name' => 'kabid_perpustakaan', 'guard_name' => 'web']);
    $customBookingRole = $roleService->createRole('Verifikator Cadangan', ['bookings.verify']);

    $superadmin = User::factory()->create(['is_active' => true, 'phone' => '081100000001']);
    $superadmin->assignRole('superadmin');

    $kasubbag = User::factory()->create(['is_active' => true, 'phone' => '081100000002']);
    $kasubbag->assignRole($kasubbagRole);

    $customBookingVerifier = User::factory()->create(['is_active' => true, 'phone' => '081100000003']);
    $customBookingVerifier->assignRole($customBookingRole);

    $layanan = User::factory()->create(['is_active' => true, 'phone' => '081100000004']);
    $layanan->assignRole($layananRole);

    $kabid = User::factory()->create(['is_active' => true, 'phone' => '081100000005']);
    $kabid->assignRole($kabidRole);

    $lapangan = User::factory()->create(['is_active' => true, 'phone' => '081100000006']);
    $lapangan->assignRole('petugas_lapangan');

    $inactive = User::factory()->create(['is_active' => false, 'phone' => '081100000099']);
    $inactive->assignRole($kasubbagRole);

    $room = Room::factory()->create(['is_active' => true]);
    $booking = app(RoomBookingService::class)->create([
        'room_id' => $room->id,
        'borrower_name' => 'Andi Saputra',
        'organization' => 'Forum Literasi',
        'phone' => '081200000010',
        'event_title' => 'Diskusi Publik',
        'booking_date' => now()->addDays(6)->toDateString(),
        'start_time' => '09:00',
        'end_time' => '11:30',
    ]);

    $bookingLogs = NotificationLog::where('notifiable_type', RoomBooking::class)
        ->where('notifiable_id', $booking->id)
        ->orderBy('id')
        ->get();

    // Expected: WA_ADMIN_PHONE, superadmin, borrower, kasubbag_umpeg, custom bookings.verify, petugas_lapangan (6)
    expect($bookingLogs->pluck('recipient_phone')->all())->toEqualCanonicalizing([
        '628999999999',
        '6281100000001',
        '6281200000010',
        '6281100000002',
        '6281100000003',
        '6281100000006',
    ]);
    expect($bookingLogs->pluck('recipient_phone')->all())
        ->not->toContain('6281100000004') // petugas_layanan
        ->not->toContain('6281100000005') // kabid_perpustakaan
        ->not->toContain('6281100000099'); // inactive

    $verifierLog = $bookingLogs->firstWhere('recipient_phone', '6281100000002');
    expect($verifierLog->event)->toBe(NotificationLog::EVENT_SUBMITTED_VERIFIER);
    expect($verifierLog->message)->toContain('Yth. Kasubbag Umpeg')->toContain('terima kasih');

    // Anti-suspend gap >= 12s between consecutive queued messages
    for ($i = 1; $i < $bookingLogs->count(); $i++) {
        $gap = $bookingLogs[$i]->scheduled_at->timestamp - $bookingLogs[$i - 1]->scheduled_at->timestamp;
        expect($gap)->toBeGreaterThanOrEqual(12);
    }

    // Visit submission notifies: WA_ADMIN_PHONE, superadmin, PIC, petugas_layanan, kabid_perpustakaan, petugas_lapangan (6)
    $visit = app(VisitScheduleService::class)->create([
        'institution_name' => 'SMAN 1 Mungkid',
        'pic_name' => 'Pak Hendra',
        'phone' => '081200000020',
        'visit_date' => now()->addDays(7)->toDateString(),
        'start_time' => '08:30',
        'end_time' => '10:30',
        'estimated_visitors' => 40,
        'purpose' => 'Studi literasi',
    ]);

    $visitLogs = NotificationLog::where('notifiable_type', VisitSchedule::class)
        ->where('notifiable_id', $visit->id)
        ->orderBy('id')
        ->get();

    expect($visitLogs->pluck('recipient_phone')->all())->toEqualCanonicalizing([
        '628999999999',
        '6281100000001',
        '6281200000020',
        '6281100000004',
        '6281100000005',
        '6281100000006',
    ]);
    expect($visitLogs->pluck('recipient_phone')->all())
        ->not->toContain('6281100000002') // kasubbag_umpeg
        ->not->toContain('6281100000003') // custom booking verifier
        ->not->toContain('6281100000099'); // inactive

    $visitVerifierLog = $visitLogs->firstWhere('recipient_phone', '6281100000004');
    expect($visitVerifierLog->event)->toBe(NotificationLog::EVENT_SUBMITTED_VERIFIER);
    expect($visitVerifierLog->message)->toContain('Yth. Petugas Layanan')->toContain('terima kasih');
});

it('dispatches H-1 reminders idempotently', function () {
    Queue::fake();

    $tomorrow = now()->addDay()->toDateString();
    $room = Room::factory()->create(['is_active' => true]);

    RoomBooking::factory()->approved()->create([
        'room_id' => $room->id,
        'booking_date' => $tomorrow,
    ]);

    VisitSchedule::factory()->approved()->create([
        'visit_date' => $tomorrow,
    ]);

    $this->artisan('dispuspa:send-h1-reminders')->assertSuccessful();
    expect(NotificationLog::where('event', NotificationLog::EVENT_REMINDER_H1)->count())->toBe(2);

    // Running again should not duplicate reminders
    $this->artisan('dispuspa:send-h1-reminders')->assertSuccessful();
    expect(NotificationLog::where('event', NotificationLog::EVENT_REMINDER_H1)->count())->toBe(2);
});
