<?php

use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\User;
use App\Models\VisitSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    Queue::fake();
    Storage::fake('local');
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'kasubbag_umpeg', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'petugas_layanan', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'kabid_perpustakaan', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'petugas_lapangan', 'guard_name' => 'web']);
});

it('redirects guests away from internal routes', function () {
    $this->get('/admin')->assertRedirect('/login');
    $this->get('/admin/rooms')->assertRedirect('/login');
    $this->get('/admin/bookings')->assertRedirect('/login');
    $this->get('/admin/visits')->assertRedirect('/login');
    $this->get('/admin/roles')->assertRedirect('/login');
    $this->get('/pencatatan')->assertRedirect('/login');
});

it('forbids petugas lapangan from accessing admin routes and shows petugas lapangan wording', function () {
    $petugas = User::factory()->create(['is_active' => true]);
    $petugas->assignRole('petugas_lapangan');

    $this->actingAs($petugas);

    $this->get('/admin')->assertForbidden();
    $this->get('/admin/rooms')->assertForbidden();
    $this->get('/admin/bookings')->assertForbidden();
    $this->get('/admin/visits')->assertForbidden();
    $this->get('/admin/roles')->assertForbidden();
    $this->get('/admin/notifications')->assertForbidden();
    $this->get('/admin/petugas')->assertForbidden();
    $this->get('/pencatatan')
        ->assertOk()
        ->assertSee('Petugas Lapangan')
        ->assertDontSee('Satpam');
});

it('allows kasubbag umpeg to verify only room bookings and view booking letters', function () {
    $kasubbag = User::factory()->create(['is_active' => true]);
    $kasubbag->assignRole('kasubbag_umpeg');

    Storage::disk('local')->put('letters/bookings/sample.pdf', 'PDF CONTENT');
    Storage::disk('local')->put('letters/visits/sample.pdf', 'PDF CONTENT');

    $room = Room::factory()->create(['is_active' => true]);
    $booking = RoomBooking::factory()->create([
        'room_id' => $room->id,
        'status' => RoomBooking::STATUS_PENDING,
        'letter_path' => 'letters/bookings/sample.pdf',
    ]);
    $visit = VisitSchedule::factory()->create([
        'status' => VisitSchedule::STATUS_PENDING,
        'letter_path' => 'letters/visits/sample.pdf',
    ]);

    $this->actingAs($kasubbag);

    $this->get('/admin/bookings')
        ->assertOk()
        ->assertSee('Verifikasi Peminjaman Gedung')
        ->assertSee('open-letter-preview', false);
    $this->get(route('admin.bookings.letter', $booking))->assertOk();
    $this->get(route('admin.bookings.letter', ['booking' => $booking, 'download' => 1]))
        ->assertOk()
        ->assertHeader('content-disposition', "attachment; filename=surat-peminjaman-{$booking->booking_code}.pdf");
    $this->patch(route('admin.bookings.status', $booking), ['status' => RoomBooking::STATUS_REJECTED])
        ->assertSessionHasErrors('rejection_reason');
    $this->patch(route('admin.bookings.status', $booking), [
        'status' => RoomBooking::STATUS_REJECTED,
        'rejection_reason' => 'Ruangan sedang dipakai kegiatan dinas.',
    ])->assertSessionHasNoErrors();
    expect($booking->refresh()->status)->toBe(RoomBooking::STATUS_REJECTED);
    expect($booking->rejection_reason)->toBe('Ruangan sedang dipakai kegiatan dinas.');
    $this->get('/admin/bookings')->assertOk()->assertSee('Ruangan sedang dipakai kegiatan dinas.');

    // Approve clears rejection note
    $this->patch(route('admin.bookings.status', $booking), ['status' => RoomBooking::STATUS_APPROVED])->assertSessionHasNoErrors();
    expect($booking->refresh()->status)->toBe(RoomBooking::STATUS_APPROVED);
    expect($booking->rejection_reason)->toBeNull();

    // Forbidden on visits, admin dashboard, rooms, roles, and pencatatan
    $this->get('/admin')->assertForbidden();
    $this->get('/admin/visits')->assertForbidden();
    $this->get(route('admin.visits.letter', $visit))->assertForbidden();
    $this->patch(route('admin.visits.status', $visit), ['status' => VisitSchedule::STATUS_APPROVED])->assertForbidden();
    $this->get('/admin/rooms')->assertForbidden();
    $this->get('/admin/roles')->assertForbidden();
    $this->get('/pencatatan')->assertForbidden();
});

