<div class="space-y-4">
    <div>
        <label for="role-name" class="block text-xs font-semibold text-slate-700">Nama Role *</label>
        <input id="role-name" type="text" name="name"
            value="{{ old('name', $role->name ? \App\Services\RoleService::labelFor($role->name) : '') }}"
            @readonly($isSystemRole)
            required
            placeholder="Contoh: Kepala Seksi Layanan"
            class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600 {{ $isSystemRole ? 'bg-slate-100 cursor-not-allowed' : '' }}">
        @if ($isSystemRole)
            <p class="mt-1 text-[11px] text-slate-500">Slug role bawaan (<span class="font-mono">{{ $role->name }}</span>) tidak dapat diubah, namun hak aksesnya bisa disesuaikan.</p>
        @else
            <p class="mt-1 text-[11px] text-slate-500">Otomatis dinormalisasi menjadi format slug (contoh: <span class="font-mono">Kepala Seksi Layanan</span> &rarr; <span class="font-mono">kepala_seksi_layanan</span>).</p>
        @endif
    </div>

    <div>
        <p class="text-xs font-semibold text-slate-700 mb-2">Hak Akses (Permissions)</p>
        <div class="space-y-2 rounded-xl border border-slate-200 bg-slate-50 p-4">
            @foreach ($permissionOptions as $permKey => $permLabel)
                <label class="flex items-start gap-2.5 text-sm text-slate-700 cursor-pointer">
                    <input type="checkbox" name="permissions[]" value="{{ $permKey }}"
                        @checked(in_array($permKey, old('permissions', $selectedPermissions), true))
                        class="mt-0.5 rounded border-slate-300 text-brand-700 focus:ring-brand-600">
                    <span>
                        <span class="font-medium text-slate-900">{{ $permLabel }}</span>
                        <span class="block font-mono text-[11px] text-slate-500">{{ $permKey }}</span>
                    </span>
                </label>
            @endforeach
        </div>
        <p class="mt-1.5 text-[11px] text-slate-500">Memilih izin verifikasi otomatis menyertakan izin lihat daftar &amp; surat terkait.</p>
    </div>
</div>
