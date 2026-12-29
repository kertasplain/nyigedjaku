<?php

namespace App\Http\Controllers;

use App\Services\PublicDashboardService;
use Illuminate\View\View;

class PublicTestimonialController extends Controller
{
    public function index(PublicDashboardService $dashboardService): View
    {
        $testimonials = $dashboardService->getTestimonials();

        return view('public.testimonials', [
            'testimonials' => $testimonials,
            'averageRating' => $testimonials->isNotEmpty()
                ? round((float) $testimonials->avg('rating'), 1)
                : 0.0,
        ]);
    }
}
