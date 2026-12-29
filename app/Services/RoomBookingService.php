<?php

namespace App\Services;

use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class RoomBookingService
{
    public function __construct(
        private readonly CodeGeneratorService $codeGenerator,
        private readonly ScheduleConflictService $conflictService,
        private readonly WhatsAppService $whatsAppService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?User $actor = null, ?UploadedFile $letter = null): RoomBooking
    {
        $letterPath = $letter?->store('letters/bookings', 'local');

        $booking = DB::transaction(function () use ($data, $actor, $letterPath): RoomBooking {
            $roomId = (int) $data['room_id'];
            Room::query()->whereKey($roomId)->lockForUpdate()->first();

            $bookingDate = $this->conflictService->normalizeDate((string) $data['booking_date']);
            $startTime = $this->conflictService->normalizeTime((string) $data['start_time']);
            $endTime = $this->conflictService->normalizeTime((string) $data['end_time']);

            $this->conflictService->assertRoomBookingAvailable($roomId, $bookingDate, $startTime, $endTime);

            $status = ($actor && $actor->hasRole('superadmin') && isset($data['status']))
                ? (string) $data['status']
                : RoomBooking::STATUS_PENDING;

            return RoomBooking::query()->create([
                'booking_code' => $this->codeGenerator->generateBookingCode($bookingDate),
                'room_id' => $roomId,
                'borrower_name' => (string) $data['borrower_name'],
                'organization' => (string) $data['organization'],
                'phone' => $this->whatsAppService->normalizePhone((string) $data['phone']) ?: (string) $data['phone'],
                'event_title' => (string) $data['event_title'],
                'booking_date' => $bookingDate,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'status' => $status,
                'notes' => $data['notes'] ?? null,
                'letter_path' => $letterPath,
                'approved_by' => ($status === RoomBooking::STATUS_APPROVED && $actor) ? $actor->id : null,
            ]);
        });

        if ($booking->status === RoomBooking::STATUS_APPROVED) {
            $this->whatsAppService->dispatchStatusNotifications($booking, RoomBooking::STATUS_APPROVED);
        } else {
            $this->whatsAppService->dispatchSubmissionNotifications($booking);
        }

        return $booking;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(RoomBooking $booking, array $data, User $actor, ?UploadedFile $letter = null): RoomBooking
    {
        $oldLetterPath = $booking->letter_path;
        $newLetterPath = $letter?->store('letters/bookings', 'local');

        $updated = DB::transaction(function () use ($booking, $data, $newLetterPath): RoomBooking {
            $roomId = (int) $data['room_id'];
            Room::query()->whereKey($roomId)->lockForUpdate()->first();

            $bookingDate = $this->conflictService->normalizeDate((string) $data['booking_date']);
            $startTime = $this->conflictService->normalizeTime((string) $data['start_time']);
            $endTime = $this->conflictService->normalizeTime((string) $data['end_time']);

            $this->conflictService->assertRoomBookingAvailable(
                $roomId,
                $bookingDate,
                $startTime,
                $endTime,
                $booking->id
            );

            $payload = [
                'room_id' => $roomId,
                'borrower_name' => (string) $data['borrower_name'],
                'organization' => (string) $data['organization'],
                'phone' => $this->whatsAppService->normalizePhone((string) $data['phone']) ?: (string) $data['phone'],
                'event_title' => (string) $data['event_title'],
                'booking_date' => $bookingDate,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'notes' => $data['notes'] ?? null,
            ];

            if ($newLetterPath !== null) {
                $payload['letter_path'] = $newLetterPath;
            }

            $booking->update($payload);

            return $booking->fresh('room');
        });

        if ($newLetterPath !== null && $oldLetterPath && Storage::disk('local')->exists($oldLetterPath)) {
            Storage::disk('local')->delete($oldLetterPath);
        }

        return $updated;
    }

    public function delete(RoomBooking $booking): void
    {
        $letterPath = $booking->letter_path;
        $booking->delete();

        if ($letterPath && Storage::disk('local')->exists($letterPath)) {
            Storage::disk('local')->delete($letterPath);
        }
    }

    public function updateStatus(RoomBooking $booking, string $status, User $actor, ?string $notes = null, ?string $rejectionReason = null): RoomBooking
    {
        $updated = DB::transaction(function () use ($booking, $status, $actor, $notes, $rejectionReason): RoomBooking {
            Room::query()->whereKey($booking->room_id)->lockForUpdate()->first();

            if ($status === RoomBooking::STATUS_APPROVED) {
                $this->conflictService->assertRoomBookingAvailable(
                    $booking->room_id,
                    $booking->booking_date->toDateString(),
                    (string) $booking->start_time,
                    (string) $booking->end_time,
                    $booking->id
                );
            }

            $payload = ['status' => $status];

            if ($notes !== null) {
                $payload['notes'] = $notes;
            }

            if ($status === RoomBooking::STATUS_REJECTED) {
                $reason = trim((string) ($rejectionReason ?? ''));
                $payload['rejection_reason'] = $reason !== '' ? $reason : null;
            } elseif ($status === RoomBooking::STATUS_APPROVED) {
                $payload['approved_by'] = $actor->id;
                $payload['rejection_reason'] = null;
            }

            $booking->update($payload);

            return $booking->fresh('room');
        });

        if (in_array($status, [RoomBooking::STATUS_APPROVED, RoomBooking::STATUS_REJECTED, RoomBooking::STATUS_CANCELLED], true)) {
            $this->whatsAppService->dispatchStatusNotifications($updated, $status);
        }

        return $updated;
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function recordAttendance(RoomBooking $booking, array $data, User $actor): RoomBooking
    {
        if ($booking->status !== RoomBooking::STATUS_APPROVED) {
            throw ValidationException::withMessages([
                'status' => 'Pencatatan kehadiran hanya dapat dilakukan untuk peminjaman yang sudah disetujui.',
            ]);
        }

        $action = $data['action'] ?? null;
        $payload = [
            'recorded_by' => $actor->id,
        ];

        if (array_key_exists('security_notes', $data)) {
            $payload['security_notes'] = $data['security_notes'];
        }

        if ($action === 'check_in' && $booking->checked_in_at === null) {
            $payload['checked_in_at'] = now();
        }

        if ($action === 'check_out') {
            if ($booking->checked_in_at === null) {
                $payload['checked_in_at'] = now();
            }
            $payload['checked_out_at'] = now();
        }

        $booking->update($payload);

        return $booking->fresh(['room', 'recorder']);
    }
}
