<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <label class="block text-xs font-semibold text-slate-700">Nama Ruangan *</label>
        <input type="text" name="name" value="{{ old('name', $room->name) }}" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-700">Kode Ruangan *</label>
        <input type="text" name="code" value="{{ old('code', $room->code) }}" placeholder="AUL-01" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-700">Kapasitas (orang) *</label>
        <input type="number" name="capacity" value="{{ old('capacity', $room->capacity) }}" min="1" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-700">Lokasi *</label>
        <input type="text" name="location" value="{{ old('location', $room->location) }}" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
    </div>
    <div class="sm:col-span-2">
        <label class="block text-xs font-semibold text-slate-700">Fasilitas (pisahkan dengan koma)</label>
        <input type="text" name="facilities_text" value="{{ old('facilities_text', implode(', ', $room->facilities ?? [])) }}" placeholder="AC, Proyektor, Sound System, Wi-Fi" class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
    </div>
    <div class="sm:col-span-2">
        <label class="block text-xs font-semibold text-slate-700">Deskripsi</label>
        <textarea name="description" rows="3" class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">{{ old('description', $room->description) }}</textarea>
    </div>
    <div class="sm:col-span-2 space-y-2">
        <label class="block text-xs font-semibold text-slate-700">Gambar Ruangan (PNG/JPG/WEBP, maks. 3 MB)</label>
        @if ($room->exists && $room->imageUrl())
            <div class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3 sm:flex-row sm:items-center">
                <img src="{{ $room->imageUrl() }}" alt="Foto {{ $room->name }}" class="h-24 w-36 rounded-lg object-cover border border-slate-200 bg-white">
                <div class="space-y-1.5 text-xs">
                    <p class="text-slate-600">Gambar ruangan saat ini. Unggah file baru jika ingin mengganti.</p>
                    <label class="inline-flex items-center gap-2 text-rose-700">
                        <input type="hidden" name="remove_image" value="0">
                        <input type="checkbox" name="remove_image" value="1" class="rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                        <span>Hapus gambar ruangan saat ini</span>
                    </label>
                </div>
            </div>
        @endif
        <input type="file" name="image" accept=".png,.jpg,.jpeg,.webp"
            class="block w-full rounded-lg border border-slate-300 bg-white text-xs text-slate-600 file:mr-3 file:rounded-l-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-brand-700 hover:file:bg-brand-100">
    </div>
    <div class="sm:col-span-2">
        <label class="inline-flex items-center gap-2 text-sm text-slate-700">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $room->is_active)) class="rounded border-slate-300 text-brand-700 focus:ring-brand-600">
            <span>Ruangan aktif dan dapat dipinjam</span>
        </label>
    </div>
</div>
