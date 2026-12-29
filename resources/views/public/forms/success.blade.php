@extends('layouts.public')

@section('title', 'Pengajuan Terkirim — '.$siteSettings['app_name'])

@section('content')
<section class="mx-auto max-w-lg px-4 py-16 text-center sm:px-6">
    <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-8 shadow-sm">
        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400">
            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </svg>
        </div>
        <h1 class="mt-4 text-xl font-bold text-slate-900 dark:text-white">Pengajuan Berhasil Dikirim</h1>
        @if ($code)
            <p class="mt-3 inline-block rounded-lg bg-slate-100 dark:bg-slate-800 px-4 py-2 font-mono text-base font-bold text-brand-700 dark:text-brand-300">
                {{ $code }}
            </p>
        @endif
        <p class="mt-3 text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
            Terima kasih, pengajuan <strong>{{ $type === 'booking' ? 'Peminjaman Gedung' : 'Jadwal Kunjungan' }}</strong> Anda telah diterima dan sedang menunggu verifikasi <strong>{{ $verifierLabel }}</strong>. Pemberitahuan selanjutnya akan dikirimkan melalui WhatsApp.
        </p>

        <div class="mt-6 flex flex-wrap justify-center gap-3">
            <a href="{{ route('public.monitoring.page', ['type' => $type, 'status' => 'menunggu']) }}" class="rounded-xl bg-brand-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-800 transition">
                Pantau Pengajuanmu &rarr;
            </a>
            <a href="{{ route('public.dashboard') }}" class="rounded-xl border border-slate-300 dark:border-slate-700 px-4 py-2.5 text-sm font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                Kembali ke Beranda
            </a>
        </div>
    </div>
</section>
@endsection
