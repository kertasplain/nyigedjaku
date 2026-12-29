@extends('layouts.public')

@section('title', $siteSettings['faq_section_title'].' — '.$siteSettings['app_name'])

@section('content')
@php
    $faqData = $faqs->values()->map(fn ($faq, $index) => [
        'index' => $index,
        'question' => (string) $faq->question,
        'answer' => (string) $faq->answer,
    ])->all();
@endphp

<div x-data="{
    search: '',
    openIndex: 0,
    faqs: @js($faqData),
    get filtered() {
        const term = this.search.trim().toLowerCase();
        if (!term) return this.faqs;
        return this.faqs.filter(item =>
            item.question.toLowerCase().includes(term) ||
            item.answer.toLowerCase().includes(term)
        );
    }
}">
    <!-- Light Clean Header -->
    <section class="border-b border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900">
        <div class="mx-auto max-w-4xl px-4 py-8 sm:px-6 sm:py-10 lg:px-8">
            <a href="{{ route('public.dashboard') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-brand-700 dark:text-brand-300 hover:text-brand-800 dark:hover:text-brand-200 transition">
                &larr; Kembali ke Beranda
            </a>
            <h1 class="mt-3 text-2xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-3xl">{{ $siteSettings['faq_section_title'] }}</h1>
            @if (! empty($siteSettings['faq_section_subtitle']))
                <p class="mt-1.5 text-sm text-slate-600 dark:text-slate-300 sm:text-base">{{ $siteSettings['faq_section_subtitle'] }}</p>
            @endif
        </div>
    </section>

    <!-- FAQ Search & Accordion -->
    <section class="mx-auto mt-8 max-w-4xl px-4 sm:px-6 lg:px-8">
        @if ($faqs->isNotEmpty())
            <div class="relative mb-5">
                <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                </svg>
                <input type="text" x-model="search" placeholder="Cari pertanyaan atau kata kunci..."
                    class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 pl-10 pr-10 py-2.5 text-sm text-slate-800 dark:text-slate-100 shadow-sm placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:border-brand-600 focus:ring-brand-600">
                <button type="button" x-cloak x-show="search" @click="search = ''" class="absolute right-3 top-1/2 -translate-y-1/2 rounded-full p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-700 dark:hover:text-slate-200 transition" aria-label="Hapus pencarian">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        @endif

        <div class="space-y-3">
            @forelse ($faqs as $index => $faq)
                <div x-show="!search.trim() || @js(mb_strtolower($faq->question.' '.$faq->answer)).includes(search.trim().toLowerCase())"
                    class="overflow-hidden rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm">
                    <button type="button" @click="openIndex = openIndex === {{ $index }} ? null : {{ $index }}"
                        class="flex w-full items-center justify-between gap-4 px-5 py-4 text-left font-semibold text-slate-900 dark:text-white hover:bg-slate-50/80 dark:hover:bg-slate-800/60 transition">
                        <span class="text-sm sm:text-base">{{ $faq->question }}</span>
                        <svg class="h-5 w-5 shrink-0 text-brand-700 dark:text-brand-300 transition-transform duration-200"
                            :class="openIndex === {{ $index }} ? 'rotate-180' : ''"
                            fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                        </svg>
                    </button>
                    <div x-cloak x-show="openIndex === {{ $index }}" x-transition.opacity.duration.150ms class="border-t border-slate-100 dark:border-slate-800 px-5 py-4 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                        {{ $faq->answer }}
                    </div>
                </div>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 p-10 text-center text-sm text-slate-500 dark:text-slate-400">
                    Belum ada FAQ yang dipublikasikan.
                </div>
            @endforelse

            @if ($faqs->isNotEmpty())
                <div x-cloak x-show="search.trim() && filtered.length === 0" class="rounded-2xl border border-dashed border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 p-8 text-center text-sm text-slate-500 dark:text-slate-400">
                    Tidak ada pertanyaan yang cocok dengan kata kunci "<span class="font-semibold text-slate-700 dark:text-slate-200" x-text="search"></span>".
                </div>
            @endif
        </div>

        <div class="mt-10 flex flex-wrap justify-center gap-3">
            <a href="{{ route('public.monitoring.page') }}" class="inline-flex items-center gap-2 rounded-xl bg-brand-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-brand-800 transition">
                Pantau Pengajuanmu &rarr;
            </a>
            <a href="{{ route('public.dashboard') }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-5 py-2.5 text-sm font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                Kembali ke Beranda
            </a>
        </div>
    </section>
</div>
@endsection
