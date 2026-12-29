<?php

use App\Models\BlackoutDate;
use App\Models\Faq;
use App\Models\RoomBooking;
use App\Models\Testimonial;
use App\Models\VisitSchedule;
use App\Services\PublicDashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

it('populates and invalidates public redis cache keys via observers', function () {
    Cache::flush();

    $service = app(PublicDashboardService::class);
    $date = now()->addDays(2);
    $ym = $date->format('Y-m');

    $service->getStats();
    $service->getTestimonials();
    $service->getFaqs();
    $service->getVisitEventsForMonth($ym);
    $service->getBookingEventsForMonth($ym);

    expect(Cache::has(PublicDashboardService::KEY_STATS))->toBeTrue();
    expect(Cache::has(PublicDashboardService::KEY_TESTIMONIALS))->toBeTrue();
    expect(Cache::has(PublicDashboardService::KEY_FAQS))->toBeTrue();
    expect(Cache::has(PublicDashboardService::visitCalendarKey($ym)))->toBeTrue();
    expect(Cache::has(PublicDashboardService::bookingCalendarKey($ym)))->toBeTrue();

    Testimonial::factory()->create();
    expect(Cache::has(PublicDashboardService::KEY_TESTIMONIALS))->toBeFalse();

    Faq::factory()->create();
    expect(Cache::has(PublicDashboardService::KEY_FAQS))->toBeFalse();

    VisitSchedule::factory()->approved()->create(['visit_date' => $date->toDateString()]);
    expect(Cache::has(PublicDashboardService::KEY_STATS))->toBeFalse();
    expect(Cache::has(PublicDashboardService::visitCalendarKey($ym)))->toBeFalse();

    $service->getStats();
    $service->getBookingEventsForMonth($ym);
    RoomBooking::factory()->approved()->create(['booking_date' => $date->toDateString()]);
    expect(Cache::has(PublicDashboardService::KEY_STATS))->toBeFalse();
    expect(Cache::has(PublicDashboardService::bookingCalendarKey($ym)))->toBeFalse();

    $service->getVisitEventsForMonth($ym);
    $service->getBookingEventsForMonth($ym);
    BlackoutDate::factory()->create(['date' => $date->toDateString()]);
    expect(Cache::has(PublicDashboardService::visitCalendarKey($ym)))->toBeFalse();
    expect(Cache::has(PublicDashboardService::bookingCalendarKey($ym)))->toBeFalse();
});
