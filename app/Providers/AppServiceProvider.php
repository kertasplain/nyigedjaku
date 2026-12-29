<?php

namespace App\Providers;

use App\Models\BlackoutDate;
use App\Models\Faq;
use App\Models\RoomBooking;
use App\Models\SiteSetting;
use App\Models\Testimonial;
use App\Models\VisitSchedule;
use App\Observers\BlackoutDateObserver;
use App\Observers\FaqObserver;
use App\Observers\RoomBookingObserver;
use App\Observers\SiteSettingObserver;
use App\Observers\TestimonialObserver;
use App\Observers\VisitScheduleObserver;
use App\Services\SiteSettingService;
use Carbon\Carbon;
use Illuminate\Foundation\Console\ServeCommand;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(SiteSettingService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Carbon::setLocale(config('app.locale', 'id'));

        if (class_exists(ServeCommand::class)) {
            ServeCommand::$passthroughVariables = array_values(array_unique([
                ...ServeCommand::$passthroughVariables,
                'TEMP',
                'TMP',
                'USERPROFILE',
            ]));
        }

        RoomBooking::observe(RoomBookingObserver::class);
        VisitSchedule::observe(VisitScheduleObserver::class);
        BlackoutDate::observe(BlackoutDateObserver::class);
        Testimonial::observe(TestimonialObserver::class);
        Faq::observe(FaqObserver::class);
        SiteSetting::observe(SiteSettingObserver::class);

        View::composer(['layouts.*', 'public.*', 'auth.*', 'admin.settings.*'], function ($view): void {
            $view->with('siteSettings', app(SiteSettingService::class)->all());
        });
    }
}
