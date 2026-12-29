@extends('layouts.internal')

@section('title', 'Jadwal Kunjungan')
@section('header', auth()->user()->canVerifyVisits() ? 'Verifikasi Jadwal Kunjungan' : (auth()->user()->isVisitReceiverOnly() ? 'Daftar Kunjungan Diterima' : 'Manajemen Jadwal Kunjungan'))

@section('content')
@if (auth()->user()->isVisitReceiverOnly())
    <div class="mb-4 rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-800">
        Verifikasi pengajuan kunjungan dilakukan oleh <strong>Petugas Layanan</strong>. Halaman ini menampilkan daftar kunjungan yang sudah disetujui untuk diterima dan dipantau oleh Kabid Perpustakaan.
    </div>
@endif

<div class="mb-4 flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm lg:flex-row lg:items-center lg:justify-between">
    <form method="GET" action="{{ route('admin.visits.index') }}" class="flex flex-wrap items-center gap-2">
        @unless (auth()->user()->isVisitReceiverOnly())
            <select name="status" class="rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                <option value="">Semua Status</option>
                <option value="pending" @selected(request('status') === 'pending')>Menunggu</option>
                <option value="approved" @selected(request('status') === 'approved')>Disetujui</option>
                <option value="rejected" @selected(request('status') === 'rejected')>Ditolak</option>
                <option value="cancelled" @selected(request('status') === 'cancelled')>Dibatalkan</option>
            </select>
        @endunless
        <input type="date" name="date" value="{{ request('date') }}" class="rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
        <button type="submit" class="rounded-lg bg-slate-800 px-3.5 py-2 text-sm font-semibold text-white hover:bg-slate-900">Filter</button>
    </form>
    <div class="flex flex-wrap gap-2">
        @if (in_array('visit', auth()->user()->allowedSubmissionLinkTypes(), true))
            <a href="{{ route('admin.submission-links.index', ['type' => 'visit']) }}" class="inline-flex justify-center rounded-lg border border-emerald-300 bg-emerald-50 px-3.5 py-2 text-sm font-semibold text-emerald-700 hover:bg-emerald-100 whitespace-nowrap">+ Link Formulir WA</a>
        @endif
        @role('superadmin')
            <a href="{{ route('admin.visits.create') }}" class="inline-flex justify-center rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-800 whitespace-nowrap">+ Tambah Kunjungan</a>
        @endrole
    </div>
</div>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3">Kode</th>
                    <th class="px-4 py-3">Instansi &amp; PIC</th>
                    <th class="px-4 py-3">Jadwal</th>
                    <th class="px-4 py-3">Peserta</th>
                    <th class="px-4 py-3">Surat</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($visits as $visit)
                    <tr>
                        <td class="px-4 py-3 font-semibold text-brand-700 whitespace-nowrap">{{ $visit->visit_code }}</td>
                        <td class="px-4 py-3">
                            <p class="font-semibold text-slate-900">{{ $visit->institution_name }}</p>
                            <p class="text-xs text-slate-500">PIC: {{ $visit->pic_name }} &bull; {{ $visit->phone }}</p>
                        </td>
                        <td class="px-4 py-3 text-slate-700 whitespace-nowrap">
                            <p>{{ $visit->visit_date->translatedFormat('d M Y') }}</p>
                            <p class="text-xs text-slate-500">{{ substr((string) $visit->start_time, 0, 5) }} - {{ substr((string) $visit->end_time, 0, 5) }} WIB</p>
                        </td>
                        <td class="px-4 py-3 text-slate-700">
                            <span>Est: {{ $visit->estimated_visitors }}</span>
                            @if ($visit->actual_visitors !== null)
                                <p class="text-xs font-semibold text-emerald-700">Real: {{ $visit->actual_visitors }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            @if ($visit->letter_path)
                                <button type="button"
                                    @click="$dispatch('open-letter-preview', @js([
                                        'url' => route('admin.visits.letter', $visit),
                                        'downloadUrl' => route('admin.visits.letter', ['visit' => $visit, 'download' => 1]),
                                        'title' => 'Surat Permohonan — '.$visit->visit_code,
                                        'subtitle' => $visit->institution_name,
                                        'isPdf' => strtolower((string) pathinfo((string) $visit->letter_path, PATHINFO_EXTENSION)) === 'pdf',
                                    ]))"
                                    class="inline-flex items-center gap-1 rounded-md bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-700 hover:bg-brand-100 transition">
                                    Lihat Surat
                                </button>
                            @else
                                <span class="text-xs text-slate-400">-</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $visit->statusBadgeClass() }}">
                                {{ $visit->statusLabel() }}
                            </span>
                            @if ($visit->approver)
                                <p class="mt-0.5 text-[11px] text-slate-400">{{ $visit->approver->name }}</p>
                            @endif
                            @if ($visit->status === 'rejected' && $visit->rejection_reason)
                                <p class="mt-1 max-w-[16rem] text-[11px] leading-snug text-rose-600">Alasan: {{ $visit->rejection_reason }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap space-x-1.5">
                            @if (auth()->user()->canVerifyVisits())
                                @if ($visit->status === 'pending')
                                    <form method="POST" action="{{ route('admin.visits.status', $visit) }}" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="approved">
                                        <button type="submit" class="rounded bg-emerald-600 px-2 py-1 text-[11px] font-semibold text-white hover:bg-emerald-700">Setujui</button>
                                    </form>
                                    <button type="button"
                                        @click="$dispatch('open-reject-modal', @js([
                                            'action' => route('admin.visits.status', $visit),
                                            'title' => 'Tolak Kunjungan '.$visit->visit_code,
                                            'subtitle' => $visit->institution_name,
                                        ]))"
                                        class="rounded bg-rose-600 px-2 py-1 text-[11px] font-semibold text-white hover:bg-rose-700">Tolak</button>
                                @elseif ($visit->status === 'approved')
                                    <form method="POST" action="{{ route('admin.visits.status', $visit) }}" class="inline" onsubmit="return confirm('Batalkan jadwal ini?')">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="cancelled">
                                        <button type="submit" class="rounded bg-slate-600 px-2 py-1 text-[11px] font-semibold text-white hover:bg-slate-700">Batalkan</button>
                                    </form>
                                @endif
                            @elseif (auth()->user()->isVisitReceiverOnly())
                                <span class="text-[11px] text-slate-400">Hanya Lihat</span>
                            @else
                                @if ($visit->status === 'pending')
                                    <span class="text-[11px] text-slate-400">Verifikasi: Petugas Layanan</span>
                                @endif
                            @endif

                            @role('superadmin')
                                <a href="{{ route('admin.visits.edit', $visit) }}" class="text-xs font-semibold text-brand-700 hover:underline">Edit</a>
                                <form method="POST" action="{{ route('admin.visits.destroy', $visit) }}" class="inline" onsubmit="return confirm('Hapus jadwal kunjungan ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Hapus</button>
                                </form>
                            @endrole
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-6 text-center text-slate-500">Belum ada jadwal kunjungan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="border-t border-slate-100 px-4 py-3">{{ $visits->links() }}</div>
</div>
@endsection
