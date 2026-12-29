<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardRedirectController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user?->hasRole('superadmin')) {
            return redirect()->route('admin.dashboard');
        }

        if ($user?->hasRole('satpam')) {
            return redirect()->route('pencatatan.index');
        }

        return redirect()->route('public.dashboard');
    }
}
