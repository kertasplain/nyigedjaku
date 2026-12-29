@extends('layouts.public')

@section('title', $siteSettings['monitoring_section_title'].' — '.$siteSettings['app_name'])

@section('content')
<div x-data="{
    items: @js($monitoringItems),
    q: @js($initialFilters['q']),
    type: @js($initialFilters['type']),
    status: @js($initialFilters['status']),
    loading: false,
    get summary() {
        const counts = { total: this.items.length, pending: 0, approved: 0 };
        for (const item of this.items) {
            if (item.status === 'pending') counts.pending++;
            else if (item.status === 'approved') counts.approved++;
        }
        return counts;
    },
    async fetchItems() {
        this.loading = true;
        try {
            const params = new URLSearchParams();
            if (this.q.trim()) params.set('q', this.q.trim());
            if (this.type) params.set('type', this.type);
            if (this.status) params.set('status', this.status);

            const qs = params.toString();
            const targetUrl = '{{ route('public.monitoring.page') }}' + (qs ? '?' + qs : '');
            window.history.replaceState({}, '', targetUrl);

            const res = await fetch('{{ route('public.monitoring.index') }}' + (qs ? '?' + qs : ''), {
                headers: { 'Accept': 'application/json' },
            });
            if (res.ok) {
                const data = await res.json();
                this.items = data.items || [];
            }
        } finally {
            this.loading = false;
        }
    },
    setType(val) {
        this.type = val;
        this.fetchItems();
    },
    setStatus(val) {
        this.status = val;
        this.fetchItems();
    },
    clearSearch() {
        this.q = '';
        this.fetchItems();
    },
    resetFilters() {
        this.q = '';
        this.type = '';
        this.status = '';
        this.fetchItems();
    },
    badgeClass(stage) {
        if (stage === 'approved') return 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-950/60 dark:text-emerald-300 dark:ring-emerald-700/50';
        if (stage === 'in_progress') return 'bg-sky-50 text-sky-700 ring-sky-600/20 dark:bg-sky-950/60 dark:text-sky-300 dark:ring-sky-700/50';
        if (stage === 'completed') return 'bg-brand-50 text-brand-700 ring-brand-600/20 dark:bg-brand-900/60 dark:text-brand-200 dark:ring-brand-700/50';
        if (stage === 'rejected') return 'bg-rose-50 text-rose-700 ring-rose-600/20 dark:bg-rose-950/60 dark:text-rose-300 dark:ring-rose-700/50';
        if (stage === 'cancelled') return 'bg-slate-100 text-slate-600 ring-slate-500/20 dark:bg-slate-800 dark:text-slate-300 dark:ring-slate-600/50';
        return 'bg-amber-50 text-amber-700 ring-amber-600/20 dark:bg-amber-950/60 dark:text-amber-300 dark:ring-amber-700/50';
    },
    stepClass(item, stepIndex) {
        if (item.stage === 'rejected' || item.stage === 'cancelled') {
            if (stepIndex === 1) return 'bg-brand-600 text-white border-brand-600';
            if (stepIndex === 2) return item.stage === 'rejected' ? 'bg-rose-600 text-white border-rose-600' : 'bg-slate-500 text-white border-slate-500';
            return 'bg-slate-100 text-slate-400 border-slate-200 dark:bg-slate-800 dark:text-slate-500 dark:border-slate-700';
        }
        if (item.step >= stepIndex) {
            return 'bg-emerald-600 text-white border-emerald-600';
        }
        return 'bg-white text-slate-400 border-slate-300 dark:bg-slate-900 dark:text-slate-500 dark:border-slate-700';
    },
    lineClass(item, afterStep) {
        if (item.stage === 'rejected' || item.stage === 'cancelled') {
            return afterStep === 1 ? (item.stage === 'rejected' ? 'bg-rose-300 dark:bg-rose-800' : 'bg-slate-300 dark:bg-slate-700') : 'bg-slate-200 dark:bg-slate-700';
        }
        return item.step > afterStep ? 'bg-emerald-500' : 'bg-slate-200 dark:bg-slate-700';
    },
}">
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
        <!-- Ringkasan status -->
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
            <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 px-5 py-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-brand-700 dark:text-brand-300">Total Aktif</p>
                <p class="mt-1 text-3xl font-bold text-brand-700 dark:text-brand-300" x-text="summary.total"></p>
            </div>
            <div class="rounded-2xl border border-amber-200/80 dark:border-amber-900/60 bg-white dark:bg-slate-900 px-5 py-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-amber-700 dark:text-amber-400">Menunggu Verifikasi</p>
                <p class="mt-1 text-3xl font-bold text-amber-700 dark:text-amber-400" x-text="summary.pending"></p>
            </div>
            <div class="rounded-2xl border border-emerald-200/80 dark:border-emerald-900/60 bg-white dark:bg-slate-900 px-5 py-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-emerald-700 dark:text-emerald-400">Disetujui (Siap Dilaksanakan)</p>
                <p class="mt-1 text-3xl font-bold text-emerald-700 dark:text-emerald-400" x-text="summary.approved"></p>
            </div>
        </div>

        <!-- Pencarian & filter cepat (one-tap pills) -->
        <form @submit.prevent="fetchItems()" class="mt-5 space-y-3 rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-sm">
            <div class="relative">
                <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                </svg>
                <input type="text" x-model="q" @input.debounce.350ms="fetchItems()" placeholder="Cari kode BK-/KJ-, nama instansi, atau nama kegiatan..."
                    class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800 pl-10 pr-10 py-2.5 text-sm text-slate-800 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:border-brand-600 focus:bg-white dark:focus:bg-slate-800 focus:ring-brand-600 transition">
                <button type="button" x-cloak x-show="q" @click="clearSearch()" class="absolute right-3 top-1/2 -translate-y-1/2 rounded-full p-1 text-slate-400 hover:bg-slate-200/70 dark:hover:bg-slate-700 hover:text-slate-700 dark:hover:text-slate-200 transition" aria-label="Hapus pencarian">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between">
                <div class="flex flex-wrap items-center gap-3">
                    <div class="inline-flex flex-wrap items-center gap-1 rounded-xl bg-slate-100 dark:bg-slate-800 p-1" role="group" aria-label="Filter layanan">
                        <button type="button" @click="setType('')" :class="type === '' ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-white shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'" class="rounded-lg px-3 py-1.5 text-xs font-semibold transition">Semua</button>
                        <button type="button" @click="setType('booking')" :class="type === 'booking' ? 'bg-white dark:bg-slate-900 text-gold-600 dark:text-gold-400 shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'" class="rounded-lg px-3 py-1.5 text-xs font-semibold transition">Peminjaman Gedung</button>
                        <button type="button" @click="setType('visit')" :class="type === 'visit' ? 'bg-white dark:bg-slate-900 text-brand-700 dark:text-brand-300 shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'" class="rounded-lg px-3 py-1.5 text-xs font-semibold transition">Jadwal Kunjungan</button>
                    </div>

                    <div class="inline-flex flex-wrap items-center gap-1 rounded-xl bg-slate-100 dark:bg-slate-800 p-1" role="group" aria-label="Filter status">
                        <button type="button" @click="setStatus('')" :class="status === '' ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-white shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'" class="rounded-lg px-3 py-1.5 text-xs font-semibold transition">Semua</button>
                        <button type="button" @click="setStatus('pending')" :class="status === 'pending' ? 'bg-white dark:bg-slate-900 text-amber-700 dark:text-amber-400 shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'" class="rounded-lg px-3 py-1.5 text-xs font-semibold transition">Menunggu Verifikasi</button>
                        <button type="button" @click="setStatus('approved')" :class="status === 'approved' ? 'bg-white dark:bg-slate-900 text-emerald-700 dark:text-emerald-400 shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'" class="rounded-lg px-3 py-1.5 text-xs font-semibold transition">Disetujui</button>
                    </div>
                </div>

                <button type="button" x-cloak x-show="q || type || status" @click="resetFilters()" class="self-start sm:self-auto rounded-lg border border-slate-200 dark:border-slate-700 px-3 py-1.5 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                    Reset Filter
                </button>
            </div>
        </form>

        <!-- Daftar progres pengajuan -->
        <div class="mt-5 space-y-3" :class="loading ? 'opacity-60 pointer-events-none transition' : 'transition'">
            <template x-for="item in items" :key="item.id">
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

            <div x-show="items.length === 0" class="rounded-2xl border border-dashed border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 p-10 text-center text-sm text-slate-500 dark:text-slate-400">
                Tidak ada pengajuan yang sesuai dengan pencarian atau filter Anda.
            </div>
        </div>
    </section>
</div>
@endsection
