@extends('layouts.public')

@section('title', 'Tautan Tidak Tersedia — '.$siteSettings['app_name'])

@section('content')
<section class="mx-auto max-w-lg px-4 py-16 text-center sm:px-6">
    <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-8 shadow-sm">
        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400">
            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
            </svg>
        </div>
        <h1 class="mt-4 text-xl font-bold text-slate-900 dark:text-white">
            {{ $link->isUsed() ? 'Tautan Formulir Sudah Digunakan' : 'Tautan Formulir Sudah Kedaluwarsa' }}
        </h1>
        <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">
            @if ($link->isUsed())
                Formulir {{ $link->typeLabel() }} ini hanya berlaku untuk sekali pengisian dan sudah dikirim sebelumnya.
            @else
                Masa berlaku tautan formulir {{ $link->typeLabel() }} ini telah berakhir. Silakan hubungi petugas melalui WhatsApp untuk mendapatkan tautan baru.
            @endif
        </p>

        <div class="mt-6 flex flex-wrap justify-center gap-3">
            <a href="{{ $contactWaUrl }}" target="_blank" rel="noopener" class="rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700 transition">
                Hubungi Petugas via WA &nearr;
            </a>
            <a href="{{ route('public.monitoring.page') }}" class="rounded-xl border border-slate-300 dark:border-slate-700 px-4 py-2.5 text-sm font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                Pantau Pengajuanmu &rarr;
            </a>
        </div>
    </div>
</section>
@endsection
