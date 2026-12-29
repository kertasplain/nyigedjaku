@extends('layouts.internal')

@section('title', 'Tanggal Tutup / Libur')
@section('header', 'Blackout Dates (Tanggal Tutup / Libur)')

@section('content')
<div class="mb-4 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
    <p class="text-sm text-slate-600">Blokir tanggal tertentu atau sinkronkan hari libur nasional Indonesia agar tidak dapat diajukan peminjaman maupun kunjungan.</p>
    <div class="flex flex-wrap items-center gap-2 shrink-0">
        <form method="POST" action="{{ route('admin.blackout-dates.sync-holidays') }}" class="flex items-center gap-2">
            @csrf
            <select name="year" class="rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                @for ($y = now()->year; $y <= now()->year + 2; $y++)
                    <option value="{{ $y }}">{{ $y }}</option>
                @endfor
            </select>
            <button type="submit" class="rounded-lg border border-brand-300 bg-brand-50 px-3.5 py-2 text-sm font-semibold text-brand-700 hover:bg-brand-100 whitespace-nowrap transition">
                Sinkronkan Libur Nasional
            </button>
        </form>
        <a href="{{ route('admin.blackout-dates.create') }}" class="rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-800 whitespace-nowrap">+ Tambah Tanggal</a>
    </div>
</div>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
            <tr>
                <th class="px-4 py-3">Tanggal</th>
                <th class="px-4 py-3">Alasan / Keterangan</th>
                <th class="px-4 py-3">Cakupan</th>
                <th class="px-4 py-3 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($blackoutDates as $item)
                <tr>
                    <td class="px-4 py-3 font-semibold text-slate-900 whitespace-nowrap">{{ $item->date->translatedFormat('d F Y') }}</td>
                    <td class="px-4 py-3 text-slate-700">{{ $item->reason }}</td>
                    <td class="px-4 py-3">
                        <span class="inline-flex rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-700">{{ $item->scopeLabel() }}</span>
                    </td>
                    <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                        <a href="{{ route('admin.blackout-dates.edit', $item) }}" class="text-xs font-semibold text-brand-700 hover:underline">Edit</a>
                        <form method="POST" action="{{ route('admin.blackout-dates.destroy', $item) }}" class="inline" onsubmit="return confirm('Hapus tanggal tutup ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">Belum ada tanggal tutup.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="border-t border-slate-100 px-4 py-3">{{ $blackoutDates->links() }}</div>
</div>
@endsection
