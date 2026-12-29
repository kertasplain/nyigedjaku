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

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-800 antialiased flex flex-col">
    <header class="sticky top-0 z-40 border-b border-slate-200/80 bg-white/95 backdrop-blur">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3.5 sm:px-6 lg:px-8">
            <a href="{{ route('public.dashboard') }}" class="flex items-center gap-3">
                @if (! empty($siteSettings['logo_url']))
                    <img src="{{ $siteSettings['logo_url'] }}" alt="Logo {{ $siteSettings['app_name'] }}" class="h-10 w-10 shrink-0 rounded-xl border border-slate-200 bg-white object-contain p-1 shadow-sm">
                @else
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-700 text-white shadow-sm">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                        </svg>
                    </div>
                @endif
                <div>
                    <p class="text-sm font-bold leading-tight text-slate-900">{{ $siteSettings['app_name'] }}</p>
                    <p class="text-xs text-slate-500">{{ $siteSettings['app_tagline'] }}</p>
                </div>
            </a>

            <nav class="hidden items-center gap-6 text-sm font-medium text-slate-600 md:flex">
                <a href="{{ route('public.dashboard') }}#kalender" class="hover:text-brand-700 transition">Kalender &amp; Ruang</a>
                <a href="{{ route('public.dashboard') }}#testimoni" class="hover:text-brand-700 transition">Testimoni</a>
                <a href="{{ route('public.dashboard') }}#faq" class="hover:text-brand-700 transition">FAQ</a>
            </nav>

            <div class="flex items-center gap-2.5">
                @auth
                    <a href="{{ route('dashboard') }}" class="inline-flex items-center rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-brand-800 transition">
                        Panel Internal
                    </a>
                @else
                    <a href="{{ route('login') }}" class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
                        Login Petugas
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <main class="flex-1">
        @yield('content')
    </main>

    <footer class="mt-16 border-t border-slate-200 bg-white">
        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="space-y-1">
                    <p class="text-sm font-bold text-slate-900">{{ $siteSettings['institution_full_name'] }}</p>
                    <p class="text-xs text-slate-500">{{ $siteSettings['address'] }}</p>
                    @if (! empty($siteSettings['operating_hours']))
                        <p class="text-xs text-slate-500">{{ $siteSettings['operating_hours'] }}</p>
                    @endif
                    <div class="flex flex-wrap gap-x-4 gap-y-1 pt-1 text-xs text-slate-500">
                        @if (! empty($siteSettings['contact_phone']))
                            <span>Telp/WA: {{ $siteSettings['contact_phone'] }}</span>
                        @endif
                        @if (! empty($siteSettings['contact_email']))
                            <span>Email: {{ $siteSettings['contact_email'] }}</span>
                        @endif
                        @if (! empty($siteSettings['app_url']))
                            <a href="{{ $siteSettings['app_url'] }}" class="text-brand-700 hover:underline">{{ $siteSettings['app_url'] }}</a>
                        @endif
                    </div>
                </div>
                <p class="text-xs text-slate-400">&copy; {{ date('Y') }} {{ $siteSettings['app_name'] }}. {{ $siteSettings['footer_note'] }}</p>
            </div>
        </div>
    </footer>
</body>
</html>
