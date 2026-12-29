<?php

namespace App\Services;

use App\Models\BlackoutDate;
use App\Models\Room;
use App\Models\RoomBooking;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class ScheduleConflictService
{
    public function normalizeTime(string $time): string
    {
        $trimmed = trim($time);

        if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $trimmed)) {
            return $trimmed;
        }

        if (preg_match('/^\d{2}:\d{2}$/', $trimmed)) {
            return $trimmed.':00';
        }

        return Carbon::parse($trimmed)->format('H:i:s');
    }

    public function normalizeDate(string $date): string
    {
        return Carbon::parse($date)->toDateString();
    }

    public function findBlackoutDate(string $date, string $type): ?BlackoutDate
    {
        $normalizedDate = $this->normalizeDate($date);

        return BlackoutDate::query()
            ->whereDate('date', $normalizedDate)
            ->whereIn('scope', [BlackoutDate::SCOPE_ALL, $type])
            ->first();
    }

    public function hasRoomBookingConflict(
        int $roomId,
        string $date,
        string $startTime,
        string $endTime,
        ?int $ignoreBookingId = null
    ): bool {
        $normalizedDate = $this->normalizeDate($date);
        $normalizedStart = $this->normalizeTime($startTime);
        $normalizedEnd = $this->normalizeTime($endTime);

        return RoomBooking::query()
            ->where('room_id', $roomId)
            ->whereDate('booking_date', $normalizedDate)
            ->where('status', RoomBooking::STATUS_APPROVED)
            ->when($ignoreBookingId !== null, fn ($query) => $query->where('id', '!=', $ignoreBookingId))
            ->where('start_time', '<', $normalizedEnd)
            ->where('end_time', '>', $normalizedStart)
            ->exists();
    }

    /**
     * @throws ValidationException
     */
    public function assertRoomBookingAvailable(
        int $roomId,
        string $date,
        string $startTime,
        string $endTime,
        ?int $ignoreBookingId = null
    ): void {
        $normalizedDate = $this->normalizeDate($date);
        $normalizedStart = $this->normalizeTime($startTime);
        $normalizedEnd = $this->normalizeTime($endTime);

        if ($normalizedEnd <= $normalizedStart) {
            throw ValidationException::withMessages([
                'end_time' => 'Jam selesai harus lebih besar dari jam mulai.',
            ]);
        }

        $room = Room::query()->find($roomId);
        if (! $room || ! $room->is_active) {
            throw ValidationException::withMessages([
                'room_id' => 'Ruangan tidak tersedia atau sedang tidak aktif.',
            ]);
        }

        $blackout = $this->findBlackoutDate($normalizedDate, BlackoutDate::SCOPE_BOOKING);
        if ($blackout) {
            throw ValidationException::withMessages([
                'booking_date' => "Tanggal {$normalizedDate} ditutup untuk peminjaman gedung: {$blackout->reason}.",
            ]);
        }

        if ($this->hasRoomBookingConflict($roomId, $normalizedDate, $normalizedStart, $normalizedEnd, $ignoreBookingId)) {
            throw ValidationException::withMessages([
                'start_time' => 'Jadwal bentrok dengan peminjaman ruangan yang sudah disetujui pada rentang jam tersebut.',
            ]);
        }
    }

    /**
     * @throws ValidationException
     */
    public function assertVisitDateAvailable(string $date, ?string $startTime = null, ?string $endTime = null): void
    {
        $normalizedDate = $this->normalizeDate($date);

        if ($startTime !== null && $endTime !== null) {
            $normalizedStart = $this->normalizeTime($startTime);
            $normalizedEnd = $this->normalizeTime($endTime);

            if ($normalizedEnd <= $normalizedStart) {
                throw ValidationException::withMessages([
                    'end_time' => 'Jam selesai harus lebih besar dari jam mulai.',
                ]);
            }
        }

        $blackout = $this->findBlackoutDate($normalizedDate, BlackoutDate::SCOPE_VISIT);
        if ($blackout) {
            throw ValidationException::withMessages([
                'visit_date' => "Tanggal {$normalizedDate} ditutup untuk kunjungan perpustakaan: {$blackout->reason}.",
            ]);
        }
    }
}
