<?php

namespace App\Console\Commands;

use App\Services\IndonesianHolidayService;
use Illuminate\Console\Command;

class SyncIndonesianHolidaysCommand extends Command
{
    protected $signature = 'dispuspa:sync-holidays {year? : Tahun libur nasional (default tahun ini)}';

    protected $description = 'Sinkronkan kalender hari libur nasional Indonesia ke daftar tanggal tutup/libur (blackout_dates).';

    public function handle(IndonesianHolidayService $holidayService): int
    {
        $year = $this->argument('year') !== null
            ? (int) $this->argument('year')
            : now()->year;

        if ($year < 2024 || $year > 2035) {
            $this->error('Tahun harus antara 2024 dan 2035.');

            return self::FAILURE;
        }

        $result = $holidayService->syncToBlackoutDates($year);

        $this->info("Berhasil menyinkronkan {$result['synced']} hari libur nasional tahun {$result['year']} (sumber: {$result['source']}).");

        return self::SUCCESS;
    }
}
