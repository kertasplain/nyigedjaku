<?php

namespace App\Http\Controllers;

use App\Services\PublicDashboardService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class PublicCalendarController extends Controller
{
    public function __construct(private readonly PublicDashboardService $dashboardService) {}

    public function visits(Request $request): JsonResponse
    {
        [$start, $end] = $this->resolveRange($request);

        return response()
            ->json($this->dashboardService->getVisitEventsForRange($start, $end))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    public function bookings(Request $request): JsonResponse
    {
        [$start, $end] = $this->resolveRange($request);

        return response()
            ->json($this->dashboardService->getBookingEventsForRange($start, $end))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function resolveRange(Request $request): array
    {
        $start = $this->parseDateParam(
            $request->query('start'),
            now()->startOfMonth()
        );

        $end = $this->parseDateParam(
            $request->query('end'),
            $start->copy()->endOfMonth()
        );

        if ($end->lt($start)) {
            $end = $start->copy()->endOfMonth();
        }

        return [$start, $end];
    }

    private function parseDateParam(?string $value, Carbon $fallback): Carbon
    {
        $trimmed = trim((string) $value);
        if ($trimmed === '') {
            return $fallback;
        }

        if (preg_match('/^(\d{4}-\d{2}-\d{2})/', $trimmed, $matches)) {
            return Carbon::createFromFormat('Y-m-d', $matches[1])->startOfDay();
        }

        $normalized = preg_replace('/T(\d{2}:\d{2}:\d{2})\s+(\d{2}:\d{2})$/', 'T$1+$2', $trimmed) ?? $trimmed;

        try {
            return Carbon::parse($normalized)->startOfDay();
        } catch (Throwable) {
            return $fallback;
        }
    }
}
