<?php

namespace App\Services;

use App\Models\BlackoutDate;
use App\Models\Faq;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\Testimonial;
use App\Models\VisitSchedule;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

class PublicDashboardService
{
    public const KEY_STATS = 'public:stats';

    public const KEY_TESTIMONIALS = 'public:testimonials';

    public const KEY_FAQS = 'public:faqs';

    public const KEY_MONITORING = 'public:monitoring';

    public static function visitCalendarKey(string $yearMonth): string
    {
        return "public:calendar:visits:{$yearMonth}";
    }

    public static function bookingCalendarKey(string $yearMonth): string
    {
        return "public:calendar:bookings:{$yearMonth}";
    }

    /**
     * @return array<string, int>
     */
    public function getStats(): array
    {
        return Cache::remember(self::KEY_STATS, now()->addMinutes(10), function (): array {
            $now = now();

            $visitsThisMonth = VisitSchedule::query()
                ->approved()
                ->whereYear('visit_date', $now->year)
                ->whereMonth('visit_date', $now->month)
                ->count();

            $visitsThisYear = VisitSchedule::query()
                ->approved()
                ->whereYear('visit_date', $now->year)
                ->count();

            $totalVisitorsThisYear = (int) VisitSchedule::query()
                ->approved()
                ->whereYear('visit_date', $now->year)
                ->get(['actual_visitors', 'estimated_visitors'])
                ->sum(fn (VisitSchedule $visit) => $visit->actual_visitors ?? $visit->estimated_visitors);

            $activeBookingsCount = RoomBooking::query()
                ->approved()
                ->whereDate('booking_date', '>=', $now->toDateString())
                ->count();

            $activeRoomsCount = Room::query()->active()->count();

            return [
                'visits_this_month' => $visitsThisMonth,
                'visits_this_year' => $visitsThisYear,
                'total_visitors_this_year' => $totalVisitorsThisYear,
                'active_bookings_count' => $activeBookingsCount,
                'active_rooms_count' => $activeRoomsCount,
            ];
        });
    }

    /**
     * @return Collection<int, Testimonial>
     */
    public function getTestimonials(): Collection
    {
        $items = Cache::remember(self::KEY_TESTIMONIALS, now()->addHour(), function (): array {
            return Testimonial::query()
                ->published()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get(['id', 'sender_name', 'institution_name', 'rating', 'message', 'sort_order'])
                ->toArray();
        });

        if (! is_array($items)) {
            $this->forgetTestimonials();

            $items = Testimonial::query()
                ->published()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get(['id', 'sender_name', 'institution_name', 'rating', 'message', 'sort_order'])
                ->toArray();

            Cache::put(self::KEY_TESTIMONIALS, $items, now()->addHour());
        }

        return Testimonial::hydrate($items);
    }

    /**
     * @return Collection<int, Faq>
     */
    public function getFaqs(): Collection
    {
        $items = Cache::remember(self::KEY_FAQS, now()->addHour(), function (): array {
            return Faq::query()
                ->published()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get(['id', 'question', 'answer', 'sort_order'])
                ->toArray();
        });

        if (! is_array($items)) {
            $this->forgetFaqs();

            $items = Faq::query()
                ->published()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get(['id', 'question', 'answer', 'sort_order'])
                ->toArray();

            Cache::put(self::KEY_FAQS, $items, now()->addHour());
        }

        return Faq::hydrate($items);
    }

