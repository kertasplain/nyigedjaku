@extends('layouts.internal')

@section('title', 'Edit Tanggal Tutup')
@section('header', 'Edit Tanggal Tutup / Libur')

@section('content')
<div class="max-w-xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
    <form method="POST" action="{{ route('admin.blackout-dates.update', $blackoutDate) }}" class="space-y-4">
        @csrf
        @method('PUT')
        <div>
            <label class="block text-xs font-semibold text-slate-700">Tanggal *</label>
            <input type="date" name="date" value="{{ old('date', $blackoutDate->date->toDateString()) }}" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700">Alasan / Keterangan *</label>
            <input type="text" name="reason" value="{{ old('reason', $blackoutDate->reason) }}" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700">Cakupan Blokir *</label>
            <select name="scope" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                <option value="all" @selected(old('scope', $blackoutDate->scope) === 'all')>Semua Layanan (Peminjaman &amp; Kunjungan)</option>
                <option value="booking" @selected(old('scope', $blackoutDate->scope) === 'booking')>Hanya Peminjaman Gedung</option>
                <option value="visit" @selected(old('scope', $blackoutDate->scope) === 'visit')>Hanya Jadwal Kunjungan</option>
            </select>
        </div>
        <div class="flex justify-end gap-2 pt-2">
            <a href="{{ route('admin.blackout-dates.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</a>
            <button type="submit" class="rounded-lg bg-brand-700 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-800">Perbarui</button>
        </div>
    </form>
</div>
@endsection
