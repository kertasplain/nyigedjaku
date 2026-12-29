@extends('layouts.public')

@section('title', $siteSettings['testimonial_section_title'].' — '.$siteSettings['app_name'])

@section('content')
<!-- Light Clean Header -->
<section class="border-b border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900">
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-10 lg:px-8">
        <a href="{{ route('public.dashboard') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-brand-700 dark:text-brand-300 hover:text-brand-800 dark:hover:text-brand-200 transition">
            &larr; Kembali ke Beranda
        </a>
        <div class="mt-3 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="max-w-3xl">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-3xl">{{ $siteSettings['testimonial_section_title'] }}</h1>
                @if (! empty($siteSettings['testimonial_section_subtitle']))
                    <p class="mt-1.5 text-sm text-slate-600 dark:text-slate-300 sm:text-base">{{ $siteSettings['testimonial_section_subtitle'] }}</p>
                @endif
            </div>
            @if ($testimonials->isNotEmpty())
                <div class="inline-flex items-center gap-3 self-start sm:self-auto rounded-2xl border border-amber-200/80 dark:border-amber-800/60 bg-amber-50/70 dark:bg-amber-950/40 px-4 py-2.5">
                    <div class="text-right">
                        <p class="text-[11px] font-medium uppercase tracking-wide text-slate-500 dark:text-slate-400">Rating Rata-rata</p>
                        <p class="text-lg font-bold text-slate-900 dark:text-white">{{ number_format($averageRating, 1) }} / 5</p>
                    </div>
                    <div class="text-gold-500 dark:text-gold-400">
                        <svg class="h-6 w-6 fill-current" viewBox="0 0 20 20">
                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                        </svg>
                    </div>
                </div>
            @endif
        </div>
    </div>
</section>

<!-- Testimonials Grid -->
<section class="mx-auto mt-8 max-w-7xl px-4 sm:px-6 lg:px-8">
    <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
        @forelse ($testimonials as $item)
            <article class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-6 shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex items-center gap-0.5 text-gold-500 dark:text-gold-400">
                        @for ($i = 1; $i <= 5; $i++)
                            <svg class="h-4 w-4 {{ $i <= $item->rating ? 'fill-current' : 'text-slate-200 dark:text-slate-700 fill-current' }}" viewBox="0 0 20 20">
                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                            </svg>
                        @endfor
                    </div>
                    <p class="mt-4 text-sm leading-relaxed text-slate-700 dark:text-slate-300">"{{ $item->message }}"</p>
                </div>
                <div class="mt-5 flex items-center gap-3 pt-4 border-t border-slate-100 dark:border-slate-800">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-50 dark:bg-brand-900/60 text-xs font-bold text-brand-700 dark:text-brand-200">
                        {{ mb_strtoupper(mb_substr(trim((string) $item->sender_name), 0, 1)) }}
                    </div>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $item->sender_name }}</p>
                        <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ $item->institution_name }}</p>
                    </div>
                </div>
            </article>
        @empty
            <div class="col-span-full rounded-2xl border border-dashed border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 p-10 text-center text-sm text-slate-500 dark:text-slate-400">
                Belum ada testimoni yang dipublikasikan.
            </div>
        @endforelse
    </div>

    <div class="mt-10 text-center">
        <a href="{{ route('public.monitoring.page') }}" class="inline-flex items-center gap-2 rounded-xl bg-brand-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-brand-800 transition">
            Pantau Pengajuanmu &rarr;
        </a>
    </div>
</section>
@endsection
