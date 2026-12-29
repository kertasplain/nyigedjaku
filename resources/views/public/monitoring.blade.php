@extends('layouts.public')

@section('title', $siteSettings['monitoring_section_title'].' — '.$siteSettings['app_name'])

@section('content')
@php
    $monitoringInitialState = [
        'items' => $monitoringItems,
        'type' => $initialFilters['type'],
        'status' => $initialFilters['status'],
        'bucketCounts' => $bucketCounts,
        'typeCounts' => $typeCounts,
        'pageUrl' => route('public.monitoring.page', [], false),
        'apiUrl' => route('public.monitoring.index', [], false),
    ];
@endphp
<script id="monitoring-initial-state" type="application/json">@json($monitoringInitialState)</script>

<div x-data="dispuspaMonitoring('monitoring-initial-state')">
    <!-- Light Clean Header -->
    <section class="border-b border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900">
        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-10 lg:px-8">
            <a href="{{ route('public.dashboard') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-brand-700 dark:text-brand-300 hover:text-brand-800 dark:hover:text-brand-200 transition">
                &larr; Kembali ke Beranda
            </a>
            <div class="mt-3 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="max-w-3xl">
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-3xl">{{ $siteSettings['monitoring_section_title'] }}</h1>
                    @if (! empty($siteSettings['monitoring_section_subtitle']))
                        <p class="mt-1.5 text-sm text-slate-600 dark:text-slate-300 sm:text-base">{{ $siteSettings['monitoring_section_subtitle'] }}</p>
                    @endif
                </div>
                <button type="button" @click="fetchItems()" class="inline-flex items-center gap-1.5 self-start sm:self-auto rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-4 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:border-slate-300 dark:hover:border-slate-600 hover:bg-white dark:hover:bg-slate-700 transition shadow-sm">
                    <svg class="h-4 w-4 text-brand-700 dark:text-brand-300" :class="loading ? 'animate-spin' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                    </svg>
                    <span>Muat Ulang</span>
                </button>
            </div>
        </div>
    </section>

    <!-- Main Content -->
    <section class="mx-auto mt-6 max-w-7xl px-4 sm:px-6 lg:px-8">
        <!-- Tab pemisah Monitoring Kunjungan & Monitoring Peminjaman Gedung -->
        <div class="inline-flex flex-wrap gap-1 rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-slate-100 dark:bg-slate-900 p-1.5" role="tablist" aria-label="Kategori monitoring">
            <a href="{{ route('public.monitoring.page', ['type' => 'visit'], false) }}" role="tab" :aria-selected="(type === 'visit').toString()" @click.prevent="switchType('visit')"
                :class="type === 'visit' ? 'bg-white dark:bg-slate-800 text-brand-800 dark:text-brand-200 shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
                class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition">
                <span>Monitoring Kunjungan</span>
                <span class="rounded-full px-2 py-0.5 text-[11px] font-bold"
                    :class="type === 'visit' ? 'bg-brand-100 text-brand-800 dark:bg-brand-900/70 dark:text-brand-200' : 'bg-slate-200/80 text-slate-600 dark:bg-slate-800 dark:text-slate-400'"
                    x-text="typeCounts.visit"></span>
            </a>
            <a href="{{ route('public.monitoring.page', ['type' => 'booking'], false) }}" role="tab" :aria-selected="(type === 'booking').toString()" @click.prevent="switchType('booking')"
                :class="type === 'booking' ? 'bg-white dark:bg-slate-800 text-gold-600 dark:text-gold-400 shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
                class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition">
                <span>Monitoring Peminjaman Gedung</span>
                <span class="rounded-full px-2 py-0.5 text-[11px] font-bold"
                    :class="type === 'booking' ? 'bg-amber-100 text-gold-600 dark:bg-amber-950/70 dark:text-gold-400' : 'bg-slate-200/80 text-slate-600 dark:bg-slate-800 dark:text-slate-400'"
                    x-text="typeCounts.booking"></span>
            </a>
        </div>

        <!-- Info singkat layanan aktif -->
        <div class="mt-3 flex flex-wrap items-center gap-2 text-xs text-slate-600 dark:text-slate-300">
            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 font-semibold"
                :class="type === 'visit' ? 'bg-brand-50 text-brand-700 dark:bg-brand-900/50 dark:text-brand-200' : 'bg-amber-50 text-gold-600 dark:bg-amber-950/60 dark:text-gold-400'">
                <span class="h-1.5 w-1.5 rounded-full" :class="type === 'visit' ? 'bg-brand-600 dark:bg-brand-400' : 'bg-gold-500'"></span>
                <span x-text="type === 'visit' ? 'Jadwal Kunjungan' : 'Peminjaman Gedung'"></span>
            </span>
            <span class="text-slate-500 dark:text-slate-400" x-text="type === 'visit' ? 'Verifikasi oleh Petugas Layanan' : 'Verifikasi oleh Kasubbag Umpeg'"></span>
        </div>

        <!-- Ringkasan status (klik untuk memfilter) -->
        <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
            <button type="button" @click="toggleStatus('terlaksana')"
                :aria-pressed="(status === 'terlaksana').toString()"
                :class="status === 'terlaksana' ? 'border-emerald-500 ring-2 ring-emerald-500/20' : 'border-emerald-200/80 dark:border-emerald-900/60 hover:border-emerald-300 dark:hover:border-emerald-700'"
                class="rounded-2xl border bg-white dark:bg-slate-900 px-5 py-4 text-left shadow-sm transition">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-emerald-700 dark:text-emerald-400">Terlaksana</p>
                    <span x-cloak x-show="status === 'terlaksana'" class="rounded-full bg-emerald-100 dark:bg-emerald-950 px-2 py-0.5 text-[10px] font-bold text-emerald-700 dark:text-emerald-300">Aktif</span>
                </div>
                <p class="mt-1 text-3xl font-bold text-emerald-700 dark:text-emerald-400" x-text="bucketCounts.terlaksana"></p>
            </button>
            <button type="button" @click="toggleStatus('menunggu')"
                :aria-pressed="(status === 'menunggu').toString()"
                :class="status === 'menunggu' ? 'border-amber-500 ring-2 ring-amber-500/20' : 'border-amber-200/80 dark:border-amber-900/60 hover:border-amber-300 dark:hover:border-amber-700'"
                class="rounded-2xl border bg-white dark:bg-slate-900 px-5 py-4 text-left shadow-sm transition">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-amber-700 dark:text-amber-400">Menunggu</p>
                    <span x-cloak x-show="status === 'menunggu'" class="rounded-full bg-amber-100 dark:bg-amber-950 px-2 py-0.5 text-[10px] font-bold text-amber-700 dark:text-amber-300">Aktif</span>
                </div>
                <p class="mt-1 text-3xl font-bold text-amber-700 dark:text-amber-400" x-text="bucketCounts.menunggu"></p>
            </button>
            <button type="button" @click="toggleStatus('tolak')"
                :aria-pressed="(status === 'tolak').toString()"
                :class="status === 'tolak' ? 'border-rose-500 ring-2 ring-rose-500/20' : 'border-rose-200/80 dark:border-rose-900/60 hover:border-rose-300 dark:hover:border-rose-700'"
                class="rounded-2xl border bg-white dark:bg-slate-900 px-5 py-4 text-left shadow-sm transition">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-rose-700 dark:text-rose-400">Tolak</p>
                    <span x-cloak x-show="status === 'tolak'" class="rounded-full bg-rose-100 dark:bg-rose-950 px-2 py-0.5 text-[10px] font-bold text-rose-700 dark:text-rose-300">Aktif</span>
                </div>
                <p class="mt-1 text-3xl font-bold text-rose-700 dark:text-rose-400" x-text="bucketCounts.tolak"></p>
            </button>
        </div>

        <!-- Toolbar filter status (tanpa bilah pencarian) -->
        <div class="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-sm">
            <div class="inline-flex flex-wrap items-center gap-1 rounded-xl bg-slate-100 dark:bg-slate-800 p-1" role="group" aria-label="Filter status">
                <button type="button" @click="toggleStatus('terlaksana')"
                    :aria-pressed="(status === 'terlaksana').toString()"
                    :class="status === 'terlaksana' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-700 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white'"
                    class="rounded-lg px-3.5 py-2 text-xs font-semibold transition">Terlaksana</button>
                <button type="button" @click="toggleStatus('menunggu')"
                    :aria-pressed="(status === 'menunggu').toString()"
                    :class="status === 'menunggu' ? 'bg-amber-500 text-white shadow-sm' : 'text-slate-700 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white'"
                    class="rounded-lg px-3.5 py-2 text-xs font-semibold transition">Menunggu</button>
                <button type="button" @click="toggleStatus('tolak')"
                    :aria-pressed="(status === 'tolak').toString()"
                    :class="status === 'tolak' ? 'bg-rose-600 text-white shadow-sm' : 'text-slate-700 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white'"
                    class="rounded-lg px-3.5 py-2 text-xs font-semibold transition">Tolak</button>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Menampilkan <strong class="text-slate-800 dark:text-slate-100" x-text="displayedItems.length"></strong> pengajuan (<span x-text="activeStatusLabel"></span>)
                </p>
                <button type="button" x-cloak x-show="status" @click="resetFilters()" class="rounded-lg border border-slate-200 dark:border-slate-700 px-3 py-2 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                    Tampilkan Semua
                </button>
            </div>
        </div>

        <!-- Daftar progres pengajuan -->
        <div class="mt-5 space-y-3" :class="loading ? 'opacity-60 pointer-events-none transition' : 'transition'">
            <template x-for="item in displayedItems" :key="item.id">
                <article class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 sm:p-5 shadow-sm hover:border-slate-300/80 dark:hover:border-slate-700 transition">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-bold" :class="item.type === 'booking' ? 'text-gold-600 dark:text-gold-400' : 'text-brand-700 dark:text-brand-300'" x-text="item.code"></span>
                                <span class="rounded-md bg-slate-100 dark:bg-slate-800 px-2 py-0.5 text-[11px] font-semibold text-slate-600 dark:text-slate-300" x-text="item.type_label"></span>
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset" :class="badgeClass(item.stage)" x-text="item.status_label"></span>
                            </div>
                            <h2 class="mt-1.5 text-sm sm:text-base font-bold text-slate-900 dark:text-white truncate" x-text="item.title"></h2>
                            <p class="mt-0.5 text-xs text-slate-600 dark:text-slate-300" x-text="item.subtitle"></p>
                            <div class="mt-1.5 flex flex-wrap gap-x-4 gap-y-1 text-[11px] text-slate-500 dark:text-slate-400">
                                <span>Jadwal: <strong class="text-slate-700 dark:text-slate-200" x-text="item.schedule_date_label + ' • ' + item.time_range"></strong></span>
                                <span>Diajukan: <span x-text="item.submitted_at_label"></span></span>
                            </div>

                            <div x-show="item.stage === 'rejected' && Boolean(item.rejection_reason)" class="mt-3 rounded-xl border border-rose-200/80 dark:border-rose-900/60 bg-rose-50/80 dark:bg-rose-950/40 px-3 py-2 text-xs text-rose-800 dark:text-rose-200">
                                <span class="font-semibold">Catatan Penolakan:</span>
                                <span x-text="item.rejection_reason"></span>
                            </div>
                        </div>

                        <!-- Stepper 3 tahap -->
                        <div class="w-full lg:w-[26rem] shrink-0">
                            <div class="flex items-center">
                                <div class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full border text-[11px] font-bold" :class="stepClass(item, 1)">1</div>
                                <div class="h-0.5 flex-1 mx-1.5 rounded" :class="lineClass(item, 1)"></div>
                                <div class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full border text-[11px] font-bold" :class="stepClass(item, 2)">2</div>
                                <div class="h-0.5 flex-1 mx-1.5 rounded" :class="lineClass(item, 2)"></div>
                                <div class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full border text-[11px] font-bold" :class="stepClass(item, 3)">3</div>
                            </div>
                            <div class="mt-1.5 grid grid-cols-3 text-[10px] leading-tight text-slate-500 dark:text-slate-400">
                                <span class="text-left font-medium">Diajukan</span>
                                <span class="text-center font-medium" x-text="'Verifikasi ' + item.verifier_label"></span>
                                <span class="text-right font-medium">Pelaksanaan</span>
                            </div>
                            <p class="mt-2 rounded-lg bg-slate-50 dark:bg-slate-800 px-2.5 py-1.5 text-[11px] font-semibold text-slate-700 dark:text-slate-200 text-center" x-text="item.stage_label"></p>
                        </div>
                    </div>
                </article>
            </template>

            <div x-show="!loading && displayedItems.length === 0" class="rounded-2xl border border-dashed border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 p-10 text-center text-sm text-slate-500 dark:text-slate-400"
                x-text="type === 'visit' ? 'Belum ada data pengajuan kunjungan untuk status yang dipilih.' : 'Belum ada data pengajuan peminjaman gedung untuk status yang dipilih.'">
            </div>
        </div>
    </section>
</div>
@endsection
