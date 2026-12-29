<?php

namespace App\Observers;

use App\Models\Faq;
use App\Services\PublicDashboardService;

class FaqObserver
{
    public function __construct(private readonly PublicDashboardService $dashboardService) {}

    public function saved(Faq $faq): void
    {
        $this->dashboardService->forgetFaqs();
    }

    public function deleted(Faq $faq): void
    {
        $this->dashboardService->forgetFaqs();
    }
}
