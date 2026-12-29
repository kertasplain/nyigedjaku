@extends('layouts.internal')

@section('title', 'Pencatatan Lapangan')
@section('header', 'Pencatatan Lapangan (Petugas Lapangan)')

@section('content')
<div class="mb-6 flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h2 class="text-base font-bold text-slate-900">Daftar Jadwal Disetujui</h2>
        <p class="text-xs text-slate-500">Lakukan check-in saat kedatangan, check-out saat selesai, serta catat jumlah realisasi pengunjung dan kondisi gedung.</p>
    </div>
    <form method="GET" action="{{ route('pencatatan.index') }}" class="flex items-center gap-2">
        <input type="date" name="date" value="{{ $selectedDate }}" class="rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
        <button type="submit" class="rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-800">Tampilkan</button>
    </form>
</div>

<div class="space-y-8">
    <!-- Kunjungan -->
    <section>
        <div class="mb-3 flex items-center justify-between">
            <h3 class="text-base font-bold text-slate-900">Jadwal Kunjungan ({{ $visits->count() }})</h3>
        </div>
        <div class="grid gap-4 lg:grid-cols-2">
            @forelse ($visits as $visit)
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <span class="text-xs font-bold text-brand-700">{{ $visit->visit_code }}</span>
                            <h4 class="text-base font-bold text-slate-900">{{ $visit->institution_name }}</h4>
                            <p class="text-xs text-slate-500">PIC: {{ $visit->pic_name }} &bull; {{ substr((string) $visit->start_time, 0, 5) }} - {{ substr((string) $visit->end_time, 0, 5) }} WIB &bull; Estimasi {{ $visit->estimated_visitors }} org</p>
                        </div>
                        <div class="flex gap-1.5 text-[11px] font-semibold">
                            @if ($visit->checked_in_at)
                                <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-emerald-700">In: {{ $visit->checked_in_at->format('H:i') }}</span>
                            @endif
                            @if ($visit->checked_out_at)
                                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-slate-700">Out: {{ $visit->checked_out_at->format('H:i') }}</span>
                            @endif
                        </div>
                    </div>

                    <form method="POST" action="{{ route('pencatatan.visits.update', $visit) }}" class="mt-4 space-y-3 border-t border-slate-100 pt-4">
                        @csrf
                        @method('PATCH')
                        <div class="grid gap-3 sm:grid-cols-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700">Realisasi Peserta</label>
                                <input type="number" name="actual_visitors" value="{{ old('actual_visitors', $visit->actual_visitors ?? $visit->estimated_visitors) }}" min="0" max="5000"
                                    class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700">Catatan Keamanan / Lapangan</label>
                                <input type="text" name="security_notes" value="{{ old('security_notes', $visit->security_notes) }}" placeholder="Contoh: Rombongan hadir tertib"
                                    class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <button type="submit" name="action" value="check_in" @disabled($visit->checked_in_at !== null)
                                class="rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-700 disabled:opacity-40 disabled:cursor-not-allowed">
                                Check-in (Tiba)
                            </button>
                            <button type="submit" name="action" value="check_out" @disabled($visit->checked_out_at !== null)
                                class="rounded-lg bg-slate-800 px-3.5 py-2 text-xs font-semibold text-white hover:bg-slate-900 disabled:opacity-40 disabled:cursor-not-allowed">
                                Check-out (Selesai)
                            </button>
                            <button type="submit" name="action" value="update_notes"
                                class="rounded-lg border border-slate-300 px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                Simpan Catatan
                            </button>
                        </div>
                    </form>
                </div>
            @empty
                <div class="col-span-full rounded-2xl border border-dashed border-slate-300 bg-white p-6 text-center text-sm text-slate-500">
                    Tidak ada jadwal kunjungan yang disetujui pada tanggal {{ \Carbon\Carbon::parse($selectedDate)->translatedFormat('d F Y') }}.
                </div>
            @endforelse
        </div>
    </section>

    <!-- Peminjaman Gedung -->
    <section>
        <div class="mb-3 flex items-center justify-between">
            <h3 class="text-base font-bold text-slate-900">Peminjaman Gedung ({{ $bookings->count() }})</h3>
        </div>
        <div class="grid gap-4 lg:grid-cols-2">
            @forelse ($bookings as $booking)
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <span class="text-xs font-bold text-gold-600">{{ $booking->booking_code }} &bull; {{ $booking->room?->name }}</span>
                            <h4 class="text-base font-bold text-slate-900">{{ $booking->event_title }}</h4>
                            <p class="text-xs text-slate-500">{{ $booking->organization }} ({{ $booking->borrower_name }}) &bull; {{ substr((string) $booking->start_time, 0, 5) }} - {{ substr((string) $booking->end_time, 0, 5) }} WIB</p>
                        </div>
                        <div class="flex gap-1.5 text-[11px] font-semibold">
                            @if ($booking->checked_in_at)
                                <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-emerald-700">In: {{ $booking->checked_in_at->format('H:i') }}</span>
                            @endif
                            @if ($booking->checked_out_at)
                                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-slate-700">Out: {{ $booking->checked_out_at->format('H:i') }}</span>
                            @endif
                        </div>
                    </div>

                    <form method="POST" action="{{ route('pencatatan.bookings.update', $booking) }}" class="mt-4 space-y-3 border-t border-slate-100 pt-4">
                        @csrf
                        @method('PATCH')
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Catatan Keamanan / Kondisi Gedung</label>
                            <input type="text" name="security_notes" value="{{ old('security_notes', $booking->security_notes) }}" placeholder="Contoh: AC & proyektor kembali dalam kondisi baik"
                                class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <button type="submit" name="action" value="check_in" @disabled($booking->checked_in_at !== null)
                                class="rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-700 disabled:opacity-40 disabled:cursor-not-allowed">
                                Check-in (Tiba)
                            </button>
                            <button type="submit" name="action" value="check_out" @disabled($booking->checked_out_at !== null)
                                class="rounded-lg bg-slate-800 px-3.5 py-2 text-xs font-semibold text-white hover:bg-slate-900 disabled:opacity-40 disabled:cursor-not-allowed">
                                Check-out (Selesai)
                            </button>
                            <button type="submit" name="action" value="update_notes"
                                class="rounded-lg border border-slate-300 px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                Simpan Catatan
                            </button>
                        </div>
                    </form>
                </div>
            @empty
                <div class="col-span-full rounded-2xl border border-dashed border-slate-300 bg-white p-6 text-center text-sm text-slate-500">
                    Tidak ada peminjaman gedung yang disetujui pada tanggal {{ \Carbon\Carbon::parse($selectedDate)->translatedFormat('d F Y') }}.
                </div>
            @endforelse
        </div>
    </section>
</div>
@endsection
