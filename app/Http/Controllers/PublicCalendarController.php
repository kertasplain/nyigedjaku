<?php

namespace App\Http\Controllers;

use App\Services\PublicDashboardService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicCalendarController extends Controller
{
    public function __construct(private readonly PublicDashboardService $dashboardService) {}

    public function visits(Request $request): JsonResponse
    {
        [$start, $end] = $this->resolveRange($request);

        return response()->json(
            $this->dashboardService->getVisitEventsForRange($start, $end)
        );
    }

    public function bookings(Request $request): JsonResponse
    {
        [$start, $end] = $this->resolveRange($request);

        return response()->json(
            $this->dashboardService->getBookingEventsForRange($start, $end)
        );
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function resolveRange(Request $request): array
    {
        $start = $request->filled('start')
            ? Carbon::parse((string) $request->query('start'))
            : now()->startOfMonth();

        $end = $request->filled('end')
            ? Carbon::parse((string) $request->query('end'))
            : $start->copy()->endOfMonth();

        return [$start, $end];
    }
}
