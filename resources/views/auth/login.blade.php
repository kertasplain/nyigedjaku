<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Login Petugas — {{ $siteSettings['app_name'] }}</title>
    <link rel="icon" href="{{ $siteSettings['favicon_url'] }}">
    <link rel="shortcut icon" href="{{ $siteSettings['favicon_url'] }}">
    <link rel="apple-touch-icon" href="{{ $siteSettings['favicon_url'] }}">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gradient-to-br from-brand-950 via-brand-900 to-slate-900 font-sans antialiased flex items-center justify-center p-4">
    <div class="w-full max-w-md rounded-2xl bg-white p-8 shadow-2xl">
        <div class="mb-6 text-center">
            @if (! empty($siteSettings['logo_url']))
                <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center overflow-hidden rounded-xl border border-slate-200 bg-white shadow">
                    <img src="{{ $siteSettings['logo_url'] }}" alt="Logo {{ $siteSettings['app_name'] }}" class="h-full w-full object-contain p-1">
                </div>
            @else
                <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-xl bg-brand-700 text-white shadow">
                    <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                    </svg>
                </div>
            @endif
            <h1 class="text-xl font-bold text-slate-900">{{ $siteSettings['login_title'] }}</h1>
            @if (! empty($siteSettings['login_subtitle']))
                <p class="mt-1 text-sm text-slate-500">{{ $siteSettings['login_subtitle'] }}</p>
            @endif
        </div>

        @if ($errors->any())
            <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                    class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-600 focus:ring-brand-600">
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-slate-700">Password</label>
                <input id="password" type="password" name="password" required autocomplete="current-password"
                    class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-600 focus:ring-brand-600">
            </div>

            <div class="flex items-center justify-between">
                <label class="inline-flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="remember" class="rounded border-slate-300 text-brand-700 focus:ring-brand-600">
                    <span>Ingat saya</span>
                </label>
            </div>

            <button type="submit" class="w-full rounded-lg bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-brand-800 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 transition">
                Masuk
            </button>
        </form>

        <div class="mt-6 text-center">
            <a href="{{ route('public.dashboard') }}" class="text-sm font-medium text-brand-700 hover:text-brand-800">
                &larr; Kembali ke Halaman Publik
            </a>
        </div>
    </div>
</body>
</html>
