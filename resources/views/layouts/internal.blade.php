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
<body class="min-h-screen bg-slate-50 dark:bg-slate-950 font-sans text-slate-800 dark:text-slate-100 antialiased transition-colors duration-150" x-data="{ sidebarOpen: false }">
    <div class="flex min-h-screen">
        <!-- Mobile backdrop -->
        <div x-cloak x-show="sidebarOpen" x-transition.opacity.duration.150ms @click="sidebarOpen = false" class="fixed inset-0 z-30 bg-slate-900/45 backdrop-blur-[1px] lg:hidden"></div>

        <!-- Sidebar -->
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'" class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col bg-brand-950 text-slate-200 transition-transform duration-200 lg:static lg:translate-x-0">
            <div class="flex h-16 items-center justify-between gap-2 border-b border-white/10 px-5">
                <div class="flex min-w-0 items-center gap-3">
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
                <button type="button" @click="sidebarOpen = false" class="rounded-lg p-1 text-slate-300 hover:bg-white/10 hover:text-white lg:hidden" aria-label="Tutup menu">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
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
                    <a href="{{ route('admin.roles.index') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 font-medium transition {{ request()->routeIs('admin.roles.*') ? 'bg-brand-700 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                        <span>Manajemen Role</span>
                    </a>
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
                @else
                    @php
                        $currentUser = auth()->user();
                        $showBookingsLink = $currentUser->canVerifyBookings() || $currentUser->hasPermissionSafely('bookings.view');
                        $showVisitsLink = $currentUser->canVerifyVisits() || $currentUser->hasRole('kabid_perpustakaan') || $currentUser->hasPermissionSafely('visits.view');
                        $showReportsLink = $currentUser->hasPermissionSafely('reports.view');
                    @endphp
                    @if ($showBookingsLink || $showVisitsLink || $showReportsLink)
                        <p class="px-3 pb-1 pt-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Layanan</p>
                        @if ($showBookingsLink)
                            <a href="{{ route('admin.bookings.index') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 font-medium transition {{ request()->routeIs('admin.bookings.*') ? 'bg-brand-700 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                                <span>{{ $currentUser->canVerifyBookings() ? 'Verifikasi Peminjaman' : 'Peminjaman Gedung' }}</span>
                            </a>
                        @endif
                        @if ($showVisitsLink)
                            <a href="{{ route('admin.visits.index') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 font-medium transition {{ request()->routeIs('admin.visits.*') ? 'bg-brand-700 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                                <span>{{ $currentUser->canVerifyVisits() ? 'Verifikasi Kunjungan' : ($currentUser->isVisitReceiverOnly() ? 'Kunjungan Diterima' : 'Jadwal Kunjungan') }}</span>
                            </a>
                        @endif
                        @if ($showReportsLink)
                            <a href="{{ route('admin.reports.index') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 font-medium transition {{ request()->routeIs('admin.reports.*') ? 'bg-brand-700 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                                <span>Laporan &amp; Rekap</span>
                            </a>
                        @endif
                    @endif
                @endrole

                <p class="px-3 pb-1 pt-4 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Operasional</p>
                @if (auth()->user()->hasAnyRole(['superadmin', 'petugas_lapangan']) || auth()->user()->hasPermissionSafely('attendance.record'))
                    <a href="{{ route('pencatatan.index') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 font-medium transition {{ request()->routeIs('pencatatan.*') ? 'bg-brand-700 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                        <span>Pencatatan Lapangan</span>
                    </a>
                @endif
                @if (auth()->user()->canGenerateSubmissionLinks())
                    <a href="{{ route('admin.submission-links.index') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 font-medium transition {{ request()->routeIs('admin.submission-links.*') ? 'bg-brand-700 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                        <span>Link Formulir</span>
                    </a>
                @endif
                <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 font-medium transition {{ request()->routeIs('profile.*') ? 'bg-brand-700 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                    <span>Profil &amp; Password</span>
                </a>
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
            <header class="sticky top-0 z-20 flex h-16 items-center justify-between border-b border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 px-4 sm:px-6 lg:px-8 transition-colors duration-150">
                <div class="flex items-center gap-3">
                    <button type="button" @click="sidebarOpen = true" class="rounded-lg p-2 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 lg:hidden">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                        </svg>
                    </button>
                    <h1 class="text-lg font-bold text-slate-900 dark:text-white truncate">@yield('header', 'Panel Internal')</h1>
                </div>
                <div class="flex items-center gap-2.5 sm:gap-3 text-sm">
                    <button type="button"
                        @click="$store.theme.toggle()"
                        :aria-label="$store.theme.dark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap'"
                        :title="$store.theme.dark ? 'Mode Terang' : 'Mode Gelap'"
                        class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-600 dark:text-amber-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition">
                        <svg x-show="!$store.theme.dark" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.72 9.72 0 0 1 18 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 0 0 3 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 0 0 9.002-5.998Z" />
                        </svg>
                        <svg x-cloak x-show="$store.theme.dark" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591-1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z" />
                        </svg>
                    </button>
                    <a href="{{ route('profile.edit') }}" class="hidden sm:inline text-slate-600 dark:text-slate-300 hover:text-brand-700 dark:hover:text-brand-300 transition">{{ auth()->user()->name }}</a>
                    <span class="inline-flex items-center rounded-full bg-brand-50 dark:bg-brand-900/60 px-2.5 py-0.5 text-xs font-semibold text-brand-700 dark:text-brand-200 ring-1 ring-inset ring-brand-600/20 dark:ring-brand-500/30">
                        {{ auth()->user()->roleLabel() }}
                    </span>
                </div>
            </header>

            <main class="internal-main flex-1 p-4 sm:p-6 lg:p-8">
                @if (session('success'))
                    <div x-data="{ show: true }" x-show="show" x-transition.opacity.duration.150ms class="mb-5 flex items-start justify-between gap-3 rounded-xl border border-emerald-200 dark:border-emerald-800/70 bg-emerald-50 dark:bg-emerald-950/50 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-200">
                        <span>{{ session('success') }}</span>
                        <button type="button" @click="show = false" class="rounded p-0.5 text-emerald-600 dark:text-emerald-400 hover:bg-emerald-100 dark:hover:bg-emerald-900/60 hover:text-emerald-900 dark:hover:text-emerald-100" aria-label="Tutup notifikasi">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                @endif

                @if (session('error'))
                    <div x-data="{ show: true }" x-show="show" x-transition.opacity.duration.150ms class="mb-5 flex items-start justify-between gap-3 rounded-xl border border-rose-200 dark:border-rose-800/70 bg-rose-50 dark:bg-rose-950/50 px-4 py-3 text-sm text-rose-800 dark:text-rose-200">
                        <span>{{ session('error') }}</span>
                        <button type="button" @click="show = false" class="rounded p-0.5 text-rose-600 dark:text-rose-400 hover:bg-rose-100 dark:hover:bg-rose-900/60 hover:text-rose-900 dark:hover:text-rose-100" aria-label="Tutup notifikasi">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-5 rounded-xl border border-rose-200 dark:border-rose-800/70 bg-rose-50 dark:bg-rose-950/50 px-4 py-3 text-sm text-rose-800 dark:text-rose-200">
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

    <!-- Reusable Letter Preview Modal -->
    <div x-data="{
        isOpen: false,
        loading: false,
        url: '',
        downloadUrl: '',
        title: '',
        subtitle: '',
        isPdf: false,
        open(detail) {
            this.url = detail.url || '';
            this.downloadUrl = detail.downloadUrl || this.url;
            this.title = detail.title || 'Preview Surat Permohonan';
            this.subtitle = detail.subtitle || '';
            this.isPdf = Boolean(detail.isPdf);
            this.loading = true;
            this.isOpen = true;
        },
        close() {
            this.isOpen = false;
            this.url = '';
            this.downloadUrl = '';
            this.loading = false;
        },
    }"
    @open-letter-preview.window="open($event.detail)"
    @keydown.escape.window="if (isOpen) close()"
    x-cloak
    x-show="isOpen"
    x-transition.opacity.duration.150ms
    @click.self="close()"
    class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 dark:bg-slate-950/75 backdrop-blur-[2px] p-3 sm:p-6">
        <div class="flex h-[88vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-2xl">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 dark:border-slate-800 px-5 py-3.5">
                <div class="min-w-0 flex-1">
                    <h3 class="truncate text-sm sm:text-base font-bold text-slate-900 dark:text-white" x-text="title"></h3>
                    <p x-show="subtitle" class="truncate text-xs text-slate-500 dark:text-slate-400" x-text="subtitle"></p>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <a :href="url" target="_blank" rel="noopener"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-1.5 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-white dark:hover:bg-slate-700 transition">
                        Buka Tab Baru &nearr;
                    </a>
                    <a :href="downloadUrl"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-brand-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-brand-800 transition">
                        Unduh
                    </a>
                    <button type="button" @click="close()" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-700 dark:hover:text-slate-200 transition" aria-label="Tutup preview">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>

            <div class="relative flex-1 min-h-0 overflow-auto bg-slate-100/80 dark:bg-slate-950 p-3 sm:p-4">
                <div x-show="loading" class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                    <svg class="h-6 w-6 animate-spin text-brand-600 dark:text-brand-400" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    <span>Memuat surat permohonan...</span>
                </div>

                <template x-if="isOpen && isPdf">
                    <iframe :src="url" x-on:load="loading = false" class="relative h-full w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white"></iframe>
                </template>

                <template x-if="isOpen && !isPdf">
                    <div class="relative flex min-h-full items-center justify-center">
                        <img :src="url" :alt="title" x-on:load="loading = false" x-on:error="loading = false" class="max-h-full max-w-full rounded-lg object-contain shadow-sm">
                    </div>
                </template>
            </div>
        </div>
    </div>

    <!-- Reusable Rejection Note Modal -->
    <div x-data="{
        isOpen: false,
        action: '',
        title: 'Tolak Pengajuan',
        subtitle: '',
        reason: '',
        submitting: false,
        open(detail) {
            this.action = detail.action || '';
            this.title = detail.title || 'Tolak Pengajuan';
            this.subtitle = detail.subtitle || '';
            this.reason = '';
            this.submitting = false;
            this.isOpen = true;
            this.$nextTick(() => this.$refs.reasonInput?.focus());
        },
        close() {
            this.isOpen = false;
            this.action = '';
            this.reason = '';
            this.submitting = false;
        },
    }"
    @open-reject-modal.window="open($event.detail)"
    @keydown.escape.window="if (isOpen) close()"
    x-cloak
    x-show="isOpen"
    x-transition.opacity.duration.150ms
    @click.self="close()"
    class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 dark:bg-slate-950/75 backdrop-blur-[2px] p-4">
        <div class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-2xl">
            <div class="flex items-start justify-between gap-3 border-b border-slate-200 dark:border-slate-800 px-5 py-4">
                <div class="min-w-0">
                    <h3 class="text-base font-bold text-slate-900 dark:text-white" x-text="title"></h3>
                    <p x-show="subtitle" class="mt-0.5 text-xs text-slate-500 dark:text-slate-400" x-text="subtitle"></p>
                </div>
                <button type="button" @click="close()" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-700 dark:hover:text-slate-200 transition" aria-label="Tutup">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form method="POST" :action="action" class="space-y-4 p-5" @submit="submitting = true">
                @csrf
                @method('PATCH')
                <input type="hidden" name="status" value="rejected">

                <div>
                    <label for="reject-reason-input" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Catatan Penolakan *</label>
                    <textarea id="reject-reason-input" x-ref="reasonInput" name="rejection_reason" x-model="reason" rows="3" maxlength="1000" required
                        placeholder="Tuliskan alasan penolakan agar dapat diketahui pemohon..."
                        class="mt-1.5 w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-sm focus:border-rose-500 focus:ring-rose-500"></textarea>
                    <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">Catatan ini akan dikirimkan ke pemohon via WhatsApp dan ditampilkan pada halaman monitoring.</p>
                </div>

                <div class="flex justify-end gap-2 pt-1">
                    <button type="button" @click="close()" class="rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-4 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition">Batal</button>
                    <button type="submit" :disabled="submitting" class="rounded-lg bg-rose-600 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-700 disabled:opacity-60 transition">
                        <span x-show="!submitting">Konfirmasi Tolak</span>
                        <span x-cloak x-show="submitting">Memproses...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
