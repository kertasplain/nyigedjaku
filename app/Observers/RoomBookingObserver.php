<?php

namespace App\Observers;

use App\Models\RoomBooking;
use App\Services\PublicDashboardService;
use Carbon\Carbon;

class RoomBookingObserver
{
    public function __construct(private readonly PublicDashboardService $dashboardService) {}

    public function saved(RoomBooking $booking): void
    {
        $this->invalidate($booking);
    }

    public function deleted(RoomBooking $booking): void
    {
        $this->invalidate($booking);
    }

    private function invalidate(RoomBooking $booking): void
    {
        $this->dashboardService->forgetStats();
        $this->dashboardService->forgetMonitoring();

        if ($booking->booking_date) {
            $this->dashboardService->forgetBookingCalendar($booking->booking_date->format('Y-m'));
        }

        $originalDate = $booking->getOriginal('booking_date');
        if ($originalDate) {
            $this->dashboardService->forgetBookingCalendar(Carbon::parse($originalDate)->format('Y-m'));
        }
    }
}
