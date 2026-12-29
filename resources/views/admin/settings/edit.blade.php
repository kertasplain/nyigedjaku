@extends('layouts.internal')

@section('title', 'Pengaturan Website')
@section('header', 'Pengaturan Website')

@section('content')
<div class="max-w-4xl">
    <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PUT')

        <!-- Identitas & Logo -->
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
            <div>
                <h2 class="text-base font-bold text-slate-900">Identitas &amp; Logo Aplikasi</h2>
                <p class="text-xs text-slate-500">Perubahan akan langsung diterapkan pada halaman publik, header, footer, login, dan panel internal.</p>
            </div>

            <div class="flex flex-col gap-4 sm:flex-row sm:items-center rounded-xl border border-slate-100 bg-slate-50 p-4">
                <div class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-slate-200 bg-white">
                    @if (! empty($settings['logo_url']))
                        <img src="{{ $settings['logo_url'] }}" alt="Logo {{ $settings['app_name'] }}" class="h-full w-full object-contain p-1">
                    @else
                        <span class="text-lg font-bold text-brand-700">{{ mb_strtoupper(mb_substr((string) $settings['app_name'], 0, 1)) }}</span>
                    @endif
                </div>
                <div class="flex-1 space-y-2">
                    <label class="block text-xs font-semibold text-slate-700">Upload Logo Aplikasi (PNG/JPG/WEBP, maks. 3 MB)</label>
                    <input type="file" name="logo" accept=".png,.jpg,.jpeg,.webp"
                        class="block w-full rounded-lg border border-slate-300 bg-white text-xs text-slate-600 file:mr-3 file:rounded-l-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-brand-700 hover:file:bg-brand-100">
                    @if (! empty($settings['logo_url']))
                        <label class="inline-flex items-center gap-2 text-xs text-rose-700">
                            <input type="checkbox" name="remove_logo" value="1" class="rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                            <span>Hapus logo saat ini dan gunakan ikon default</span>
                        </label>
                    @endif
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Nama Aplikasi *</label>
                    <input type="text" name="app_name" value="{{ old('app_name', $settings['app_name']) }}" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Tagline Aplikasi *</label>
                    <input type="text" name="app_tagline" value="{{ old('app_tagline', $settings['app_tagline']) }}" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Nama Resmi Instansi *</label>
                    <input type="text" name="institution_full_name" value="{{ old('institution_full_name', $settings['institution_full_name']) }}" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Alamat / URL Aplikasi *</label>
                    <input type="url" name="app_url" value="{{ old('app_url', $settings['app_url']) }}" placeholder="https://jadwal.dispuspa.magelangkab.go.id" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                </div>
            </div>
        </section>

        <!-- Alamat & Kontak -->
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
            <div>
                <h2 class="text-base font-bold text-slate-900">Alamat &amp; Kontak Instansi</h2>
                <p class="text-xs text-slate-500">Ditampilkan pada bagian footer halaman publik.</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700">Alamat Kantor / Gedung *</label>
                    <textarea name="address" rows="2" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">{{ old('address', $settings['address']) }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">No. Telepon / WhatsApp Resmi</label>
                    <input type="text" name="contact_phone" value="{{ old('contact_phone', $settings['contact_phone']) }}" placeholder="(0293) 788xxx / 0812xxxx" class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Email Resmi</label>
                    <input type="email" name="contact_email" value="{{ old('contact_email', $settings['contact_email']) }}" placeholder="dispuspa@magelangkab.go.id" class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700">Jam Operasional Layanan</label>
                    <input type="text" name="operating_hours" value="{{ old('operating_hours', $settings['operating_hours']) }}" class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                </div>
            </div>
        </section>

        <!-- Konten Halaman Publik -->
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
            <div>
                <h2 class="text-base font-bold text-slate-900">Konten Halaman Publik</h2>
                <p class="text-xs text-slate-500">Ubah teks banner utama serta judul setiap bagian pada dashboard publik.</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700">Label Kecil (Hero Badge)</label>
                    <input type="text" name="hero_badge" value="{{ old('hero_badge', $settings['hero_badge']) }}" class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700">Judul Utama (Hero Title) *</label>
                    <input type="text" name="hero_title" value="{{ old('hero_title', $settings['hero_title']) }}" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700">Deskripsi Utama (Hero Description) *</label>
                    <textarea name="hero_description" rows="2" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">{{ old('hero_description', $settings['hero_description']) }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700">Judul Bagian Kalender *</label>
                    <input type="text" name="calendar_section_title" value="{{ old('calendar_section_title', $settings['calendar_section_title']) }}" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Subjudul Bagian Kalender</label>
                    <input type="text" name="calendar_section_subtitle" value="{{ old('calendar_section_subtitle', $settings['calendar_section_subtitle']) }}" class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700">Judul Bagian Monitoring Pengajuan</label>
                    <input type="text" name="monitoring_section_title" value="{{ old('monitoring_section_title', $settings['monitoring_section_title']) }}" class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Subjudul Bagian Monitoring Pengajuan</label>
                    <input type="text" name="monitoring_section_subtitle" value="{{ old('monitoring_section_subtitle', $settings['monitoring_section_subtitle']) }}" class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700">Judul Bagian Testimoni *</label>
                    <input type="text" name="testimonial_section_title" value="{{ old('testimonial_section_title', $settings['testimonial_section_title']) }}" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Subjudul Bagian Testimoni</label>
                    <input type="text" name="testimonial_section_subtitle" value="{{ old('testimonial_section_subtitle', $settings['testimonial_section_subtitle']) }}" class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700">Judul Bagian FAQ *</label>
                    <input type="text" name="faq_section_title" value="{{ old('faq_section_title', $settings['faq_section_title']) }}" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Subjudul Bagian FAQ</label>
                    <input type="text" name="faq_section_subtitle" value="{{ old('faq_section_subtitle', $settings['faq_section_subtitle']) }}" class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                </div>
            </div>
        </section>

        <!-- Footer & Halaman Login -->
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
            <div>
                <h2 class="text-base font-bold text-slate-900">Footer &amp; Halaman Login</h2>
                <p class="text-xs text-slate-500">Sesuaikan teks penutup footer dan tampilan judul halaman masuk petugas.</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700">Catatan Footer</label>
                    <input type="text" name="footer_note" value="{{ old('footer_note', $settings['footer_note']) }}" class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Judul Halaman Login *</label>
                    <input type="text" name="login_title" value="{{ old('login_title', $settings['login_title']) }}" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Subjudul Halaman Login</label>
                    <input type="text" name="login_subtitle" value="{{ old('login_subtitle', $settings['login_subtitle']) }}" class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
                </div>
            </div>
        </section>

        <div class="flex justify-end gap-3">
            <a href="{{ route('admin.dashboard') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</a>
            <button type="submit" class="rounded-lg bg-brand-700 px-6 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-brand-800 transition">Simpan Pengaturan</button>
        </div>
    </form>
</div>
@endsection
