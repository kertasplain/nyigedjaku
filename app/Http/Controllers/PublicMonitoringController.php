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
        $type = PublicDashboardService::normalizeMonitoringType($request->query('type'));
        $status = PublicDashboardService::normalizeMonitoringStatus($request->query('status')) ?? '';

        $monitoringItems = $dashboardService->searchMonitoring(
            null,
            $type,
            $status !== '' ? $status : null,
        );

        return view('public.monitoring', [
            'monitoringItems' => $monitoringItems,
            'initialFilters' => [
                'type' => $type,
                'status' => $status,
            ],
            'bucketCounts' => $dashboardService->getMonitoringBucketCounts($type),
            'typeCounts' => $dashboardService->getMonitoringCountsByType(),
        ]);
    }

    public function index(Request $request, PublicDashboardService $dashboardService): JsonResponse
    {
        $type = PublicDashboardService::normalizeMonitoringType($request->query('type'));
        $status = PublicDashboardService::normalizeMonitoringStatus($request->query('status')) ?? '';

        $items = $dashboardService->searchMonitoring(
            null,
            $type,
            $status !== '' ? $status : null,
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
            'type' => $type,
            'status' => $status,
            'items' => $items,
            'summary' => $counts,
            'bucket_counts' => $dashboardService->getMonitoringBucketCounts($type),
            'type_counts' => $dashboardService->getMonitoringCountsByType(),
        ]);
    }
}
