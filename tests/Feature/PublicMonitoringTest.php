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

it('displays monitoring page with terlaksana, menunggu, and tolak buckets including rejection note and zero PII leak', function () {
    $room = Room::factory()->create(['name' => 'Aula Utama']);
    $futureDate = now()->addDays(2)->toDateString();
    $pastDate = now()->subDay()->toDateString();

    // Menunggu: pending booking
    RoomBooking::factory()->create([
        'room_id' => $room->id,
        'booking_code' => 'BK-20261229-0101',
        'event_title' => 'Seminar Pending Uji',
        'organization' => 'Komunitas Literasi',
        'booking_date' => $futureDate,
        'borrower_name' => 'Nama Rahasia Pemohon',
        'phone' => '628111222333',
        'notes' => 'Catatan Internal Rahasia',
        'security_notes' => 'Catatan Rahasia Petugas',
        'letter_path' => 'letters/bookings/secret.pdf',
        'status' => RoomBooking::STATUS_PENDING,
    ]);

    // Menunggu: upcoming unexecuted approved visit
    VisitSchedule::factory()->approved()->create([
        'visit_code' => 'KJ-20261229-0155',
        'institution_name' => 'SDN Disetujui Menunggu',
        'visit_date' => $futureDate,
        'pic_name' => 'Nama Rahasia PIC Aktif',
        'phone' => '628111999888',
        'security_notes' => 'Catatan Rahasia Kunjungan Aktif',
        'letter_path' => 'letters/visits/secret-active.pdf',
    ]);

    // Terlaksana: completed visit (checked in & out)
    VisitSchedule::factory()->approved()->create([
        'visit_code' => 'KJ-20261229-0202',
        'institution_name' => 'SDN Selesai Uji',
        'visit_date' => $futureDate,
        'checked_in_at' => now()->subHours(2),
        'checked_out_at' => now()->subHour(),
    ]);

    // Terlaksana: past-date approved visit
    VisitSchedule::factory()->approved()->create([
        'visit_code' => 'KJ-20261229-0205',
        'institution_name' => 'PAUD Lewat Tanggal',
        'visit_date' => $pastDate,
    ]);

    // Tolak: rejected visit with rejection_reason
    VisitSchedule::factory()->create([
        'visit_code' => 'KJ-20261229-0303',
        'institution_name' => 'SMP Ditolak Uji',
        'visit_date' => $futureDate,
        'status' => VisitSchedule::STATUS_REJECTED,
        'rejection_reason' => 'Surat permohonan belum ditandatangani kepala sekolah.',
    ]);

    // Excluded: cancelled
    RoomBooking::factory()->create([
        'room_id' => $room->id,
        'booking_code' => 'BK-20261229-0404',
        'event_title' => 'Acara Dibatalkan Uji',
        'booking_date' => $futureDate,
        'status' => RoomBooking::STATUS_CANCELLED,
    ]);

    $this->get(route('public.dashboard'))
        ->assertOk()
        ->assertSee(route('public.monitoring.page'))
        ->assertSee('Pantau Pengajuanmu');

    $this->get(route('public.monitoring.page'))
        ->assertOk()
        ->assertSee('Monitoring Status Pengajuan')
        ->assertSee('Terlaksana')
        ->assertSee('Menunggu')
        ->assertSee('Tolak')
        ->assertDontSee('Filter layanan')
        ->assertSee('BK-20261229-0101')
        ->assertSee('KJ-20261229-0155')
        ->assertSee('KJ-20261229-0202')
        ->assertSee('KJ-20261229-0205')
        ->assertSee('KJ-20261229-0303')
        ->assertSee('Surat permohonan belum ditandatangani kepala sekolah.')
        ->assertDontSee('BK-20261229-0404')
        ->assertDontSee('Acara Dibatalkan Uji')
        ->assertDontSee('Nama Rahasia Pemohon')
        ->assertDontSee('Nama Rahasia PIC Aktif')
        ->assertDontSee('628111222333')
        ->assertDontSee('628111999888')
        ->assertDontSee('Catatan Internal Rahasia')
        ->assertDontSee('Catatan Rahasia Petugas')
        ->assertDontSee('Catatan Rahasia Kunjungan Aktif')
        ->assertDontSee('letters/bookings/secret.pdf')
        ->assertDontSee('letters/visits/secret-active.pdf');
});

