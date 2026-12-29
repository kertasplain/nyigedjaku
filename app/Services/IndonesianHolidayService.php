<?php

namespace App\Services;

use App\Models\BlackoutDate;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class IndonesianHolidayService
{
    public static function cacheKey(int $year): string
    {
        return "public:id_holidays:{$year}";
    }

    /**
     * Curated fallback official Indonesian national holidays for 2025–2027.
     *
     * @var array<int, array<int, array{date: string, name: string}>>
     */
    private const FALLBACK_HOLIDAYS = [
        2025 => [
            ['date' => '2025-01-01', 'name' => 'Tahun Baru 2025 Masehi'],
            ['date' => '2025-01-27', 'name' => 'Isra Mikraj Nabi Muhammad SAW'],
            ['date' => '2025-01-29', 'name' => 'Tahun Baru Imlek 2576 Kongzili'],
            ['date' => '2025-03-29', 'name' => 'Hari Suci Nyepi (Tahun Baru Saka 1947)'],
            ['date' => '2025-03-31', 'name' => 'Hari Raya Idulfitri 1446 H'],
            ['date' => '2025-04-01', 'name' => 'Hari Raya Idulfitri 1446 H'],
            ['date' => '2025-04-18', 'name' => 'Wafat Yesus Kristus'],
            ['date' => '2025-04-20', 'name' => 'Kebangkitan Yesus Kristus (Paskah)'],
            ['date' => '2025-05-01', 'name' => 'Hari Buruh Internasional'],
            ['date' => '2025-05-12', 'name' => 'Hari Raya Waisak 2569 BE'],
            ['date' => '2025-05-29', 'name' => 'Kenaikan Yesus Kristus'],
            ['date' => '2025-06-01', 'name' => 'Hari Lahir Pancasila'],
            ['date' => '2025-06-06', 'name' => 'Hari Raya Iduladha 1446 H'],
            ['date' => '2025-06-27', 'name' => 'Tahun Baru Islam 1447 H'],
            ['date' => '2025-08-17', 'name' => 'Proklamasi Kemerdekaan RI'],
            ['date' => '2025-09-05', 'name' => 'Maulid Nabi Muhammad SAW'],
            ['date' => '2025-12-25', 'name' => 'Hari Raya Natal'],
        ],
        2026 => [
            ['date' => '2026-01-01', 'name' => 'Tahun Baru 2026 Masehi'],
            ['date' => '2026-01-16', 'name' => 'Isra Mikraj Nabi Muhammad SAW'],
            ['date' => '2026-02-17', 'name' => 'Tahun Baru Imlek 2577 Kongzili'],
            ['date' => '2026-03-19', 'name' => 'Hari Suci Nyepi (Tahun Baru Saka 1948)'],
            ['date' => '2026-03-21', 'name' => 'Hari Raya Idulfitri 1447 H'],
            ['date' => '2026-03-22', 'name' => 'Hari Raya Idulfitri 1447 H'],
            ['date' => '2026-04-03', 'name' => 'Wafat Yesus Kristus'],
            ['date' => '2026-04-05', 'name' => 'Kebangkitan Yesus Kristus (Paskah)'],
            ['date' => '2026-05-01', 'name' => 'Hari Buruh Internasional'],
            ['date' => '2026-05-14', 'name' => 'Kenaikan Yesus Kristus'],
            ['date' => '2026-05-27', 'name' => 'Hari Raya Iduladha 1447 H'],
            ['date' => '2026-05-31', 'name' => 'Hari Raya Waisak 2570 BE'],
            ['date' => '2026-06-01', 'name' => 'Hari Lahir Pancasila'],
            ['date' => '2026-06-16', 'name' => 'Tahun Baru Islam 1448 H'],
            ['date' => '2026-08-17', 'name' => 'Proklamasi Kemerdekaan RI'],
            ['date' => '2026-08-25', 'name' => 'Maulid Nabi Muhammad SAW'],
            ['date' => '2026-12-25', 'name' => 'Hari Raya Natal'],
        ],
        2027 => [
            ['date' => '2027-01-01', 'name' => 'Tahun Baru 2027 Masehi'],
            ['date' => '2027-01-06', 'name' => 'Isra Mikraj Nabi Muhammad SAW'],
            ['date' => '2027-02-06', 'name' => 'Tahun Baru Imlek 2578 Kongzili'],
            ['date' => '2027-03-09', 'name' => 'Hari Suci Nyepi (Tahun Baru Saka 1949)'],
            ['date' => '2027-03-10', 'name' => 'Hari Raya Idulfitri 1448 H'],
            ['date' => '2027-03-11', 'name' => 'Hari Raya Idulfitri 1448 H'],
            ['date' => '2027-03-26', 'name' => 'Wafat Yesus Kristus'],
            ['date' => '2027-03-28', 'name' => 'Kebangkitan Yesus Kristus (Paskah)'],
            ['date' => '2027-05-01', 'name' => 'Hari Buruh Internasional'],
            ['date' => '2027-05-06', 'name' => 'Kenaikan Yesus Kristus'],
            ['date' => '2027-05-16', 'name' => 'Hari Raya Iduladha 1448 H'],
            ['date' => '2027-05-20', 'name' => 'Hari Raya Waisak 2571 BE'],
            ['date' => '2027-06-01', 'name' => 'Hari Lahir Pancasila'],
            ['date' => '2027-06-06', 'name' => 'Tahun Baru Islam 1449 H'],
            ['date' => '2027-08-15', 'name' => 'Maulid Nabi Muhammad SAW'],
            ['date' => '2027-08-17', 'name' => 'Proklamasi Kemerdekaan RI'],
            ['date' => '2027-12-25', 'name' => 'Hari Raya Natal'],
        ],
    ];

    /**
     * Get cached Indonesian national holidays for a given year as a plain array.
     *
     * @return array<int, array{date: string, name: string}>
     */
    public function getHolidaysForYear(int $year, bool $forceRefresh = false): array
    {
        $key = self::cacheKey($year);

        if ($forceRefresh) {
            Cache::forget($key);
        }

        $holidays = Cache::remember($key, now()->addHours(24), fn (): array => $this->resolveHolidays($year));

        if (! is_array($holidays)) {
            $holidays = $this->resolveHolidays($year);
            Cache::put($key, $holidays, now()->addHours(24));
        }

        return $holidays;
    }

    /**
     * @return array<int, array{date: string, name: string}>
     */
    public function getHolidaysForMonth(string $yearMonth): array
    {
        $year = (int) substr($yearMonth, 0, 4);
        $prefix = "{$yearMonth}-";

        return array_values(array_filter(
            $this->getHolidaysForYear($year),
            fn (array $item): bool => str_starts_with($item['date'], $prefix)
        ));
    }

    /**
     * Synchronize Indonesian national holidays for a given year into blackout_dates.
     *
     * @return array{year: int, synced: int, source: string}
     */
    public function syncToBlackoutDates(int $year): array
    {
        [$holidays, $source] = $this->resolveHolidaysWithSource($year);
        Cache::put(self::cacheKey($year), $holidays, now()->addHours(24));

        $synced = 0;
        $dashboardService = app(PublicDashboardService::class);

        foreach ($holidays as $holiday) {
            $existing = BlackoutDate::query()
                ->whereDate('date', $holiday['date'])
                ->first();

            if ($existing) {
                if (str_starts_with($existing->reason, 'Libur Nasional:')) {
                    $existing->update([
                        'reason' => 'Libur Nasional: '.$holiday['name'],
                        'scope' => BlackoutDate::SCOPE_ALL,
                    ]);
                }
            } else {
                BlackoutDate::query()->create([
                    'date' => $holiday['date'],
                    'scope' => BlackoutDate::SCOPE_ALL,
                    'reason' => 'Libur Nasional: '.$holiday['name'],
                ]);
            }
            $synced++;
        }

        for ($month = 1; $month <= 12; $month++) {
            $ym = sprintf('%04d-%02d', $year, $month);
            $dashboardService->forgetVisitCalendar($ym);
            $dashboardService->forgetBookingCalendar($ym);
        }

        return [
            'year' => $year,
            'synced' => $synced,
            'source' => $source,
        ];
    }

    /**
     * @return array<int, array{date: string, name: string}>
     */
    private function resolveHolidays(int $year): array
    {
        [$holidays] = $this->resolveHolidaysWithSource($year);

        return $holidays;
    }

    /**
     * @return array{0: array<int, array{date: string, name: string}>, 1: string}
     */
    private function resolveHolidaysWithSource(int $year): array
    {
        if ((bool) config('services.holidays.remote_enabled', true)) {
            $timeout = max(1, (int) config('services.holidays.timeout', 5));

            $sources = [
                'api-harilibur' => "https://api-harilibur.vercel.app/api?year={$year}",
                'dayoffapi' => "https://dayoffapi.vercel.app/api?year={$year}",
            ];

            foreach ($sources as $sourceName => $url) {
                try {
                    $response = Http::timeout($timeout)->acceptJson()->get($url);
                    if (! $response->successful()) {
                        continue;
                    }

                    $parsed = $this->parseRemotePayload($response->json(), $year);
                    if ($parsed !== []) {
                        return [$parsed, $sourceName];
                    }
                } catch (Throwable) {
                    continue;
                }
            }
        }

        return [$this->fallbackForYear($year), 'fallback'];
    }

    /**
     * @return array<int, array{date: string, name: string}>
     */
    private function parseRemotePayload(mixed $payload, int $year): array
    {
        if (! is_array($payload)) {
            return [];
        }

        $items = [];
        $seen = [];

        foreach ($payload as $row) {
            if (! is_array($row)) {
                continue;
            }

            if (array_key_exists('is_national_holiday', $row) && ! $row['is_national_holiday']) {
                continue;
            }

            $rawDate = $row['holiday_date'] ?? $row['tanggal'] ?? $row['date'] ?? null;
            $rawName = $row['holiday_name'] ?? $row['keterangan'] ?? $row['name'] ?? null;

            if (! is_string($rawDate) || ! is_string($rawName)) {
                continue;
            }

            $name = trim($rawName);
            if ($name === '') {
                continue;
            }

            try {
                $date = Carbon::parse($rawDate)->toDateString();
            } catch (Throwable) {
                continue;
            }

            if ((int) substr($date, 0, 4) !== $year || isset($seen[$date])) {
                continue;
            }

            $items[] = ['date' => $date, 'name' => $name];
            $seen[$date] = true;
        }

        usort($items, fn (array $a, array $b) => $a['date'] <=> $b['date']);

        return $items;
    }

    /**
     * @return array<int, array{date: string, name: string}>
     */
    private function fallbackForYear(int $year): array
    {
        if (isset(self::FALLBACK_HOLIDAYS[$year])) {
            return self::FALLBACK_HOLIDAYS[$year];
        }

        // Minimal fixed national holidays for any year outside the curated table.
        return [
            ['date' => sprintf('%04d-01-01', $year), 'name' => "Tahun Baru {$year} Masehi"],
            ['date' => sprintf('%04d-05-01', $year), 'name' => 'Hari Buruh Internasional'],
            ['date' => sprintf('%04d-06-01', $year), 'name' => 'Hari Lahir Pancasila'],
            ['date' => sprintf('%04d-08-17', $year), 'name' => 'Proklamasi Kemerdekaan RI'],
            ['date' => sprintf('%04d-12-25', $year), 'name' => 'Hari Raya Natal'],
        ];
    }
}
