@extends('layouts.internal')

@section('title', 'Profil & Password')
@section('header', 'Profil & Keamanan Akun')

@section('content')
<div class="max-w-3xl space-y-6">
    <!-- Informasi Profil -->
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="mb-5 flex items-center gap-4 border-b border-slate-100 pb-5">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-brand-700 text-lg font-bold text-white shadow-sm">
                {{ mb_strtoupper(mb_substr(trim((string) $user->name), 0, 1)) }}
            </div>
            <div class="min-w-0">
                <h2 class="truncate text-base font-bold text-slate-900">{{ $user->name }}</h2>
                <p class="truncate text-xs text-slate-500">{{ $user->email }}</p>
                <span class="mt-1 inline-flex rounded-full bg-brand-50 px-2.5 py-0.5 text-[11px] font-semibold text-brand-700">
                    {{ $user->roleLabel() }}
                </span>
            </div>
        </div>

        <form method="POST" action="{{ route('profile.update') }}" class="space-y-4" x-data="{ submitting: false }" @submit="submitting = true">
            @csrf
            @method('PUT')

            <div>
                <h3 class="text-sm font-bold text-slate-900">Informasi Profil</h3>
                <p class="text-xs text-slate-500">Perbarui nama, alamat email login, dan nomor WhatsApp aktif Anda.</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="profile-name" class="block text-xs font-semibold text-slate-700">Nama Lengkap *</label>
                    <input id="profile-name" type="text" name="name" value="{{ old('name', $user->name) }}" required
                        class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                    @error('name')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="profile-email" class="block text-xs font-semibold text-slate-700">Email Login *</label>
                    <input id="profile-email" type="email" name="email" value="{{ old('email', $user->email) }}" required
                        class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                    @error('email')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="profile-phone" class="block text-xs font-semibold text-slate-700">No. WhatsApp</label>
                    <input id="profile-phone" type="text" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="0812xxxxxxxx"
                        class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                    @error('phone')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                    <p class="mt-1 text-[11px] text-slate-500">Nomor otomatis dinormalisasi ke <span class="font-mono">628...</span> dan digunakan untuk menerima notifikasi WA sesuai peran Anda.</p>
                </div>
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit" :disabled="submitting" class="inline-flex items-center gap-2 rounded-lg bg-brand-700 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-800 disabled:cursor-not-allowed disabled:opacity-60 transition">
                    <span x-show="!submitting">Simpan Profil</span>
                    <span x-cloak x-show="submitting">Menyimpan...</span>
                </button>
            </div>
        </form>
    </section>

    <!-- Ubah Password -->
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <form method="POST" action="{{ route('profile.password.update') }}" class="space-y-4" x-data="{ showCurrent: false, showNew: false, showConfirm: false, submitting: false }" @submit="submitting = true">
            @csrf
            @method('PUT')

            <div class="border-b border-slate-100 pb-4">
                <h3 class="text-sm font-bold text-slate-900">Ubah Password</h3>
                <p class="text-xs text-slate-500">Gunakan password baru minimal 8 karakter yang berbeda dari password saat ini.</p>
            </div>

            <div>
                <label for="current-password" class="block text-xs font-semibold text-slate-700">Password Saat Ini *</label>
                <div class="relative mt-1">
                    <input id="current-password" :type="showCurrent ? 'text' : 'password'" name="current_password" required autocomplete="current-password"
                        class="w-full rounded-lg border-slate-300 pr-11 text-sm focus:border-brand-600 focus:ring-brand-600">
                    <button type="button" @click="showCurrent = !showCurrent" class="absolute right-2.5 top-1/2 -translate-y-1/2 rounded p-1 text-slate-400 hover:text-slate-700" :aria-label="showCurrent ? 'Sembunyikan password' : 'Lihat password'">
                        <svg x-show="!showCurrent" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        </svg>
                        <svg x-cloak x-show="showCurrent" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                        </svg>
                    </button>
                </div>
                @error('current_password')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="new-password" class="block text-xs font-semibold text-slate-700">Password Baru *</label>
                    <div class="relative mt-1">
                        <input id="new-password" :type="showNew ? 'text' : 'password'" name="password" required minlength="8" autocomplete="new-password"
                            class="w-full rounded-lg border-slate-300 pr-11 text-sm focus:border-brand-600 focus:ring-brand-600">
                        <button type="button" @click="showNew = !showNew" class="absolute right-2.5 top-1/2 -translate-y-1/2 rounded p-1 text-slate-400 hover:text-slate-700" :aria-label="showNew ? 'Sembunyikan password' : 'Lihat password'">
                            <svg x-show="!showNew" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                            </svg>
                            <svg x-cloak x-show="showNew" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                            </svg>
                        </button>
                    </div>
                    @error('password')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="confirm-password" class="block text-xs font-semibold text-slate-700">Konfirmasi Password Baru *</label>
                    <div class="relative mt-1">
                        <input id="confirm-password" :type="showConfirm ? 'text' : 'password'" name="password_confirmation" required minlength="8" autocomplete="new-password"
                            class="w-full rounded-lg border-slate-300 pr-11 text-sm focus:border-brand-600 focus:ring-brand-600">
                        <button type="button" @click="showConfirm = !showConfirm" class="absolute right-2.5 top-1/2 -translate-y-1/2 rounded p-1 text-slate-400 hover:text-slate-700" :aria-label="showConfirm ? 'Sembunyikan password' : 'Lihat password'">
                            <svg x-show="!showConfirm" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                            </svg>
                            <svg x-cloak x-show="showConfirm" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                            </svg>
                        </button>
                    </div>
                </div>
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit" :disabled="submitting" class="inline-flex items-center gap-2 rounded-lg bg-slate-800 px-5 py-2 text-sm font-semibold text-white hover:bg-slate-900 disabled:cursor-not-allowed disabled:opacity-60 transition">
                    <span x-show="!submitting">Perbarui Password</span>
                    <span x-cloak x-show="submitting">Memperbarui...</span>
                </button>
            </div>
        </form>
    </section>
</div>
@endsection
