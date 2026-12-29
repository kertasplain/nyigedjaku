<?php

namespace App\Services;

use App\Models\RoomBooking;
use App\Models\VisitSchedule;
use Carbon\Carbon;
use Carbon\CarbonInterface;

class CodeGeneratorService
{
    public function generateBookingCode(CarbonInterface|string $date): string
    {
        $dateSegment = Carbon::parse($date)->format('Ymd');
        $prefix = "BK-{$dateSegment}-";

        return $this->nextUniqueCode(RoomBooking::class, 'booking_code', $prefix);
    }

    public function generateVisitCode(CarbonInterface|string $date): string
    {
        $dateSegment = Carbon::parse($date)->format('Ymd');
        $prefix = "KJ-{$dateSegment}-";

        return $this->nextUniqueCode(VisitSchedule::class, 'visit_code', $prefix);
    }

    /**
     * @param  class-string<RoomBooking|VisitSchedule>  $modelClass
     */
    private function nextUniqueCode(string $modelClass, string $column, string $prefix): string
    {
        $latest = $modelClass::query()
            ->where($column, 'like', $prefix.'%')
            ->orderByDesc($column)
            ->value($column);

        $nextNumber = 1;
        if (is_string($latest) && preg_match('/(\d+)$/', $latest, $matches)) {
            $nextNumber = ((int) $matches[1]) + 1;
        }

        do {
            $code = $prefix.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
            $exists = $modelClass::query()->where($column, $code)->exists();
            $nextNumber++;
        } while ($exists);

        return $code;
    }
}
