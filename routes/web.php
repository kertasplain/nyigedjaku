<?php

use App\Http\Controllers\Admin\BlackoutDateController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\FaqController;
use App\Http\Controllers\Admin\NotificationLogController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\RoomBookingController;
use App\Http\Controllers\Admin\RoomController;
use App\Http\Controllers\Admin\SiteSettingController;
use App\Http\Controllers\Admin\StaffUserController;
use App\Http\Controllers\Admin\SubmissionLinkController;
use App\Http\Controllers\Admin\TestimonialController;
use App\Http\Controllers\Admin\VisitScheduleController;
use App\Http\Controllers\BrandingController;
use App\Http\Controllers\DashboardRedirectController;
use App\Http\Controllers\Pencatatan\AttendanceController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicCalendarController;
use App\Http\Controllers\PublicDashboardController;
use App\Http\Controllers\PublicFaqController;
use App\Http\Controllers\PublicMonitoringController;
use App\Http\Controllers\PublicSubmissionController;
use App\Http\Controllers\PublicTestimonialController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes (Tanpa Login)
|--------------------------------------------------------------------------
*/
Route::get('/', [PublicDashboardController::class, 'index'])->name('public.dashboard');
Route::get('/branding/logo', [BrandingController::class, 'logo'])->name('branding.logo');
Route::get('/favicon.ico', [BrandingController::class, 'favicon'])->name('branding.favicon');
Route::get('/ruangan/{room}/gambar', [BrandingController::class, 'roomImage'])->name('public.rooms.image');
Route::get('/kalender/kunjungan', [PublicCalendarController::class, 'visits'])->name('public.calendar.visits');
Route::get('/kalender/peminjaman', [PublicCalendarController::class, 'bookings'])->name('public.calendar.bookings');
Route::get('/monitoring', [PublicMonitoringController::class, 'page'])->name('public.monitoring.page');
Route::get('/monitoring/pengajuan', [PublicMonitoringController::class, 'index'])->name('public.monitoring.index');
Route::get('/testimoni', [PublicTestimonialController::class, 'index'])->name('public.testimonials.page');
Route::get('/faq', [PublicFaqController::class, 'index'])->name('public.faqs.page');
Route::post('/pengajuan/kirim-link', [PublicSubmissionController::class, 'requestLink'])->middleware('throttle:6,1')->name('public.submission.request-link');
Route::get('/formulir/{token}', [PublicSubmissionController::class, 'showForm'])->name('public.submission.form');
Route::post('/formulir/{token}', [PublicSubmissionController::class, 'submitForm'])->name('public.submission.token.store');
Route::get('/formulir/{token}/selesai', [PublicSubmissionController::class, 'success'])->name('public.submission.success');

