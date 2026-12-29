<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreVisitScheduleRequest;
use App\Http\Requests\Admin\UpdateVisitScheduleRequest;
use App\Http\Requests\Admin\UpdateVisitStatusRequest;
use App\Models\VisitSchedule;
use App\Services\VisitScheduleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VisitScheduleController extends Controller
{
    public function __construct(private readonly VisitScheduleService $visitScheduleService) {}

    public function index(Request $request): View
    {
        $isReceiverOnly = $request->user()?->isVisitReceiverOnly() ?? false;

        $visits = VisitSchedule::query()
            ->with('approver:id,name')
            ->when($isReceiverOnly, fn ($q) => $q->where('status', VisitSchedule::STATUS_APPROVED))
            ->when(! $isReceiverOnly && $request->filled('status'), fn ($q) => $q->where('status', (string) $request->query('status')))
            ->when($request->filled('date'), fn ($q) => $q->whereDate('visit_date', (string) $request->query('date')))
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.visits.index', compact('visits', 'isReceiverOnly'));
    }

    public function create(): View
    {
        return view('admin.visits.create', [
            'visit' => new VisitSchedule(['status' => VisitSchedule::STATUS_PENDING]),
        ]);
    }

    public function store(StoreVisitScheduleRequest $request): RedirectResponse
    {
        $visit = $this->visitScheduleService->create(
            $request->validated(),
            $request->user(),
            $request->file('letter')
        );

        return redirect()
            ->route('admin.visits.index')
            ->with('success', "Jadwal kunjungan {$visit->visit_code} berhasil dibuat.");
    }

    public function edit(VisitSchedule $visit): View
    {
        return view('admin.visits.edit', compact('visit'));
    }

    public function update(UpdateVisitScheduleRequest $request, VisitSchedule $visit): RedirectResponse
    {
        $this->visitScheduleService->update(
            $visit,
            $request->validated(),
            $request->user(),
            $request->file('letter')
        );

        return redirect()
            ->route('admin.visits.index')
            ->with('success', "Jadwal kunjungan {$visit->visit_code} berhasil diperbarui.");
    }

    public function updateStatus(UpdateVisitStatusRequest $request, VisitSchedule $visit): RedirectResponse
    {
        $validated = $request->validated();

        $updated = $this->visitScheduleService->updateStatus(
            $visit,
            $validated['status'],
            $request->user(),
            $validated['rejection_reason'] ?? null,
        );

        return back()->with('success', "Status {$updated->visit_code} diperbarui menjadi {$updated->statusLabel()}.");
    }

    public function downloadLetter(Request $request, VisitSchedule $visit): StreamedResponse
    {
        if (($request->user()?->isVisitReceiverOnly() ?? false) && $visit->status !== VisitSchedule::STATUS_APPROVED) {
            abort(403, 'Anda hanya dapat melihat surat kunjungan yang sudah disetujui.');
        }

        abort_unless(
            $visit->letter_path && Storage::disk('local')->exists($visit->letter_path),
            404,
            'File surat permohonan tidak ditemukan.'
        );

        $extension = pathinfo($visit->letter_path, PATHINFO_EXTENSION);
        $filename = "surat-kunjungan-{$visit->visit_code}".($extension ? ".{$extension}" : '');

        if ($request->boolean('download')) {
            return Storage::disk('local')->download($visit->letter_path, $filename);
        }

        return Storage::disk('local')->response($visit->letter_path, $filename);
    }

    public function destroy(VisitSchedule $visit): RedirectResponse
    {
        $code = $visit->visit_code;
        $this->visitScheduleService->delete($visit);

        return redirect()->route('admin.visits.index')->with('success', "Jadwal kunjungan {$code} berhasil dihapus.");
    }
}
