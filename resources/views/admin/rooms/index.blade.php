@extends('layouts.internal')

@section('title', 'Kelola Ruangan')
@section('header', 'Master Ruangan / Gedung')

@section('content')
<div class="mb-4 flex items-center justify-between">
    <p class="text-sm text-slate-600">Daftar seluruh gedung dan ruangan yang dapat dipinjam.</p>
    <a href="{{ route('admin.rooms.create') }}" class="rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-800">+ Tambah Ruangan</a>
</div>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3">Gambar</th>
                    <th class="px-4 py-3">Kode</th>
                    <th class="px-4 py-3">Nama Ruangan</th>
                    <th class="px-4 py-3">Kapasitas</th>
                    <th class="px-4 py-3">Lokasi</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($rooms as $room)
                    <tr>
                        <td class="px-4 py-2.5">
                            @if ($room->imageUrl())
                                <img src="{{ $room->imageUrl() }}" alt="{{ $room->name }}" class="h-12 w-16 rounded-lg object-cover border border-slate-200">
                            @else
                                <div class="flex h-12 w-16 items-center justify-center rounded-lg border border-dashed border-slate-300 bg-slate-50 text-[10px] font-medium text-slate-400">
                                    No Img
                                </div>
                            @endif
                        </td>
                        <td class="px-4 py-3 font-semibold text-brand-700">{{ $room->code }}</td>
                        <td class="px-4 py-3 font-medium text-slate-900">{{ $room->name }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $room->capacity }} org</td>
                        <td class="px-4 py-3 text-slate-600">{{ $room->location }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $room->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                {{ $room->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                            <a href="{{ route('admin.rooms.edit', $room) }}" class="text-xs font-semibold text-brand-700 hover:underline">Edit</a>
                            <form method="POST" action="{{ route('admin.rooms.destroy', $room) }}" class="inline" onsubmit="return confirm('Hapus ruangan ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-6 text-center text-slate-500">Belum ada data ruangan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="border-t border-slate-100 px-4 py-3">{{ $rooms->links() }}</div>
</div>
@endsection
