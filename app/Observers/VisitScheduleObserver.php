<?php

namespace App\Observers;

use App\Models\VisitSchedule;
use App\Services\PublicDashboardService;
use Carbon\Carbon;

class VisitScheduleObserver
{
    public function __construct(private readonly PublicDashboardService $dashboardService) {}

    public function saved(VisitSchedule $visit): void
    {
        $this->invalidate($visit);
    }

    public function deleted(VisitSchedule $visit): void
    {
        $this->invalidate($visit);
    }

    private function invalidate(VisitSchedule $visit): void
    {
        $this->dashboardService->forgetStats();
        $this->dashboardService->forgetMonitoring();

        if ($visit->visit_date) {
            $this->dashboardService->forgetVisitCalendar($visit->visit_date->format('Y-m'));
        }

        $originalDate = $visit->getOriginal('visit_date');
        if ($originalDate) {
            $this->dashboardService->forgetVisitCalendar(Carbon::parse($originalDate)->format('Y-m'));
        }
    }
}
