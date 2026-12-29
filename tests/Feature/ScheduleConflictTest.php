<?php

use App\Models\BlackoutDate;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\User;
use App\Services\RoomBookingService;
use App\Services\VisitScheduleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    Queue::fake();
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);
});

it('blocks overlapping approved room bookings on the same room and date', function () {
    $room = Room::factory()->create(['is_active' => true]);
    $date = now()->addDays(5)->toDateString();

    RoomBooking::factory()->approved()->create([
        'room_id' => $room->id,
        'booking_date' => $date,
        'start_time' => '09:00:00',
        'end_time' => '12:00:00',
    ]);

    $service = app(RoomBookingService::class);

    expect(fn () => $service->create([
        'room_id' => $room->id,
        'borrower_name' => 'Tester',
        'organization' => 'Org',
        'phone' => '081234567890',
        'event_title' => 'Bentrok',
        'booking_date' => $date,
        'start_time' => '11:00',
        'end_time' => '13:00',
    ]))->toThrow(ValidationException::class);
});

it('allows adjacent time slots and different rooms without conflict', function () {
    $room1 = Room::factory()->create(['is_active' => true]);
    $room2 = Room::factory()->create(['is_active' => true]);
    $date = now()->addDays(5)->toDateString();

    RoomBooking::factory()->approved()->create([
        'room_id' => $room1->id,
        'booking_date' => $date,
        'start_time' => '09:00:00',
        'end_time' => '11:00:00',
    ]);

    $service = app(RoomBookingService::class);

    $adjacent = $service->create([
        'room_id' => $room1->id,
        'borrower_name' => 'Adjacent',
        'organization' => 'Org',
        'phone' => '081234567891',
        'event_title' => 'Sesi Siang',
        'booking_date' => $date,
        'start_time' => '11:00',
        'end_time' => '13:00',
    ]);

    $otherRoom = $service->create([
        'room_id' => $room2->id,
        'borrower_name' => 'Other Room',
        'organization' => 'Org',
        'phone' => '081234567892',
        'event_title' => 'Ruang Berbeda',
        'booking_date' => $date,
        'start_time' => '09:00',
        'end_time' => '11:00',
    ]);

    expect($adjacent->exists)->toBeTrue();
    expect($otherRoom->exists)->toBeTrue();
});

it('ignores rejected and cancelled bookings when checking conflicts', function () {
    $room = Room::factory()->create(['is_active' => true]);
    $date = now()->addDays(5)->toDateString();

    RoomBooking::factory()->create([
        'room_id' => $room->id,
        'booking_date' => $date,
        'start_time' => '09:00:00',
        'end_time' => '12:00:00',
        'status' => RoomBooking::STATUS_REJECTED,
    ]);

    RoomBooking::factory()->create([
        'room_id' => $room->id,
        'booking_date' => $date,
        'start_time' => '09:00:00',
        'end_time' => '12:00:00',
        'status' => RoomBooking::STATUS_CANCELLED,
    ]);

    $created = app(RoomBookingService::class)->create([
        'room_id' => $room->id,
        'borrower_name' => 'Valid',
        'organization' => 'Org',
        'phone' => '081234567893',
        'event_title' => 'Jadwal Baru',
        'booking_date' => $date,
        'start_time' => '09:00',
        'end_time' => '12:00',
    ]);

    expect($created->exists)->toBeTrue();
});

it('prevents approving a second pending booking that overlaps an approved one', function () {
    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole('superadmin');

    $room = Room::factory()->create(['is_active' => true]);
    $date = now()->addDays(6)->toDateString();

    $first = RoomBooking::factory()->create([
        'room_id' => $room->id,
        'booking_date' => $date,
        'start_time' => '09:00:00',
        'end_time' => '12:00:00',
        'status' => RoomBooking::STATUS_PENDING,
    ]);

    $second = RoomBooking::factory()->create([
        'room_id' => $room->id,
        'booking_date' => $date,
        'start_time' => '10:00:00',
        'end_time' => '13:00:00',
        'status' => RoomBooking::STATUS_PENDING,
    ]);

    $service = app(RoomBookingService::class);
    $service->updateStatus($first, RoomBooking::STATUS_APPROVED, $admin);

    expect(fn () => $service->updateStatus($second, RoomBooking::STATUS_APPROVED, $admin))
        ->toThrow(ValidationException::class);
});

it('enforces blackout date scopes for booking and visit schedules', function () {
    $room = Room::factory()->create(['is_active' => true]);
    $bookingOnlyDate = now()->addDays(10)->toDateString();
    $visitOnlyDate = now()->addDays(11)->toDateString();

    BlackoutDate::factory()->create(['date' => $bookingOnlyDate, 'scope' => BlackoutDate::SCOPE_BOOKING]);
    BlackoutDate::factory()->create(['date' => $visitOnlyDate, 'scope' => BlackoutDate::SCOPE_VISIT]);

    $bookingService = app(RoomBookingService::class);
    $visitService = app(VisitScheduleService::class);

    expect(fn () => $bookingService->create([
        'room_id' => $room->id,
        'borrower_name' => 'A',
        'organization' => 'Org',
        'phone' => '081234567890',
        'event_title' => 'Blocked',
        'booking_date' => $bookingOnlyDate,
        'start_time' => '09:00',
        'end_time' => '11:00',
    ]))->toThrow(ValidationException::class);

    // Visit is allowed on booking-only blackout date
    $visit = $visitService->create([
        'institution_name' => 'SDN 1',
        'pic_name' => 'PIC',
        'phone' => '081234567890',
        'visit_date' => $bookingOnlyDate,
        'start_time' => '09:00',
        'end_time' => '11:00',
        'estimated_visitors' => 20,
        'purpose' => 'Belajar',
    ]);
    expect($visit->exists)->toBeTrue();

    // Visit is blocked on visit-only blackout date
    expect(fn () => $visitService->create([
        'institution_name' => 'SDN 2',
        'pic_name' => 'PIC',
        'phone' => '081234567890',
        'visit_date' => $visitOnlyDate,
        'start_time' => '09:00',
        'end_time' => '11:00',
        'estimated_visitors' => 20,
        'purpose' => 'Belajar',
    ]))->toThrow(ValidationException::class);
});
