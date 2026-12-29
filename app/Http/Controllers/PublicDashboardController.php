<?php

namespace App\Http\Controllers;

use App\Models\SubmissionLink;
use App\Services\PublicDashboardService;
use App\Services\WhatsAppService;
use Illuminate\View\View;

class PublicDashboardController extends Controller
{
    public function __construct(
        private readonly PublicDashboardService $dashboardService,
        private readonly WhatsAppService $whatsAppService,
    ) {}

    public function index(): View
    {
        $rooms = $this->dashboardService->getActiveRooms();
        $rangeStart = now()->copy()->startOfMonth()->subWeek();
        $rangeEnd = now()->copy()->endOfMonth()->addWeek();

        return view('public.dashboard', [
            'stats' => $this->dashboardService->getStats(),
            'upcomingVisits' => $this->dashboardService->getUpcomingVisits(),
            'rooms' => $rooms,
            'csWaUrl' => $this->whatsAppService->buildPublicInquiryWaUrl(SubmissionLink::TYPE_ALL),
            'visitWaPhone' => $this->whatsAppService->resolvePublicContactPhone(SubmissionLink::TYPE_VISIT),
            'bookingWaPhone' => $this->whatsAppService->resolvePublicContactPhone(SubmissionLink::TYPE_BOOKING),
            'initialVisitEvents' => $this->dashboardService->getVisitEventsForRange($rangeStart, $rangeEnd),
            'initialBookingEvents' => $this->dashboardService->getBookingEventsForRange($rangeStart, $rangeEnd),
        ]);
    }
}
