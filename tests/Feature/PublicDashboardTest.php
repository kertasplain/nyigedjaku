<?php

use App\Jobs\SendWhatsAppNotificationJob;
use App\Models\BlackoutDate;
use App\Models\Faq;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\Testimonial;
use App\Models\VisitSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

it('displays public dashboard with stats, rooms, testimonials, and faqs without login', function () {
    $room = Room::factory()->create(['name' => 'Aula Utama Literasi', 'is_active' => true]);
    Testimonial::factory()->create(['sender_name' => 'Ibu Siti', 'is_published' => true]);
    Testimonial::factory()->create(['sender_name' => 'Draft Rahasia', 'is_published' => false]);
    Faq::factory()->create(['question' => 'Apakah gratis?', 'is_published' => true]);
    Faq::factory()->create(['question' => 'FAQ Draft', 'is_published' => false]);

    $this->get('/')
        ->assertOk()
        ->assertSee('Aula Utama Literasi')
        ->assertSee('Ibu Siti')
        ->assertDontSee('Draft Rahasia')
        ->assertSee('Apakah gratis?')
        ->assertDontSee('FAQ Draft');
});

it('returns only approved events and never leaks phone or security notes on public calendars', function () {
    $date = now()->addDays(2)->toDateString();
    $room = Room::factory()->create(['code' => 'AUL-01']);

    VisitSchedule::factory()->approved()->create([
        'institution_name' => 'SDN Mungkid 1',
        'pic_name' => 'Rahasia PIC',
        'phone' => '6281111111111',
        'visit_date' => $date,
        'security_notes' => 'Catatan Internal Satpam',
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
        ->assertDontSee('Catatan Internal Satpam');

    expect($visitJson->json())->toBeArray();

    $this->getJson("/kalender/peminjaman?start={$start}&end={$end}")
        ->assertOk()
        ->assertSee('Seminar Literasi')
        ->assertSee('Renovasi Gedung')
        ->assertDontSee('Booking Pending')
        ->assertDontSee('6282222222222')
        ->assertDontSee('Catatan Internal Booking')
        ->assertDontSee('Kondisi Kunci');
});

it('allows public submission of room bookings and visit schedules with unique codes', function () {
    Queue::fake();
    $room = Room::factory()->create(['is_active' => true]);
    $date = now()->addDays(4)->toDateString();

    $this->post(route('public.bookings.store'), [
        'room_id' => $room->id,
        'borrower_name' => 'Andi Pratama',
        'organization' => 'Komunitas Baca Magelang',
        'phone' => '081234567890',
        'event_title' => 'Bedah Buku Sejarah',
        'booking_date' => $date,
        'start_time' => '09:00',
        'end_time' => '11:30',
        'notes' => 'Butuh proyektor.',
    ])->assertRedirect(route('public.dashboard', ['tab' => 'bookings']));

    $booking = RoomBooking::first();
    expect($booking)->not->toBeNull();
    expect($booking->booking_code)->toStartWith('BK-');
    expect($booking->status)->toBe(RoomBooking::STATUS_PENDING);

    $this->post(route('public.visits.store'), [
        'institution_name' => 'SMPN 2 Muntilan',
        'pic_name' => 'Ibu Rina',
        'phone' => '085612345678',
        'visit_date' => $date,
        'start_time' => '08:30',
        'end_time' => '10:30',
        'estimated_visitors' => 45,
        'purpose' => 'Wisata literasi.',
    ])->assertRedirect(route('public.dashboard', ['tab' => 'visits']));

    $visit = VisitSchedule::first();
    expect($visit)->not->toBeNull();
    expect($visit->visit_code)->toStartWith('KJ-');
    expect($visit->status)->toBe(VisitSchedule::STATUS_PENDING);

    Queue::assertPushed(SendWhatsAppNotificationJob::class, 2);
});