/*
|--------------------------------------------------------------------------
| Authenticated Redirect Dashboard
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', DashboardRedirectController::class)->name('dashboard');
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
});

/*
|--------------------------------------------------------------------------
| Panel Internal (/admin/*)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->group(function () {
    // Daftar & lihat surat peminjaman gedung: Superadmin, Kasubbag Umpeg, atau role berizin bookings.view
    Route::middleware(['auth', 'active', 'role_or_permission:superadmin|kasubbag_umpeg|bookings.view'])->group(function () {
        Route::get('bookings', [RoomBookingController::class, 'index'])->name('bookings.index');
        Route::get('bookings/{booking}/letter', [RoomBookingController::class, 'downloadLetter'])->name('bookings.letter');
    });

    // Verifikasi peminjaman gedung: Kasubbag Umpeg atau role berizin bookings.verify
    Route::middleware(['auth', 'active', 'role_or_permission:kasubbag_umpeg|bookings.verify'])->group(function () {
        Route::patch('bookings/{booking}/status', [RoomBookingController::class, 'updateStatus'])->name('bookings.status');
    });

    // Daftar & lihat surat kunjungan: Superadmin, Petugas Layanan, Kabid Perpustakaan (hanya disetujui), atau role berizin visits.view
    Route::middleware(['auth', 'active', 'role_or_permission:superadmin|petugas_layanan|kabid_perpustakaan|visits.view'])->group(function () {
        Route::get('visits', [VisitScheduleController::class, 'index'])->name('visits.index');
        Route::get('visits/{visit}/letter', [VisitScheduleController::class, 'downloadLetter'])->name('visits.letter');
    });

    // Verifikasi jadwal kunjungan: Petugas Layanan atau role berizin visits.verify (bukan Kabid Perpustakaan / Superadmin)
    Route::middleware(['auth', 'active', 'role_or_permission:petugas_layanan|visits.verify'])->group(function () {
        Route::patch('visits/{visit}/status', [VisitScheduleController::class, 'updateStatus'])->name('visits.status');
    });

    // Laporan & Rekap: Superadmin atau role berizin reports.view
    Route::middleware(['auth', 'active', 'role_or_permission:superadmin|reports.view'])->group(function () {
        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    });

    // Link formulir pengajuan khusus petugas & CS (bukan Kabid Perpustakaan read-only — dicek juga di controller)
    Route::middleware(['auth', 'active', 'role_or_permission:superadmin|cs|kasubbag_umpeg|petugas_layanan|petugas_lapangan|submission_links.manage|bookings.view|bookings.verify|visits.view|visits.verify|attendance.record'])->group(function () {
        Route::get('submission-links', [SubmissionLinkController::class, 'index'])->name('submission-links.index');
        Route::post('submission-links', [SubmissionLinkController::class, 'store'])->name('submission-links.store');
        Route::post('submission-links/{submissionLink}/send-wa', [SubmissionLinkController::class, 'sendViaGowa'])->name('submission-links.send-wa');
        Route::delete('submission-links/{submissionLink}', [SubmissionLinkController::class, 'destroy'])->name('submission-links.destroy');
    });

    // Pengelolaan master data, CRUD, konten, role, akun petugas, & log WA: khusus Superadmin
    Route::middleware(['auth', 'active', 'role:superadmin'])->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

        Route::resource('rooms', RoomController::class)->except(['show']);
        Route::resource('bookings', RoomBookingController::class)->except(['index', 'show']);
        Route::resource('visits', VisitScheduleController::class)->except(['index', 'show']);

        Route::post('blackout-dates/sync-holidays', [BlackoutDateController::class, 'syncHolidays'])->name('blackout-dates.sync-holidays');
        Route::resource('blackout-dates', BlackoutDateController::class)->except(['show']);
        Route::resource('testimonials', TestimonialController::class)->except(['show']);
        Route::resource('faqs', FaqController::class)->except(['show']);
        Route::resource('roles', RoleController::class)->except(['show']);
        Route::resource('petugas', StaffUserController::class)
            ->parameters(['petugas' => 'petugas'])
            ->except(['show']);

        Route::get('notifications', [NotificationLogController::class, 'index'])->name('notifications.index');
        Route::put('notifications/webhook-keywords', [NotificationLogController::class, 'updateWebhookKeywords'])->name('notifications.webhook-keywords.update');
        Route::post('notifications/test', [NotificationLogController::class, 'sendTest'])->name('notifications.test');
        Route::post('notifications/{notification}/retry', [NotificationLogController::class, 'retry'])->name('notifications.retry');

        Route::get('settings', [SiteSettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SiteSettingController::class, 'update'])->name('settings.update');
    });
});

/*
|--------------------------------------------------------------------------
| Pencatatan Lapangan (/pencatatan/*) — Superadmin, Petugas Lapangan, atau role berizin attendance.record
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active', 'role_or_permission:superadmin|petugas_lapangan|attendance.record'])
    ->prefix('pencatatan')
    ->name('pencatatan.')
    ->group(function () {
        Route::get('/', [AttendanceController::class, 'index'])->name('index');
        Route::patch('bookings/{booking}', [AttendanceController::class, 'updateBooking'])->name('bookings.update');
        Route::patch('visits/{visit}', [AttendanceController::class, 'updateVisit'])->name('visits.update');
    });
