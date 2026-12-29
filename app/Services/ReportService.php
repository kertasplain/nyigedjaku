<?php

namespace App\Services;

use App\Models\RoomBooking;
use App\Models\VisitSchedule;
use Carbon\Carbon;

class ReportService
{
    /**
     * @return array<string, mixed>
     */
    public function generateSummary(string $startDate, string $endDate): array
    {
        $start = Carbon::parse($startDate)->toDateString();
        $end = Carbon::parse($endDate)->toDateString();

        $bookings = RoomBooking::query()
            ->with('room:id,name,code')
            ->whereDate('booking_date', '>=', $start)
            ->whereDate('booking_date', '<=', $end)
            ->orderBy('booking_date')
            ->orderBy('start_time')
            ->get();

        $visits = VisitSchedule::query()
            ->whereDate('visit_date', '>=', $start)
            ->whereDate('visit_date', '<=', $end)
            ->orderBy('visit_date')
            ->orderBy('start_time')
            ->get();

        $bookingsByRoom = $bookings
            ->groupBy('room_id')
            ->map(function ($group) {
                $room = $group->first()->room;

                return [
                    'room_name' => $room?->name ?? 'Tidak diketahui',
                    'room_code' => $room?->code ?? '-',
                    'total' => $group->count(),
                    'approved' => $group->where('status', RoomBooking::STATUS_APPROVED)->count(),
                    'checked_in' => $group->whereNotNull('checked_in_at')->count(),
                ];
            })
            ->sortByDesc('total')
            ->values();

        return [
            'start_date' => $start,
            'end_date' => $end,
            'bookings' => [
                'total' => $bookings->count(),
                'pending' => $bookings->where('status', RoomBooking::STATUS_PENDING)->count(),
                'approved' => $bookings->where('status', RoomBooking::STATUS_APPROVED)->count(),
                'rejected' => $bookings->where('status', RoomBooking::STATUS_REJECTED)->count(),
                'cancelled' => $bookings->where('status', RoomBooking::STATUS_CANCELLED)->count(),
                'checked_in' => $bookings->whereNotNull('checked_in_at')->count(),
                'by_room' => $bookingsByRoom,
                'items' => $bookings,
            ],
            'visits' => [
                'total' => $visits->count(),
                'pending' => $visits->where('status', VisitSchedule::STATUS_PENDING)->count(),
                'approved' => $visits->where('status', VisitSchedule::STATUS_APPROVED)->count(),
                'rejected' => $visits->where('status', VisitSchedule::STATUS_REJECTED)->count(),
                'cancelled' => $visits->where('status', VisitSchedule::STATUS_CANCELLED)->count(),
                'checked_in' => $visits->whereNotNull('checked_in_at')->count(),
                'estimated_visitors' => (int) $visits->where('status', VisitSchedule::STATUS_APPROVED)->sum('estimated_visitors'),
                'actual_visitors' => (int) $visits->where('status', VisitSchedule::STATUS_APPROVED)->sum(fn (VisitSchedule $v) => $v->actual_visitors ?? 0),
                'items' => $visits,
            ],
        ];
    }
}
