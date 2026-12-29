<?php

namespace App\Http\Controllers;

use App\Http\Requests\PublicRoomBookingRequest;
use App\Http\Requests\PublicVisitScheduleRequest;
use App\Http\Requests\RequestSubmissionLinkRequest;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\SubmissionLink;
use App\Models\VisitSchedule;
use App\Services\RoomBookingService;
use App\Services\SubmissionLinkService;
use App\Services\VisitScheduleService;
use App\Services\WhatsAppService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class PublicSubmissionController extends Controller
{
    public function __construct(
        private readonly RoomBookingService $roomBookingService,
        private readonly VisitScheduleService $visitScheduleService,
        private readonly SubmissionLinkService $submissionLinkService,
        private readonly WhatsAppService $whatsAppService,
    ) {}

    public function requestLink(RequestSubmissionLinkRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $phone = $this->whatsAppService->extractPersonalPhone($validated['phone']);

        if ($phone === '' || strlen($phone) < 10 || strlen($phone) > 15) {
            return response()->json([
                'ok' => false,
                'message' => 'Nomor WhatsApp tidak valid. Gunakan format 08xxxxxxxxxx atau 628xxxxxxxxxx.',
            ], 422);
        }

        $cooldownKey = "wa_link_cooldown:{$phone}";
        if (Cache::has($cooldownKey)) {
            return response()->json([
                'ok' => false,
                'message' => 'Tautan formulir baru saja dikirim ke nomor tersebut. Mohon tunggu 1 menit sebelum meminta ulang.',
            ], 429);
        }

        $preferredDate = filled($validated['preferred_date'] ?? null)
            ? (string) $validated['preferred_date']
            : null;

        $link = $this->submissionLinkService->generate([
            'type' => SubmissionLink::TYPE_ALL,
            'recipient_name' => $validated['name'],
            'recipient_phone' => $phone,
            'expires_in_hours' => 48,
            'notes' => $preferredDate ? "Rencana tanggal dari kalender: {$preferredDate}" : null,
        ], null);

        $result = $this->whatsAppService->sendSubmissionLinkViaGowa($link, $phone);

        if ($result['ok']) {
            Cache::put($cooldownKey, true, now()->addSeconds(60));

            return response()->json([
                'ok' => true,
                'message' => 'Tautan formulir pengajuan telah dibuat dan dikirim otomatis ke WhatsApp Anda melalui GOWA. Silakan periksa pesan WhatsApp Anda.',
            ]);
        }

        return response()->json([
            'ok' => false,
            'message' => 'Gagal mengirim tautan otomatis via GOWA saat ini. Silakan coba lagi atau hubungi Customer Service.',
            'cs_wa_url' => $this->whatsAppService->buildPublicInquiryWaUrl(SubmissionLink::TYPE_ALL, null, $preferredDate),
        ], 502);
    }

    public function showForm(string $token): View
    {
        $link = SubmissionLink::query()->where('token', $token)->firstOrFail();

        if (! $link->isUsable()) {
            return view('public.forms.invalid', [
                'link' => $link,
                'contactWaUrl' => $this->whatsAppService->buildPublicInquiryWaUrl($link->type),
            ]);
        }

        $defaultFormType = in_array((string) old('form_type'), [SubmissionLink::TYPE_BOOKING, SubmissionLink::TYPE_VISIT], true)
            ? (string) old('form_type')
            : (in_array($link->type, [SubmissionLink::TYPE_BOOKING, SubmissionLink::TYPE_VISIT], true)
                ? $link->type
                : SubmissionLink::TYPE_BOOKING);

        return view('public.forms.unified', [
            'link' => $link,
            'rooms' => Room::query()->active()->orderBy('name')->get(),
            'defaultFormType' => $defaultFormType,
        ]);
    }

    public function submitForm(Request $request, string $token): RedirectResponse
    {
        $link = SubmissionLink::query()->where('token', $token)->firstOrFail();

        if (! $link->isUsable()) {
            return redirect()->route('public.submission.form', $link->token);
        }

        $chosenType = (string) $request->input('form_type', '');
        if (! in_array($chosenType, [SubmissionLink::TYPE_BOOKING, SubmissionLink::TYPE_VISIT], true)) {
            if (in_array($link->type, [SubmissionLink::TYPE_BOOKING, SubmissionLink::TYPE_VISIT], true)) {
                $chosenType = $link->type;
            } else {
                return back()
                    ->withInput()
                    ->withErrors(['form_type' => 'Silakan pilih jenis pengajuan: Peminjaman Gedung atau Jadwal Kunjungan.']);
            }
        }

        if ($chosenType === SubmissionLink::TYPE_BOOKING) {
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
                ->with('submission_type', SubmissionLink::TYPE_BOOKING)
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
            ->with('submission_type', SubmissionLink::TYPE_VISIT)
            ->with('verifier_label', 'Petugas Layanan');
    }

    public function success(string $token): View
    {
        $link = SubmissionLink::query()->where('token', $token)->firstOrFail();
        $code = session('submission_code');
        $type = session('submission_type');

        if (! $type && $link->isUsed()) {
            if ($link->submitted_type === RoomBooking::class) {
                $type = SubmissionLink::TYPE_BOOKING;
            } elseif ($link->submitted_type === VisitSchedule::class) {
                $type = SubmissionLink::TYPE_VISIT;
            }
        }

        if (! in_array($type, [SubmissionLink::TYPE_BOOKING, SubmissionLink::TYPE_VISIT], true)) {
            $type = $link->type === SubmissionLink::TYPE_VISIT
                ? SubmissionLink::TYPE_VISIT
                : SubmissionLink::TYPE_BOOKING;
        }

        if (! $code && $link->isUsed()) {
            if ($link->submitted_type === RoomBooking::class && $link->submitted_id) {
                $code = RoomBooking::whereKey($link->submitted_id)->value('booking_code');
            } elseif ($link->submitted_type === VisitSchedule::class && $link->submitted_id) {
                $code = VisitSchedule::whereKey($link->submitted_id)->value('visit_code');
            }
        }

        $verifierLabel = session(
            'verifier_label',
            $type === SubmissionLink::TYPE_BOOKING ? 'Kasubbag Umpeg' : 'Petugas Layanan'
        );

        return view('public.forms.success', [
            'link' => $link,
            'code' => $code,
            'type' => $type,
            'verifierLabel' => $verifierLabel,
        ]);
    }
}
