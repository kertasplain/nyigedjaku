<?php

namespace App\Http\Controllers;

use App\Http\Requests\PublicRoomBookingRequest;
use App\Http\Requests\PublicVisitScheduleRequest;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\SubmissionLink;
use App\Models\VisitSchedule;
use App\Services\RoomBookingService;
use App\Services\SubmissionLinkService;
use App\Services\VisitScheduleService;
use App\Services\WhatsAppService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicSubmissionController extends Controller
{
    public function __construct(
        private readonly RoomBookingService $roomBookingService,
        private readonly VisitScheduleService $visitScheduleService,
        private readonly SubmissionLinkService $submissionLinkService,
        private readonly WhatsAppService $whatsAppService,
    ) {}

    public function showForm(string $token): View
    {
        $link = SubmissionLink::query()->where('token', $token)->firstOrFail();

        if (! $link->isUsable()) {
            return view('public.forms.invalid', [
                'link' => $link,
                'contactWaUrl' => $this->whatsAppService->buildPublicInquiryWaUrl($link->type),
            ]);
        }

        if ($link->type === SubmissionLink::TYPE_BOOKING) {
            return view('public.forms.booking', [
                'link' => $link,
                'rooms' => Room::query()->active()->orderBy('name')->get(),
            ]);
        }

        return view('public.forms.visit', [
            'link' => $link,
        ]);
    }

    public function submitForm(Request $request, string $token): RedirectResponse
    {
        $link = SubmissionLink::query()->where('token', $token)->firstOrFail();

        if (! $link->isUsable()) {
            return redirect()->route('public.submission.form', $link->token);
        }

        if ($link->type === SubmissionLink::TYPE_BOOKING) {
            /** @var PublicRoomBookingRequest $validatedRequest */
            $validatedRequest = app(PublicRoomBookingRequest::class);

            $booking = $this->roomBookingService->create(
                $validatedRequest->validated(),
                null,
                $validatedRequest->file('letter')
            );

            $this->submissionLinkService->markUsed($link, $booking);

            return redirect()
                ->route('public.submission.success', $link->token)
                ->with('submission_code', $booking->booking_code)
                ->with('submission_type', 'booking')
                ->with('verifier_label', 'Kasubbag Umpeg');
        }

        /** @var PublicVisitScheduleRequest $validatedRequest */
        $validatedRequest = app(PublicVisitScheduleRequest::class);

        $visit = $this->visitScheduleService->create(
            $validatedRequest->validated(),
            null,
            $validatedRequest->file('letter')
        );

        $this->submissionLinkService->markUsed($link, $visit);

        return redirect()
            ->route('public.submission.success', $link->token)
            ->with('submission_code', $visit->visit_code)
            ->with('submission_type', 'visit')
            ->with('verifier_label', 'Petugas Layanan');
    }

    public function success(string $token): View
    {
        $link = SubmissionLink::query()->where('token', $token)->firstOrFail();
        $code = session('submission_code');
        $type = session('submission_type', $link->type);
        $verifierLabel = session('verifier_label', $link->type === SubmissionLink::TYPE_BOOKING ? 'Kasubbag Umpeg' : 'Petugas Layanan');

        if (! $code && $link->isUsed()) {
            if ($link->submitted_type === RoomBooking::class && $link->submitted_id) {
                $code = RoomBooking::whereKey($link->submitted_id)->value('booking_code');
                $type = 'booking';
            } elseif ($link->submitted_type === VisitSchedule::class && $link->submitted_id) {
                $code = VisitSchedule::whereKey($link->submitted_id)->value('visit_code');
                $type = 'visit';
            }
        }

        return view('public.forms.success', [
            'link' => $link,
            'code' => $code,
            'type' => $type,
            'verifierLabel' => $verifierLabel,
        ]);
    }
}
