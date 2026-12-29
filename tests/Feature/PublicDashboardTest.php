<?php

use App\Jobs\SendWhatsAppNotificationJob;
use App\Models\BlackoutDate;
use App\Models\Faq;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\SubmissionLink;
use App\Models\Testimonial;
use App\Models\User;
use App\Models\VisitSchedule;
use App\Services\SubmissionLinkService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function makePublicSubmissionLink(string $type): SubmissionLink
{
    $role = Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole($role);

    return app(SubmissionLinkService::class)->generate([
        'type' => $type,
        'expires_in_hours' => 48,
    ], $user);
}

it('displays public dashboard with wa.me contact links (without inline forms), and serves testimonials and faqs on dedicated pages', function () {
    Room::factory()->create(['name' => 'Aula Utama Literasi', 'is_active' => true]);
    Testimonial::factory()->create(['sender_name' => 'Ibu Siti', 'is_published' => true]);
    Testimonial::factory()->create(['sender_name' => 'Draft Rahasia', 'is_published' => false]);
    Faq::factory()->create(['question' => 'Apakah gratis?', 'is_published' => true]);
    Faq::factory()->create(['question' => 'FAQ Draft', 'is_published' => false]);

    $this->get('/')
        ->assertOk()
        ->assertSee('Aula Utama Literasi')
        ->assertSee("dispuspaDashboard('dashboard-initial-state')", false)
        ->assertSee('"visitCalendarUrl":"\/kalender\/kunjungan"', false)
        ->assertSee('"bookingCalendarUrl":"\/kalender\/peminjaman"', false)
        ->assertSee('https://wa.me/', false)
        ->assertDontSee('Upload Surat Permohonan')
        ->assertSee('Pantau Pengajuanmu')
        ->assertSee('dispuspa-theme', false)
        ->assertSee('$store.theme.toggle()', false)
        ->assertSee(route('public.monitoring.page'))
        ->assertSee(route('public.testimonials.page'))
        ->assertSee(route('public.faqs.page'));

    $this->get('/login')
        ->assertOk()
        ->assertSee('dispuspa-theme', false)
        ->assertSee('$store.theme.toggle()', false);

    $this->get(route('public.testimonials.page'))
        ->assertOk()
        ->assertSee('Ibu Siti')
        ->assertDontSee('Draft Rahasia');

    $this->get(route('public.faqs.page'))
        ->assertOk()
        ->assertSee('Apakah gratis?')
        ->assertDontSee('FAQ Draft');
});

it('returns approved events, blackout dates, and Indonesian national holidays without leaking PII on public calendars', function () {
    $date = now()->addDays(2)->toDateString();
    $room = Room::factory()->create(['code' => 'AUL-01']);

    VisitSchedule::factory()->approved()->create([
        'institution_name' => 'SDN Mungkid 1',
        'pic_name' => 'Rahasia PIC',
        'phone' => '6281111111111',
        'visit_date' => $date,
        'security_notes' => 'Catatan Internal Petugas',
        'letter_path' => 'letters/visits/rahasia.pdf',
    ]);

    VisitSchedule::factory()->create([
        'institution_name' => 'Sekolah Pending',
        'visit_date' => $date,
        'status' => VisitSchedule::STATUS_PENDING,
    ]);

    RoomBooking::factory()->approved()->create([
        'room_id' => $room->id,
        'event_title' => 'Seminar Literasi',
        'phone' => '6282222222222',
        'booking_date' => $date,
        'notes' => 'Catatan Internal Booking',
        'security_notes' => 'Kondisi Kunci',
        'letter_path' => 'letters/bookings/rahasia.pdf',
    ]);

    RoomBooking::factory()->create([
        'room_id' => $room->id,
        'event_title' => 'Booking Pending',
        'booking_date' => $date,
        'status' => RoomBooking::STATUS_PENDING,
    ]);

    BlackoutDate::factory()->create([
        'date' => now()->addDays(3)->toDateString(),
        'reason' => 'Renovasi Gedung',
        'scope' => BlackoutDate::SCOPE_ALL,
    ]);

    $start = now()->startOfMonth()->toDateString();
    $end = now()->addMonth()->endOfMonth()->toDateString();

    $visitJson = $this->getJson("/kalender/kunjungan?start={$start}&end={$end}")
        ->assertOk()
        ->assertSee('SDN Mungkid 1')
        ->assertSee('Renovasi Gedung')
        ->assertDontSee('Sekolah Pending')
        ->assertDontSee('6281111111111')
        ->assertDontSee('Rahasia PIC')
        ->assertDontSee('Catatan Internal Petugas')
        ->assertDontSee('letters/visits/rahasia.pdf');

    expect($visitJson->json())->toBeArray();
    $visitEvent = collect($visitJson->json())->firstWhere('extendedProps.type', 'visit');
    expect($visitEvent['extendedProps']['institution'])->toBe('SDN Mungkid 1');
    expect($visitEvent['extendedProps']['timeRange'])->toContain('WIB');

    $bookingJson = $this->getJson("/kalender/peminjaman?start={$start}&end={$end}")
        ->assertOk()
        ->assertSee('Seminar Literasi')
        ->assertSee('Renovasi Gedung')
        ->assertDontSee('Booking Pending')
        ->assertDontSee('6282222222222')
        ->assertDontSee('Catatan Internal Booking')
        ->assertDontSee('Kondisi Kunci')
        ->assertDontSee('letters/bookings/rahasia.pdf');

    $bookingEvent = collect($bookingJson->json())->firstWhere('extendedProps.type', 'booking');
    expect($bookingEvent['extendedProps']['eventTitle'])->toBe('Seminar Literasi');
    expect($bookingEvent['extendedProps']['timeRange'])->toContain('WIB');

    // August 2026 includes official Indonesian national holiday HUT RI
    $this->getJson('/kalender/kunjungan?start=2026-08-01&end=2026-08-31')
        ->assertOk()
        ->assertSee('Proklamasi Kemerdekaan RI')
        ->assertSee('holiday');

    // Space-decoded ISO timezone offset (+07:00 -> " 07:00") must not throw 500
    $this->getJson('/kalender/kunjungan?start='.rawurlencode($start.'T00:00:00 07:00').'&end='.rawurlencode($end.'T23:59:59 07:00'))
        ->assertOk()
        ->assertSee('SDN Mungkid 1');

    $this->getJson('/kalender/peminjaman?start='.rawurlencode($start.'T00:00:00 07:00').'&end='.rawurlencode($end.'T23:59:59 07:00'))
        ->assertOk()
        ->assertSee('Seminar Literasi');
});

