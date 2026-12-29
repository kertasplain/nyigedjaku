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

it('separates visit and booking monitoring pages without a search bar and leaks zero PII', function () {
    $room = Room::factory()->create(['name' => 'Aula Utama']);
    $futureDate = now()->addDays(2)->toDateString();
    $pastDate = now()->subDay()->toDateString();

    // Booking (Menunggu)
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

    // Booking (Tolak with rejection_reason)
    RoomBooking::factory()->create([
        'room_id' => $room->id,
        'booking_code' => 'BK-20261229-0303',
        'event_title' => 'Acara Gedung Ditolak',
        'booking_date' => $futureDate,
        'status' => RoomBooking::STATUS_REJECTED,
        'rejection_reason' => 'Aula sedang digunakan untuk kegiatan dinas.',
    ]);

    // Visit (Menunggu)
    VisitSchedule::factory()->approved()->create([
        'visit_code' => 'KJ-20261229-0155',
        'institution_name' => 'SDN Disetujui Menunggu',
        'visit_date' => $futureDate,
        'pic_name' => 'Nama Rahasia PIC Aktif',
        'phone' => '628111999888',
        'security_notes' => 'Catatan Rahasia Kunjungan Aktif',
        'letter_path' => 'letters/visits/secret-active.pdf',
    ]);

    // Visit (Terlaksana: checked in & out)
    VisitSchedule::factory()->approved()->create([
        'visit_code' => 'KJ-20261229-0202',
        'institution_name' => 'SDN Selesai Uji',
        'visit_date' => $futureDate,
        'checked_in_at' => now()->subHours(2),
        'checked_out_at' => now()->subHour(),
    ]);

    // Visit (Terlaksana: past-date approved)
    VisitSchedule::factory()->approved()->create([
        'visit_code' => 'KJ-20261229-0205',
        'institution_name' => 'PAUD Lewat Tanggal',
        'visit_date' => $pastDate,
    ]);

    // Visit (Tolak with rejection_reason)
    VisitSchedule::factory()->create([
        'visit_code' => 'KJ-20261229-0303',
        'institution_name' => 'SMP Ditolak Uji',
        'visit_date' => $futureDate,
        'status' => VisitSchedule::STATUS_REJECTED,
        'rejection_reason' => 'Surat permohonan belum ditandatangani kepala sekolah.',
    ]);

    // Excluded: cancelled booking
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

    // Default /monitoring shows Kunjungan only, without search bar, using Alpine component + relative URLs
    $this->get(route('public.monitoring.page'))
        ->assertOk()
        ->assertSee('Monitoring Status Pengajuan')
        ->assertSee('Monitoring Kunjungan')
        ->assertSee('Monitoring Peminjaman Gedung')
        ->assertSee("dispuspaMonitoring('monitoring-initial-state')", false)
        ->assertSee('"pageUrl":"\/monitoring"', false)
        ->assertSee('"apiUrl":"\/monitoring\/pengajuan"', false)
        ->assertDontSee('window.history.replaceState', false)
        ->assertSee('Terlaksana')
        ->assertSee('Menunggu')
        ->assertSee('Tolak')
        ->assertDontSee('placeholder="Cari', false)
        ->assertDontSee('type="text"', false)
        ->assertDontSee('Filter layanan')
        ->assertSee('KJ-20261229-0155')
        ->assertSee('KJ-20261229-0202')
        ->assertSee('KJ-20261229-0205')
        ->assertSee('KJ-20261229-0303')
        ->assertSee('Surat permohonan belum ditandatangani kepala sekolah.')
        ->assertDontSee('BK-20261229-0101')
        ->assertDontSee('BK-20261229-0303')
        ->assertDontSee('BK-20261229-0404')
        ->assertDontSee('Nama Rahasia PIC Aktif')
        ->assertDontSee('628111999888')
        ->assertDontSee('Catatan Rahasia Kunjungan Aktif')
        ->assertDontSee('letters/visits/secret-active.pdf');

    // /monitoring?type=booking shows Peminjaman Gedung only, without search bar
    $this->get(route('public.monitoring.page', ['type' => 'booking']))
        ->assertOk()
        ->assertSee('BK-20261229-0101')
        ->assertSee('BK-20261229-0303')
        ->assertSee('Aula sedang digunakan untuk kegiatan dinas.')
        ->assertDontSee('placeholder="Cari', false)
        ->assertDontSee('type="text"', false)
        ->assertDontSee('KJ-20261229-0155')
        ->assertDontSee('KJ-20261229-0202')
        ->assertDontSee('KJ-20261229-0303')
        ->assertDontSee('BK-20261229-0404')
        ->assertDontSee('Acara Dibatalkan Uji')
        ->assertDontSee('Nama Rahasia Pemohon')
        ->assertDontSee('628111222333')
        ->assertDontSee('Catatan Internal Rahasia')
        ->assertDontSee('Catatan Rahasia Petugas')
        ->assertDontSee('letters/bookings/secret.pdf');
});

