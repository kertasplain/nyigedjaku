<?php

use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\VisitSchedule;
use App\Services\PublicDashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

beforeEach(function () {
    Cache::flush();
});

it('displays only unexecuted pending and approved submissions on public monitoring page with zero PII leak', function () {
    $room = Room::factory()->create(['name' => 'Aula Utama']);
    $futureDate = now()->addDays(2)->toDateString();
    $pastDate = now()->subDay()->toDateString();

    RoomBooking::factory()->create([
        'room_id' => $room->id,
        'booking_code' => 'BK-20261229-0101',
        'event_title' => 'Seminar Pending Uji',
        'organization' => 'Komunitas Literasi',
        'booking_date' => $futureDate,
        'borrower_name' => 'Nama Rahasia Pemohon',
        'phone' => '628111222333',
        'notes' => 'Catatan Rahasia Booking',
        'security_notes' => 'Catatan Rahasia Petugas',
        'letter_path' => 'letters/bookings/secret.pdf',
        'status' => RoomBooking::STATUS_PENDING,
    ]);

    VisitSchedule::factory()->approved()->create([
        'visit_code' => 'KJ-20261229-0155',
        'institution_name' => 'SDN Disetujui Uji',
        'visit_date' => $futureDate,
        'pic_name' => 'Nama Rahasia PIC Aktif',
        'phone' => '628111999888',
        'security_notes' => 'Catatan Rahasia Kunjungan Aktif',
        'letter_path' => 'letters/visits/secret-active.pdf',
    ]);

    // Excluded: completed (checked in & out)
    VisitSchedule::factory()->approved()->create([
        'visit_code' => 'KJ-20261229-0202',
        'institution_name' => 'SDN Selesai Uji',
        'visit_date' => $futureDate,
        'checked_in_at' => now()->subHours(2),
        'checked_out_at' => now()->subHour(),
    ]);

    // Excluded: rejected
    VisitSchedule::factory()->create([
        'visit_code' => 'KJ-20261229-0303',
        'institution_name' => 'SMP Ditolak Uji',
        'visit_date' => $futureDate,
        'status' => VisitSchedule::STATUS_REJECTED,
    ]);

    // Excluded: cancelled
    RoomBooking::factory()->create([
        'room_id' => $room->id,
        'booking_code' => 'BK-20261229-0404',
        'event_title' => 'Acara Dibatalkan Uji',
        'booking_date' => $futureDate,
        'status' => RoomBooking::STATUS_CANCELLED,
    ]);

    // Excluded: checked in (in progress)
    RoomBooking::factory()->approved()->create([
        'room_id' => $room->id,
        'booking_code' => 'BK-20261229-0505',
        'event_title' => 'Acara Berlangsung Uji',
        'booking_date' => $futureDate,
        'checked_in_at' => now(),
    ]);

    // Excluded: past date
    RoomBooking::factory()->create([
        'room_id' => $room->id,
        'booking_code' => 'BK-20261229-0606',
        'event_title' => 'Acara Lewat Tanggal',
        'booking_date' => $pastDate,
        'status' => RoomBooking::STATUS_PENDING,
    ]);

    VisitSchedule::factory()->approved()->create([
        'visit_code' => 'KJ-20261229-0707',
        'institution_name' => 'PAUD Lewat Tanggal',
        'visit_date' => $pastDate,
    ]);

    $this->get(route('public.dashboard'))
        ->assertOk()
        ->assertSee(route('public.monitoring.page'))
        ->assertSee('Pantau Pengajuanmu');

    $this->get(route('public.monitoring.page'))
        ->assertOk()
        ->assertSee('Monitoring Status Pengajuan')
        ->assertSee('Total Aktif')
        ->assertSee('Disetujui (Siap Dilaksanakan)')
        ->assertSee('BK-20261229-0101')
        ->assertSee('Seminar Pending Uji')
        ->assertSee('Menunggu verifikasi Kasubbag Umpeg')
        ->assertSee('KJ-20261229-0155')
        ->assertSee('SDN Disetujui Uji')
        ->assertDontSee('KJ-20261229-0202')
        ->assertDontSee('SDN Selesai Uji')
        ->assertDontSee('KJ-20261229-0303')
        ->assertDontSee('SMP Ditolak Uji')
        ->assertDontSee('BK-20261229-0404')
        ->assertDontSee('Acara Dibatalkan Uji')
        ->assertDontSee('BK-20261229-0505')
        ->assertDontSee('Acara Berlangsung Uji')
        ->assertDontSee('BK-20261229-0606')
        ->assertDontSee('Acara Lewat Tanggal')
        ->assertDontSee('KJ-20261229-0707')
        ->assertDontSee('PAUD Lewat Tanggal')
        ->assertDontSee('Nama Rahasia Pemohon')
        ->assertDontSee('Nama Rahasia PIC Aktif')
        ->assertDontSee('628111222333')
        ->assertDontSee('628111999888')
        ->assertDontSee('Catatan Rahasia Booking')
        ->assertDontSee('Catatan Rahasia Petugas')
        ->assertDontSee('Catatan Rahasia Kunjungan Aktif')
        ->assertDontSee('letters/bookings/secret.pdf')
        ->assertDontSee('letters/visits/secret-active.pdf');

    // Deep-link pre-filtering on dedicated /monitoring page
    $this->get(route('public.monitoring.page', ['q' => 'BK-20261229-0101']))
        ->assertOk()
        ->assertSee('Seminar Pending Uji')
        ->assertDontSee('SDN Disetujui Uji');
});

