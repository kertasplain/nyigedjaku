@extends('layouts.internal')

@section('title', 'Laporan & Rekap')
@section('header', 'Laporan & Rekapitulasi')

@section('content')
<div class="mb-6 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
    <form method="GET" action="{{ route('admin.reports.index') }}" class="flex flex-wrap items-end gap-3">
        <div>
            <label class="block text-xs font-semibold text-slate-700">Tanggal Mulai</label>
            <input type="date" name="start_date" value="{{ $report['start_date'] }}" class="mt-1 rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700">Tanggal Akhir</label>
            <input type="date" name="end_date" value="{{ $report['end_date'] }}" class="mt-1 rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
        </div>
        <button type="submit" class="rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-800">Tampilkan Rekap</button>
    </form>
</div>

<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 mb-6">
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <p class="text-xs font-semibold uppercase text-slate-500">Total Peminjaman</p>
        <p class="mt-2 text-3xl font-bold text-slate-900">{{ $report['bookings']['total'] }}</p>
        <p class="mt-1 text-xs text-slate-500">{{ $report['bookings']['approved'] }} disetujui &bull; {{ $report['bookings']['checked_in'] }} hadir</p>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <p class="text-xs font-semibold uppercase text-slate-500">Total Kunjungan</p>
        <p class="mt-2 text-3xl font-bold text-brand-700">{{ $report['visits']['total'] }}</p>
        <p class="mt-1 text-xs text-slate-500">{{ $report['visits']['approved'] }} disetujui &bull; {{ $report['visits']['checked_in'] }} hadir</p>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <p class="text-xs font-semibold uppercase text-slate-500">Estimasi Pengunjung</p>
        <p class="mt-2 text-3xl font-bold text-slate-900">{{ number_format($report['visits']['estimated_visitors']) }}</p>
        <p class="mt-1 text-xs text-slate-500">Dari jadwal disetujui</p>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <p class="text-xs font-semibold uppercase text-slate-500">Realisasi Pengunjung</p>
        <p class="mt-2 text-3xl font-bold text-emerald-700">{{ number_format($report['visits']['actual_visitors']) }}</p>
        <p class="mt-1 text-xs text-slate-500">Tercatat petugas lapangan</p>
    </div>
</div>

<div class="grid gap-6 lg:grid-cols-2">
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="text-base font-bold text-slate-900 mb-3">Rekap Peminjaman per Ruangan</h2>
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                <tr>
                    <th class="px-3 py-2">Ruangan</th>
                    <th class="px-3 py-2 text-right">Total</th>
                    <th class="px-3 py-2 text-right">Disetujui</th>
                    <th class="px-3 py-2 text-right">Hadir</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($report['bookings']['by_room'] as $row)
                    <tr>
                        <td class="px-3 py-2 font-medium text-slate-900">{{ $row['room_name'] }} <span class="text-xs text-slate-400">({{ $row['room_code'] }})</span></td>
                        <td class="px-3 py-2 text-right">{{ $row['total'] }}</td>
                        <td class="px-3 py-2 text-right text-emerald-700 font-semibold">{{ $row['approved'] }}</td>
                        <td class="px-3 py-2 text-right">{{ $row['checked_in'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-3 py-4 text-center text-slate-500">Tidak ada data pada rentang tanggal ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="text-base font-bold text-slate-900 mb-3">Ringkasan Status</h2>
        <div class="grid grid-cols-2 gap-4 text-sm">
            <div class="rounded-xl bg-slate-50 p-4">
                <p class="font-bold text-slate-900 mb-2">Peminjaman Gedung</p>
                <ul class="space-y-1 text-slate-600">
                    <li class="flex justify-between"><span>Menunggu</span><strong class="text-amber-700">{{ $report['bookings']['pending'] }}</strong></li>
                    <li class="flex justify-between"><span>Disetujui</span><strong class="text-emerald-700">{{ $report['bookings']['approved'] }}</strong></li>
                    <li class="flex justify-between"><span>Ditolak</span><strong class="text-rose-700">{{ $report['bookings']['rejected'] }}</strong></li>
                    <li class="flex justify-between"><span>Dibatalkan</span><strong class="text-slate-700">{{ $report['bookings']['cancelled'] }}</strong></li>
                </ul>
            </div>
            <div class="rounded-xl bg-slate-50 p-4">
                <p class="font-bold text-slate-900 mb-2">Jadwal Kunjungan</p>
                <ul class="space-y-1 text-slate-600">
                    <li class="flex justify-between"><span>Menunggu</span><strong class="text-amber-700">{{ $report['visits']['pending'] }}</strong></li>
                    <li class="flex justify-between"><span>Disetujui</span><strong class="text-emerald-700">{{ $report['visits']['approved'] }}</strong></li>
                    <li class="flex justify-between"><span>Ditolak</span><strong class="text-rose-700">{{ $report['visits']['rejected'] }}</strong></li>
                    <li class="flex justify-between"><span>Dibatalkan</span><strong class="text-slate-700">{{ $report['visits']['cancelled'] }}</strong></li>
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
