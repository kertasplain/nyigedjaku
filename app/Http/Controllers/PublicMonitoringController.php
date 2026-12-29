<?php

namespace App\Http\Controllers;

use App\Services\PublicDashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicMonitoringController extends Controller
{
    public function page(Request $request, PublicDashboardService $dashboardService): View
    {
        $q = trim((string) $request->query('q', ''));
        $type = trim((string) $request->query('type', ''));
        $status = trim((string) $request->query('status', ''));

        $monitoringItems = $dashboardService->searchMonitoring(
            $q !== '' ? $q : null,
            $type !== '' ? $type : null,
            $status !== '' ? $status : null,
        );

        return view('public.monitoring', [
            'monitoringItems' => $monitoringItems,
            'initialFilters' => [
                'q' => $q,
                'type' => $type,
                'status' => $status,
            ],
        ]);
    }

    public function index(Request $request, PublicDashboardService $dashboardService): JsonResponse
    {
        $items = $dashboardService->searchMonitoring(
            $request->query('q'),
            $request->query('type'),
            $request->query('status'),
        );

        $counts = [
            'total' => count($items),
            'pending' => 0,
            'approved' => 0,
        ];

        foreach ($items as $item) {
            if ($item['status'] === 'pending') {
                $counts['pending']++;
            } elseif ($item['status'] === 'approved') {
                $counts['approved']++;
            }
        }

        return response()->json([
            'items' => $items,
            'summary' => $counts,
        ]);
    }
}
