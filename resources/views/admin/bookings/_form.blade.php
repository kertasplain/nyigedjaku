<div class="grid gap-4 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label class="block text-xs font-semibold text-slate-700">Ruangan *</label>
        <select name="room_id" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
            <option value="">-- Pilih Ruangan --</option>
            @foreach ($rooms as $room)
                <option value="{{ $room->id }}" @selected((string) old('room_id', $booking->room_id) === (string) $room->id)>{{ $room->name }} ({{ $room->capacity }} org)</option>
            @endforeach
        </select>
    </div>
    <div class="sm:col-span-2">
        <label class="block text-xs font-semibold text-slate-700">Nama Kegiatan / Acara *</label>
        <input type="text" name="event_title" value="{{ old('event_title', $booking->event_title) }}" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-700">Nama Pemohon *</label>
        <input type="text" name="borrower_name" value="{{ old('borrower_name', $booking->borrower_name) }}" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-700">No. WhatsApp *</label>
        <input type="text" name="phone" value="{{ old('phone', $booking->phone) }}" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
    </div>
    <div class="sm:col-span-2">
        <label class="block text-xs font-semibold text-slate-700">Instansi / Organisasi *</label>
        <input type="text" name="organization" value="{{ old('organization', $booking->organization) }}" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-700">Tanggal *</label>
        <input type="date" name="booking_date" value="{{ old('booking_date', $booking->booking_date?->toDateString() ?? now()->toDateString()) }}" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
    </div>
    <div class="grid grid-cols-2 gap-3">
        <div>
            <label class="block text-xs font-semibold text-slate-700">Mulai *</label>
            <input type="time" name="start_time" value="{{ old('start_time', $booking->start_time ? substr((string) $booking->start_time, 0, 5) : '09:00') }}" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700">Selesai *</label>
            <input type="time" name="end_time" value="{{ old('end_time', $booking->end_time ? substr((string) $booking->end_time, 0, 5) : '12:00') }}" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
        </div>
    </div>
    @if (! $booking->exists)
        <div class="sm:col-span-2">
            <label class="block text-xs font-semibold text-slate-700">Status Awal</label>
            <select name="status" class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                <option value="pending" @selected(old('status') === 'pending')>Menunggu Persetujuan</option>
                <option value="approved" @selected(old('status') === 'approved')>Langsung Disetujui</option>
            </select>
        </div>
    @endif
    <div class="sm:col-span-2">
        <label class="block text-xs font-semibold text-slate-700">Catatan</label>
        <textarea name="notes" rows="3" class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">{{ old('notes', $booking->notes) }}</textarea>
    </div>
    <div class="sm:col-span-2">
        <label class="block text-xs font-semibold text-slate-700">Surat Permohonan (PDF/JPG/PNG, maks. 3 MB)</label>
        <input type="file" name="letter" accept=".pdf,.jpg,.jpeg,.png"
            class="mt-1 block w-full rounded-lg border border-slate-300 bg-white text-xs text-slate-600 file:mr-3 file:rounded-l-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-brand-700 hover:file:bg-brand-100">
        @if ($booking->exists && $booking->letter_path)
            <p class="mt-1.5 text-xs text-slate-600">
                Surat saat ini:
                <button type="button"
                    @click="$dispatch('open-letter-preview', @js([
                        'url' => route('admin.bookings.letter', $booking),
                        'downloadUrl' => route('admin.bookings.letter', ['booking' => $booking, 'download' => 1]),
                        'title' => 'Surat Permohonan — '.$booking->booking_code,
                        'subtitle' => $booking->event_title.' • '.$booking->organization,
                        'isPdf' => strtolower((string) pathinfo((string) $booking->letter_path, PATHINFO_EXTENSION)) === 'pdf',
                    ]))"
                    class="font-semibold text-brand-700 hover:underline">Lihat Surat Permohonan</button>
                (unggah file baru jika ingin mengganti)
            </p>
        @endif
    </div>
</div>
