@extends('layouts.public')

@section('title', 'Formulir Pengajuan Layanan — '.$siteSettings['app_name'])

@section('content')
<section class="border-b border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900">
    <div class="mx-auto max-w-2xl px-4 py-8 sm:px-6">
        <a href="{{ route('public.dashboard') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-brand-700 dark:text-brand-300 hover:underline">&larr; Kembali ke Beranda</a>
        <h1 class="mt-3 text-2xl font-bold text-slate-900 dark:text-white">Formulir Pengajuan Layanan</h1>
        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Pilih layanan peminjaman gedung atau jadwal kunjungan, lengkapi data, dan unggah surat permohonan resmi.</p>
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

<section class="mx-auto max-w-2xl px-4 py-8 sm:px-6"
    x-data="{
        formType: @js($defaultFormType),
        fileName: '',
        fileSizeMb: '',
        fileTooBig: false,
        submitting: false,
        onFileChange(e) {
            const f = e.target.files?.[0];
            if (!f) {
                this.fileName = '';
                this.fileTooBig = false;
                return;
            }
            this.fileName = f.name;
            this.fileSizeMb = (f.size / (1024 * 1024)).toFixed(2);
            this.fileTooBig = f.size > 3 * 1024 * 1024;
        },
    }">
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

        <form method="POST" action="{{ route('public.submission.token.store', $link->token) }}" enctype="multipart/form-data" class="space-y-5" @submit="if (fileTooBig) { $event.preventDefault(); return; } submitting = true">
            @csrf

            <!-- Pilihan Jenis Layanan -->
            <div>
                <p class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-2">Pilih Jenis Pengajuan *</p>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <label class="relative flex cursor-pointer items-start gap-3 rounded-xl border p-4 transition"
                        :class="formType === 'booking'
                            ? 'border-gold-500 bg-amber-50/70 ring-2 ring-gold-500/20 dark:border-gold-500 dark:bg-amber-950/30'
                            : 'border-slate-200 bg-white hover:border-slate-300 dark:border-slate-700 dark:bg-slate-800/60 dark:hover:border-slate-600'">
                        <input type="radio" name="form_type" value="booking" x-model="formType" class="mt-0.5 text-gold-600 focus:ring-gold-500 dark:bg-slate-800 dark:border-slate-600">
                        <span class="min-w-0">
                            <span class="block text-sm font-bold text-slate-900 dark:text-white">Peminjaman Gedung</span>
                            <span class="mt-0.5 block text-xs text-slate-500 dark:text-slate-400">Ajukan peminjaman aula atau ruang rapat DISPUSPA</span>
                        </span>
                    </label>

                    <label class="relative flex cursor-pointer items-start gap-3 rounded-xl border p-4 transition"
                        :class="formType === 'visit'
                            ? 'border-brand-600 bg-brand-50/70 ring-2 ring-brand-500/20 dark:border-brand-500 dark:bg-brand-950/40'
                            : 'border-slate-200 bg-white hover:border-slate-300 dark:border-slate-700 dark:bg-slate-800/60 dark:hover:border-slate-600'">
                        <input type="radio" name="form_type" value="visit" x-model="formType" class="mt-0.5 text-brand-700 focus:ring-brand-600 dark:bg-slate-800 dark:border-slate-600">
                        <span class="min-w-0">
                            <span class="block text-sm font-bold text-slate-900 dark:text-white">Jadwal Kunjungan</span>
                            <span class="mt-0.5 block text-xs text-slate-500 dark:text-slate-400">Ajukan jadwal kunjungan sekolah, instansi, atau komunitas</span>
                        </span>
                    </label>
                </div>
            </div>

            <!-- Form Peminjaman Gedung -->
            <fieldset :disabled="formType !== 'booking'" x-show="formType === 'booking'" class="space-y-4">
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
            </fieldset>

            <!-- Form Jadwal Kunjungan -->
            <fieldset :disabled="formType !== 'visit'" x-cloak x-show="formType === 'visit'" class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Nama Sekolah / Instansi / Komunitas *</label>
                    <input type="text" name="institution_name" value="{{ old('institution_name') }}" required class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-sm focus:border-brand-600 focus:ring-brand-600">
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Nama PIC *</label>
                        <input type="text" name="pic_name" value="{{ old('pic_name', $link->recipient_name) }}" required class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-sm focus:border-brand-600 focus:ring-brand-600">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">No. WhatsApp PIC *</label>
                        <input type="text" name="phone" value="{{ old('phone', $link->recipient_phone) }}" placeholder="0812xxxxxxxx" required class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-sm focus:border-brand-600 focus:ring-brand-600">
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Tanggal Kunjungan *</label>
                        <input type="date" name="visit_date" value="{{ old('visit_date', now()->addDay()->toDateString()) }}" min="{{ now()->toDateString() }}" required class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-sm focus:border-brand-600 focus:ring-brand-600">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Jam Mulai *</label>
                        <input type="time" name="start_time" value="{{ old('start_time', '09:00') }}" required class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-sm focus:border-brand-600 focus:ring-brand-600">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Jam Selesai *</label>
                        <input type="time" name="end_time" value="{{ old('end_time', '11:00') }}" required class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-sm focus:border-brand-600 focus:ring-brand-600">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Estimasi Jumlah Peserta *</label>
                    <input type="number" name="estimated_visitors" value="{{ old('estimated_visitors', 30) }}" min="1" max="1000" required class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-sm focus:border-brand-600 focus:ring-brand-600">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Tujuan / Keperluan Kunjungan *</label>
                    <textarea name="purpose" rows="3" required class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-sm focus:border-brand-600 focus:ring-brand-600">{{ old('purpose') }}</textarea>
                </div>
            </fieldset>

            <!-- Surat Permohonan (Dipakai Bersama) -->
            <div class="border-t border-slate-100 dark:border-slate-800 pt-4">
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Upload Surat Permohonan (PDF/JPG/PNG, maks. 3 MB) *</label>
                <input type="file" name="letter" accept=".pdf,.jpg,.jpeg,.png" required @change="onFileChange($event)"
                    class="mt-1 block w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs text-slate-600 dark:text-slate-300 file:mr-3 file:rounded-l-lg file:border-0 file:px-3 file:py-2 file:text-xs file:font-semibold"
                    :class="formType === 'booking'
                        ? 'file:bg-amber-50 dark:file:bg-amber-950/60 file:text-gold-600 dark:file:text-gold-400'
                        : 'file:bg-brand-50 dark:file:bg-brand-900/60 file:text-brand-700 dark:file:text-brand-200'">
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
                <button type="submit" :disabled="fileTooBig || submitting"
                    :class="formType === 'booking' ? 'bg-gold-600 hover:bg-gold-500' : 'bg-brand-700 hover:bg-brand-800'"
                    class="rounded-lg px-5 py-2 text-sm font-semibold text-white disabled:opacity-60 transition">
                    <span x-show="!submitting">Kirim Pengajuan</span>
                    <span x-cloak x-show="submitting">Mengirim...</span>
                </button>
            </div>
        </form>
    </div>
</section>
@endsection
