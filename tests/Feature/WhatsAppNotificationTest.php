<?php

use App\Jobs\SendWhatsAppNotificationJob;
use App\Models\NotificationLog;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\User;
use App\Models\VisitSchedule;
use App\Services\RoomBookingService;
use App\Services\VisitScheduleService;
use App\Services\WhatsAppService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);

    config([
        'services.whatsapp.enabled' => true,
        'services.whatsapp.api_url' => 'https://wa.test/send',
        'services.whatsapp.api_token' => 'secret-token',
        'services.whatsapp.admin_phone' => '628999999999',
    ]);
});

it('dispatches whatsapp notifications on submit and status transitions', function () {
    Queue::fake();

    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole('superadmin');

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

    expect(NotificationLog::where('event', NotificationLog::EVENT_SUBMITTED)->where('recipient_phone', '628999999999')->exists())->toBeTrue();

    $service->updateStatus($booking, RoomBooking::STATUS_APPROVED, $admin);
    expect(NotificationLog::where('event', NotificationLog::EVENT_APPROVED)->where('recipient_phone', '6281234567890')->exists())->toBeTrue();

    $service->updateStatus($booking, RoomBooking::STATUS_CANCELLED, $admin);
    expect(NotificationLog::where('event', NotificationLog::EVENT_CANCELLED)->exists())->toBeTrue();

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
    $visitService->updateStatus($visit, VisitSchedule::STATUS_REJECTED, $admin);
    expect(NotificationLog::where('event', NotificationLog::EVENT_REJECTED)->where('recipient_phone', '6281355556666')->exists())->toBeTrue();

    Queue::assertPushed(SendWhatsAppNotificationJob::class, 5);
});

it('sends whatsapp payload via HTTP client and marks log as sent', function () {
    Http::fake([
        'https://wa.test/send' => Http::response(['ok' => true], 200),
    ]);

    $booking = RoomBooking::factory()->approved()->create([
        'phone' => '6281234567890',
    ]);

    $log = NotificationLog::query()->create([
        'notifiable_type' => RoomBooking::class,
        'notifiable_id' => $booking->id,
        'recipient_phone' => '6281234567890',
        'event' => NotificationLog::EVENT_APPROVED,
        'message' => 'Pesan uji',
        'status' => NotificationLog::STATUS_PENDING,
    ]);

    (new SendWhatsAppNotificationJob($log->id))->handle(app(WhatsAppService::class));

    $log->refresh();
    expect($log->status)->toBe(NotificationLog::STATUS_SENT);
    expect($log->sent_at)->not->toBeNull();

    Http::assertSent(fn ($request) => $request->url() === 'https://wa.test/send' && $request['target'] === '6281234567890');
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
