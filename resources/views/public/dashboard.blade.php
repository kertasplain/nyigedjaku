@extends('layouts.public')

@section('title', $siteSettings['app_name'].' — '.$siteSettings['app_tagline'])

@section('content')
<div x-data="{
    tab: '{{ request('tab') === 'bookings' || old('form_type') === 'booking' || session('submitted_form') === 'booking' ? 'bookings' : 'visits' }}',
    showVisitModal: @js((old('form_type') === 'visit' && $errors->any()) || session('submitted_form') === 'visit'),
    showBookingModal: @js((old('form_type') === 'booking' && $errors->any()) || session('submitted_form') === 'booking'),
    selectedEvent: null,
    visitCalendar: null,
    bookingCalendar: null,
    visitCalendarLoading: true,
    bookingCalendarLoading: false,
    selectedRoomId: @js((string) old('room_id', '')),
    visitDate: @js(old('visit_date', now()->addDay()->toDateString())),
    bookingDate: @js(old('booking_date', now()->addDay()->toDateString())),
    todayStr: @js(now()->toDateString()),
    visitFileName: '',
    visitFileSizeMb: '',
    visitFileTooBig: false,
    bookingFileName: '',
    bookingFileSizeMb: '',
    bookingFileTooBig: false,
    submittingVisit: false,
    submittingBooking: false,
    async init() {
        await this.$nextTick();
        try {
            this.visitCalendar = await window.initDispuspaCalendar(
                'calendar-visits',
                '{{ route('public.calendar.visits') }}',
                {
                    onEventClick: (event) => this.openEvent(event),
                    onDateClick: (dateStr) => this.openVisitModal(dateStr),
                }
            );
        } finally {
            this.visitCalendarLoading = false;
        }
        if (this.tab === 'bookings') {
            await this.ensureBookingCalendar();
        }
    },
    async switchTab(next) {
        this.tab = next;
        await this.$nextTick();
        if (next === 'visits' && this.visitCalendar) {
            this.visitCalendar.updateSize();
        }
        if (next === 'bookings') {
            await this.ensureBookingCalendar();
        }
    },
    async ensureBookingCalendar() {
        if (!this.bookingCalendar) {
            this.bookingCalendarLoading = true;
            try {
                this.bookingCalendar = await window.initDispuspaCalendar(
                    'calendar-bookings',
                    '{{ route('public.calendar.bookings') }}',
                    {
                        onEventClick: (event) => this.openEvent(event),
                        onDateClick: (dateStr) => this.openBookingModal(null, dateStr),
                    }
                );
            } finally {
                this.bookingCalendarLoading = false;
            }
        } else {
            this.bookingCalendar.updateSize();
        }
    },
    openVisitModal(prefillDate = null) {
        if (prefillDate && prefillDate >= this.todayStr) {
            this.visitDate = prefillDate;
        }
        this.showVisitModal = true;
    },
    openBookingModal(roomId = null, prefillDate = null) {
        if (roomId !== null && roomId !== '') {
            this.selectedRoomId = String(roomId);
        }
        if (prefillDate && prefillDate >= this.todayStr) {
            this.bookingDate = prefillDate;
        }
        this.showBookingModal = true;
    },
    onFileChange(event, kind) {
        const file = event.target.files?.[0];
        const maxBytes = 3 * 1024 * 1024;
        if (!file) {
            if (kind === 'visit') {
                this.visitFileName = '';
                this.visitFileSizeMb = '';
                this.visitFileTooBig = false;
            } else {
                this.bookingFileName = '';
                this.bookingFileSizeMb = '';
                this.bookingFileTooBig = false;
            }
            return;
        }
        const sizeMb = (file.size / (1024 * 1024)).toFixed(2);
        const tooBig = file.size > maxBytes;
        if (kind === 'visit') {
            this.visitFileName = file.name;
            this.visitFileSizeMb = sizeMb;
            this.visitFileTooBig = tooBig;
        } else {
            this.bookingFileName = file.name;
            this.bookingFileSizeMb = sizeMb;
            this.bookingFileTooBig = tooBig;
        }
    },
    openEvent(event) {
        this.selectedEvent = {
            title: event.title,
            ...event.extendedProps,
        };
    }
}">
    <!-- Hero -->
    <section class="relative overflow-hidden border-b border-slate-200/70 dark:border-slate-800 bg-gradient-to-b from-brand-50/80 via-white to-slate-50 dark:from-brand-950/50 dark:via-slate-950 dark:to-slate-950">
        <div class="relative mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8 lg:py-20">
            <div class="max-w-3xl">
                @if (! empty($siteSettings['hero_badge']))
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-brand-200/80 dark:border-brand-800 bg-white dark:bg-slate-900 px-3 py-1 text-xs font-semibold text-brand-700 dark:text-brand-300 shadow-sm">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                        {{ $siteSettings['hero_badge'] }}
                    </span>
                @endif
                <h1 class="mt-4 text-3xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-5xl sm:leading-[1.12]">
                    {{ $siteSettings['hero_title'] }}
                </h1>
                <p class="mt-4 text-base text-slate-600 dark:text-slate-300 sm:text-lg leading-relaxed">
                    {{ $siteSettings['hero_description'] }}
                </p>

                <div class="mt-8 flex flex-wrap gap-3">
                    <button type="button" @click.stop="openVisitModal()" class="inline-flex items-center gap-2 rounded-xl bg-brand-700 px-5 py-3 text-sm font-semibold text-white shadow-sm hover:bg-brand-800 transition">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                        </svg>
                        Ajukan Jadwal Kunjungan
                    </button>
                    <button type="button" @click.stop="openBookingModal()" class="inline-flex items-center gap-2 rounded-xl bg-gold-500 px-5 py-3 text-sm font-semibold text-slate-950 shadow-sm hover:bg-gold-400 transition">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75" />
                        </svg>
                        Ajukan Peminjaman Gedung
                    </button>
                    <a href="{{ route('public.monitoring.page') }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-5 py-3 text-sm font-semibold text-slate-800 dark:text-slate-100 shadow-sm hover:border-brand-400 dark:hover:border-brand-500 hover:text-brand-800 dark:hover:text-brand-200 transition">
                        Pantau Pengajuanmu &rarr;
                    </a>
                </div>

                <!-- Compact 3-step guide -->
                <div class="mt-8 flex flex-wrap items-center gap-x-5 gap-y-2 text-xs text-slate-600 dark:text-slate-300">
                    <div class="inline-flex items-center gap-2">
                        <span class="flex h-5 w-5 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-900/70 text-[11px] font-bold text-brand-800 dark:text-brand-200">1</span>
                        <span class="font-medium">Cek Jadwal</span>
                    </div>
                    <span class="hidden sm:inline text-slate-300 dark:text-slate-600">&rarr;</span>
                    <div class="inline-flex items-center gap-2">
                        <span class="flex h-5 w-5 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-900/70 text-[11px] font-bold text-brand-800 dark:text-brand-200">2</span>
                        <span class="font-medium">Isi Form &amp; Upload Surat</span>
                    </div>
                    <span class="hidden sm:inline text-slate-300 dark:text-slate-600">&rarr;</span>
                    <div class="inline-flex items-center gap-2">
                        <span class="flex h-5 w-5 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-900/70 text-[11px] font-bold text-brand-800 dark:text-brand-200">3</span>
                        <span class="font-medium">Pantau Status</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Statistics -->
    <section class="mx-auto mt-8 max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
            <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 sm:p-5 shadow-sm">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Kunjungan Bulan Ini</p>
                    <span class="hidden sm:flex h-8 w-8 items-center justify-center rounded-lg bg-brand-50 dark:bg-brand-900/50 text-brand-700 dark:text-brand-300">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75" />
                        </svg>
                    </span>
                </div>
                <p class="mt-2 text-2xl sm:text-3xl font-bold text-brand-700 dark:text-brand-300">{{ number_format($stats['visits_this_month']) }}</p>
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Jadwal disetujui</p>
            </div>
            <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 sm:p-5 shadow-sm">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Kunjungan Tahun Ini</p>
                    <span class="hidden sm:flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" />
                        </svg>
                    </span>
                </div>
                <p class="mt-2 text-2xl sm:text-3xl font-bold text-slate-900 dark:text-white">{{ number_format($stats['visits_this_year']) }}</p>
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Rombongan terdaftar</p>
            </div>
            <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 sm:p-5 shadow-sm">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Total Pengunjung</p>
                    <span class="hidden sm:flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-400">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z" />
                        </svg>
                    </span>
                </div>
                <p class="mt-2 text-2xl sm:text-3xl font-bold text-emerald-700 dark:text-emerald-400">{{ number_format($stats['total_visitors_this_year']) }}</p>
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Peserta tahun {{ date('Y') }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 sm:p-5 shadow-sm">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Peminjaman Aktif</p>
                    <span class="hidden sm:flex h-8 w-8 items-center justify-center rounded-lg bg-amber-50 dark:bg-amber-950/60 text-gold-600 dark:text-gold-400">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75" />
                        </svg>
                    </span>
                </div>
                <p class="mt-2 text-2xl sm:text-3xl font-bold text-gold-600 dark:text-gold-400">{{ number_format($stats['active_bookings_count']) }}</p>
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Dari {{ $stats['active_rooms_count'] }} ruangan aktif</p>
            </div>
        </div>
    </section>

    <!-- Tabbed Calendars -->
    <section id="kalender" class="mx-auto mt-10 max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white">{{ $siteSettings['calendar_section_title'] }}</h2>
                @if (! empty($siteSettings['calendar_section_subtitle']))
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">{{ $siteSettings['calendar_section_subtitle'] }}</p>
                @endif
            </div>

            <div class="inline-flex self-start rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-100 dark:bg-slate-900 p-1" role="tablist">
                <button type="button" role="tab" :aria-selected="tab === 'visits'" @click="switchTab('visits')"
                    :class="tab === 'visits' ? 'bg-white dark:bg-slate-800 text-brand-800 dark:text-brand-200 shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
                    class="rounded-lg px-4 py-2 text-sm font-semibold transition">
                    Jadwal Kunjungan
                </button>
                <button type="button" role="tab" :aria-selected="tab === 'bookings'" @click="switchTab('bookings')"
                    :class="tab === 'bookings' ? 'bg-white dark:bg-slate-800 text-gold-600 dark:text-gold-400 shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
                    class="rounded-lg px-4 py-2 text-sm font-semibold transition">
                    Peminjaman Gedung
                </button>
            </div>
        </div>

        <p class="mt-3 flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400">
            <svg class="h-3.5 w-3.5 shrink-0 text-brand-600 dark:text-brand-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z" />
            </svg>
            <span>Klik tanggal kosong untuk langsung mengajukan, atau klik jadwal untuk melihat detail.</span>
        </p>

        <!-- Tab 1: Jadwal Kunjungan -->
        <div x-show="tab === 'visits'" class="mt-4 grid gap-5 lg:grid-cols-3">
            <div class="lg:col-span-2 rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 sm:p-6 shadow-sm">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">Kalender Penjadwalan Kunjungan</h3>
                    <div class="flex items-center gap-3 text-xs text-slate-600 dark:text-slate-400">
                        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-brand-600"></span> Disetujui</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-rose-700"></span> Tutup / Libur</span>
                    </div>
                </div>
                <div x-show="visitCalendarLoading" class="flex min-h-[260px] flex-col items-center justify-center gap-2 rounded-xl border border-dashed border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/50 text-xs text-slate-500 dark:text-slate-400">
                    <svg class="h-5 w-5 animate-spin text-brand-600 dark:text-brand-400" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    <span>Memuat kalender kunjungan...</span>
                </div>
                <div id="calendar-visits"></div>
            </div>

            <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-sm flex flex-col">
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Kunjungan Mendatang</h3>
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Daftar jadwal kunjungan yang telah disetujui</p>

                <div class="mt-4 space-y-2.5 flex-1">
                    @forelse ($upcomingVisits as $visit)
                        <div class="rounded-xl border border-slate-100 dark:border-slate-800 bg-slate-50/80 dark:bg-slate-800/60 p-3.5 hover:border-brand-200 dark:hover:border-brand-700 transition">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-xs font-semibold text-brand-700 dark:text-brand-300">{{ $visit->visit_code }}</span>
                                <span class="rounded-full bg-emerald-50 dark:bg-emerald-950/60 px-2 py-0.5 text-[11px] font-medium text-emerald-700 dark:text-emerald-300">
                                    {{ $visit->estimated_visitors }} org
                                </span>
                            </div>
                            <p class="mt-1 text-sm font-semibold text-slate-900 dark:text-white">{{ $visit->institution_name }}</p>
                            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                {{ $visit->visit_date->translatedFormat('d M Y') }} &bull; {{ substr((string) $visit->start_time, 0, 5) }} - {{ substr((string) $visit->end_time, 0, 5) }} WIB
                            </p>
                        </div>
                    @empty
                        <p class="rounded-xl border border-dashed border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/50 p-4 text-center text-sm text-slate-500 dark:text-slate-400">Belum ada jadwal kunjungan mendatang.</p>
                    @endforelse
                </div>

                <button type="button" @click.stop="openVisitModal()" class="mt-4 w-full rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-800 transition">
                    + Ajukan Kunjungan
                </button>
            </div>
        </div>

        <!-- Tab 2: Peminjaman Gedung -->
        <div x-cloak x-show="tab === 'bookings'" class="mt-4 space-y-6">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @forelse ($rooms as $room)
                    <div class="group overflow-hidden rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm hover:border-brand-300/70 dark:hover:border-brand-700 transition flex flex-col">
                        @if ($room->imageUrl())
                            <div class="h-40 w-full overflow-hidden bg-slate-100 dark:bg-slate-800">
                                <img src="{{ $room->imageUrl() }}" alt="Foto {{ $room->name }}" class="h-full w-full object-cover transition duration-300 group-hover:scale-105" loading="lazy">
                            </div>
                        @else
                            <div class="flex h-40 w-full items-center justify-center bg-gradient-to-br from-brand-50 via-slate-50 to-amber-50 dark:from-slate-800 dark:via-slate-800/80 dark:to-slate-900 text-brand-600/45 dark:text-brand-400/50">
                                <svg class="h-12 w-12" fill="none" stroke="currentColor" stroke-width="1.4" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21m-3.75 3.75h.008v.008h-.008v-.008Zm0 3h.008v.008h-.008v-.008Zm0 3h.008v.008h-.008v-.008Z" />
                                </svg>
                            </div>
                        @endif
                        <div class="p-4 flex-1 flex flex-col">
                            <div class="flex items-center justify-between gap-2">
                                <span class="rounded-md bg-amber-50 dark:bg-amber-950/60 px-2 py-0.5 text-[11px] font-bold text-gold-600 dark:text-gold-400 ring-1 ring-inset ring-amber-200/70 dark:ring-amber-800/60">{{ $room->code }}</span>
                                <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Kapasitas {{ $room->capacity }} org</span>
                            </div>
                            <h3 class="mt-2.5 text-base font-bold text-slate-900 dark:text-white">{{ $room->name }}</h3>
                            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ $room->location }}</p>
                            @if ($room->description)
                                <p class="mt-2 text-xs leading-relaxed text-slate-600 dark:text-slate-300 line-clamp-2">{{ $room->description }}</p>
                            @endif
                            @if (! empty($room->facilities))
                                <div class="mt-3 flex flex-wrap gap-1.5">
                                    @foreach (array_slice($room->facilities, 0, 4) as $facility)
                                        <span class="rounded-full bg-slate-100 dark:bg-slate-800 px-2 py-0.5 text-[11px] text-slate-600 dark:text-slate-300">{{ $facility }}</span>
                                    @endforeach
                                </div>
                            @endif
                            <div class="mt-auto pt-4">
                                <button type="button" @click.stop="openBookingModal('{{ $room->id }}')" class="w-full rounded-lg border border-amber-300 dark:border-amber-700/70 bg-amber-50/70 dark:bg-amber-950/40 px-3 py-2 text-xs font-semibold text-gold-600 dark:text-gold-400 hover:bg-amber-100/80 dark:hover:bg-amber-900/50 transition">
                                    Pinjam Ruangan Ini
                                </button>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-span-full rounded-2xl border border-dashed border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 p-6 text-center text-sm text-slate-500 dark:text-slate-400">
                        Belum ada data ruangan aktif.
                    </div>
                @endforelse
            </div>

            <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 sm:p-6 shadow-sm">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-white">Kalender Peminjaman Gedung</h3>
                        <div class="mt-1 flex items-center gap-3 text-xs text-slate-600 dark:text-slate-400">
                            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-gold-600"></span> Disetujui</span>
                            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-rose-700"></span> Tutup / Libur</span>
                        </div>
                    </div>
                    <button type="button" @click.stop="openBookingModal()" class="rounded-xl bg-gold-600 px-4 py-2 text-sm font-semibold text-white hover:bg-gold-500 transition">
                        + Ajukan Peminjaman Gedung
                    </button>
                </div>
                <div x-show="bookingCalendarLoading" class="flex min-h-[260px] flex-col items-center justify-center gap-2 rounded-xl border border-dashed border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/50 text-xs text-slate-500 dark:text-slate-400">
                    <svg class="h-5 w-5 animate-spin text-gold-600 dark:text-gold-400" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    <span>Memuat kalender peminjaman...</span>
                </div>
                <div id="calendar-bookings"></div>
            </div>
        </div>
    </section>

    <!-- Event Detail Modal -->
    <div x-cloak x-show="selectedEvent" x-transition.opacity.duration.150ms @click.self="selectedEvent = null" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/45 dark:bg-slate-950/70 backdrop-blur-[2px] p-4" @keydown.escape.window="selectedEvent = null">
        <div class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xl">
            <div class="flex items-start justify-between gap-3 border-b border-slate-100 dark:border-slate-800 px-6 py-4">
                <div class="min-w-0">
                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold"
                        :class="selectedEvent?.type === 'blackout' ? 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300' : (selectedEvent?.type === 'booking' ? 'bg-amber-50 text-gold-600 dark:bg-amber-950/60 dark:text-gold-400' : 'bg-brand-50 text-brand-700 dark:bg-brand-900/60 dark:text-brand-200')"
                        x-text="selectedEvent?.type === 'blackout' ? 'Tanggal Tutup' : (selectedEvent?.type === 'booking' ? 'Peminjaman Gedung' : 'Jadwal Kunjungan')"></span>
                    <h3 class="mt-2 text-lg font-bold text-slate-900 dark:text-white" x-text="selectedEvent?.title"></h3>
                </div>
                <button type="button" @click="selectedEvent = null" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-700 dark:hover:text-slate-200 transition" aria-label="Tutup">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="px-6 py-4 space-y-2.5 text-sm text-slate-700 dark:text-slate-300" x-show="selectedEvent">
                <template x-if="selectedEvent?.code">
                    <p><span class="font-semibold text-slate-500 dark:text-slate-400">Kode:</span> <span class="font-mono text-slate-900 dark:text-white" x-text="selectedEvent.code"></span></p>
                </template>
                <p><span class="font-semibold text-slate-500 dark:text-slate-400">Tanggal:</span> <span x-text="selectedEvent?.date"></span></p>
                <template x-if="selectedEvent?.timeRange">
                    <p><span class="font-semibold text-slate-500 dark:text-slate-400">Waktu:</span> <span x-text="selectedEvent.timeRange"></span></p>
                </template>
                <template x-if="selectedEvent?.roomName">
                    <p><span class="font-semibold text-slate-500 dark:text-slate-400">Ruangan:</span> <span x-text="selectedEvent.roomName + ' (' + selectedEvent.roomLocation + ')'"></span></p>
                </template>
                <template x-if="selectedEvent?.organization">
                    <p><span class="font-semibold text-slate-500 dark:text-slate-400">Instansi/Komunitas:</span> <span x-text="selectedEvent.organization"></span></p>
                </template>
                <template x-if="selectedEvent?.estimatedVisitors">
                    <p><span class="font-semibold text-slate-500 dark:text-slate-400">Estimasi Peserta:</span> <span x-text="selectedEvent.estimatedVisitors + ' orang'"></span></p>
                </template>
                <template x-if="selectedEvent?.purpose">
                    <p><span class="font-semibold text-slate-500 dark:text-slate-400">Keperluan:</span> <span x-text="selectedEvent.purpose"></span></p>
                </template>
                <template x-if="selectedEvent?.reason">
                    <p><span class="font-semibold text-slate-500 dark:text-slate-400">Keterangan:</span> <span x-text="selectedEvent.reason"></span></p>
                </template>
                <template x-if="selectedEvent?.scope">
                    <p><span class="font-semibold text-slate-500 dark:text-slate-400">Berlaku untuk:</span> <span x-text="selectedEvent.scope"></span></p>
                </template>
            </div>

            <div class="flex justify-end border-t border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/80 px-6 py-3">
                <button type="button" @click="selectedEvent = null" class="rounded-lg bg-slate-900 dark:bg-slate-700 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 dark:hover:bg-slate-600 transition">Tutup</button>
            </div>
        </div>
    </div>

    <!-- Visit Submission Modal -->
    <div x-cloak x-show="showVisitModal" x-transition.opacity.duration.150ms @click.self="showVisitModal = false" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/45 dark:bg-slate-950/70 backdrop-blur-[2px] p-4" @keydown.escape.window="showVisitModal = false">
        <div class="flex max-h-[90vh] w-full max-w-lg flex-col overflow-hidden rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xl">
            <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 px-6 py-4">
                <div>
                    <h3 class="text-base sm:text-lg font-bold text-slate-900 dark:text-white">Ajukan Jadwal Kunjungan</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Lengkapi data kunjungan &amp; unggah surat permohonan.</p>
                </div>
                <button type="button" @click="showVisitModal = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-700 dark:hover:text-slate-200 transition" aria-label="Tutup">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form method="POST" action="{{ route('public.visits.store') }}" enctype="multipart/form-data" class="flex min-h-0 flex-1 flex-col" @submit="if (visitFileTooBig) { $event.preventDefault(); return; } submittingVisit = true">
                @csrf
                <input type="hidden" name="form_type" value="visit">

                <div class="flex-1 overflow-y-auto px-6 py-4 space-y-3.5">
                    @if (session('submitted_form') === 'visit' && session('success'))
                        <div class="rounded-xl border border-emerald-200 dark:border-emerald-800/70 bg-emerald-50 dark:bg-emerald-950/50 px-3.5 py-2.5 text-xs text-emerald-800 dark:text-emerald-200 flex items-start gap-2">
                            <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                            </svg>
                            <div class="space-y-1">
                                <p>{{ session('success') }}</p>
                                <a href="{{ route('public.monitoring.page', ['type' => 'visit']) }}" class="inline-block font-semibold text-emerald-900 dark:text-emerald-100 underline">Pantau status pengajuan &rarr;</a>
                            </div>
                        </div>
                    @endif

                    @if ((old('form_type') === 'visit' || ! old('form_type')) && $errors->any())
                        <div class="rounded-xl border border-rose-200 dark:border-rose-800/70 bg-rose-50 dark:bg-rose-950/50 px-3.5 py-2.5 text-xs text-rose-800 dark:text-rose-200">
                            <p class="font-semibold mb-1">Pengajuan belum terkirim:</p>
                            <ul class="list-disc pl-4 space-y-0.5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Nama Sekolah / Instansi / Komunitas *</label>
                        <input type="text" name="institution_name" value="{{ old('institution_name') }}" required class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-sm focus:border-brand-600 focus:ring-brand-600">
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Nama PIC *</label>
                            <input type="text" name="pic_name" value="{{ old('pic_name') }}" required class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-sm focus:border-brand-600 focus:ring-brand-600">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">No. WhatsApp PIC *</label>
                            <input type="text" name="phone" value="{{ old('phone') }}" placeholder="0812xxxxxxxx" required class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:placeholder:text-slate-500 text-sm focus:border-brand-600 focus:ring-brand-600">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Tanggal Kunjungan *</label>
                            <input type="date" name="visit_date" x-model="visitDate" min="{{ now()->toDateString() }}" required class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-sm focus:border-brand-600 focus:ring-brand-600">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Jam Mulai *</label>
                            <input type="time" name="start_time" value="{{ old('start_time', '09:00') }}" required class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-sm focus:border-brand-600 focus:ring-brand-600">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Jam Selesai *</label>
                            <input type="time" name="end_time" value="{{ old('end_time', '11:00') }}" required class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-sm focus:border-brand-600 focus:ring-brand-600">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Estimasi Jumlah Peserta *</label>
                        <input type="number" name="estimated_visitors" value="{{ old('estimated_visitors', 30) }}" min="1" max="1000" required class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-sm focus:border-brand-600 focus:ring-brand-600">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Tujuan / Keperluan Kunjungan *</label>
                        <textarea name="purpose" rows="3" required class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-sm focus:border-brand-600 focus:ring-brand-600">{{ old('purpose') }}</textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Upload Surat Permohonan (PDF/JPG/PNG, maks. 3 MB) *</label>
                        <input type="file" name="letter" accept=".pdf,.jpg,.jpeg,.png" required @change="onFileChange($event, 'visit')"
                            class="mt-1 block w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs text-slate-600 dark:text-slate-300 file:mr-3 file:rounded-l-lg file:border-0 file:bg-brand-50 dark:file:bg-brand-900/60 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-brand-700 dark:file:text-brand-200 hover:file:bg-brand-100 dark:hover:file:bg-brand-900">
                        <template x-if="visitFileName">
                            <p class="mt-1.5 inline-flex items-center gap-1.5 rounded-md px-2 py-1 text-[11px] font-medium"
                                :class="visitFileTooBig ? 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300'">
                                <span x-text="visitFileName + ' (' + visitFileSizeMb + ' MB)'"></span>
                                <span x-show="visitFileTooBig">— Melebihi batas 3 MB!</span>
                            </p>
                        </template>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-slate-100 dark:border-slate-800 bg-slate-50/80 dark:bg-slate-900/80 px-6 py-3">
                    <button type="button" @click="showVisitModal = false" class="rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-4 py-2 text-sm font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition">Batal</button>
                    <button type="submit" :disabled="visitFileTooBig || submittingVisit" class="inline-flex items-center gap-2 rounded-lg bg-brand-700 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-800 disabled:cursor-not-allowed disabled:opacity-60 transition">
                        <span x-show="!submittingVisit">Kirim Pengajuan</span>
                        <span x-cloak x-show="submittingVisit">Mengirim...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Booking Submission Modal -->
    <div x-cloak x-show="showBookingModal" x-transition.opacity.duration.150ms @click.self="showBookingModal = false" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/45 dark:bg-slate-950/70 backdrop-blur-[2px] p-4" @keydown.escape.window="showBookingModal = false">
        <div class="flex max-h-[90vh] w-full max-w-lg flex-col overflow-hidden rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xl">
            <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 px-6 py-4">
                <div>
                    <h3 class="text-base sm:text-lg font-bold text-slate-900 dark:text-white">Ajukan Peminjaman Gedung</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Pilih ruangan, jadwal, &amp; unggah surat permohonan.</p>
                </div>
                <button type="button" @click="showBookingModal = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-700 dark:hover:text-slate-200 transition" aria-label="Tutup">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form method="POST" action="{{ route('public.bookings.store') }}" enctype="multipart/form-data" class="flex min-h-0 flex-1 flex-col" @submit="if (bookingFileTooBig) { $event.preventDefault(); return; } submittingBooking = true">
                @csrf
                <input type="hidden" name="form_type" value="booking">

                <div class="flex-1 overflow-y-auto px-6 py-4 space-y-3.5">
                    @if (session('submitted_form') === 'booking' && session('success'))
                        <div class="rounded-xl border border-emerald-200 dark:border-emerald-800/70 bg-emerald-50 dark:bg-emerald-950/50 px-3.5 py-2.5 text-xs text-emerald-800 dark:text-emerald-200 flex items-start gap-2">
                            <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                            </svg>
                            <div class="space-y-1">
                                <p>{{ session('success') }}</p>
                                <a href="{{ route('public.monitoring.page', ['type' => 'booking']) }}" class="inline-block font-semibold text-emerald-900 dark:text-emerald-100 underline">Pantau status pengajuan &rarr;</a>
                            </div>
                        </div>
                    @endif

                    @if ((old('form_type') === 'booking' || ! old('form_type')) && $errors->any())
                        <div class="rounded-xl border border-rose-200 dark:border-rose-800/70 bg-rose-50 dark:bg-rose-950/50 px-3.5 py-2.5 text-xs text-rose-800 dark:text-rose-200">
                            <p class="font-semibold mb-1">Pengajuan belum terkirim:</p>
                            <ul class="list-disc pl-4 space-y-0.5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Pilih Ruangan / Gedung *</label>
                        <select name="room_id" x-model="selectedRoomId" required class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-sm focus:border-brand-600 focus:ring-brand-600">
                            <option value="">-- Pilih Ruangan --</option>
                            @foreach ($rooms as $room)
                                <option value="{{ $room->id }}" @selected(old('room_id') == $room->id)>{{ $room->name }} (Kapasitas {{ $room->capacity }} org)</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Nama Kegiatan / Acara *</label>
                        <input type="text" name="event_title" value="{{ old('event_title') }}" required class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-sm focus:border-brand-600 focus:ring-brand-600">
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Nama Pemohon *</label>
                            <input type="text" name="borrower_name" value="{{ old('borrower_name') }}" required class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-sm focus:border-brand-600 focus:ring-brand-600">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">No. WhatsApp Pemohon *</label>
                            <input type="text" name="phone" value="{{ old('phone') }}" placeholder="0812xxxxxxxx" required class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:placeholder:text-slate-500 text-sm focus:border-brand-600 focus:ring-brand-600">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Instansi / Organisasi *</label>
                        <input type="text" name="organization" value="{{ old('organization') }}" required class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-sm focus:border-brand-600 focus:ring-brand-600">
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Tanggal *</label>
                            <input type="date" name="booking_date" x-model="bookingDate" min="{{ now()->toDateString() }}" required class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-sm focus:border-brand-600 focus:ring-brand-600">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Jam Mulai *</label>
                            <input type="time" name="start_time" value="{{ old('start_time', '09:00') }}" required class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-sm focus:border-brand-600 focus:ring-brand-600">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Jam Selesai *</label>
                            <input type="time" name="end_time" value="{{ old('end_time', '12:00') }}" required class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-sm focus:border-brand-600 focus:ring-brand-600">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Catatan Kebutuhan Tambahan</label>
                        <textarea name="notes" rows="2" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-sm focus:border-brand-600 focus:ring-brand-600">{{ old('notes') }}</textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Upload Surat Permohonan (PDF/JPG/PNG, maks. 3 MB) *</label>
                        <input type="file" name="letter" accept=".pdf,.jpg,.jpeg,.png" required @change="onFileChange($event, 'booking')"
                            class="mt-1 block w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs text-slate-600 dark:text-slate-300 file:mr-3 file:rounded-l-lg file:border-0 file:bg-amber-50 dark:file:bg-amber-950/60 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-gold-600 dark:file:text-gold-400 hover:file:bg-amber-100 dark:hover:file:bg-amber-900/60">
                        <template x-if="bookingFileName">
                            <p class="mt-1.5 inline-flex items-center gap-1.5 rounded-md px-2 py-1 text-[11px] font-medium"
                                :class="bookingFileTooBig ? 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300'">
                                <span x-text="bookingFileName + ' (' + bookingFileSizeMb + ' MB)'"></span>
                                <span x-show="bookingFileTooBig">— Melebihi batas 3 MB!</span>
                            </p>
                        </template>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-slate-100 dark:border-slate-800 bg-slate-50/80 dark:bg-slate-900/80 px-6 py-3">
                    <button type="button" @click="showBookingModal = false" class="rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-4 py-2 text-sm font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition">Batal</button>
                    <button type="submit" :disabled="bookingFileTooBig || submittingBooking" class="inline-flex items-center gap-2 rounded-lg bg-gold-600 px-5 py-2 text-sm font-semibold text-white hover:bg-gold-500 disabled:cursor-not-allowed disabled:opacity-60 transition">
                        <span x-show="!submittingBooking">Kirim Pengajuan</span>
                        <span x-cloak x-show="submittingBooking">Mengirim...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
