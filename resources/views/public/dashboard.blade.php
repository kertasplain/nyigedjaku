@extends('layouts.public')

@section('title', 'DISPUSPA Kabupaten Magelang — Peminjaman Gedung & Penjadwalan Kunjungan')

@section('content')
<div x-data="{
    tab: '{{ request('tab') === 'bookings' ? 'bookings' : 'visits' }}',
    showVisitModal: false,
    showBookingModal: false,
    selectedEvent: null,
    visitCalendar: null,
    bookingCalendar: null,
    init() {
        this.$nextTick(() => {
            this.visitCalendar = window.initDispuspaCalendar(
                'calendar-visits',
                '{{ route('public.calendar.visits') }}',
                (event) => this.openEvent(event)
            );
            if (this.tab === 'bookings') {
                this.ensureBookingCalendar();
            }
        });
    },
    switchTab(next) {
        this.tab = next;
        this.$nextTick(() => {
            if (next === 'visits' && this.visitCalendar) {
                this.visitCalendar.updateSize();
            }
            if (next === 'bookings') {
                this.ensureBookingCalendar();
            }
        });
    },
    ensureBookingCalendar() {
        if (!this.bookingCalendar) {
            this.bookingCalendar = window.initDispuspaCalendar(
                'calendar-bookings',
                '{{ route('public.calendar.bookings') }}',
                (event) => this.openEvent(event)
            );
        } else {
            this.bookingCalendar.updateSize();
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
    <section class="relative overflow-hidden bg-gradient-to-br from-brand-950 via-brand-800 to-brand-700 text-white">
        <div class="absolute inset-0 opacity-10 bg-[radial-gradient(#ffffff_1px,transparent_1px)] [background-size:20px_20px]"></div>
        <div class="relative mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8 lg:py-20">
            <div class="max-w-3xl">
                <span class="inline-flex items-center rounded-full bg-white/15 px-3 py-1 text-xs font-semibold tracking-wide text-brand-100 ring-1 ring-inset ring-white/20">
                    Layanan Terpadu DISPUSPA Kabupaten Magelang
                </span>
                <h1 class="mt-4 text-3xl font-bold tracking-tight sm:text-5xl">
                    Peminjaman Gedung &amp; Penjadwalan Kunjungan Perpustakaan
                </h1>
                <p class="mt-4 text-base text-brand-100 sm:text-lg leading-relaxed">
                    Cek ketersediaan jadwal kunjungan sekolah/instansi serta peminjaman aula dan ruang literasi secara real-time, transparan, dan tanpa login.
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <button type="button" @click="showVisitModal = true" class="inline-flex items-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-semibold text-brand-900 shadow-lg hover:bg-brand-50 transition">
                        Ajukan Jadwal Kunjungan
                    </button>
                    <button type="button" @click="showBookingModal = true" class="inline-flex items-center gap-2 rounded-xl bg-gold-500 px-5 py-3 text-sm font-semibold text-slate-950 shadow-lg hover:bg-gold-400 transition">
                        Ajukan Peminjaman Gedung
                    </button>
                </div>
            </div>
        </div>
    </section>

    <!-- Statistics -->
    <section class="mx-auto -mt-8 max-w-7xl px-4 sm:px-6 lg:px-8 relative z-10">
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Kunjungan Bulan Ini</p>
                <p class="mt-2 text-3xl font-bold text-brand-700">{{ number_format($stats['visits_this_month']) }}</p>
                <p class="mt-1 text-xs text-slate-500">Jadwal kunjungan disetujui</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Kunjungan Tahun Ini</p>
                <p class="mt-2 text-3xl font-bold text-slate-900">{{ number_format($stats['visits_this_year']) }}</p>
                <p class="mt-1 text-xs text-slate-500">Rombongan terdaftar</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Pengunjung</p>
                <p class="mt-2 text-3xl font-bold text-emerald-700">{{ number_format($stats['total_visitors_this_year']) }}</p>
                <p class="mt-1 text-xs text-slate-500">Peserta tahun {{ date('Y') }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Peminjaman Aktif</p>
                <p class="mt-2 text-3xl font-bold text-gold-600">{{ number_format($stats['active_bookings_count']) }}</p>
                <p class="mt-1 text-xs text-slate-500">Dari {{ $stats['active_rooms_count'] }} ruangan aktif</p>
            </div>
        </div>
    </section>

    <!-- Tabbed Calendars -->
    <section id="kalender" class="mx-auto mt-12 max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold text-slate-900">Kalender Ketersediaan Layanan</h2>
                <p class="mt-1 text-sm text-slate-600">Pilih tab di bawah untuk melihat jadwal kunjungan perpustakaan dan peminjaman gedung secara terpisah.</p>
            </div>

            <div class="inline-flex rounded-xl bg-slate-200/80 p-1" role="tablist">
                <button type="button" role="tab" :aria-selected="tab === 'visits'" @click="switchTab('visits')"
                    :class="tab === 'visits' ? 'bg-white text-brand-800 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                    class="rounded-lg px-4 py-2 text-sm font-semibold transition">
                    Jadwal Kunjungan
                </button>
                <button type="button" role="tab" :aria-selected="tab === 'bookings'" @click="switchTab('bookings')"
                    :class="tab === 'bookings' ? 'bg-white text-gold-600 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                    class="rounded-lg px-4 py-2 text-sm font-semibold transition">
                    Peminjaman Gedung
                </button>
            </div>
        </div>

        <!-- Tab 1: Jadwal Kunjungan -->
        <div x-show="tab === 'visits'" class="mt-6 grid gap-6 lg:grid-cols-3">
            <div class="lg:col-span-2 rounded-2xl border border-slate-200 bg-white p-4 sm:p-6 shadow-sm">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-base font-bold text-slate-900">Kalender Penjadwalan Kunjungan</h3>
                    <div class="flex items-center gap-3 text-xs text-slate-600">
                        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-brand-600"></span> Disetujui</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-rose-700"></span> Tutup / Libur</span>
                    </div>
                </div>
                <div id="calendar-visits"></div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm flex flex-col">
                <h3 class="text-base font-bold text-slate-900">Kunjungan Mendatang</h3>
                <p class="mt-0.5 text-xs text-slate-500">Daftar jadwal kunjungan yang telah disetujui</p>

                <div class="mt-4 space-y-3 flex-1">
                    @forelse ($upcomingVisits as $visit)
                        <div class="rounded-xl border border-slate-100 bg-slate-50 p-3.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-semibold text-brand-700">{{ $visit->visit_code }}</span>
                                <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-700">
                                    {{ $visit->estimated_visitors }} org
                                </span>
                            </div>
                            <p class="mt-1 text-sm font-semibold text-slate-900">{{ $visit->institution_name }}</p>
                            <p class="mt-0.5 text-xs text-slate-600">
                                {{ $visit->visit_date->translatedFormat('d M Y') }} &bull; {{ substr((string) $visit->start_time, 0, 5) }} - {{ substr((string) $visit->end_time, 0, 5) }} WIB
                            </p>
                        </div>
                    @empty
                        <p class="rounded-xl bg-slate-50 p-4 text-center text-sm text-slate-500">Belum ada jadwal kunjungan mendatang.</p>
                    @endforelse
                </div>

                <button type="button" @click="showVisitModal = true" class="mt-4 w-full rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-800 transition">
                    + Ajukan Kunjungan
                </button>
            </div>
        </div>

        <!-- Tab 2: Peminjaman Gedung -->
        <div x-cloak x-show="tab === 'bookings'" class="mt-6 space-y-6">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @forelse ($rooms as $room)
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm flex flex-col">
                        <div class="flex items-center justify-between">
                            <span class="rounded-md bg-gold-400/20 px-2 py-0.5 text-xs font-bold text-gold-600">{{ $room->code }}</span>
                            <span class="text-xs font-medium text-slate-500">Kapasitas {{ $room->capacity }} org</span>
                        </div>
                        <h3 class="mt-2.5 text-base font-bold text-slate-900">{{ $room->name }}</h3>
                        <p class="mt-1 text-xs text-slate-500">{{ $room->location }}</p>
                        @if ($room->description)
                            <p class="mt-2 text-xs text-slate-600 line-clamp-2">{{ $room->description }}</p>
                        @endif
                        @if (! empty($room->facilities))
                            <div class="mt-3 flex flex-wrap gap-1.5 pt-2 border-t border-slate-100">
                                @foreach (array_slice($room->facilities, 0, 4) as $facility)
                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] text-slate-600">{{ $facility }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="col-span-full rounded-2xl border border-dashed border-slate-300 bg-white p-6 text-center text-sm text-slate-500">
                        Belum ada data ruangan aktif.
                    </div>
                @endforelse
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-6 shadow-sm">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-base font-bold text-slate-900">Kalender Peminjaman Gedung</h3>
                    <div class="flex items-center gap-3 text-xs text-slate-600">
                        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-gold-600"></span> Disetujui</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-rose-700"></span> Tutup / Libur</span>
                    </div>
                </div>
                <div id="calendar-bookings"></div>
            </div>
        </div>
    </section>

    <!-- Testimoni -->
    <section id="testimoni" class="mx-auto mt-16 max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-2xl mx-auto">
            <h2 class="text-2xl font-bold text-slate-900">Testimoni Kunjungan &amp; Peminjaman</h2>
            <p class="mt-2 text-sm text-slate-600">Pengalaman sekolah, instansi, dan komunitas yang telah memanfaatkan layanan DISPUSPA Kabupaten Magelang.</p>
        </div>

        <div class="mt-8 grid gap-5 md:grid-cols-2 lg:grid-cols-4">
            @forelse ($testimonials as $item)
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="flex items-center gap-0.5 text-gold-500">
                            @for ($i = 1; $i <= 5; $i++)
                                <svg class="h-4 w-4 {{ $i <= $item->rating ? 'fill-current' : 'text-slate-200 fill-current' }}" viewBox="0 0 20 20">
                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                </svg>
                            @endfor
                        </div>
                        <p class="mt-3 text-sm leading-relaxed text-slate-700">"{{ $item->message }}"</p>
                    </div>
                    <div class="mt-4 pt-3 border-t border-slate-100">
                        <p class="text-sm font-semibold text-slate-900">{{ $item->sender_name }}</p>
                        <p class="text-xs text-slate-500">{{ $item->institution_name }}</p>
                    </div>
                </article>
            @empty
                <p class="col-span-full text-center text-sm text-slate-500">Belum ada testimoni yang dipublikasikan.</p>
            @endforelse
        </div>
    </section>

    <!-- FAQ -->
    <section id="faq" class="mx-auto mt-16 max-w-4xl px-4 sm:px-6 lg:px-8">
        <div class="text-center">
            <h2 class="text-2xl font-bold text-slate-900">FAQ Peminjaman Gedung &amp; Kunjungan</h2>
            <p class="mt-2 text-sm text-slate-600">Pertanyaan yang sering diajukan seputar syarat, prosedur, dan tata tertib layanan.</p>
        </div>

        <div class="mt-8 space-y-3" x-data="{ openIndex: 0 }">
            @forelse ($faqs as $index => $faq)
                <div class="rounded-2xl border border-slate-200 bg-white overflow-hidden shadow-sm">
                    <button type="button" @click="openIndex = openIndex === {{ $index }} ? null : {{ $index }}"
                        class="flex w-full items-center justify-between gap-4 px-5 py-4 text-left font-semibold text-slate-900 hover:bg-slate-50 transition">
                        <span class="text-sm sm:text-base">{{ $faq->question }}</span>
                        <span class="text-xl text-brand-700 leading-none" x-text="openIndex === {{ $index }} ? '−' : '+'"></span>
                    </button>
                    <div x-cloak x-show="openIndex === {{ $index }}" x-transition class="border-t border-slate-100 px-5 py-4 text-sm leading-relaxed text-slate-600">
                        {{ $faq->answer }}
                    </div>
                </div>
            @empty
                <p class="text-center text-sm text-slate-500">Belum ada FAQ yang dipublikasikan.</p>
            @endforelse
        </div>
    </section>

    <!-- Event Detail Modal -->
    <div x-cloak x-show="selectedEvent" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4" @keydown.escape.window="selectedEvent = null">
        <div @click.outside="selectedEvent = null" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold"
                        :class="selectedEvent?.type === 'blackout' ? 'bg-rose-50 text-rose-700' : (selectedEvent?.type === 'booking' ? 'bg-amber-50 text-amber-700' : 'bg-brand-50 text-brand-700')"
                        x-text="selectedEvent?.type === 'blackout' ? 'Tanggal Tutup' : (selectedEvent?.type === 'booking' ? 'Peminjaman Gedung' : 'Jadwal Kunjungan')"></span>
                    <h3 class="mt-2 text-lg font-bold text-slate-900" x-text="selectedEvent?.title"></h3>
                </div>
                <button type="button" @click="selectedEvent = null" class="text-2xl leading-none text-slate-400 hover:text-slate-600">&times;</button>
            </div>

            <div class="mt-4 space-y-2 text-sm text-slate-700" x-show="selectedEvent">
                <template x-if="selectedEvent?.code">
                    <p><span class="font-semibold text-slate-500">Kode:</span> <span x-text="selectedEvent.code"></span></p>
                </template>
                <p><span class="font-semibold text-slate-500">Tanggal:</span> <span x-text="selectedEvent?.date"></span></p>
                <template x-if="selectedEvent?.timeRange">
                    <p><span class="font-semibold text-slate-500">Waktu:</span> <span x-text="selectedEvent.timeRange"></span></p>
                </template>
                <template x-if="selectedEvent?.roomName">
                    <p><span class="font-semibold text-slate-500">Ruangan:</span> <span x-text="selectedEvent.roomName + ' (' + selectedEvent.roomLocation + ')'"></span></p>
                </template>
                <template x-if="selectedEvent?.organization">
                    <p><span class="font-semibold text-slate-500">Instansi/Komunitas:</span> <span x-text="selectedEvent.organization"></span></p>
                </template>
                <template x-if="selectedEvent?.estimatedVisitors">
                    <p><span class="font-semibold text-slate-500">Estimasi Peserta:</span> <span x-text="selectedEvent.estimatedVisitors + ' orang'"></span></p>
                </template>
                <template x-if="selectedEvent?.purpose">
                    <p><span class="font-semibold text-slate-500">Keperluan:</span> <span x-text="selectedEvent.purpose"></span></p>
                </template>
                <template x-if="selectedEvent?.reason">
                    <p><span class="font-semibold text-slate-500">Keterangan:</span> <span x-text="selectedEvent.reason"></span></p>
                </template>
                <template x-if="selectedEvent?.scope">
                    <p><span class="font-semibold text-slate-500">Berlaku untuk:</span> <span x-text="selectedEvent.scope"></span></p>
                </template>
            </div>

            <div class="mt-6 flex justify-end">
                <button type="button" @click="selectedEvent = null" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">Tutup</button>
            </div>
        </div>
    </div>

    <!-- Visit Submission Modal -->
    <div x-cloak x-show="showVisitModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 overflow-y-auto" @keydown.escape.window="showVisitModal = false">
        <div @click.outside="showVisitModal = false" class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl my-8">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-bold text-slate-900">Ajukan Jadwal Kunjungan</h3>
                <button type="button" @click="showVisitModal = false" class="text-2xl leading-none text-slate-400 hover:text-slate-600">&times;</button>
            </div>

            <form method="POST" action="{{ route('public.visits.store') }}" enctype="multipart/form-data" class="space-y-3.5">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Nama Sekolah / Instansi / Komunitas *</label>
                    <input type="text" name="institution_name" value="{{ old('institution_name') }}" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Nama PIC *</label>
                        <input type="text" name="pic_name" value="{{ old('pic_name') }}" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">No. WhatsApp PIC *</label>
                        <input type="text" name="phone" value="{{ old('phone') }}" placeholder="0812xxxxxxxx" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Tanggal Kunjungan *</label>
                        <input type="date" name="visit_date" value="{{ old('visit_date', now()->addDay()->toDateString()) }}" min="{{ now()->toDateString() }}" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Jam Mulai *</label>
                        <input type="time" name="start_time" value="{{ old('start_time', '09:00') }}" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Jam Selesai *</label>
                        <input type="time" name="end_time" value="{{ old('end_time', '11:00') }}" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Estimasi Jumlah Peserta *</label>
                    <input type="number" name="estimated_visitors" value="{{ old('estimated_visitors', 30) }}" min="1" max="1000" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Tujuan / Keperluan Kunjungan *</label>
                    <textarea name="purpose" rows="3" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">{{ old('purpose') }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Upload Surat Permohonan (PDF/JPG/PNG, maks. 2 MB) *</label>
                    <input type="file" name="letter" accept=".pdf,.jpg,.jpeg,.png" required
                        class="mt-1 block w-full rounded-lg border border-slate-300 bg-white text-xs text-slate-600 file:mr-3 file:rounded-l-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-brand-700 hover:file:bg-brand-100">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showVisitModal = false" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</button>
                    <button type="submit" class="rounded-lg bg-brand-700 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-800">Kirim Pengajuan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Booking Submission Modal -->
    <div x-cloak x-show="showBookingModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 overflow-y-auto" @keydown.escape.window="showBookingModal = false">
        <div @click.outside="showBookingModal = false" class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl my-8">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-bold text-slate-900">Ajukan Peminjaman Gedung</h3>
                <button type="button" @click="showBookingModal = false" class="text-2xl leading-none text-slate-400 hover:text-slate-600">&times;</button>
            </div>

            <form method="POST" action="{{ route('public.bookings.store') }}" enctype="multipart/form-data" class="space-y-3.5">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Pilih Ruangan / Gedung *</label>
                    <select name="room_id" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                        <option value="">-- Pilih Ruangan --</option>
                        @foreach ($rooms as $room)
                            <option value="{{ $room->id }}" @selected(old('room_id') == $room->id)>{{ $room->name }} (Kapasitas {{ $room->capacity }} org)</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Nama Kegiatan / Acara *</label>
                    <input type="text" name="event_title" value="{{ old('event_title') }}" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Nama Pemohon *</label>
                        <input type="text" name="borrower_name" value="{{ old('borrower_name') }}" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">No. WhatsApp Pemohon *</label>
                        <input type="text" name="phone" value="{{ old('phone') }}" placeholder="0812xxxxxxxx" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Instansi / Organisasi *</label>
                    <input type="text" name="organization" value="{{ old('organization') }}" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Tanggal *</label>
                        <input type="date" name="booking_date" value="{{ old('booking_date', now()->addDay()->toDateString()) }}" min="{{ now()->toDateString() }}" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Jam Mulai *</label>
                        <input type="time" name="start_time" value="{{ old('start_time', '09:00') }}" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Jam Selesai *</label>
                        <input type="time" name="end_time" value="{{ old('end_time', '12:00') }}" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Catatan Kebutuhan Tambahan</label>
                    <textarea name="notes" rows="2" class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">{{ old('notes') }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Upload Surat Permohonan (PDF/JPG/PNG, maks. 2 MB) *</label>
                    <input type="file" name="letter" accept=".pdf,.jpg,.jpeg,.png" required
                        class="mt-1 block w-full rounded-lg border border-slate-300 bg-white text-xs text-slate-600 file:mr-3 file:rounded-l-lg file:border-0 file:bg-amber-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-gold-600 hover:file:bg-amber-100">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showBookingModal = false" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</button>
                    <button type="submit" class="rounded-lg bg-gold-600 px-5 py-2 text-sm font-semibold text-white hover:bg-gold-500">Kirim Pengajuan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
