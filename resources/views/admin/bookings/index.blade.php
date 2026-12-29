@extends('layouts.internal')

@section('title', 'Peminjaman Gedung')
@section('header', auth()->user()->canVerifyBookings() ? 'Verifikasi Peminjaman Gedung' : 'Manajemen Peminjaman Gedung')

@section('content')
<div class="mb-4 flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm lg:flex-row lg:items-center lg:justify-between">
    <form method="GET" action="{{ route('admin.bookings.index') }}" class="flex flex-wrap items-center gap-2">
        <select name="status" class="rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
            <option value="">Semua Status</option>
            <option value="pending" @selected(request('status') === 'pending')>Menunggu</option>
            <option value="approved" @selected(request('status') === 'approved')>Disetujui</option>
            <option value="rejected" @selected(request('status') === 'rejected')>Ditolak</option>
            <option value="cancelled" @selected(request('status') === 'cancelled')>Dibatalkan</option>
        </select>
        <select name="room_id" class="rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
            <option value="">Semua Ruangan</option>
            @foreach ($rooms as $room)
                <option value="{{ $room->id }}" @selected((string) request('room_id') === (string) $room->id)>{{ $room->name }}</option>
            @endforeach
        </select>
        <input type="date" name="date" value="{{ request('date') }}" class="rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
        <button type="submit" class="rounded-lg bg-slate-800 px-3.5 py-2 text-sm font-semibold text-white hover:bg-slate-900">Filter</button>
    </form>
    <div class="flex flex-wrap gap-2">
        @if (in_array('booking', auth()->user()->allowedSubmissionLinkTypes(), true))
            <a href="{{ route('admin.submission-links.index', ['type' => 'booking']) }}" class="inline-flex justify-center rounded-lg border border-emerald-300 bg-emerald-50 px-3.5 py-2 text-sm font-semibold text-emerald-700 hover:bg-emerald-100 whitespace-nowrap">+ Link Formulir WA</a>
        @endif
        @role('superadmin')
            <a href="{{ route('admin.bookings.create') }}" class="inline-flex justify-center rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-800 whitespace-nowrap">+ Tambah Peminjaman</a>
        @endrole
    </div>
</div>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3">Kode</th>
                    <th class="px-4 py-3">Kegiatan &amp; Pemohon</th>
                    <th class="px-4 py-3">Ruangan</th>
                    <th class="px-4 py-3">Jadwal</th>
                    <th class="px-4 py-3">Surat</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($bookings as $booking)
                    <tr>
                        <td class="px-4 py-3 font-semibold text-gold-600 whitespace-nowrap">{{ $booking->booking_code }}</td>
                        <td class="px-4 py-3">
                            <p class="font-semibold text-slate-900">{{ $booking->event_title }}</p>
                            <p class="text-xs text-slate-500">{{ $booking->borrower_name }} &bull; {{ $booking->organization }} &bull; {{ $booking->phone }}</p>
                        </td>
                        <td class="px-4 py-3 text-slate-700">{{ $booking->room?->name }}</td>
                        <td class="px-4 py-3 text-slate-700 whitespace-nowrap">
                            <p>{{ $booking->booking_date->translatedFormat('d M Y') }}</p>
                            <p class="text-xs text-slate-500">{{ substr((string) $booking->start_time, 0, 5) }} - {{ substr((string) $booking->end_time, 0, 5) }} WIB</p>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            @if ($booking->letter_path)
                                <button type="button"
                                    @click="$dispatch('open-letter-preview', @js([
                                        'url' => route('admin.bookings.letter', $booking),
                                        'downloadUrl' => route('admin.bookings.letter', ['booking' => $booking, 'download' => 1]),
                                        'title' => 'Surat Permohonan — '.$booking->booking_code,
                                        'subtitle' => $booking->event_title.' • '.$booking->organization,
                                        'isPdf' => strtolower((string) pathinfo((string) $booking->letter_path, PATHINFO_EXTENSION)) === 'pdf',
                                    ]))"
                                    class="inline-flex items-center gap-1 rounded-md bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-700 hover:bg-brand-100 transition">
                                    Lihat Surat
                                </button>
                            @else
                                <span class="text-xs text-slate-400">-</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $booking->statusBadgeClass() }}">
                                {{ $booking->statusLabel() }}
                            </span>
                            @if ($booking->approver)
                                <p class="mt-0.5 text-[11px] text-slate-400">{{ $booking->approver->name }}</p>
                            @endif
                            @if ($booking->status === 'rejected' && $booking->rejection_reason)
                                <p class="mt-1 max-w-[16rem] text-[11px] leading-snug text-rose-600">Alasan: {{ $booking->rejection_reason }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap space-x-1.5">
                            @if (auth()->user()->canVerifyBookings())
                                @if ($booking->status === 'pending')
                                    <form method="POST" action="{{ route('admin.bookings.status', $booking) }}" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="approved">
                                        <button type="submit" class="rounded bg-emerald-600 px-2 py-1 text-[11px] font-semibold text-white hover:bg-emerald-700">Setujui</button>
                                    </form>
                                    <button type="button"
                                        @click="$dispatch('open-reject-modal', @js([
                                            'action' => route('admin.bookings.status', $booking),
                                            'title' => 'Tolak Peminjaman '.$booking->booking_code,
                                            'subtitle' => $booking->event_title.' • '.$booking->organization,
                                        ]))"
                                        class="rounded bg-rose-600 px-2 py-1 text-[11px] font-semibold text-white hover:bg-rose-700">Tolak</button>
                                @elseif ($booking->status === 'approved')
                                    <form method="POST" action="{{ route('admin.bookings.status', $booking) }}" class="inline" onsubmit="return confirm('Batalkan jadwal ini?')">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="cancelled">
                                        <button type="submit" class="rounded bg-slate-600 px-2 py-1 text-[11px] font-semibold text-white hover:bg-slate-700">Batalkan</button>
                                    </form>
                                @endif
                            @else
                                @if ($booking->status === 'pending')
                                    <span class="text-[11px] text-slate-400">Verifikasi: Kasubbag Umpeg</span>
                                @endif
                            @endif

                            @role('superadmin')
                                <a href="{{ route('admin.bookings.edit', $booking) }}" class="text-xs font-semibold text-brand-700 hover:underline">Edit</a>
                                <form method="POST" action="{{ route('admin.bookings.destroy', $booking) }}" class="inline" onsubmit="return confirm('Hapus peminjaman ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Hapus</button>
                                </form>
                            @endrole
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-6 text-center text-slate-500">Belum ada data peminjaman gedung.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="border-t border-slate-100 px-4 py-3">{{ $bookings->links() }}</div>
</div>
@endsection
