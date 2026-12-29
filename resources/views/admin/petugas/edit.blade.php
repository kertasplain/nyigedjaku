@extends('layouts.internal')

@section('title', 'Edit Akun Petugas')
@section('header', 'Edit Akun Petugas')

@section('content')
<div class="max-w-xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
    <form method="POST" action="{{ route('admin.petugas.update', $user) }}" class="space-y-4">
        @csrf
        @method('PUT')
        <div>
            <label class="block text-xs font-semibold text-slate-700">Nama Lengkap *</label>
            <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700">Email Login *</label>
            <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700">No. WhatsApp (untuk notifikasi tugas)</label>
            <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="0812xxxxxxxx" class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
            <p class="mt-1 text-[11px] text-slate-500">Setiap akun petugas aktif yang memiliki nomor WhatsApp akan otomatis menerima notifikasi pengajuan baru sesuai peran/izin masing-masing.</p>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700">Peran / Jabatan *</label>
            <select name="role" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                @foreach ($roleOptions as $value => $label)
                    <option value="{{ $value }}" @selected(old('role', $selectedRole) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <label class="block text-xs font-semibold text-slate-700">Password Baru (opsional)</label>
                <input type="password" name="password" minlength="8" class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700">Konfirmasi Password</label>
                <input type="password" name="password_confirmation" minlength="8" class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
            </div>
        </div>
        <label class="inline-flex items-center gap-2 text-sm text-slate-700">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active)) class="rounded border-slate-300 text-brand-700 focus:ring-brand-600">
            <span>Akun aktif</span>
        </label>
        <div class="flex justify-end gap-2 pt-2">
            <a href="{{ route('admin.petugas.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</a>
            <button type="submit" class="rounded-lg bg-brand-700 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-800">Perbarui</button>
        </div>
    </form>
</div>
@endsection
