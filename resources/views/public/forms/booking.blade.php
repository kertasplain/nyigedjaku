@extends('layouts.public')

@section('title', 'Formulir Peminjaman Gedung — '.$siteSettings['app_name'])

@section('content')
<section class="border-b border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900">
    <div class="mx-auto max-w-2xl px-4 py-8 sm:px-6">
        <a href="{{ route('public.dashboard') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-brand-700 dark:text-brand-300 hover:underline">&larr; Kembali ke Beranda</a>
        <h1 class="mt-3 text-2xl font-bold text-slate-900 dark:text-white">Formulir Pengajuan Peminjaman Gedung</h1>
        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Lengkapi data kegiatan dan unggah surat permohonan resmi.</p>
        <div class="mt-3 flex flex-wrap gap-2 text-xs">
            @if ($link->expires_at)
                <span class="inline-flex rounded-full bg-amber-50 dark:bg-amber-950/60 px-3 py-1 font-medium text-amber-800 dark:text-amber-300">
                    Tautan berlaku hingga {{ $link->expires_at->translatedFormat('d F Y, H:i') }} WIB (sekali pakai)
                </span>
            @endif
        </div>
        @if ($link->notes)
            <div class="mt-3 rounded-xl border border-brand-200 dark:border-brand-800 bg-brand-50 dark:bg-brand-950/40 px-4 py-2.5 text-xs text-brand-800 dark:text-brand-200">
                <strong>Catatan Petugas:</strong> {{ $link->notes }}
            </div>
        @endif
    </div>
</section>

<section class="mx-auto max-w-2xl px-4 py-8 sm:px-6" x-data="{ fileName: '', fileSizeMb: '', fileTooBig: false, submitting: false, onFileChange(e) { const f = e.target.files?.[0]; if (!f) { this.fileName = ''; this.fileTooBig = false; return; } this.fileName = f.name; this.fileSizeMb = (f.size / (1024 * 1024)).toFixed(2); this.fileTooBig = f.size > 3 * 1024 * 1024; } }">
    <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-6 shadow-sm">
        @if ($errors->any())
            <div class="mb-5 rounded-xl border border-rose-200 dark:border-rose-800/70 bg-rose-50 dark:bg-rose-950/50 px-4 py-3 text-xs text-rose-800 dark:text-rose-200">
                <p class="font-semibold mb-1">Pengajuan belum terkirim:</p>
                <ul class="list-disc pl-4 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('public.submission.token.store', $link->token) }}" enctype="multipart/form-data" class="space-y-4" @submit="if (fileTooBig) { $event.preventDefault(); return; } submitting = true">
            @csrf
            <input type="hidden" name="form_type" value="booking">

            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Pilih Ruangan / Gedung *</label>
                <select name="room_id" required class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-sm focus:border-brand-600 focus:ring-brand-600">
                    <option value="">-- Pilih Ruangan --</option>
                    @foreach ($rooms as $room)
                        <option value="{{ $room->id }}" @selected(old('room_id') == $room->id)>{{ $room->name }} (Kapasitas {{ $room->capacity }} org)</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Nama Kegiatan / Acara *</label>
                <input type="text" name="event_title" value="{{ old('event_title') }}" required class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-sm focus:border-brand-600 focus:ring-brand-600">
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Nama Pemohon *</label>
                    <input type="text" name="borrower_name" value="{{ old('borrower_name', $link->recipient_name) }}" required class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-sm focus:border-brand-600 focus:ring-brand-600">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">No. WhatsApp Pemohon *</label>
                    <input type="text" name="phone" value="{{ old('phone', $link->recipient_phone) }}" placeholder="0812xxxxxxxx" required class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-sm focus:border-brand-600 focus:ring-brand-600">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Instansi / Organisasi *</label>
                <input type="text" name="organization" value="{{ old('organization') }}" required class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-sm focus:border-brand-600 focus:ring-brand-600">
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Tanggal *</label>
                    <input type="date" name="booking_date" value="{{ old('booking_date', now()->addDay()->toDateString()) }}" min="{{ now()->toDateString() }}" required class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-sm focus:border-brand-600 focus:ring-brand-600">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Jam Mulai *</label>
                    <input type="time" name="start_time" value="{{ old('start_time', '09:00') }}" required class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-sm focus:border-brand-600 focus:ring-brand-600">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Jam Selesai *</label>
                    <input type="time" name="end_time" value="{{ old('end_time', '12:00') }}" required class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-sm focus:border-brand-600 focus:ring-brand-600">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Catatan Kebutuhan Tambahan</label>
                <textarea name="notes" rows="2" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-sm focus:border-brand-600 focus:ring-brand-600">{{ old('notes') }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Upload Surat Permohonan (PDF/JPG/PNG, maks. 3 MB) *</label>
                <input type="file" name="letter" accept=".pdf,.jpg,.jpeg,.png" required @change="onFileChange($event)"
                    class="mt-1 block w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs text-slate-600 dark:text-slate-300 file:mr-3 file:rounded-l-lg file:border-0 file:bg-amber-50 dark:file:bg-amber-950/60 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-gold-600 dark:file:text-gold-400">
                <template x-if="fileName">
                    <p class="mt-1.5 inline-flex items-center gap-1.5 rounded-md px-2 py-1 text-[11px] font-medium"
                        :class="fileTooBig ? 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300'">
                        <span x-text="fileName + ' (' + fileSizeMb + ' MB)'"></span>
                        <span x-show="fileTooBig">— Melebihi batas 3 MB!</span>
                    </p>
                </template>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <a href="{{ route('public.dashboard') }}" class="rounded-lg border border-slate-300 dark:border-slate-700 px-4 py-2 text-sm font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800">Batal</a>
                <button type="submit" :disabled="fileTooBig || submitting" class="rounded-lg bg-gold-600 px-5 py-2 text-sm font-semibold text-white hover:bg-gold-500 disabled:opacity-60 transition">
                    <span x-show="!submitting">Kirim Pengajuan</span>
                    <span x-cloak x-show="submitting">Mengirim...</span>
                </button>
            </div>
        </form>
    </div>
</section>
@endsection