it('allows petugas layanan to verify only visit schedules and view visit letters', function () {
    $layanan = User::factory()->create(['is_active' => true]);
    $layanan->assignRole('petugas_layanan');

    Storage::disk('local')->put('letters/bookings/sample.pdf', 'PDF CONTENT');
    Storage::disk('local')->put('letters/visits/sample.pdf', 'PDF CONTENT');

    $room = Room::factory()->create(['is_active' => true]);
    $booking = RoomBooking::factory()->create([
        'room_id' => $room->id,
        'status' => RoomBooking::STATUS_PENDING,
        'letter_path' => 'letters/bookings/sample.pdf',
    ]);
    $visit = VisitSchedule::factory()->create([
        'status' => VisitSchedule::STATUS_PENDING,
        'letter_path' => 'letters/visits/sample.pdf',
    ]);

    $this->actingAs($layanan);

    $this->get('/admin/visits')
        ->assertOk()
        ->assertSee('Verifikasi Jadwal Kunjungan')
        ->assertSee('open-letter-preview', false);
    $this->get(route('admin.visits.letter', $visit))->assertOk();
    $this->get(route('admin.visits.letter', ['visit' => $visit, 'download' => 1]))
        ->assertOk()
        ->assertHeader('content-disposition', "attachment; filename=surat-kunjungan-{$visit->visit_code}.pdf");
    $this->patch(route('admin.visits.status', $visit), ['status' => VisitSchedule::STATUS_REJECTED])
        ->assertSessionHasErrors('rejection_reason');
    $this->patch(route('admin.visits.status', $visit), [
        'status' => VisitSchedule::STATUS_REJECTED,
        'rejection_reason' => 'Kuota kunjungan pada jam tersebut penuh.',
    ])->assertSessionHasNoErrors();
    expect($visit->refresh()->status)->toBe(VisitSchedule::STATUS_REJECTED);
    expect($visit->rejection_reason)->toBe('Kuota kunjungan pada jam tersebut penuh.');
    $this->get('/admin/visits')->assertOk()->assertSee('Kuota kunjungan pada jam tersebut penuh.');

    // Approve clears rejection note
    $this->patch(route('admin.visits.status', $visit), ['status' => VisitSchedule::STATUS_APPROVED])->assertSessionHasNoErrors();
    expect($visit->refresh()->status)->toBe(VisitSchedule::STATUS_APPROVED);
    expect($visit->rejection_reason)->toBeNull();

    // Forbidden on bookings, admin dashboard, rooms, roles, and pencatatan
    $this->get('/admin')->assertForbidden();
    $this->get('/admin/bookings')->assertForbidden();
    $this->get(route('admin.bookings.letter', $booking))->assertForbidden();
    $this->patch(route('admin.bookings.status', $booking), ['status' => RoomBooking::STATUS_APPROVED])->assertForbidden();
    $this->get('/admin/rooms')->assertForbidden();
    $this->get('/admin/roles')->assertForbidden();
    $this->get('/pencatatan')->assertForbidden();
});

