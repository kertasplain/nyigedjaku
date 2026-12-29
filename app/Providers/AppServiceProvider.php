<?php

namespace App\Providers;

use App\Models\BlackoutDate;
use App\Models\Faq;
use App\Models\RoomBooking;
use App\Models\Testimonial;
use App\Models\VisitSchedule;
use App\Observers\BlackoutDateObserver;
use App\Observers\FaqObserver;
use App\Observers\RoomBookingObserver;
use App\Observers\TestimonialObserver;
use App\Observers\VisitScheduleObserver;
use Carbon\Carbon;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Carbon::setLocale(config('app.locale', 'id'));

        RoomBooking::observe(RoomBookingObserver::class);
        VisitSchedule::observe(VisitScheduleObserver::class);
        BlackoutDate::observe(BlackoutDateObserver::class);
        Testimonial::observe(TestimonialObserver::class);
        Faq::observe(FaqObserver::class);
    }
}
