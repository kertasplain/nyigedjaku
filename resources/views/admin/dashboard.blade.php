@extends('layouts.internal')

@section('title', 'Dashboard Admin')
@section('header', 'Dashboard Admin')

@section('content')
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <p class="text-xs font-semibold uppercase tracking-wide text-amber-600">Peminjaman Menunggu</p>
        <p class="mt-2 text-3xl font-bold text-slate-900">{{ $metrics['pending_bookings'] }}</p>
        <a href="{{ route('admin.bookings.index', ['status' => 'pending']) }}" class="mt-2 inline-block text-xs font-semibold text-brand-700 hover:underline">Tinjau pengajuan &rarr;</a>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <p class="text-xs font-semibold uppercase tracking-wide text-amber-600">Kunjungan Menunggu</p>
        <p class="mt-2 text-3xl font-bold text-slate-900">{{ $metrics['pending_visits'] }}</p>
        <a href="{{ route('admin.visits.index', ['status' => 'pending']) }}" class="mt-2 inline-block text-xs font-semibold text-brand-700 hover:underline">Tinjau pengajuan &rarr;</a>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <p class="text-xs font-semibold uppercase tracking-wide text-emerald-600">Jadwal Hari Ini</p>
        <p class="mt-2 text-3xl font-bold text-slate-900">{{ $metrics['today_bookings'] + $metrics['today_visits'] }}</p>
        <p class="mt-1 text-xs text-slate-500">{{ $metrics['today_bookings'] }} peminjaman &bull; {{ $metrics['today_visits'] }} kunjungan</p>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <p class="text-xs font-semibold uppercase tracking-wide text-brand-700">Ruangan Aktif</p>
        <p class="mt-2 text-3xl font-bold text-slate-900">{{ $metrics['active_rooms'] }}</p>
        <a href="{{ route('admin.rooms.index') }}" class="mt-2 inline-block text-xs font-semibold text-brand-700 hover:underline">Kelola ruangan &rarr;</a>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <p class="text-xs font-semibold uppercase tracking-wide text-rose-600">Notifikasi WA Gagal</p>
        <p class="mt-2 text-3xl font-bold text-slate-900">{{ $metrics['failed_notifications'] }}</p>
        <a href="{{ route('admin.notifications.index', ['status' => 'failed']) }}" class="mt-2 inline-block text-xs font-semibold text-brand-700 hover:underline">Lihat log WA &rarr;</a>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm flex flex-col justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Akses Cepat</p>
            <p class="mt-1 text-sm text-slate-600">Pantau check-in/out hari ini atau lihat rekap bulanan.</p>
        </div>
        <div class="mt-3 flex flex-wrap gap-2">
            <a href="{{ route('pencatatan.index') }}" class="rounded-lg bg-brand-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-brand-800">Pencatatan</a>
            <a href="{{ route('admin.reports.index') }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Laporan</a>
        </div>
    </div>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-2">
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-bold text-slate-900">Peminjaman Gedung Terbaru</h2>
            <a href="{{ route('admin.bookings.index') }}" class="text-xs font-semibold text-brand-700 hover:underline">Lihat semua</a>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse ($recentBookings as $booking)
                <div class="py-3 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-slate-900 truncate">{{ $booking->event_title }}</p>
                        <p class="text-xs text-slate-500">{{ $booking->booking_code }} &bull; {{ $booking->room?->name }} &bull; {{ $booking->booking_date->translatedFormat('d M Y') }}</p>
                    </div>
                    <span class="shrink-0 inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $booking->statusBadgeClass() }}">
                        {{ $booking->statusLabel() }}
                    </span>
                </div>
            @empty
                <p class="py-4 text-sm text-slate-500">Belum ada pengajuan peminjaman.</p>
            @endforelse
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-bold text-slate-900">Jadwal Kunjungan Terbaru</h2>
            <a href="{{ route('admin.visits.index') }}" class="text-xs font-semibold text-brand-700 hover:underline">Lihat semua</a>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse ($recentVisits as $visit)
                <div class="py-3 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-slate-900 truncate">{{ $visit->institution_name }}</p>
                        <p class="text-xs text-slate-500">{{ $visit->visit_code }} &bull; {{ $visit->estimated_visitors }} org &bull; {{ $visit->visit_date->translatedFormat('d M Y') }}</p>
                    </div>
                    <span class="shrink-0 inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $visit->statusBadgeClass() }}">
                        {{ $visit->statusLabel() }}
                    </span>
                </div>
            @empty
                <p class="py-4 text-sm text-slate-500">Belum ada pengajuan kunjungan.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
