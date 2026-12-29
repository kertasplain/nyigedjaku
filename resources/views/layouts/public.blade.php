<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', $siteSettings['app_name'].' — '.$siteSettings['app_tagline'])</title>
    <link rel="icon" href="{{ $siteSettings['favicon_url'] }}">
    <link rel="shortcut icon" href="{{ $siteSettings['favicon_url'] }}">
    <link rel="apple-touch-icon" href="{{ $siteSettings['favicon_url'] }}">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

    <script>
        (function () {
            try {
                var saved = localStorage.getItem('dispuspa-theme');
                var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                if (saved === 'dark' || (!saved && prefersDark)) {
                    document.documentElement.classList.add('dark');
                    document.documentElement.style.colorScheme = 'dark';
                }
            } catch (e) {}
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50/70 dark:bg-slate-950 font-sans text-slate-800 dark:text-slate-100 antialiased flex flex-col transition-colors duration-150">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-lg focus:bg-brand-700 focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white focus:shadow-lg">
        Lewati ke konten utama
    </a>

    <header class="sticky top-0 z-40 border-b border-slate-200/75 dark:border-slate-800 bg-white/90 dark:bg-slate-900/90 backdrop-blur-md transition-colors duration-150" x-data="{ mobileNav: false }">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
            <a href="{{ route('public.dashboard') }}" class="flex min-w-0 items-center gap-3">
                @if (! empty($siteSettings['logo_url']))
                    <img src="{{ $siteSettings['logo_url'] }}" alt="Logo {{ $siteSettings['app_name'] }}" class="h-9 w-9 shrink-0 rounded-xl border border-slate-200/80 dark:border-slate-700 bg-white object-contain p-0.5 shadow-sm">
                @else
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-brand-700 text-white shadow-sm">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                        </svg>
                    </div>
                @endif
                <div class="min-w-0">
                    <p class="truncate text-sm font-bold leading-tight text-slate-900 dark:text-white">{{ $siteSettings['app_name'] }}</p>
                    <p class="truncate text-[11px] text-slate-500 dark:text-slate-400">{{ $siteSettings['app_tagline'] }}</p>
                </div>
            </a>

            <nav class="hidden items-center gap-1 text-sm md:flex" aria-label="Navigasi utama">
                <a href="{{ route('public.dashboard') }}" class="rounded-lg px-3 py-1.5 transition {{ request()->routeIs('public.dashboard') ? 'bg-brand-50 text-brand-700 dark:bg-brand-900/60 dark:text-brand-200 font-semibold' : 'font-medium text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white' }}">Beranda</a>
                <a href="{{ route('public.monitoring.page') }}" class="rounded-lg px-3 py-1.5 transition {{ request()->routeIs('public.monitoring.page') ? 'bg-brand-50 text-brand-700 dark:bg-brand-900/60 dark:text-brand-200 font-semibold' : 'font-medium text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white' }}">Monitoring</a>
                <a href="{{ route('public.testimonials.page') }}" class="rounded-lg px-3 py-1.5 transition {{ request()->routeIs('public.testimonials.page') ? 'bg-brand-50 text-brand-700 dark:bg-brand-900/60 dark:text-brand-200 font-semibold' : 'font-medium text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white' }}">Testimoni</a>
                <a href="{{ route('public.faqs.page') }}" class="rounded-lg px-3 py-1.5 transition {{ request()->routeIs('public.faqs.page') ? 'bg-brand-50 text-brand-700 dark:bg-brand-900/60 dark:text-brand-200 font-semibold' : 'font-medium text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white' }}">FAQ</a>
            </nav>

            <div class="flex shrink-0 items-center gap-2">
                <button type="button"
                    @click="$store.theme.toggle()"
                    :aria-label="$store.theme.dark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap'"
                    :title="$store.theme.dark ? 'Mode Terang' : 'Mode Gelap'"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-600 dark:text-amber-300 shadow-sm hover:bg-slate-50 dark:hover:bg-slate-700 transition">
                    <svg x-show="!$store.theme.dark" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.72 9.72 0 0 1 18 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 0 0 3 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 0 0 9.002-5.998Z" />
                    </svg>
                    <svg x-cloak x-show="$store.theme.dark" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591-1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z" />
                    </svg>
                </button>

                @auth
                    <a href="{{ route('dashboard') }}" class="inline-flex items-center rounded-lg bg-brand-700 px-3.5 py-2 text-xs sm:text-sm font-semibold text-white shadow-sm hover:bg-brand-800 transition">
                        Panel Internal
                    </a>
                @else
                    <a href="{{ route('login') }}" class="inline-flex items-center rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3.5 py-2 text-xs sm:text-sm font-semibold text-slate-700 dark:text-slate-200 shadow-sm hover:border-slate-300 dark:hover:border-slate-600 hover:bg-slate-50 dark:hover:bg-slate-700 transition">
                        Login Petugas
                    </a>
                @endauth

                <button type="button" @click="mobileNav = ! mobileNav" :aria-expanded="mobileNav.toString()" class="inline-flex md:hidden items-center justify-center rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 p-2 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700 transition" aria-label="Buka atau tutup menu">
                    <svg x-show="! mobileNav" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                    <svg x-cloak x-show="mobileNav" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        <nav x-cloak x-show="mobileNav" x-transition.opacity.duration.150ms class="border-t border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 px-4 py-3 md:hidden space-y-1 text-sm" aria-label="Navigasi seluler">
            <a href="{{ route('public.dashboard') }}" @click="mobileNav = false" class="block rounded-lg px-3 py-2.5 {{ request()->routeIs('public.dashboard') ? 'bg-brand-50 text-brand-700 dark:bg-brand-900/60 dark:text-brand-200 font-semibold' : 'font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800' }}">Beranda</a>
            <a href="{{ route('public.monitoring.page') }}" @click="mobileNav = false" class="block rounded-lg px-3 py-2.5 {{ request()->routeIs('public.monitoring.page') ? 'bg-brand-50 text-brand-700 dark:bg-brand-900/60 dark:text-brand-200 font-semibold' : 'font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800' }}">Monitoring</a>
            <a href="{{ route('public.testimonials.page') }}" @click="mobileNav = false" class="block rounded-lg px-3 py-2.5 {{ request()->routeIs('public.testimonials.page') ? 'bg-brand-50 text-brand-700 dark:bg-brand-900/60 dark:text-brand-200 font-semibold' : 'font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800' }}">Testimoni</a>
            <a href="{{ route('public.faqs.page') }}" @click="mobileNav = false" class="block rounded-lg px-3 py-2.5 {{ request()->routeIs('public.faqs.page') ? 'bg-brand-50 text-brand-700 dark:bg-brand-900/60 dark:text-brand-200 font-semibold' : 'font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800' }}">FAQ</a>
        </nav>
    </header>

    <main id="main-content" class="flex-1">
        @yield('content')
    </main>

    <footer class="mt-14 border-t border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 transition-colors duration-150">
        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <div class="grid gap-6 sm:grid-cols-2 sm:items-start">
                <div class="space-y-1.5">
                    <p class="text-sm font-bold text-slate-900 dark:text-white">{{ $siteSettings['institution_full_name'] }}</p>
                    <p class="text-xs leading-relaxed text-slate-500 dark:text-slate-400">{{ $siteSettings['address'] }}</p>
                    @if (! empty($siteSettings['operating_hours']))
                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ $siteSettings['operating_hours'] }}</p>
                    @endif
                    <div class="flex flex-wrap gap-x-4 gap-y-1 pt-1 text-xs text-slate-500 dark:text-slate-400">
                        @if (! empty($siteSettings['contact_phone']))
                            <span>Telp/WA: {{ $siteSettings['contact_phone'] }}</span>
                        @endif
                        @if (! empty($siteSettings['contact_email']))
                            <span>Email: {{ $siteSettings['contact_email'] }}</span>
                        @endif
                        @if (! empty($siteSettings['app_url']))
                            <a href="{{ $siteSettings['app_url'] }}" class="text-brand-700 dark:text-brand-300 hover:underline">{{ $siteSettings['app_url'] }}</a>
                        @endif
                    </div>
                </div>

                <div class="flex flex-col gap-3 sm:items-end">
                    <button type="button" onclick="window.scrollTo({ top: 0, behavior: 'smooth' })"
                        class="inline-flex items-center gap-1.5 self-start sm:self-end rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:border-slate-300 dark:hover:border-slate-600 hover:bg-white dark:hover:bg-slate-700 transition shadow-sm">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 15.75 12 8.25l7.5 7.5" />
                        </svg>
                        <span>Kembali ke Atas</span>
                    </button>
                    <p class="text-xs text-slate-400 dark:text-slate-500 sm:text-right">&copy; {{ date('Y') }} {{ $siteSettings['app_name'] }}. {{ $siteSettings['footer_note'] }}</p>
                </div>
            </div>
        </div>
    </footer>
</body>
</html>
