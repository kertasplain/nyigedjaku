<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reportService) {}

    public function index(Request $request): View
    {
        $startDate = (string) $request->query('start_date', now()->startOfMonth()->toDateString());
        $endDate = (string) $request->query('end_date', now()->endOfMonth()->toDateString());

        $report = $this->reportService->generateSummary($startDate, $endDate);

        return view('admin.reports.index', compact('report'));
    }
}
