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
    <div class="sm:col-span-2">
        <label class="inline-flex items-center gap-2 text-sm text-slate-700">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $room->is_active)) class="rounded border-slate-300 text-brand-700 focus:ring-brand-600">
            <span>Ruangan aktif dan dapat dipinjam</span>
        </label>
    </div>
</div>
