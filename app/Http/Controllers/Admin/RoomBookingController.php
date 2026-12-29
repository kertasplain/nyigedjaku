<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRoomBookingRequest;
use App\Http\Requests\Admin\UpdateBookingStatusRequest;
use App\Http\Requests\Admin\UpdateRoomBookingRequest;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Services\RoomBookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RoomBookingController extends Controller
{
    public function __construct(private readonly RoomBookingService $roomBookingService) {}

    public function index(Request $request): View
    {
        $bookings = RoomBooking::query()
            ->with(['room:id,name,code', 'approver:id,name'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', (string) $request->query('status')))
            ->when($request->filled('room_id'), fn ($q) => $q->where('room_id', (int) $request->query('room_id')))
            ->when($request->filled('date'), fn ($q) => $q->whereDate('booking_date', (string) $request->query('date')))
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.bookings.index', [
            'bookings' => $bookings,
            'rooms' => Room::query()->orderBy('name')->get(['id', 'name', 'code']),
        ]);
    }

    public function create(): View
    {
        return view('admin.bookings.create', [
            'booking' => new RoomBooking(['status' => RoomBooking::STATUS_PENDING]),
            'rooms' => Room::query()->active()->orderBy('name')->get(),
        ]);
    }

    public function store(StoreRoomBookingRequest $request): RedirectResponse
    {
        $booking = $this->roomBookingService->create(
            $request->validated(),
            $request->user(),
            $request->file('letter')
        );

        return redirect()
            ->route('admin.bookings.index')
            ->with('success', "Peminjaman gedung {$booking->booking_code} berhasil dibuat.");
    }

    public function edit(RoomBooking $booking): View
    {
        return view('admin.bookings.edit', [
            'booking' => $booking,
            'rooms' => Room::query()->orderBy('name')->get(),
        ]);
    }

    public function update(UpdateRoomBookingRequest $request, RoomBooking $booking): RedirectResponse
    {
        $this->roomBookingService->update(
            $booking,
            $request->validated(),
            $request->user(),
            $request->file('letter')
        );

        return redirect()
            ->route('admin.bookings.index')
            ->with('success', "Peminjaman gedung {$booking->booking_code} berhasil diperbarui.");
    }

    public function updateStatus(UpdateBookingStatusRequest $request, RoomBooking $booking): RedirectResponse
    {
        $validated = $request->validated();

        $updated = $this->roomBookingService->updateStatus(
            $booking,
            $validated['status'],
            $request->user(),
            $validated['notes'] ?? null,
            $validated['rejection_reason'] ?? null,
        );

        return back()->with('success', "Status {$updated->booking_code} diperbarui menjadi {$updated->statusLabel()}.");
    }

    public function downloadLetter(Request $request, RoomBooking $booking): StreamedResponse
    {
        abort_unless(
            $booking->letter_path && Storage::disk('local')->exists($booking->letter_path),
            404,
            'File surat permohonan tidak ditemukan.'
        );

        $extension = pathinfo($booking->letter_path, PATHINFO_EXTENSION);
        $filename = "surat-peminjaman-{$booking->booking_code}".($extension ? ".{$extension}" : '');

        if ($request->boolean('download')) {
            return Storage::disk('local')->download($booking->letter_path, $filename);
        }

        return Storage::disk('local')->response($booking->letter_path, $filename);
    }

    public function destroy(RoomBooking $booking): RedirectResponse
    {
        $code = $booking->booking_code;
        $this->roomBookingService->delete($booking);

        return redirect()->route('admin.bookings.index')->with('success', "Peminjaman {$code} berhasil dihapus.");
    }
}