it('filters monitoring endpoint strictly by terlaksana, menunggu, and tolak status buttons', function () {
    $room = Room::factory()->create();
    $futureDate = now()->addDays(3)->toDateString();
    $pastDate = now()->subDays(2)->toDateString();

    RoomBooking::factory()->create([
        'room_id' => $room->id,
        'booking_code' => 'BK-20261230-0001',
        'event_title' => 'Workshop Menunggu',
        'booking_date' => $futureDate,
        'status' => RoomBooking::STATUS_PENDING,
        'notes' => 'Pesan Internal Jangan Tampil',
    ]);

    VisitSchedule::factory()->approved()->create([
        'visit_code' => 'KJ-20261230-0001',
        'institution_name' => 'TK Menunggu Pelaksanaan',
        'visit_date' => $futureDate,
    ]);

    RoomBooking::factory()->approved()->create([
        'room_id' => $room->id,
        'booking_code' => 'BK-20261230-0002',
        'event_title' => 'Bedah Buku Checkin',
        'booking_date' => $futureDate,
        'checked_in_at' => now(),
    ]);

    VisitSchedule::factory()->approved()->create([
        'visit_code' => 'KJ-20261230-0003',
        'institution_name' => 'MTs Kemarin Terlaksana',
        'visit_date' => $pastDate,
    ]);

    RoomBooking::factory()->create([
        'room_id' => $room->id,
        'booking_code' => 'BK-20261230-0003',
        'event_title' => 'Rapat Ditolak',
        'booking_date' => $futureDate,
        'status' => RoomBooking::STATUS_REJECTED,
        'rejection_reason' => 'Jadwal bentrok dengan acara dinas.',
    ]);

    VisitSchedule::factory()->create([
        'visit_code' => 'KJ-20261230-0004',
        'institution_name' => 'SMA Dibatalkan',
        'visit_date' => $futureDate,
        'status' => VisitSchedule::STATUS_CANCELLED,
    ]);

    // Default all (excludes cancelled)
    $this->getJson(route('public.monitoring.index'))
        ->assertOk()
        ->assertJsonCount(5, 'items')
        ->assertJsonPath('summary', [
            'total' => 5,
            'terlaksana' => 2,
            'menunggu' => 2,
            'tolak' => 1,
        ])
        ->assertDontSee('KJ-20261230-0004')
        ->assertDontSee('Pesan Internal Jangan Tampil');

    // Filter: menunggu
    $this->getJson(route('public.monitoring.index', ['status' => 'menunggu']))
        ->assertOk()
        ->assertJsonCount(2, 'items')
        ->assertJsonPath('summary', [
            'total' => 2,
            'terlaksana' => 0,
            'menunggu' => 2,
            'tolak' => 0,
        ]);

    // Filter: terlaksana
    $this->getJson(route('public.monitoring.index', ['status' => 'terlaksana']))
        ->assertOk()
        ->assertJsonCount(2, 'items')
        ->assertJsonPath('summary', [
            'total' => 2,
            'terlaksana' => 2,
            'menunggu' => 0,
            'tolak' => 0,
        ]);

    // Filter: tolak
    $this->getJson(route('public.monitoring.index', ['status' => 'tolak']))
        ->assertOk()
        ->assertJsonCount(1, 'items')
        ->assertJsonPath('items.0.code', 'BK-20261230-0003')
        ->assertJsonPath('items.0.rejection_reason', 'Jadwal bentrok dengan acara dinas.')
        ->assertJsonPath('summary', [
            'total' => 1,
            'terlaksana' => 0,
            'menunggu' => 0,
            'tolak' => 1,
        ]);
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
