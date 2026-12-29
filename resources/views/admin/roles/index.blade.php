@extends('layouts.internal')

@section('title', 'Manajemen Role')
@section('header', 'Manajemen Role & Hak Akses')

@section('content')
<div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <p class="text-sm text-slate-600">Kelola peran pengguna dan hak akses sistem. Role baru yang dibuat otomatis tersedia saat menambah atau mengedit akun petugas.</p>
    <a href="{{ route('admin.roles.create') }}" class="inline-flex justify-center rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-800 whitespace-nowrap">+ Tambah Role</a>
</div>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3">Role</th>
                    <th class="px-4 py-3">Jenis</th>
                    <th class="px-4 py-3">Hak Akses</th>
                    <th class="px-4 py-3 text-center">Jumlah Akun</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($roles as $role)
                    @php
                        $isSystem = \App\Services\RoleService::isSystemRole($role->name);
                    @endphp
                    <tr>
                        <td class="px-4 py-3">
                            <p class="font-semibold text-slate-900">{{ \App\Services\RoleService::labelFor($role->name) }}</p>
                            <p class="font-mono text-[11px] text-slate-500">{{ $role->name }}</p>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            @if ($isSystem)
                                <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-700">Sistem</span>
                            @else
                                <span class="inline-flex rounded-full bg-brand-50 px-2.5 py-0.5 text-[11px] font-semibold text-brand-700">Kustom</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if ($role->name === 'superadmin')
                                <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">Akses Penuh Pengelolaan Sistem</span>
                            @elseif ($role->permissions->isNotEmpty())
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach ($role->permissions as $permission)
                                        <span class="inline-flex rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-700">
                                            {{ $permissionOptions[$permission->name] ?? $permission->name }}
                                        </span>
                                    @endforeach
                                </div>
                            @else
                                <span class="text-xs text-slate-400">Belum ada hak akses</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-center font-semibold text-slate-700">{{ $role->users_count }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                            @if ($role->name === 'superadmin')
                                <span class="text-[11px] text-slate-400">Terkunci</span>
                            @else
                                <a href="{{ route('admin.roles.edit', $role) }}" class="text-xs font-semibold text-brand-700 hover:underline">Edit</a>
                                @if (! $isSystem && $role->users_count === 0)
                                    <form method="POST" action="{{ route('admin.roles.destroy', $role) }}" class="inline" onsubmit="return confirm('Hapus role kustom ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Hapus</button>
                                    </form>
                                @endif
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">Belum ada data role.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
