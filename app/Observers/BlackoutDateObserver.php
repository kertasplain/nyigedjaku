<?php

namespace App\Observers;

use App\Models\BlackoutDate;
use App\Services\PublicDashboardService;
use Carbon\Carbon;

class BlackoutDateObserver
{
    public function __construct(private readonly PublicDashboardService $dashboardService) {}

    public function saved(BlackoutDate $blackout): void
    {
        $this->invalidate($blackout);
    }

    public function deleted(BlackoutDate $blackout): void
    {
        $this->invalidate($blackout);
    }

    private function invalidate(BlackoutDate $blackout): void
    {
        $months = [];

        if ($blackout->date) {
            $months[] = $blackout->date->format('Y-m');
        }

        $originalDate = $blackout->getOriginal('date');
        if ($originalDate) {
            $months[] = Carbon::parse($originalDate)->format('Y-m');
        }

        foreach (array_unique($months) as $yearMonth) {
            $this->dashboardService->forgetVisitCalendar($yearMonth);
            $this->dashboardService->forgetBookingCalendar($yearMonth);
        }
    }
}
