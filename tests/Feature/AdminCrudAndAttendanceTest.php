<?php

use App\Models\BlackoutDate;
use App\Models\Faq;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\Testimonial;
use App\Models\User;
use App\Models\VisitSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    Queue::fake();
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'satpam', 'guard_name' => 'web']);
});

it('allows superadmin to perform CRUD on rooms, blackout dates, testimonials, faqs, and satpam accounts', function () {
    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole('superadmin');

    $this->actingAs($admin);

    $this->post(route('admin.rooms.store'), [
        'name' => 'Ruang Test',
        'code' => 'TST-01',
        'capacity' => 50,
        'location' => 'Lantai 1',
        'facilities_text' => 'AC, Proyektor, Wi-Fi',
        'is_active' => 1,
    ])->assertRedirect(route('admin.rooms.index'));

    $room = Room::where('code', 'TST-01')->first();
    expect($room)->not->toBeNull();
    expect($room->facilities)->toBe(['AC', 'Proyektor', 'Wi-Fi']);

    $this->post(route('admin.blackout-dates.store'), [
        'date' => now()->addDays(20)->toDateString(),
        'reason' => 'Libur Nasional',
        'scope' => BlackoutDate::SCOPE_ALL,
    ])->assertRedirect(route('admin.blackout-dates.index'));
    expect(BlackoutDate::where('reason', 'Libur Nasional')->exists())->toBeTrue();

    $this->post(route('admin.testimonials.store'), [
        'sender_name' => 'Pak Joko',
        'institution_name' => 'SMAN 1',
        'rating' => 5,
        'message' => 'Pelayanan luar biasa!',
        'is_published' => 1,
        'sort_order' => 1,
    ])->assertRedirect(route('admin.testimonials.index'));
    expect(Testimonial::where('sender_name', 'Pak Joko')->exists())->toBeTrue();

    $this->post(route('admin.faqs.store'), [
        'question' => 'Bagaimana prosedur?',
        'answer' => 'Isi formulir di website.',
        'is_published' => 1,
        'sort_order' => 1,
    ])->assertRedirect(route('admin.faqs.index'));
    expect(Faq::where('question', 'Bagaimana prosedur?')->exists())->toBeTrue();

    $this->post(route('admin.satpam.store'), [
        'name' => 'Satpam Malam',
        'email' => 'malam@dispuspa.test',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'is_active' => 1,
    ])->assertRedirect(route('admin.satpam.index'));

    $satpam = User::where('email', 'malam@dispuspa.test')->first();
    expect($satpam)->not->toBeNull();
    expect($satpam->hasRole('satpam'))->toBeTrue();
});

it('allows satpam to check-in, check-out, and record actual visitors only on approved schedules', function () {
    $satpam = User::factory()->create(['is_active' => true]);
    $satpam->assignRole('satpam');

    $today = now()->toDateString();
    $room = Room::factory()->create(['is_active' => true]);

    $approvedVisit = VisitSchedule::factory()->approved()->create(['visit_date' => $today]);
    $pendingVisit = VisitSchedule::factory()->create(['visit_date' => $today, 'status' => VisitSchedule::STATUS_PENDING]);
    $approvedBooking = RoomBooking::factory()->approved()->create(['room_id' => $room->id, 'booking_date' => $today]);

    $this->actingAs($satpam);

    $this->patch(route('pencatatan.visits.update', $approvedVisit), [
        'action' => 'check_in',
        'actual_visitors' => 42,
        'security_notes' => 'Tiba tepat waktu',
    ])->assertSessionHasNoErrors();

    $approvedVisit->refresh();
    expect($approvedVisit->checked_in_at)->not->toBeNull();
    expect($approvedVisit->actual_visitors)->toBe(42);
    expect($approvedVisit->security_notes)->toBe('Tiba tepat waktu');
    expect($approvedVisit->recorded_by)->toBe($satpam->id);

    $this->patch(route('pencatatan.visits.update', $pendingVisit), [
        'action' => 'check_in',
    ])->assertSessionHasErrors('status');

    $this->patch(route('pencatatan.bookings.update', $approvedBooking), [
        'action' => 'check_out',
        'security_notes' => 'Ruangan bersih dan aman',
    ])->assertSessionHasNoErrors();

    $approvedBooking->refresh();
    expect($approvedBooking->checked_in_at)->not->toBeNull();
    expect($approvedBooking->checked_out_at)->not->toBeNull();
    expect($approvedBooking->security_notes)->toBe('Ruangan bersih dan aman');
});
