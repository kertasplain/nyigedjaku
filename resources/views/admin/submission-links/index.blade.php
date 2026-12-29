@extends('layouts.internal')

@section('title', 'Link Formulir Pengajuan')
@section('header', 'Generate Link Formulir Pengajuan')

@section('content')
<div class="space-y-6">
    @if ($generatedLink)
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 shadow-sm" x-data="{ copied: false }">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Link Berhasil Dibuat — Sekali Pakai</p>
                    <h2 class="mt-1 text-base font-bold text-emerald-950">{{ $generatedLink->typeLabel() }}{{ $generatedLink->recipient_name ? ' • '.$generatedLink->recipient_name : '' }}</h2>
                    <p class="mt-0.5 text-xs text-emerald-800">Berlaku hingga {{ $generatedLink->expires_at?->translatedFormat('d F Y, H:i') }} WIB.</p>
                </div>
                <span class="inline-flex self-start rounded-full bg-emerald-600 px-2.5 py-0.5 text-[11px] font-semibold text-white">Siap Dikirim</span>
            </div>

            <div class="mt-3 flex flex-col gap-2 sm:flex-row sm:items-center">
                <input type="text" readonly value="{{ $generatedLink->publicUrl() }}"
                    class="flex-1 rounded-lg border border-emerald-300 bg-white px-3 py-2 font-mono text-xs text-slate-800">
                <button type="button"
                    @click="navigator.clipboard.writeText(@js($generatedLink->publicUrl())); copied = true; setTimeout(() => copied = false, 2000)"
                    class="rounded-lg border border-emerald-300 bg-white px-4 py-2 text-xs font-semibold text-emerald-800 hover:bg-emerald-100 whitespace-nowrap transition">
                    <span x-show="!copied">Salin Link</span>
                    <span x-cloak x-show="copied">Tersalin!</span>
                </button>
                @if ($generatedLink->recipient_phone && $generatedLink->isUsable())
                    <form method="POST" action="{{ route('admin.submission-links.send-wa', $generatedLink) }}" class="inline">
                        @csrf
                        <button type="submit" class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-brand-700 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-800 whitespace-nowrap transition">
                            Kirim via GOWA
                        </button>
                    </form>
                @endif
                <a href="{{ $whatsAppService->buildSubmissionLinkWaUrl($generatedLink) }}" target="_blank" rel="noopener"
                    class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700 whitespace-nowrap transition">
                    Kirim via wa.me &nearr;
                </a>
            </div>
        </div>
    @endif

    <!-- Generator Form -->
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="mb-4">
            <h2 class="text-base font-bold text-slate-900">Buat Link Formulir Baru</h2>
            <p class="text-xs text-slate-500">Formulir pengajuan tidak ditampilkan di halaman depan. Customer Service / petugas dapat membuat tautan formulir terpadu (dengan pilihan Peminjaman Gedung atau Kunjungan) di sini lalu mengirimkannya ke pengaju melalui WhatsApp (<span class="font-mono">wa.me</span>).</p>
        </div>

        <form method="POST" action="{{ route('admin.submission-links.store') }}" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700">Jenis Formulir *</label>
                <select name="type" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                    @if (in_array('all', $allowedTypes, true))
                        <option value="all" @selected(old('type', $defaultType) === 'all')>Formulir Terpadu (Peminjaman / Kunjungan)</option>
                    @endif
                    @if (in_array('booking', $allowedTypes, true))
                        <option value="booking" @selected(old('type', $defaultType) === 'booking')>Peminjaman Gedung</option>
                    @endif
                    @if (in_array('visit', $allowedTypes, true))
                        <option value="visit" @selected(old('type', $defaultType) === 'visit')>Jadwal Kunjungan</option>
                    @endif
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700">Nama Calon Pengaju (opsional)</label>
                <input type="text" name="recipient_name" value="{{ old('recipient_name') }}" placeholder="Contoh: Ibu Rina / SDN 1"
                    class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700">No. WhatsApp Pengaju (opsional)</label>
                <input type="text" name="recipient_phone" value="{{ old('recipient_phone') }}" placeholder="0812xxxxxxxx"
                    class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700">Masa Berlaku *</label>
                <select name="expires_in_hours" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                    <option value="24" @selected(old('expires_in_hours') == 24)>24 Jam</option>
                    <option value="48" @selected(old('expires_in_hours', 48) == 48)>48 Jam (2 Hari)</option>
                    <option value="72" @selected(old('expires_in_hours') == 72)>72 Jam (3 Hari)</option>
                    <option value="168" @selected(old('expires_in_hours') == 168)>7 Hari</option>
                </select>
            </div>
            <div class="sm:col-span-2 lg:col-span-3">
                <label class="block text-xs font-semibold text-slate-700">Catatan untuk Pengaju (opsional)</label>
                <input type="text" name="notes" value="{{ old('notes') }}" placeholder="Contoh: Jadwal tanggal 20 Mei tersedia, mohon siapkan surat bertanda tangan."
                    class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                <label class="mt-2.5 inline-flex items-center gap-2 text-xs font-medium text-slate-700">
                    <input type="hidden" name="send_via_gowa" value="0">
                    <input type="checkbox" name="send_via_gowa" value="1" @checked(old('send_via_gowa', '1') == '1')
                        class="rounded border-slate-300 text-brand-700 focus:ring-brand-600">
                    <span>Kirim otomatis ke WhatsApp pengaju via GOWA (jika nomor WA diisi)</span>
                </label>
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full rounded-lg bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-800 transition">
                    + Generate Link Formulir
                </button>
            </div>
        </form>
    </section>

    <!-- History Table -->
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-3.5">
            <h2 class="text-sm font-bold text-slate-900">Riwayat Link Formulir</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Jenis</th>
                        <th class="px-4 py-3">Penerima</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Berlaku Hingga</th>
                        <th class="px-4 py-3">Dibuat Oleh</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($links as $item)
                        <tr x-data="{ copied: false }">
                            <td class="px-4 py-3 font-semibold whitespace-nowrap {{ $item->type === 'booking' ? 'text-gold-600' : ($item->type === 'visit' ? 'text-brand-700' : 'text-emerald-700') }}">
                                {{ $item->typeLabel() }}
                                @if ($item->isUsed() && $item->submitted_type)
                                    <p class="mt-0.5 text-[11px] font-medium text-slate-500">
                                        Diisi: {{ $item->submitted_type === \App\Models\RoomBooking::class ? 'Peminjaman Gedung' : 'Jadwal Kunjungan' }}
                                    </p>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-medium text-slate-900">{{ $item->recipient_name ?: '-' }}</p>
                                <p class="font-mono text-xs text-slate-500">{{ $item->recipient_phone ?: '-' }}</p>
                                @if ($item->notes)
                                    <p class="mt-0.5 text-[11px] text-slate-500 line-clamp-1">{{ $item->notes }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $item->statusBadgeClass() }}">
                                    {{ $item->statusLabel() }}
                                </span>
                                @if ($item->used_at)
                                    <p class="mt-0.5 text-[11px] text-slate-400">{{ $item->used_at->translatedFormat('d M Y H:i') }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600 whitespace-nowrap">
                                {{ $item->expires_at?->translatedFormat('d M Y, H:i') ?? 'Tidak terbatas' }}
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600 whitespace-nowrap">
                                {{ $item->creator?->name ?? 'Otomatis (Publik / GOWA)' }}
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-1.5">
                                @if ($item->isUsable())
                                    <button type="button"
                                        @click="navigator.clipboard.writeText(@js($item->publicUrl())); copied = true; setTimeout(() => copied = false, 2000)"
                                        class="rounded border border-slate-300 px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-50">
                                        <span x-show="!copied">Salin</span>
                                        <span x-cloak x-show="copied">Tersalin!</span>
                                    </button>
                                    @if ($item->recipient_phone)
                                        <form method="POST" action="{{ route('admin.submission-links.send-wa', $item) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="inline-flex rounded bg-brand-700 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-brand-800">
                                                Kirim GOWA
                                            </button>
                                        </form>
                                    @endif
                                    <a href="{{ $whatsAppService->buildSubmissionLinkWaUrl($item) }}" target="_blank" rel="noopener"
                                        class="inline-flex rounded bg-emerald-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-emerald-700">
                                        wa.me
                                    </a>
                                    <form method="POST" action="{{ route('admin.submission-links.destroy', $item) }}" class="inline" onsubmit="return confirm('Hapus link formulir ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Hapus</button>
                                    </form>
                                @elseif (! $item->isUsed())
                                    <form method="POST" action="{{ route('admin.submission-links.destroy', $item) }}" class="inline" onsubmit="return confirm('Hapus link kedaluwarsa ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Hapus</button>
                                    </form>
                                @else
                                    <span class="text-[11px] text-slate-400">Selesai</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">Belum ada link formulir yang dibuat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-4 py-3">{{ $links->links() }}</div>
    </section>
</div>
@endsection
