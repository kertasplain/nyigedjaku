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
        $status = PublicDashboardService::normalizeMonitoringStatus($request->query('status')) ?? '';

        $monitoringItems = $dashboardService->searchMonitoring(
            $q !== '' ? $q : null,
            null,
            $status !== '' ? $status : null,
        );

        return view('public.monitoring', [
            'monitoringItems' => $monitoringItems,
            'initialFilters' => [
                'q' => $q,
                'status' => $status,
            ],
        ]);
    }

    public function index(Request $request, PublicDashboardService $dashboardService): JsonResponse
    {
        $items = $dashboardService->searchMonitoring(
            $request->query('q'),
            null,
            $request->query('status'),
        );

        $counts = [
            'total' => count($items),
            'terlaksana' => 0,
            'menunggu' => 0,
            'tolak' => 0,
        ];

        foreach ($items as $item) {
            $bucket = $item['bucket'] ?? null;
            if ($bucket !== null && isset($counts[$bucket])) {
                $counts[$bucket]++;
            }
        }

        return response()->json([
            'items' => $items,
            'summary' => $counts,
        ]);
    }
}
