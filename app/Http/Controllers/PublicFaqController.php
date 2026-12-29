<?php

namespace App\Http\Controllers;

use App\Services\PublicDashboardService;
use Illuminate\View\View;

class PublicFaqController extends Controller
{
    public function index(PublicDashboardService $dashboardService): View
    {
        return view('public.faqs', [
            'faqs' => $dashboardService->getFaqs(),
        ]);
    }
}