it('supports searching and filtering active unexecuted submissions without exposing PII or excluded statuses', function () {
    $room = Room::factory()->create();
    $futureDate = now()->addDays(3)->toDateString();
    $pastDate = now()->subDays(2)->toDateString();

    RoomBooking::factory()->create([
        'room_id' => $room->id,
        'booking_code' => 'BK-20261230-0001',
        'event_title' => 'Workshop Arsip Digital',
        'organization' => 'Dinas Arsip',
        'booking_date' => $futureDate,
        'borrower_name' => 'Rahasia Pemohon 2',
        'phone' => '628777888999',
        'status' => RoomBooking::STATUS_PENDING,
    ]);

    // Excluded: already checked in
    RoomBooking::factory()->approved()->create([
        'room_id' => $room->id,
        'booking_code' => 'BK-20261230-0002',
        'event_title' => 'Bedah Buku Sastra',
        'organization' => 'Forum Sastra',
        'booking_date' => $futureDate,
        'checked_in_at' => now(),
    ]);

    // Excluded: rejected
    RoomBooking::factory()->create([
        'room_id' => $room->id,
        'booking_code' => 'BK-20261230-0003',
        'event_title' => 'Rapat Ditolak',
        'booking_date' => $futureDate,
        'status' => RoomBooking::STATUS_REJECTED,
    ]);

    // Excluded: cancelled
    VisitSchedule::factory()->create([
        'visit_code' => 'KJ-20261230-0002',
        'institution_name' => 'SMA Dibatalkan',
        'visit_date' => $futureDate,
        'status' => VisitSchedule::STATUS_CANCELLED,
    ]);

    // Excluded: past date
    VisitSchedule::factory()->approved()->create([
        'visit_code' => 'KJ-20261230-0003',
        'institution_name' => 'MTs Kemarin',
        'visit_date' => $pastDate,
    ]);

    VisitSchedule::factory()->approved()->create([
        'visit_code' => 'KJ-20261230-0001',
        'institution_name' => 'TK Harapan Bangsa',
        'visit_date' => $futureDate,
        'pic_name' => 'Rahasia PIC 2',
        'phone' => '628999000111',
    ]);

    // Search by keyword
    $this->getJson(route('public.monitoring.index', ['q' => 'arsip']))
        ->assertOk()
        ->assertJsonCount(1, 'items')
        ->assertJsonPath('items.0.code', 'BK-20261230-0001')
        ->assertJsonPath('items.0.stage', 'pending')
        ->assertJsonPath('summary', [
            'total' => 1,
            'pending' => 1,
            'approved' => 0,
        ])
        ->assertDontSee('Rahasia Pemohon 2')
        ->assertDontSee('628777888999');

    // Filter by type=visit
    $this->getJson(route('public.monitoring.index', ['type' => 'visit']))
        ->assertOk()
        ->assertJsonCount(1, 'items')
        ->assertJsonPath('items.0.code', 'KJ-20261230-0001')
        ->assertJsonPath('items.0.stage', 'approved')
        ->assertJsonPath('summary', [
            'total' => 1,
            'pending' => 0,
            'approved' => 1,
        ])
        ->assertDontSee('Rahasia PIC 2')
        ->assertDontSee('628999000111');

    // Filter by status=approved (excludes checked-in & past-date)
    $this->getJson(route('public.monitoring.index', ['status' => 'approved']))
        ->assertOk()
        ->assertJsonCount(1, 'items')
        ->assertJsonPath('items.0.code', 'KJ-20261230-0001')
        ->assertJsonPath('summary', [
            'total' => 1,
            'pending' => 0,
            'approved' => 1,
        ]);

    // Explicit ?status=rejected or ?status=cancelled still never returns excluded statuses
    $this->getJson(route('public.monitoring.index', ['status' => 'rejected']))
        ->assertOk()
        ->assertJsonCount(2, 'items')
        ->assertJsonPath('summary', [
            'total' => 2,
            'pending' => 1,
            'approved' => 1,
        ])
        ->assertDontSee('BK-20261230-0003')
        ->assertDontSee('KJ-20261230-0002');

    $this->getJson(route('public.monitoring.index', ['status' => 'cancelled']))
        ->assertOk()
        ->assertJsonCount(2, 'items')
        ->assertDontSee('BK-20261230-0003')
        ->assertDontSee('KJ-20261230-0002');
});

it('caches monitoring feed as a plain array and invalidates it on booking or visit changes', function () {
    $service = app(PublicDashboardService::class);
    $service->getMonitoringFeed();

    expect(Cache::has(PublicDashboardService::KEY_MONITORING))->toBeTrue();
    expect(Cache::get(PublicDashboardService::KEY_MONITORING))->toBeArray();

    RoomBooking::factory()->create();
    expect(Cache::has(PublicDashboardService::KEY_MONITORING))->toBeFalse();

    $service->getMonitoringFeed();
    expect(Cache::has(PublicDashboardService::KEY_MONITORING))->toBeTrue();

    VisitSchedule::factory()->create();
    expect(Cache::has(PublicDashboardService::KEY_MONITORING))->toBeFalse();
});
