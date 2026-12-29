<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Panel Internal') — {{ $siteSettings['app_name'] }}</title>
    <link rel="icon" href="{{ $siteSettings['favicon_url'] }}">
    <link rel="shortcut icon" href="{{ $siteSettings['favicon_url'] }}">
    <link rel="apple-touch-icon" href="{{ $siteSettings['favicon_url'] }}">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 font-sans text-slate-800 antialiased" x-data="{ sidebarOpen: false }">
    <div class="flex min-h-screen">
        <!-- Mobile backdrop -->
        <div x-cloak x-show="sidebarOpen" @click="sidebarOpen = false" class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden"></div>

        <!-- Sidebar -->
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'" class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col bg-brand-950 text-slate-200 transition-transform duration-200 lg:static lg:translate-x-0">
            <div class="flex h-16 items-center gap-3 border-b border-white/10 px-5">
                @if (! empty($siteSettings['logo_url']))
                    <img src="{{ $siteSettings['logo_url'] }}" alt="Logo {{ $siteSettings['app_name'] }}" class="h-9 w-9 shrink-0 rounded-lg bg-white object-contain p-0.5">
                @else
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-brand-600 text-white font-bold">
                        {{ mb_strtoupper(mb_substr((string) $siteSettings['app_name'], 0, 1)) }}
                    </div>
                @endif
                <div class="min-w-0">
                    <p class="truncate text-sm font-bold text-white">{{ $siteSettings['app_name'] }}</p>
                    <p class="truncate text-[11px] text-brand-200">
                        {{ auth()->user()->roleLabel() }}
                    </p>
                </div>
            </div>

            <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1 text-sm">
                @role('superadmin')
                    <p class="px-3 pb-1 pt-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Utama</p>
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 font-medium transition {{ request()->routeIs('admin.dashboard') ? 'bg-brand-700 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                        <span>Dashboard Admin</span>
                    </a>
                    <a href="{{ route('admin.bookings.index') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 font-medium transition {{ request()->routeIs('admin.bookings.*') ? 'bg-brand-700 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                        <span>Peminjaman Gedung</span>
                    </a>
                    <a href="{{ route('admin.visits.index') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 font-medium transition {{ request()->routeIs('admin.visits.*') ? 'bg-brand-700 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                        <span>Jadwal Kunjungan</span>
                    </a>

                    <p class="px-3 pb-1 pt-4 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Master &amp; Konten</p>
                    <a href="{{ route('admin.rooms.index') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 font-medium transition {{ request()->routeIs('admin.rooms.*') ? 'bg-brand-700 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                        <span>Ruangan / Gedung</span>
                    </a>
                    <a href="{{ route('admin.blackout-dates.index') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 font-medium transition {{ request()->routeIs('admin.blackout-dates.*') ? 'bg-brand-700 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                        <span>Tanggal Tutup</span>
                    </a>
                    <a href="{{ route('admin.testimonials.index') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 font-medium transition {{ request()->routeIs('admin.testimonials.*') ? 'bg-brand-700 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                        <span>Testimoni</span>
                    </a>
                    <a href="{{ route('admin.faqs.index') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 font-medium transition {{ request()->routeIs('admin.faqs.*') ? 'bg-brand-700 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                        <span>FAQ</span>
                    </a>

                    <p class="px-3 pb-1 pt-4 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Sistem</p>
                    <a href="{{ route('admin.petugas.index') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 font-medium transition {{ request()->routeIs('admin.petugas.*') ? 'bg-brand-700 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                        <span>Akun Petugas</span>
                    </a>
                    <a href="{{ route('admin.notifications.index') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 font-medium transition {{ request()->routeIs('admin.notifications.*') ? 'bg-brand-700 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                        <span>Log Notifikasi WA</span>
                    </a>
                    <a href="{{ route('admin.reports.index') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 font-medium transition {{ request()->routeIs('admin.reports.*') ? 'bg-brand-700 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                        <span>Laporan &amp; Rekap</span>
                    </a>
                    <a href="{{ route('admin.settings.edit') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 font-medium transition {{ request()->routeIs('admin.settings.*') ? 'bg-brand-700 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                        <span>Pengaturan Website</span>
                    </a>
                @endrole

                @role('kasubbag_umpeg')
                    <p class="px-3 pb-1 pt-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Verifikasi</p>
                    <a href="{{ route('admin.bookings.index') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 font-medium transition {{ request()->routeIs('admin.bookings.*') ? 'bg-brand-700 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                        <span>Verifikasi Peminjaman</span>
                    </a>
                @endrole

                @role('kabid_perpustakaan')
                    <p class="px-3 pb-1 pt-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Verifikasi</p>
                    <a href="{{ route('admin.visits.index') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 font-medium transition {{ request()->routeIs('admin.visits.*') ? 'bg-brand-700 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                        <span>Verifikasi Kunjungan</span>
                    </a>
                @endrole

                <p class="px-3 pb-1 pt-4 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Operasional</p>
                @hasanyrole('superadmin|petugas_lapangan')
                    <a href="{{ route('pencatatan.index') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 font-medium transition {{ request()->routeIs('pencatatan.*') ? 'bg-brand-700 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                        <span>Pencatatan Lapangan</span>
                    </a>
                @endhasanyrole
                <a href="{{ route('public.dashboard') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 font-medium text-slate-300 hover:bg-white/10 hover:text-white transition">
                    <span>Halaman Publik &nearr;</span>
                </a>
            </nav>

            <div class="border-t border-white/10 p-3">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full rounded-lg bg-white/10 px-3 py-2 text-left text-sm font-medium text-slate-200 hover:bg-rose-600 hover:text-white transition">
                        Keluar
                    </button>
                </form>
            </div>
        </aside>

        <!-- Main content -->
        <div class="flex flex-1 flex-col min-w-0">
            <header class="sticky top-0 z-20 flex h-16 items-center justify-between border-b border-slate-200 bg-white px-4 sm:px-6 lg:px-8">
                <div class="flex items-center gap-3">
                    <button type="button" @click="sidebarOpen = true" class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                        </svg>
                    </button>
                    <h1 class="text-lg font-bold text-slate-900 truncate">@yield('header', 'Panel Internal')</h1>
                </div>
                <div class="flex items-center gap-3 text-sm">
                    <span class="hidden sm:inline text-slate-600">{{ auth()->user()->name }}</span>
                    <span class="inline-flex items-center rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-semibold text-brand-700 ring-1 ring-inset ring-brand-600/20">
                        {{ auth()->user()->roleLabel() }}
                    </span>
                </div>
            </header>

            <main class="flex-1 p-4 sm:p-6 lg:p-8">
                @if (session('success'))
                    <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                        {{ session('success') }}
                    </div>
                @endif

                @if (session('error'))
                    <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                        {{ session('error') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                        <p class="font-semibold mb-1">Terjadi kesalahan validasi:</p>
                        <ul class="list-disc pl-5 space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
