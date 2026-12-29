@extends('layouts.public')

@section('title', $siteSettings['app_name'].' — '.$siteSettings['app_tagline'])

@section('content')
@php
    $dashboardInitialState = [
        'tab' => request('tab') === 'bookings' ? 'bookings' : 'visits',
        'todayStr' => now()->toDateString(),
        'visitCalendarUrl' => route('public.calendar.visits', [], false),
        'bookingCalendarUrl' => route('public.calendar.bookings', [], false),
        'visitWaPhone' => $visitWaPhone,
        'bookingWaPhone' => $bookingWaPhone,
        'csWaUrl' => $csWaUrl,
        'requestLinkUrl' => route('public.submission.request-link', [], false),
        'visitOfficerLabel' => 'Customer Service',
        'bookingOfficerLabel' => 'Customer Service',
        'appName' => $siteSettings['app_name'],
        'initialVisitEvents' => $initialVisitEvents,
        'initialBookingEvents' => $initialBookingEvents,
    ];
@endphp
<script id="dashboard-initial-state" type="application/json">@json($dashboardInitialState)</script>

<div x-data="dispuspaDashboard('dashboard-initial-state')">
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
                    <button type="button" @click="openWaRequestModal()" class="inline-flex items-center gap-2 rounded-xl bg-brand-700 px-5 py-3 text-sm font-semibold text-white shadow-sm hover:bg-brand-800 transition">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 9.75a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375m-13.5 3.01c0 1.6 1.123 2.994 2.707 3.227 1.087.16 2.185.283 3.293.369V21l4.184-4.183a1.14 1.14 0 0 1 .778-.332 48.294 48.294 0 0 0 5.83-.498c1.585-.233 2.708-1.626 2.708-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018Z" />
                        </svg>
                        Ajukan via Whatsapp
                    </button>
                    <a href="{{ route('public.monitoring.page') }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-5 py-3 text-sm font-semibold text-slate-800 dark:text-slate-100 shadow-sm hover:border-brand-400 dark:hover:border-brand-500 hover:text-brand-800 dark:hover:text-brand-200 transition">
                        Pantau Pengajuanmu &rarr;
                    </a>
                </div>

                <!-- Compact 3-step guide -->
                <div class="mt-8 flex flex-wrap items-center gap-x-5 gap-y-2 text-xs text-slate-600 dark:text-slate-300">
                    <div class="inline-flex items-center gap-2">
                        <span class="flex h-5 w-5 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-900/70 text-[11px] font-bold text-brand-800 dark:text-brand-200">1</span>
                        <span class="font-medium">Cek Jadwal &amp; Hari Libur</span>
                    </div>
                    <span class="hidden sm:inline text-slate-300 dark:text-slate-600">&rarr;</span>
                    <div class="inline-flex items-center gap-2">
                        <span class="flex h-5 w-5 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-900/70 text-[11px] font-bold text-brand-800 dark:text-brand-200">2</span>
                        <span class="font-medium">Terima Link Formulir via WhatsApp (GOWA)</span>
                    </div>
                    <span class="hidden sm:inline text-slate-300 dark:text-slate-600">&rarr;</span>
                    <div class="inline-flex items-center gap-2">
                        <span class="flex h-5 w-5 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-900/70 text-[11px] font-bold text-brand-800 dark:text-brand-200">3</span>
                        <span class="font-medium">Isi Formulir dari Petugas &amp; Pantau</span>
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
            <span>Klik tanggal kosong untuk menghubungi petugas via WhatsApp. Formulir pengajuan dikirim langsung oleh petugas setelah jadwal dikonfirmasi.</span>
        </p>

        <!-- Tab 1: Jadwal Kunjungan -->
        <div x-show="tab === 'visits'" class="mt-4 grid gap-5 lg:grid-cols-3">
            <div class="lg:col-span-2 rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 sm:p-6 shadow-sm">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">Kalender Penjadwalan Kunjungan</h3>
                    <div class="flex items-center gap-3 text-xs text-slate-600 dark:text-slate-400">
                        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-brand-600"></span> Disetujui</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-rose-700"></span> Tutup / Libur Nasional</span>
                    </div>
                </div>
                <div x-show="visitCalendarLoading" class="flex min-h-[260px] flex-col items-center justify-center gap-2 rounded-xl border border-dashed border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/50 text-xs text-slate-500 dark:text-slate-400">
                    <svg class="h-5 w-5 animate-spin text-brand-600 dark:text-brand-400" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    <span>Memuat kalender kunjungan...</span>
                </div>
                <div x-cloak x-show="visitCalendarError" class="mb-3 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-rose-200 dark:border-rose-800/70 bg-rose-50 dark:bg-rose-950/50 px-3.5 py-2.5 text-xs text-rose-700 dark:text-rose-200">
                    <span x-text="visitCalendarError"></span>
                    <button type="button" @click="reloadCalendar('visits')" class="rounded-lg bg-rose-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-rose-700 transition">Coba Lagi</button>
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
                            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-rose-700"></span> Tutup / Libur Nasional</span>
                        </div>
                    </div>
                </div>
                <div x-show="bookingCalendarLoading" class="flex min-h-[260px] flex-col items-center justify-center gap-2 rounded-xl border border-dashed border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/50 text-xs text-slate-500 dark:text-slate-400">
                    <svg class="h-5 w-5 animate-spin text-gold-600 dark:text-gold-400" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    <span>Memuat kalender peminjaman...</span>
                </div>
                <div x-cloak x-show="bookingCalendarError" class="mb-3 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-rose-200 dark:border-rose-800/70 bg-rose-50 dark:bg-rose-950/50 px-3.5 py-2.5 text-xs text-rose-700 dark:text-rose-200">
                    <span x-text="bookingCalendarError"></span>
                    <button type="button" @click="reloadCalendar('bookings')" class="rounded-lg bg-rose-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-rose-700 transition">Coba Lagi</button>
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
                        :class="(selectedEvent?.type === 'blackout' || selectedEvent?.type === 'holiday') ? 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300' : (selectedEvent?.type === 'booking' ? 'bg-amber-50 text-gold-600 dark:bg-amber-950/60 dark:text-gold-400' : 'bg-brand-50 text-brand-700 dark:bg-brand-900/60 dark:text-brand-200')"
                        x-text="selectedEvent?.type === 'holiday' ? 'Hari Libur Nasional' : (selectedEvent?.type === 'blackout' ? 'Tanggal Tutup' : (selectedEvent?.type === 'booking' ? 'Peminjaman Gedung' : 'Jadwal Kunjungan'))"></span>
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

    <!-- Auto-Send Form Link via GOWA Modal -->
    <div x-cloak x-show="waModalOpen" x-transition.opacity.duration.150ms @click.self="closeWaRequestModal()" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/45 dark:bg-slate-950/70 backdrop-blur-[2px] p-4" @keydown.escape.window="closeWaRequestModal()">
        <div class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xl">
            <div class="flex items-start justify-between gap-3 border-b border-slate-100 dark:border-slate-800 px-6 py-4">
                <div>
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">Ajukan via Whatsapp</h3>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Masukkan nama dan nomor WhatsApp aktif. Sistem akan otomatis membuat dan mengirim tautan formulir pengajuan melalui GOWA.</p>
                    <p x-cloak x-show="waPreferredDate" class="mt-2 inline-flex rounded-full bg-brand-50 dark:bg-brand-900/50 px-2.5 py-0.5 text-[11px] font-semibold text-brand-700 dark:text-brand-200">
                        Rencana tanggal: <span class="ml-1" x-text="waPreferredDate"></span>
                    </p>
                </div>
                <button type="button" @click="closeWaRequestModal()" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-700 dark:hover:text-slate-200" aria-label="Tutup">&times;</button>
            </div>

            <form @submit.prevent="submitWaRequest()" class="px-6 py-4 space-y-4">
                <div x-cloak x-show="waSuccess" class="rounded-xl border border-emerald-200 dark:border-emerald-800/70 bg-emerald-50 dark:bg-emerald-950/50 px-3.5 py-3 text-xs text-emerald-800 dark:text-emerald-200 leading-relaxed" x-text="waSuccess"></div>

                <div x-cloak x-show="waError" class="rounded-xl border border-rose-200 dark:border-rose-800/70 bg-rose-50 dark:bg-rose-950/50 px-3.5 py-3 text-xs text-rose-800 dark:text-rose-200 leading-relaxed">
                    <p x-text="waError"></p>
                    <a :href="csWaUrl" target="_blank" rel="noopener" class="mt-2 inline-flex items-center gap-1 font-semibold underline hover:text-rose-900 dark:hover:text-rose-100">
                        Hubungi Customer Service via wa.me &nearr;
                    </a>
                </div>

                <div>
                    <label for="wa_request_name" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Nama / Instansi *</label>
                    <input id="wa_request_name" type="text" x-model="waName" required maxlength="255" placeholder="Contoh: Ibu Rina / SDN 1 Mungkid"
                        class="mt-1 w-full rounded-lg border-slate-300 bg-white text-slate-900 placeholder:text-slate-400 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:placeholder:text-slate-500 text-sm focus:border-brand-600 focus:ring-brand-600">
                </div>

                <div>
                    <label for="wa_request_phone" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Nomor WhatsApp *</label>
                    <input id="wa_request_phone" type="tel" x-model="waPhone" required maxlength="30" placeholder="0812xxxxxxxx"
                        class="mt-1 w-full rounded-lg border-slate-300 bg-white text-slate-900 placeholder:text-slate-400 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:placeholder:text-slate-500 text-sm focus:border-brand-600 focus:ring-brand-600">
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 dark:border-slate-800 pt-3">
                    <a href="{{ $csWaUrl }}" target="_blank" rel="noopener" class="text-[11px] font-medium text-slate-500 dark:text-slate-400 hover:text-brand-700 dark:hover:text-brand-300 hover:underline">
                        Atau chat CS via wa.me &nearr;
                    </a>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="closeWaRequestModal()" class="rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3.5 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition">Tutup</button>
                        <button type="submit" :disabled="waSubmitting" class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700 disabled:opacity-60 transition">
                            <span x-show="!waSubmitting">Kirim Link via WA</span>
                            <span x-cloak x-show="waSubmitting">Mengirim via GOWA...</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
