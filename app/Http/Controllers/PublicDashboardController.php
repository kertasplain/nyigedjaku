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

        $roomWaUrls = [];
        foreach ($rooms as $room) {
            $roomWaUrls[$room->id] = $this->whatsAppService->buildPublicInquiryWaUrl(
                SubmissionLink::TYPE_BOOKING,
                $room->name
            );
        }

        return view('public.dashboard', [
            'stats' => $this->dashboardService->getStats(),
            'upcomingVisits' => $this->dashboardService->getUpcomingVisits(),
            'rooms' => $rooms,
            'roomWaUrls' => $roomWaUrls,
            'visitWaUrl' => $this->whatsAppService->buildPublicInquiryWaUrl(SubmissionLink::TYPE_VISIT),
            'bookingWaUrl' => $this->whatsAppService->buildPublicInquiryWaUrl(SubmissionLink::TYPE_BOOKING),
            'visitWaPhone' => $this->whatsAppService->resolvePublicContactPhone(SubmissionLink::TYPE_VISIT),
            'bookingWaPhone' => $this->whatsAppService->resolvePublicContactPhone(SubmissionLink::TYPE_BOOKING),
        ]);
    }
}
