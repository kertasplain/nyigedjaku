<?php

namespace App\Observers;

use App\Models\Testimonial;
use App\Services\PublicDashboardService;

class TestimonialObserver
{
    public function __construct(private readonly PublicDashboardService $dashboardService) {}

    public function saved(Testimonial $testimonial): void
    {
        $this->dashboardService->forgetTestimonials();
    }

    public function deleted(Testimonial $testimonial): void
    {
        $this->dashboardService->forgetTestimonials();
    }
}