it('restricts kabid perpustakaan to receiving approved visits only without verification authority', function () {
    $kabid = User::factory()->create(['is_active' => true]);
    $kabid->assignRole('kabid_perpustakaan');

    Storage::disk('local')->put('letters/visits/approved.pdf', 'APPROVED PDF');
    Storage::disk('local')->put('letters/visits/pending.pdf', 'PENDING PDF');

    $approvedVisit = VisitSchedule::factory()->approved()->create([
        'institution_name' => 'SDN Disetujui Kabid',
        'letter_path' => 'letters/visits/approved.pdf',
    ]);
    $pendingVisit = VisitSchedule::factory()->create([
        'institution_name' => 'SDN Pending Rahasia',
        'status' => VisitSchedule::STATUS_PENDING,
        'letter_path' => 'letters/visits/pending.pdf',
    ]);

    $this->actingAs($kabid);

    $this->get('/admin/visits')
        ->assertOk()
        ->assertSee('Daftar Kunjungan Diterima')
        ->assertSee('SDN Disetujui Kabid')
        ->assertDontSee('SDN Pending Rahasia')
        ->assertSee('Hanya Lihat');

    $this->get(route('admin.visits.letter', $approvedVisit))->assertOk();
    $this->get(route('admin.visits.letter', $pendingVisit))->assertForbidden();
    $this->patch(route('admin.visits.status', $pendingVisit), ['status' => VisitSchedule::STATUS_APPROVED])->assertForbidden();
    $this->patch(route('admin.visits.status', $approvedVisit), ['status' => VisitSchedule::STATUS_CANCELLED])->assertForbidden();

    // Forbidden on bookings, rooms, roles, dashboard, and pencatatan
    $this->get('/admin')->assertForbidden();
    $this->get('/admin/bookings')->assertForbidden();
    $this->get('/admin/rooms')->assertForbidden();
    $this->get('/admin/roles')->assertForbidden();
    $this->get('/pencatatan')->assertForbidden();
});

it('allows superadmin full management access and restricts verification status updates to assigned verifiers', function () {
    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole('superadmin');

    Storage::disk('local')->put('letters/bookings/sample.pdf', 'PDF CONTENT');
    Storage::disk('local')->put('letters/visits/sample.pdf', 'PDF CONTENT');

    $room = Room::factory()->create(['is_active' => true]);
    $booking = RoomBooking::factory()->create([
        'room_id' => $room->id,
        'status' => RoomBooking::STATUS_PENDING,
        'letter_path' => 'letters/bookings/sample.pdf',
    ]);
    $visit = VisitSchedule::factory()->create([
        'status' => VisitSchedule::STATUS_PENDING,
        'letter_path' => 'letters/visits/sample.pdf',
    ]);

    $this->actingAs($admin);

    $this->get('/admin')->assertOk();
    $this->get('/admin/rooms')->assertOk();
    $this->get('/admin/bookings')->assertOk();
    $this->get(route('admin.bookings.letter', $booking))->assertOk();
    $this->get('/admin/visits')->assertOk();
    $this->get(route('admin.visits.letter', $visit))->assertOk();
    $this->get('/admin/blackout-dates')->assertOk();
    $this->get('/admin/testimonials')->assertOk();
    $this->get('/admin/faqs')->assertOk();
    $this->get('/admin/roles')->assertOk();
    $this->get('/admin/petugas')->assertOk();
    $this->get('/admin/notifications')->assertOk();
    $this->get('/admin/reports')->assertOk();
    $this->get('/pencatatan')->assertOk();

    // Status verification is strictly delegated to Kasubbag Umpeg & Petugas Layanan
    $this->patch(route('admin.bookings.status', $booking), ['status' => RoomBooking::STATUS_APPROVED])->assertForbidden();
    $this->patch(route('admin.visits.status', $visit), ['status' => VisitSchedule::STATUS_APPROVED])->assertForbidden();
});

it('logs out deactivated users on protected routes', function () {
    $user = User::factory()->create(['is_active' => false]);
    $user->assignRole('petugas_lapangan');

    $this->actingAs($user)
        ->get('/pencatatan')
        ->assertRedirect('/login');

    $this->assertGuest();
});
