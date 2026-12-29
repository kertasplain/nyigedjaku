<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NotificationLog;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\VisitSchedule;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $today = now()->toDateString();

        return view('admin.dashboard', [
            'metrics' => [
                'pending_bookings' => RoomBooking::query()->where('status', RoomBooking::STATUS_PENDING)->count(),
                'pending_visits' => VisitSchedule::query()->where('status', VisitSchedule::STATUS_PENDING)->count(),
                'today_bookings' => RoomBooking::query()->approved()->forDate($today)->count(),
                'today_visits' => VisitSchedule::query()->approved()->forDate($today)->count(),
                'active_rooms' => Room::query()->active()->count(),
                'failed_notifications' => NotificationLog::query()->where('status', NotificationLog::STATUS_FAILED)->count(),
            ],
            'recentBookings' => RoomBooking::query()->with('room:id,name,code')->latest('id')->limit(5)->get(),
            'recentVisits' => VisitSchedule::query()->latest('id')->limit(5)->get(),
        ]);
    }
}
