@extends('layouts.internal')

@section('title', 'Akun Petugas')
@section('header', 'Kelola Akun Petugas (Petugas Lapangan & Verifikator)')

@section('content')
<div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <p class="text-sm text-slate-600">Kelola akun Petugas Lapangan, Kasubbag Umpeg (verifikator peminjaman gedung), Petugas Layanan (verifikator kunjungan), Kabid Perpustakaan (penerima jadwal kunjungan), serta role kustom.</p>
    <div class="flex flex-wrap gap-2 shrink-0">
        <a href="{{ route('admin.roles.index') }}" class="inline-flex justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 whitespace-nowrap">Kelola Role</a>
        <a href="{{ route('admin.petugas.create') }}" class="inline-flex justify-center rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-800 whitespace-nowrap">+ Tambah Akun Petugas</a>
    </div>
</div>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3">Nama Petugas</th>
                    <th class="px-4 py-3">Email Login</th>
                    <th class="px-4 py-3">No. WhatsApp</th>
                    <th class="px-4 py-3">Peran</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($users as $user)
                    <tr>
                        <td class="px-4 py-3 font-semibold text-slate-900">{{ $user->name }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $user->email }}</td>
                        <td class="px-4 py-3 font-mono text-xs text-slate-600">{{ $user->phone ?: '-' }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-semibold text-brand-700">
                                {{ $user->roleLabel() }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $user->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                            <a href="{{ route('admin.petugas.edit', $user) }}" class="text-xs font-semibold text-brand-700 hover:underline">Edit</a>
                            <form method="POST" action="{{ route('admin.petugas.destroy', $user) }}" class="inline" onsubmit="return confirm('Hapus akun petugas ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">Belum ada akun petugas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="border-t border-slate-100 px-4 py-3">{{ $users->links() }}</div>
</div>
@endsection
