<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendWhatsAppNotificationJob;
use App\Models\NotificationLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationLogController extends Controller
{
    public function index(Request $request): View
    {
        $logs = NotificationLog::query()
            ->when($request->filled('status'), fn ($q) => $q->where('status', (string) $request->query('status')))
            ->when($request->filled('event'), fn ($q) => $q->where('event', (string) $request->query('event')))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.notifications.index', compact('logs'));
    }

    public function retry(NotificationLog $notification): RedirectResponse
    {
        if ($notification->status === NotificationLog::STATUS_SENT) {
            return back()->with('error', 'Notifikasi ini sudah berhasil terkirim.');
        }

        $notification->update([
            'status' => NotificationLog::STATUS_PENDING,
            'response_body' => null,
        ]);

        SendWhatsAppNotificationJob::dispatch($notification->id);

        return back()->with('success', 'Notifikasi WhatsApp telah dimasukkan kembali ke antrian.');
    }
}
