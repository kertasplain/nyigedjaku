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

    $service->getTestimonials();
    $service->getFaqs();
    expect(Cache::get(PublicDashboardService::KEY_TESTIMONIALS))->toBeArray();
    expect(Cache::get(PublicDashboardService::KEY_FAQS))->toBeArray();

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

it('hydrates testimonials and faqs safely with serializable_classes disabled', function () {
    config([
        'cache.default' => 'file',
        'cache.serializable_classes' => false,
    ]);
    Cache::forgetDriver('file');
    Cache::store('file')->clear();

    Testimonial::factory()->create(['sender_name' => 'Serial Test', 'is_published' => true]);
    Faq::factory()->create(['question' => 'Serial FAQ?', 'is_published' => true]);

    $service = app(PublicDashboardService::class);

    // First call populates cache; second call retrieves serialized array from file store
    $firstTestimonials = $service->getTestimonials();
    $secondTestimonials = $service->getTestimonials();
    $firstFaqs = $service->getFaqs();
    $secondFaqs = $service->getFaqs();

    expect($firstTestimonials)->toHaveCount(1);
    expect($secondTestimonials)->toHaveCount(1);
    expect($secondTestimonials->first())->toBeInstanceOf(Testimonial::class);
    expect($secondTestimonials->first()->sender_name)->toBe('Serial Test');

    expect($firstFaqs)->toHaveCount(1);
    expect($secondFaqs)->toHaveCount(1);
    expect($secondFaqs->first())->toBeInstanceOf(Faq::class);
    expect($secondFaqs->first()->question)->toBe('Serial FAQ?');
});
