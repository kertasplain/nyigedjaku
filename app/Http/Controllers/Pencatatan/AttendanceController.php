<?php

namespace App\Http\Controllers\Pencatatan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pencatatan\RecordBookingAttendanceRequest;
use App\Http\Requests\Pencatatan\RecordVisitAttendanceRequest;
use App\Models\RoomBooking;
use App\Models\VisitSchedule;
use App\Services\RoomBookingService;
use App\Services\VisitScheduleService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function __construct(
        private readonly RoomBookingService $roomBookingService,
        private readonly VisitScheduleService $visitScheduleService,
    ) {}

    public function index(Request $request): View
    {
        $date = $request->filled('date')
            ? Carbon::parse((string) $request->query('date'))->toDateString()
            : now()->toDateString();

        $bookings = RoomBooking::query()
            ->with(['room:id,name,code,location', 'recorder:id,name'])
            ->approved()
            ->forDate($date)
            ->orderBy('start_time')
            ->get();

        $visits = VisitSchedule::query()
            ->with('recorder:id,name')
            ->approved()
            ->forDate($date)
            ->orderBy('start_time')
            ->get();

        return view('pencatatan.index', [
            'selectedDate' => $date,
            'bookings' => $bookings,
            'visits' => $visits,
        ]);
    }

    public function updateBooking(RecordBookingAttendanceRequest $request, RoomBooking $booking): RedirectResponse
    {
        $this->roomBookingService->recordAttendance($booking, $request->validated(), $request->user());

        return back()->with('success', "Pencatatan lapangan untuk {$booking->booking_code} berhasil disimpan.");
    }

    public function updateVisit(RecordVisitAttendanceRequest $request, VisitSchedule $visit): RedirectResponse
    {
        $this->visitScheduleService->recordAttendance($visit, $request->validated(), $request->user());

        return back()->with('success', "Pencatatan kehadiran untuk {$visit->visit_code} berhasil disimpan.");
    }
}