it('allows submission via dedicated token link with required letter upload stored privately and rejects missing or invalid files', function () {
    Queue::fake();
    Storage::fake('local');
    config([
        'services.whatsapp.admin_phone' => '628999999999',
        'services.whatsapp.field_officer_phones' => '',
    ]);

    $room = Room::factory()->create(['is_active' => true]);
    $date = now()->addDays(4)->toDateString();

    $bookingLink = makePublicSubmissionLink(SubmissionLink::TYPE_BOOKING);
    $visitLink = makePublicSubmissionLink(SubmissionLink::TYPE_VISIT);

    // Missing letter should fail validation
    $this->post(route('public.submission.token.store', $bookingLink->token), [
        'room_id' => $room->id,
        'borrower_name' => 'Andi Pratama',
        'organization' => 'Komunitas Baca Magelang',
        'phone' => '081234567890',
        'event_title' => 'Bedah Buku Sejarah',
        'booking_date' => $date,
        'start_time' => '09:00',
        'end_time' => '11:30',
    ])->assertSessionHasErrors('letter');

    // Invalid file extension should fail validation
    $this->post(route('public.submission.token.store', $visitLink->token), [
        'institution_name' => 'SMPN 2 Muntilan',
        'pic_name' => 'Ibu Rina',
        'phone' => '085612345678',
        'visit_date' => $date,
        'start_time' => '08:30',
        'end_time' => '10:30',
        'estimated_visitors' => 45,
        'purpose' => 'Wisata literasi.',
        'letter' => UploadedFile::fake()->create('script.txt', 10, 'text/plain'),
    ])->assertSessionHasErrors('letter');

    // Valid PDF for booking
    $this->post(route('public.submission.token.store', $bookingLink->token), [
        'room_id' => $room->id,
        'borrower_name' => 'Andi Pratama',
        'organization' => 'Komunitas Baca Magelang',
        'phone' => '081234567890',
        'event_title' => 'Bedah Buku Sejarah',
        'booking_date' => $date,
        'start_time' => '09:00',
        'end_time' => '11:30',
        'notes' => 'Butuh proyektor.',
        'letter' => UploadedFile::fake()->create('surat-booking.pdf', 120, 'application/pdf'),
    ])->assertRedirect(route('public.submission.success', $bookingLink->token));

    $booking = RoomBooking::first();
    expect($booking)->not->toBeNull();
    expect($booking->booking_code)->toStartWith('BK-');
    expect($booking->status)->toBe(RoomBooking::STATUS_PENDING);
    expect($booking->letter_path)->toStartWith('letters/bookings/');
    Storage::disk('local')->assertExists($booking->letter_path);
    expect($bookingLink->refresh()->isUsed())->toBeTrue();

    // Valid JPG for visit
    $this->post(route('public.submission.token.store', $visitLink->token), [
        'institution_name' => 'SMPN 2 Muntilan',
        'pic_name' => 'Ibu Rina',
        'phone' => '085612345678',
        'visit_date' => $date,
        'start_time' => '08:30',
        'end_time' => '10:30',
        'estimated_visitors' => 45,
        'purpose' => 'Wisata literasi.',
        'letter' => UploadedFile::fake()->image('surat-kunjungan.jpg'),
    ])->assertRedirect(route('public.submission.success', $visitLink->token));

    $visit = VisitSchedule::first();
    expect($visit)->not->toBeNull();
    expect($visit->visit_code)->toStartWith('KJ-');
    expect($visit->status)->toBe(VisitSchedule::STATUS_PENDING);
    expect($visit->letter_path)->toStartWith('letters/visits/');
    Storage::disk('local')->assertExists($visit->letter_path);
    expect($visitLink->refresh()->isUsed())->toBeTrue();

    // 2 submissions x (Admin + PIC) = 4 queued jobs when no staff have phones configured
    Queue::assertPushed(SendWhatsAppNotificationJob::class, 4);
});

