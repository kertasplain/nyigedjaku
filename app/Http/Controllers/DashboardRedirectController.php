<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardRedirectController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('public.dashboard');
        }

        if ($user->hasRole('superadmin')) {
            return redirect()->route('admin.dashboard');
        }

        if ($user->canVerifyBookings() || $user->hasPermissionSafely('bookings.view')) {
            return redirect()->route('admin.bookings.index');
        }

        if ($user->canVerifyVisits() || $user->hasRole('kabid_perpustakaan') || $user->hasPermissionSafely('visits.view')) {
            return redirect()->route('admin.visits.index');
        }

        if ($user->hasRole('petugas_lapangan') || $user->hasPermissionSafely('attendance.record')) {
            return redirect()->route('pencatatan.index');
        }

        if ($user->hasPermissionSafely('reports.view')) {
            return redirect()->route('admin.reports.index');
        }

        if ($user->hasRole('cs') || $user->hasPermissionSafely('submission_links.manage')) {
            return redirect()->route('admin.submission-links.index');
        }

        return redirect()->route('public.dashboard');
    }
}
