<div class="grid gap-4 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label class="block text-xs font-semibold text-slate-700">Nama Sekolah / Instansi *</label>
        <input type="text" name="institution_name" value="{{ old('institution_name', $visit->institution_name) }}" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-700">Nama PIC *</label>
        <input type="text" name="pic_name" value="{{ old('pic_name', $visit->pic_name) }}" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-700">No. WhatsApp PIC *</label>
        <input type="text" name="phone" value="{{ old('phone', $visit->phone) }}" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-700">Tanggal Kunjungan *</label>
        <input type="date" name="visit_date" value="{{ old('visit_date', $visit->visit_date?->toDateString() ?? now()->toDateString()) }}" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
    </div>
    <div class="grid grid-cols-2 gap-3">
        <div>
            <label class="block text-xs font-semibold text-slate-700">Mulai *</label>
            <input type="time" name="start_time" value="{{ old('start_time', $visit->start_time ? substr((string) $visit->start_time, 0, 5) : '08:30') }}" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700">Selesai *</label>
            <input type="time" name="end_time" value="{{ old('end_time', $visit->end_time ? substr((string) $visit->end_time, 0, 5) : '10:30') }}" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
        </div>
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-700">Estimasi Jumlah Peserta *</label>
        <input type="number" name="estimated_visitors" value="{{ old('estimated_visitors', $visit->estimated_visitors ?? 30) }}" min="1" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
    </div>
    @if (! $visit->exists)
        <div>
            <label class="block text-xs font-semibold text-slate-700">Status Awal</label>
            <select name="status" class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                <option value="pending" @selected(old('status') === 'pending')>Menunggu Persetujuan</option>
                <option value="approved" @selected(old('status') === 'approved')>Langsung Disetujui</option>
            </select>
        </div>
    @endif
    <div class="sm:col-span-2">
        <label class="block text-xs font-semibold text-slate-700">Tujuan Kunjungan *</label>
        <textarea name="purpose" rows="3" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">{{ old('purpose', $visit->purpose) }}</textarea>
    </div>
    <div class="sm:col-span-2">
        <label class="block text-xs font-semibold text-slate-700">Surat Permohonan (PDF/JPG/PNG, maks. 3 MB)</label>
        <input type="file" name="letter" accept=".pdf,.jpg,.jpeg,.png"
            class="mt-1 block w-full rounded-lg border border-slate-300 bg-white text-xs text-slate-600 file:mr-3 file:rounded-l-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-brand-700 hover:file:bg-brand-100">
        @if ($visit->exists && $visit->letter_path)
            <p class="mt-1.5 text-xs text-slate-600">
                Surat saat ini:
                <button type="button"
                    @click="$dispatch('open-letter-preview', @js([
                        'url' => route('admin.visits.letter', $visit),
                        'downloadUrl' => route('admin.visits.letter', ['visit' => $visit, 'download' => 1]),
                        'title' => 'Surat Permohonan — '.$visit->visit_code,
                        'subtitle' => $visit->institution_name,
                        'isPdf' => strtolower((string) pathinfo((string) $visit->letter_path, PATHINFO_EXTENSION)) === 'pdf',
                    ]))"
                    class="font-semibold text-brand-700 hover:underline">Lihat Surat Permohonan</button>
                (unggah file baru jika ingin mengganti)
            </p>
        @endif
    </div>
</div>