it('normalizes HH:MM:SS time inputs and surfaces new pending submissions at the top of admin dashboards', function () {
    Queue::fake();
    Storage::fake('local');

    $admin = User::factory()->create(['is_active' => true]);
    Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);
    $admin->assignRole('superadmin');

    $room = Room::factory()->create(['is_active' => true]);
    RoomBooking::factory()->approved()->create([
        'room_id' => $room->id,
        'event_title' => 'Approved Booking Lama',
        'booking_date' => now()->addDays(20)->toDateString(),
    ]);
    VisitSchedule::factory()->approved()->create([
        'institution_name' => 'Approved Visit Lama',
        'visit_date' => now()->addDays(20)->toDateString(),
    ]);

    $date = now()->addDays(3)->toDateString();
    $bookingLink = makePublicSubmissionLink(SubmissionLink::TYPE_BOOKING);
    $visitLink = makePublicSubmissionLink(SubmissionLink::TYPE_VISIT);

    $this->post(route('public.submission.token.store', $bookingLink->token), [
        'form_type' => 'booking',
        'room_id' => $room->id,
        'borrower_name' => 'Siti Aminah',
        'organization' => 'Komunitas Literasi Magelang',
        'phone' => '0812-3456-7890',
        'event_title' => 'Peminjaman Baru Pending',
        'booking_date' => $date,
        'start_time' => '09:00:00',
        'end_time' => '11:00:00',
        'letter' => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
    ])->assertRedirect(route('public.submission.success', $bookingLink->token));

    $this->post(route('public.submission.token.store', $visitLink->token), [
        'form_type' => 'visit',
        'institution_name' => 'SDN Baru Pending',
        'pic_name' => 'Pak Budi',
        'phone' => '0856-9876-5432',
        'visit_date' => $date,
        'start_time' => '08:30:00',
        'end_time' => '10:30:00',
        'estimated_visitors' => 35,
        'purpose' => 'Belajar di perpustakaan',
        'letter' => UploadedFile::fake()->image('surat-visit.png'),
    ])->assertRedirect(route('public.submission.success', $visitLink->token));

    $this->actingAs($admin);

    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Peminjaman Baru Pending')
        ->assertSee('SDN Baru Pending');

    $bookingsPage = $this->get(route('admin.bookings.index'))->assertOk()->getContent();
    expect(strpos($bookingsPage, 'Peminjaman Baru Pending'))->toBeLessThan(strpos($bookingsPage, 'Approved Booking Lama'));

    $visitsPage = $this->get(route('admin.visits.index'))->assertOk()->getContent();
    expect(strpos($visitsPage, 'SDN Baru Pending'))->toBeLessThan(strpos($visitsPage, 'Approved Visit Lama'));
});

it('shows Indonesian message instead of validation.uploaded for oversized letter uploads on dedicated form', function () {
    $room = Room::factory()->create(['is_active' => true]);
    $bookingLink = makePublicSubmissionLink(SubmissionLink::TYPE_BOOKING);

    expect(__('validation.uploaded', ['attribute' => 'surat permohonan']))
        ->not->toBe('validation.uploaded')
        ->toContain('gagal diunggah');

    $this->from(route('public.submission.form', $bookingLink->token))
        ->post(route('public.submission.token.store', $bookingLink->token), [
            'form_type' => 'booking',
            'room_id' => $room->id,
            'borrower_name' => 'Tester',
            'organization' => 'Org',
            'phone' => '081234567890',
            'event_title' => 'Acara Besar',
            'booking_date' => now()->addDay()->toDateString(),
            'start_time' => '09:00',
            'end_time' => '11:00',
            'letter' => UploadedFile::fake()->create('besar.pdf', 4096, 'application/pdf'),
        ])
        ->assertRedirect(route('public.submission.form', $bookingLink->token))
        ->assertSessionHasErrors([
            'letter' => 'Ukuran file surat permohonan maksimal 3 MB.',
        ]);
});