    /**
     * @return Collection<int, Room>
     */
    public function getActiveRooms(): Collection
    {
        return Room::query()
            ->active()
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'capacity', 'location', 'facilities', 'description', 'image_path', 'updated_at']);
    }

    /**
     * @return Collection<int, VisitSchedule>
     */
    public function getUpcomingVisits(int $limit = 5): Collection
    {
        return VisitSchedule::query()
            ->approved()
            ->whereDate('visit_date', '>=', now()->toDateString())
            ->orderBy('visit_date')
            ->orderBy('start_time')
            ->limit($limit)
            ->get([
                'id',
                'visit_code',
                'institution_name',
                'visit_date',
                'start_time',
                'end_time',
                'estimated_visitors',
                'purpose',
            ]);
    }

    /**
     * Monthly cached calendar events for visits (strictly excluding phone, pic_name, security_notes).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getVisitEventsForMonth(string $yearMonth): array
    {
        return Cache::remember(self::visitCalendarKey($yearMonth), now()->addMinutes(10), function () use ($yearMonth): array {
            $monthStart = Carbon::createFromFormat('Y-m', $yearMonth)->startOfMonth();
            $monthEnd = $monthStart->copy()->endOfMonth();

            $events = [];

            $visits = VisitSchedule::query()
                ->approved()
                ->whereDate('visit_date', '>=', $monthStart->toDateString())
                ->whereDate('visit_date', '<=', $monthEnd->toDateString())
                ->orderBy('visit_date')
                ->orderBy('start_time')
                ->get([
                    'id',
                    'visit_code',
                    'institution_name',
                    'visit_date',
                    'start_time',
                    'end_time',
                    'estimated_visitors',
                    'purpose',
                ]);

            foreach ($visits as $visit) {
                $date = $visit->visit_date->toDateString();
                $startTime = substr((string) $visit->start_time, 0, 5);
                $endTime = substr((string) $visit->end_time, 0, 5);

                $events[] = [
                    'id' => 'visit-'.$visit->id,
                    'title' => $visit->institution_name,
                    'start' => "{$date}T{$startTime}:00",
                    'end' => "{$date}T{$endTime}:00",
                    'backgroundColor' => '#24635f',
                    'borderColor' => '#1f504d',
                    'textColor' => '#ffffff',
                    'extendedProps' => [
                        'type' => 'visit',
                        'code' => $visit->visit_code,
                        'institution' => $visit->institution_name,
                        'date' => $date,
                        'timeRange' => "{$startTime} - {$endTime} WIB",
                        'estimatedVisitors' => $visit->estimated_visitors,
                        'purpose' => $visit->purpose,
                    ],
                ];
            }

            $blackouts = BlackoutDate::query()
                ->whereDate('date', '>=', $monthStart->toDateString())
                ->whereDate('date', '<=', $monthEnd->toDateString())
                ->whereIn('scope', [BlackoutDate::SCOPE_ALL, BlackoutDate::SCOPE_VISIT])
                ->get(['id', 'date', 'reason', 'scope']);

            $blackoutDates = [];
            foreach ($blackouts as $blackout) {
                $date = $blackout->date->toDateString();
                $blackoutDates[$date] = true;
                $events[] = [
                    'id' => 'blackout-visit-'.$blackout->id,
                    'title' => 'TUTUP: '.$blackout->reason,
                    'start' => $date,
                    'allDay' => true,
                    'backgroundColor' => '#be123c',
                    'borderColor' => '#9f1239',
                    'textColor' => '#ffffff',
                    'extendedProps' => [
                        'type' => 'blackout',
                        'date' => $date,
                        'reason' => $blackout->reason,
                        'scope' => $blackout->scopeLabel(),
                    ],
                ];
            }

            foreach (app(IndonesianHolidayService::class)->getHolidaysForMonth($yearMonth) as $holiday) {
                if (isset($blackoutDates[$holiday['date']])) {
                    continue;
                }
                $events[] = [
                    'id' => 'holiday-visit-'.$holiday['date'],
                    'title' => 'LIBUR NASIONAL: '.$holiday['name'],
                    'start' => $holiday['date'],
                    'allDay' => true,
                    'backgroundColor' => '#be123c',
                    'borderColor' => '#9f1239',
                    'textColor' => '#ffffff',
                    'extendedProps' => [
                        'type' => 'holiday',
                        'date' => $holiday['date'],
                        'reason' => $holiday['name'],
                        'scope' => 'Hari Libur Nasional Indonesia',
                    ],
                ];
            }

            return $events;
        });
    }

    /**
     * Monthly cached calendar events for room bookings (strictly excluding phone, notes, security_notes).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getBookingEventsForMonth(string $yearMonth): array
    {
        return Cache::remember(self::bookingCalendarKey($yearMonth), now()->addMinutes(10), function () use ($yearMonth): array {
            $monthStart = Carbon::createFromFormat('Y-m', $yearMonth)->startOfMonth();
            $monthEnd = $monthStart->copy()->endOfMonth();

            $events = [];

            $bookings = RoomBooking::query()
                ->with('room:id,name,code,location,capacity')
                ->approved()
                ->whereDate('booking_date', '>=', $monthStart->toDateString())
                ->whereDate('booking_date', '<=', $monthEnd->toDateString())
                ->orderBy('booking_date')
                ->orderBy('start_time')
                ->get([
                    'id',
                    'booking_code',
                    'room_id',
                    'organization',
                    'event_title',
                    'booking_date',
                    'start_time',
                    'end_time',
                ]);

            foreach ($bookings as $booking) {
                $date = $booking->booking_date->toDateString();
                $startTime = substr((string) $booking->start_time, 0, 5);
                $endTime = substr((string) $booking->end_time, 0, 5);

                $events[] = [
                    'id' => 'booking-'.$booking->id,
                    'title' => ($booking->room?->code ? "[{$booking->room->code}] " : '').$booking->event_title,
                    'start' => "{$date}T{$startTime}:00",
                    'end' => "{$date}T{$endTime}:00",
                    'backgroundColor' => '#b67d1e',
                    'borderColor' => '#926318',
                    'textColor' => '#ffffff',
                    'extendedProps' => [
                        'type' => 'booking',
                        'code' => $booking->booking_code,
                        'roomName' => $booking->room?->name ?? '-',
                        'roomCode' => $booking->room?->code ?? '-',
                        'roomLocation' => $booking->room?->location ?? '-',
                        'eventTitle' => $booking->event_title,
                        'organization' => $booking->organization,
                        'date' => $date,
                        'timeRange' => "{$startTime} - {$endTime} WIB",
                    ],
                ];
            }

            $blackouts = BlackoutDate::query()
                ->whereDate('date', '>=', $monthStart->toDateString())
                ->whereDate('date', '<=', $monthEnd->toDateString())
                ->whereIn('scope', [BlackoutDate::SCOPE_ALL, BlackoutDate::SCOPE_BOOKING])
                ->get(['id', 'date', 'reason', 'scope']);

            $blackoutDates = [];
            foreach ($blackouts as $blackout) {
                $date = $blackout->date->toDateString();
                $blackoutDates[$date] = true;
                $events[] = [
                    'id' => 'blackout-booking-'.$blackout->id,
                    'title' => 'TUTUP: '.$blackout->reason,
                    'start' => $date,
                    'allDay' => true,
                    'backgroundColor' => '#be123c',
                    'borderColor' => '#9f1239',
                    'textColor' => '#ffffff',
                    'extendedProps' => [
                        'type' => 'blackout',
                        'date' => $date,
                        'reason' => $blackout->reason,
                        'scope' => $blackout->scopeLabel(),
                    ],
                ];
            }

            foreach (app(IndonesianHolidayService::class)->getHolidaysForMonth($yearMonth) as $holiday) {
                if (isset($blackoutDates[$holiday['date']])) {
                    continue;
                }
                $events[] = [
                    'id' => 'holiday-booking-'.$holiday['date'],
                    'title' => 'LIBUR NASIONAL: '.$holiday['name'],
                    'start' => $holiday['date'],
                    'allDay' => true,
                    'backgroundColor' => '#be123c',
                    'borderColor' => '#9f1239',
                    'textColor' => '#ffffff',
                    'extendedProps' => [
                        'type' => 'holiday',
                        'date' => $holiday['date'],
                        'reason' => $holiday['name'],
                        'scope' => 'Hari Libur Nasional Indonesia',
                    ],
                ];
            }

            return $events;
        });
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getVisitEventsForRange(CarbonInterface $start, CarbonInterface $end): array
    {
        return $this->collectEventsAcrossMonths(
            $start,
            $end,
            fn (string $ym) => $this->getVisitEventsForMonth($ym)
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getBookingEventsForRange(CarbonInterface $start, CarbonInterface $end): array
    {
        return $this->collectEventsAcrossMonths(
            $start,
            $end,
            fn (string $ym) => $this->getBookingEventsForMonth($ym)
        );
    }

    /**
     * @param  callable(string): array<int, array<string, mixed>>  $fetcher
     * @return array<int, array<string, mixed>>
     */
    private function collectEventsAcrossMonths(CarbonInterface $start, CarbonInterface $end, callable $fetcher): array
    {
        $cursor = Carbon::parse($start)->startOfMonth();
        $endMonth = Carbon::parse($end)->startOfMonth();
        $startDate = Carbon::parse($start)->toDateString();
        $endDate = Carbon::parse($end)->toDateString();

        $allEvents = [];
        $seen = [];
        $safetyCounter = 0;

        while ($cursor->lessThanOrEqualTo($endMonth) && $safetyCounter < 12) {
            foreach ($fetcher($cursor->format('Y-m')) as $event) {
                if (isset($seen[$event['id']])) {
                    continue;
                }

                $eventDate = $event['extendedProps']['date'] ?? substr((string) $event['start'], 0, 10);
                if ($eventDate >= $startDate && $eventDate <= $endDate) {
                    $allEvents[] = $event;
                    $seen[$event['id']] = true;
                }
            }

            $cursor->addMonth();
            $safetyCounter++;
        }

        return $allEvents;
    }

    public function forgetStats(): void
    {
        Cache::forget(self::KEY_STATS);
    }

    public function forgetVisitCalendar(string $yearMonth): void
    {
        Cache::forget(self::visitCalendarKey($yearMonth));
    }

    public function forgetBookingCalendar(string $yearMonth): void
    {
        Cache::forget(self::bookingCalendarKey($yearMonth));
    }

    public function forgetTestimonials(): void
    {
        Cache::forget(self::KEY_TESTIMONIALS);
    }

    public function forgetFaqs(): void
    {
        Cache::forget(self::KEY_FAQS);
    }

    public function forgetMonitoring(): void
    {
        Cache::forget(self::KEY_MONITORING);
    }

    /**
     * Public non-sensitive feed of room booking & visit submissions grouped into terlaksana / menunggu / tolak.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getMonitoringFeed(int $limit = 30): array
    {
        $items = Cache::remember(self::KEY_MONITORING, now()->addMinutes(5), function () use ($limit): array {
            return $this->queryMonitoring(null, null, null, $limit);
        });

        if (! is_array($items)) {
            $this->forgetMonitoring();
            $items = $this->queryMonitoring(null, null, null, $limit);
            Cache::put(self::KEY_MONITORING, $items, now()->addMinutes(5));
        }

        return $items;
    }

    public static function normalizeMonitoringType(?string $type): string
    {
        $value = mb_strtolower(trim((string) $type));

        return match ($value) {
            'booking', 'peminjaman', 'gedung' => 'booking',
            'visit', 'kunjungan' => 'visit',
            default => 'visit',
        };
    }

    public static function normalizeMonitoringStatus(?string $status): ?string
    {
        $value = mb_strtolower(trim((string) $status));

        return match ($value) {
            'terlaksana', 'completed', 'done' => 'terlaksana',
            'menunggu', 'pending', 'approved' => 'menunggu',
            'tolak', 'ditolak', 'rejected' => 'tolak',
            default => null,
        };
    }

    /**
     * @return array{visit: int, booking: int}
     */
    public function getMonitoringCountsByType(): array
    {
        return [
            'visit' => VisitSchedule::query()
                ->whereIn('status', [
                    VisitSchedule::STATUS_PENDING,
                    VisitSchedule::STATUS_APPROVED,
                    VisitSchedule::STATUS_REJECTED,
                ])
                ->count(),
            'booking' => RoomBooking::query()
                ->whereIn('status', [
                    RoomBooking::STATUS_PENDING,
                    RoomBooking::STATUS_APPROVED,
                    RoomBooking::STATUS_REJECTED,
                ])
                ->count(),
        ];
    }

    /**
     * @return array{total: int, terlaksana: int, menunggu: int, tolak: int}
     */
    public function getMonitoringBucketCounts(string $type): array
    {
        $normalizedType = self::normalizeMonitoringType($type);
        $today = now()->toDateString();

        if ($normalizedType === 'booking') {
            $base = RoomBooking::query();
            $dateColumn = 'booking_date';
            $pendingStatus = RoomBooking::STATUS_PENDING;
            $approvedStatus = RoomBooking::STATUS_APPROVED;
            $rejectedStatus = RoomBooking::STATUS_REJECTED;
        } else {
            $base = VisitSchedule::query();
            $dateColumn = 'visit_date';
            $pendingStatus = VisitSchedule::STATUS_PENDING;
            $approvedStatus = VisitSchedule::STATUS_APPROVED;
            $rejectedStatus = VisitSchedule::STATUS_REJECTED;
        }

        $tolak = (clone $base)
            ->where('status', $rejectedStatus)
            ->count();

        $terlaksana = (clone $base)
            ->where('status', $approvedStatus)
            ->where(function ($sub) use ($today, $dateColumn): void {
                $sub->whereNotNull('checked_in_at')
                    ->orWhereNotNull('checked_out_at')
                    ->orWhereDate($dateColumn, '<', $today);
            })
            ->count();

        $menunggu = (clone $base)
            ->where(function ($sub) use ($today, $pendingStatus, $approvedStatus, $dateColumn): void {
                $sub->where('status', $pendingStatus)
                    ->orWhere(function ($approved) use ($today, $approvedStatus, $dateColumn): void {
                        $approved->where('status', $approvedStatus)
                            ->whereNull('checked_in_at')
                            ->whereNull('checked_out_at')
                            ->whereDate($dateColumn, '>=', $today);
                    });
            })
            ->count();

        return [
            'total' => $terlaksana + $menunggu + $tolak,
            'terlaksana' => $terlaksana,
            'menunggu' => $menunggu,
            'tolak' => $tolak,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function searchMonitoring(?string $query = null, ?string $type = null, ?string $status = null, int $limit = 30): array
    {
        $q = trim((string) $query);
        $type = in_array($type, ['booking', 'visit'], true) ? $type : null;
        $bucket = self::normalizeMonitoringStatus($status);

        if ($q === '' && $type === null && $bucket === null) {
            return $this->getMonitoringFeed($limit);
        }

        return $this->queryMonitoring($q !== '' ? $q : null, $type, $bucket, $limit);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function queryMonitoring(?string $query, ?string $type, ?string $bucket, int $limit): array
    {
        $items = [];
        $like = $query !== null ? '%'.mb_strtolower($query).'%' : null;
        $today = now()->toDateString();

        if ($type === null || $type === 'booking') {
            $bookings = RoomBooking::query()
                ->with('room:id,name,code')
                ->whereIn('status', [RoomBooking::STATUS_PENDING, RoomBooking::STATUS_APPROVED, RoomBooking::STATUS_REJECTED])
                ->when($bucket === 'tolak', fn ($q) => $q->where('status', RoomBooking::STATUS_REJECTED))
                ->when($bucket === 'terlaksana', function ($q) use ($today): void {
                    $q->where('status', RoomBooking::STATUS_APPROVED)
                        ->where(function ($sub) use ($today): void {
                            $sub->whereNotNull('checked_in_at')
                                ->orWhereNotNull('checked_out_at')
                                ->orWhereDate('booking_date', '<', $today);
                        });
                })
                ->when($bucket === 'menunggu', function ($q) use ($today): void {
                    $q->where(function ($sub) use ($today): void {
                        $sub->where('status', RoomBooking::STATUS_PENDING)
                            ->orWhere(function ($approved) use ($today): void {
                                $approved->where('status', RoomBooking::STATUS_APPROVED)
                                    ->whereNull('checked_in_at')
                                    ->whereNull('checked_out_at')
                                    ->whereDate('booking_date', '>=', $today);
                            });
                    });
                })
                ->when($like !== null, function ($q) use ($like): void {
                    $q->where(function ($sub) use ($like): void {
                        $sub->whereRaw('LOWER(booking_code) LIKE ?', [$like])
                            ->orWhereRaw('LOWER(event_title) LIKE ?', [$like])
                            ->orWhereRaw('LOWER(organization) LIKE ?', [$like]);
                    });
                })
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit($limit)
                ->get([
                    'id',
                    'booking_code',
                    'room_id',
                    'organization',
                    'event_title',
                    'booking_date',
                    'start_time',
                    'end_time',
                    'status',
                    'rejection_reason',
                    'checked_in_at',
                    'checked_out_at',
                    'created_at',
                ]);

            foreach ($bookings as $booking) {
                $items[] = $this->formatBookingForMonitoring($booking);
            }
        }

        if ($type === null || $type === 'visit') {
            $visits = VisitSchedule::query()
                ->whereIn('status', [VisitSchedule::STATUS_PENDING, VisitSchedule::STATUS_APPROVED, VisitSchedule::STATUS_REJECTED])
                ->when($bucket === 'tolak', fn ($q) => $q->where('status', VisitSchedule::STATUS_REJECTED))
                ->when($bucket === 'terlaksana', function ($q) use ($today): void {
                    $q->where('status', VisitSchedule::STATUS_APPROVED)
                        ->where(function ($sub) use ($today): void {
                            $sub->whereNotNull('checked_in_at')
                                ->orWhereNotNull('checked_out_at')
                                ->orWhereDate('visit_date', '<', $today);
                        });
                })
                ->when($bucket === 'menunggu', function ($q) use ($today): void {
                    $q->where(function ($sub) use ($today): void {
                        $sub->where('status', VisitSchedule::STATUS_PENDING)
                            ->orWhere(function ($approved) use ($today): void {
                                $approved->where('status', VisitSchedule::STATUS_APPROVED)
                                    ->whereNull('checked_in_at')
                                    ->whereNull('checked_out_at')
                                    ->whereDate('visit_date', '>=', $today);
                            });
                    });
                })
                ->when($like !== null, function ($q) use ($like): void {
                    $q->where(function ($sub) use ($like): void {
                        $sub->whereRaw('LOWER(visit_code) LIKE ?', [$like])
                            ->orWhereRaw('LOWER(institution_name) LIKE ?', [$like]);
                    });
                })
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit($limit)
                ->get([
                    'id',
                    'visit_code',
                    'institution_name',
                    'visit_date',
                    'start_time',
                    'end_time',
                    'estimated_visitors',
                    'status',
                    'rejection_reason',
                    'checked_in_at',
                    'checked_out_at',
                    'created_at',
                ]);

            foreach ($visits as $visit) {
                $items[] = $this->formatVisitForMonitoring($visit);
            }
        }

        usort($items, fn (array $a, array $b) => $b['sort_timestamp'] <=> $a['sort_timestamp']);

        return array_slice($items, 0, $limit);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatBookingForMonitoring(RoomBooking $booking): array
    {
        $isPastDate = $booking->booking_date->toDateString() < now()->toDateString();
        $checkedIn = $booking->checked_in_at !== null;
        $checkedOut = $booking->checked_out_at !== null;
        $bucket = $this->resolveBucket($booking->status, $checkedIn, $checkedOut, $isPastDate);
        [$stage, $stageLabel, $step] = $this->resolveStage($booking->status, $checkedIn, $checkedOut, 'Kasubbag Umpeg', $isPastDate);
        $roomLabel = $booking->room?->name ?? 'Ruangan DISPUSPA';

        return [
            'id' => 'booking-'.$booking->id,
            'type' => 'booking',
            'type_label' => 'Peminjaman Gedung',
            'code' => $booking->booking_code,
            'title' => $booking->event_title,
            'subtitle' => "{$booking->organization} • {$roomLabel}",
            'schedule_date' => $booking->booking_date->toDateString(),
            'schedule_date_label' => $booking->booking_date->translatedFormat('d M Y'),
            'time_range' => substr((string) $booking->start_time, 0, 5).' - '.substr((string) $booking->end_time, 0, 5).' WIB',
            'verifier_label' => 'Kasubbag Umpeg',
            'status' => $booking->status,
            'status_label' => $bucket === 'terlaksana' ? 'Terlaksana' : $booking->statusLabel(),
            'bucket' => $bucket,
            'stage' => $stage,
            'stage_label' => $stageLabel,
            'rejection_reason' => $booking->status === RoomBooking::STATUS_REJECTED ? $booking->rejection_reason : null,
            'step' => $step,
            'submitted_at_label' => $booking->created_at?->translatedFormat('d M Y, H:i') ?? '-',
            'sort_timestamp' => ($booking->created_at?->timestamp ?? 0) * 1000 + ($booking->id % 1000),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatVisitForMonitoring(VisitSchedule $visit): array
    {
        $isPastDate = $visit->visit_date->toDateString() < now()->toDateString();
        $checkedIn = $visit->checked_in_at !== null;
        $checkedOut = $visit->checked_out_at !== null;
        $bucket = $this->resolveBucket($visit->status, $checkedIn, $checkedOut, $isPastDate);
        [$stage, $stageLabel, $step] = $this->resolveStage($visit->status, $checkedIn, $checkedOut, 'Petugas Layanan', $isPastDate);

        return [
            'id' => 'visit-'.$visit->id,
            'type' => 'visit',
            'type_label' => 'Jadwal Kunjungan',
            'code' => $visit->visit_code,
            'title' => $visit->institution_name,
            'subtitle' => "Estimasi {$visit->estimated_visitors} peserta",
            'schedule_date' => $visit->visit_date->toDateString(),
            'schedule_date_label' => $visit->visit_date->translatedFormat('d M Y'),
            'time_range' => substr((string) $visit->start_time, 0, 5).' - '.substr((string) $visit->end_time, 0, 5).' WIB',
            'verifier_label' => 'Petugas Layanan',
            'status' => $visit->status,
            'status_label' => $bucket === 'terlaksana' ? 'Terlaksana' : $visit->statusLabel(),
            'bucket' => $bucket,
            'stage' => $stage,
            'stage_label' => $stageLabel,
            'rejection_reason' => $visit->status === VisitSchedule::STATUS_REJECTED ? $visit->rejection_reason : null,
            'step' => $step,
            'submitted_at_label' => $visit->created_at?->translatedFormat('d M Y, H:i') ?? '-',
            'sort_timestamp' => ($visit->created_at?->timestamp ?? 0) * 1000 + ($visit->id % 1000),
        ];
    }

    private function resolveBucket(string $status, bool $checkedIn, bool $checkedOut, bool $isPastDate): string
    {
        if ($status === RoomBooking::STATUS_REJECTED) {
            return 'tolak';
        }

        if ($status === RoomBooking::STATUS_APPROVED && ($checkedIn || $checkedOut || $isPastDate)) {
            return 'terlaksana';
        }

        return 'menunggu';
    }

    /**
     * @return array{0: string, 1: string, 2: int}
     */
    private function resolveStage(string $status, bool $checkedIn, bool $checkedOut, string $verifier, bool $isPastDate = false): array
    {
        if ($status === RoomBooking::STATUS_REJECTED) {
            return ['rejected', "Ditolak oleh {$verifier}", 2];
        }

        if ($status === RoomBooking::STATUS_CANCELLED) {
            return ['cancelled', 'Dibatalkan', 2];
        }

        if ($status === RoomBooking::STATUS_APPROVED) {
            if ($checkedOut || $isPastDate) {
                return ['completed', 'Terlaksana', 3];
            }

            if ($checkedIn) {
                return ['in_progress', 'Sedang berlangsung (Terlaksana)', 3];
            }

            return ['approved', "Disetujui {$verifier} — Menunggu pelaksanaan", 2];
        }

        return ['pending', "Menunggu verifikasi {$verifier}", 1];
    }
}