it('filters separated visit and booking monitoring endpoints by status buckets', function () {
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

    // Default / type=visit returns only visits (excludes cancelled & bookings)
    $this->getJson(route('public.monitoring.index', ['type' => 'visit']))
        ->assertOk()
        ->assertJsonPath('type', 'visit')
        ->assertJsonCount(2, 'items')
        ->assertJsonPath('summary', [
            'total' => 2,
            'terlaksana' => 1,
            'menunggu' => 1,
            'tolak' => 0,
        ])
        ->assertJsonPath('bucket_counts', [
            'total' => 2,
            'terlaksana' => 1,
            'menunggu' => 1,
            'tolak' => 0,
        ])
        ->assertJsonPath('type_counts', [
            'visit' => 2,
            'booking' => 3,
        ])
        ->assertDontSee('BK-20261230-0001')
        ->assertDontSee('KJ-20261230-0004');

    // Visit filtered by status=menunggu keeps full bucket_counts
    $this->getJson(route('public.monitoring.index', ['type' => 'visit', 'status' => 'menunggu']))
        ->assertOk()
        ->assertJsonCount(1, 'items')
        ->assertJsonPath('items.0.code', 'KJ-20261230-0001')
        ->assertJsonPath('summary', [
            'total' => 1,
            'terlaksana' => 0,
            'menunggu' => 1,
            'tolak' => 0,
        ])
        ->assertJsonPath('bucket_counts', [
            'total' => 2,
            'terlaksana' => 1,
            'menunggu' => 1,
            'tolak' => 0,
        ]);

    // type=booking returns only bookings
    $this->getJson(route('public.monitoring.index', ['type' => 'booking']))
        ->assertOk()
        ->assertJsonPath('type', 'booking')
        ->assertJsonCount(3, 'items')
        ->assertJsonPath('summary', [
            'total' => 3,
            'terlaksana' => 1,
            'menunggu' => 1,
            'tolak' => 1,
        ])
        ->assertJsonPath('bucket_counts', [
            'total' => 3,
            'terlaksana' => 1,
            'menunggu' => 1,
            'tolak' => 1,
        ])
        ->assertDontSee('KJ-20261230-0001')
        ->assertDontSee('Pesan Internal Jangan Tampil');

    // Booking filtered by status=tolak keeps rejection_reason & full bucket_counts
    $this->getJson(route('public.monitoring.index', ['type' => 'booking', 'status' => 'tolak']))
        ->assertOk()
        ->assertJsonCount(1, 'items')
        ->assertJsonPath('items.0.code', 'BK-20261230-0003')
        ->assertJsonPath('items.0.rejection_reason', 'Jadwal bentrok dengan acara dinas.')
        ->assertJsonPath('summary', [
            'total' => 1,
            'terlaksana' => 0,
            'menunggu' => 0,
            'tolak' => 1,
        ])
        ->assertJsonPath('bucket_counts', [
            'total' => 3,
            'terlaksana' => 1,
            'menunggu' => 1,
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
