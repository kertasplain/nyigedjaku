<?php

namespace App\Http\Controllers;

use App\Http\Requests\PublicRoomBookingRequest;
use App\Http\Requests\PublicVisitScheduleRequest;
use App\Services\RoomBookingService;
use App\Services\VisitScheduleService;
use Illuminate\Http\RedirectResponse;

class PublicSubmissionController extends Controller
{
    public function __construct(
        private readonly RoomBookingService $roomBookingService,
        private readonly VisitScheduleService $visitScheduleService,
    ) {}

    public function storeBooking(PublicRoomBookingRequest $request): RedirectResponse
    {
        $booking = $this->roomBookingService->create(
            $request->validated(),
            null,
            $request->file('letter')
        );

        return redirect()
            ->route('public.dashboard', ['tab' => 'bookings'])
            ->with('submitted_form', 'booking')
            ->with('success', "Pengajuan peminjaman gedung berhasil dikirim dengan kode {$booking->booking_code}. Silakan tunggu verifikasi Kasubbag Umpeg melalui WhatsApp.");
    }

    public function storeVisit(PublicVisitScheduleRequest $request): RedirectResponse
    {
        $visit = $this->visitScheduleService->create(
            $request->validated(),
            null,
            $request->file('letter')
        );

        return redirect()
            ->route('public.dashboard', ['tab' => 'visits'])
            ->with('submitted_form', 'visit')
            ->with('success', "Pengajuan kunjungan berhasil dikirim dengan kode {$visit->visit_code}. Silakan tunggu verifikasi Kabid Perpustakaan melalui WhatsApp.");
    }
}
