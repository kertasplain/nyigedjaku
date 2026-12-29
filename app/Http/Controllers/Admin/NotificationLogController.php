<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SendTestWhatsAppRequest;
use App\Jobs\SendWhatsAppNotificationJob;
use App\Models\NotificationLog;
use App\Services\SiteSettingService;
use App\Services\WhatsAppService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationLogController extends Controller
{
    public function index(Request $request, WhatsAppService $whatsAppService, SiteSettingService $siteSettingService): View
    {
        $logs = NotificationLog::query()
            ->when($request->filled('status'), fn ($q) => $q->where('status', (string) $request->query('status')))
            ->when($request->filled('event'), fn ($q) => $q->where('event', (string) $request->query('event')))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $gateway = [
            'enabled' => (bool) config('services.whatsapp.enabled'),
            'driver' => strtoupper((string) config('services.whatsapp.driver', 'gowa')),
            'endpoint' => $whatsAppService->resolveEndpoint(),
            'device_id' => (string) config('services.whatsapp.device_id'),
            'admin_phone' => (string) config('services.whatsapp.admin_phone'),
            'has_basic_auth' => (string) config('services.whatsapp.basic_auth_user') !== '',
            'min_delay' => max(1, (int) config('services.whatsapp.min_delay_seconds', 8)),
            'max_delay' => max(1, (int) config('services.whatsapp.max_delay_seconds', 15)),
            'rate_limit' => max(1, (int) config('services.whatsapp.rate_limit_per_minute', 5)),
            'webhook_url' => route('webhooks.gowa'),
            'webhook_has_secret' => (string) config('services.whatsapp.webhook_secret') !== '',
            'webhook_keywords' => $siteSettingService->getWebhookKeywords(),
            'admin_count' => count($whatsAppService->getAdminRecipients()),
            'booking_verifier_count' => count($whatsAppService->getBookingVerifierRecipients()),
            'visit_verifier_count' => count($whatsAppService->getVisitVerifierRecipients()),
            'kabid_count' => count($whatsAppService->getKabidPerpustakaanRecipients()),
            'officer_count' => count($whatsAppService->getFieldOfficerRecipients()),
        ];

        return view('admin.notifications.index', compact('logs', 'gateway'));
    }

    public function updateWebhookKeywords(Request $request, SiteSettingService $siteSettingService): RedirectResponse
    {
        $validated = $request->validate([
            'webhook_keywords' => ['required', 'string', 'max:1000'],
        ], [
            'webhook_keywords.required' => 'Kata kunci webhook wajib diisi.',
            'webhook_keywords.max' => 'Kata kunci webhook maksimal 1000 karakter.',
        ]);

        $normalized = SiteSettingService::normalizeWebhookKeywords((string) $validated['webhook_keywords']);

        if ($normalized === '') {
            return back()
                ->withInput()
                ->withErrors(['webhook_keywords' => 'Minimal harus ada 1 kata kunci webhook yang valid.']);
        }

        $siteSettingService->update([
            'wa_webhook_keywords' => $normalized,
        ]);

        return back()->with('success', 'Kata kunci webhook auto-link GOWA berhasil diperbarui.');
    }

    public function sendTest(SendTestWhatsAppRequest $request, WhatsAppService $whatsAppService): RedirectResponse
    {
        $validated = $request->validated();
        $appName = (string) app(SiteSettingService::class)->get('app_name', 'DISPUSPA Kabupaten Magelang');
        $message = trim((string) ($validated['message'] ?? ''));

        if ($message === '') {
            $message = "Tes koneksi GOWA dari {$appName} pada ".now()->format('d/m/Y H:i:s').' WIB.';
        }

        $result = $whatsAppService->sendTestMessage(
            (string) $validated['phone'],
            $message,
            $request->user(),
        );

        if ($result['ok']) {
            return back()->with('success', 'Pesan tes WhatsApp berhasil dikirim melalui gateway.');
        }

        $detail = $result['response'] !== '' ? " ({$result['response']})" : '';

        return back()->with('error', "Gagal mengirim pesan tes WhatsApp{$detail}");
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
