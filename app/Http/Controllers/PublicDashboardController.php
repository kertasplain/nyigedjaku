<?php

namespace App\Http\Controllers;

use App\Services\PublicDashboardService;
use Illuminate\View\View;

class PublicDashboardController extends Controller
{
    public function __construct(private readonly PublicDashboardService $dashboardService) {}

    public function index(): View
    {
        return view('public.dashboard', [
            'stats' => $this->dashboardService->getStats(),
            'upcomingVisits' => $this->dashboardService->getUpcomingVisits(),
            'rooms' => $this->dashboardService->getActiveRooms(),
            'testimonials' => $this->dashboardService->getTestimonials(),
            'faqs' => $this->dashboardService->getFaqs(),
        ]);
    }
}
