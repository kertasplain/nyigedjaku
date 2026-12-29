<?php

namespace App\Jobs;

use App\Models\NotificationLog;
use App\Services\WhatsAppService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;

class SendWhatsAppNotificationJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var array<int, int>
     */
    public array $backoff = [60, 180, 600];

    public function __construct(public readonly int $notificationLogId) {}

    /**
     * Ensure only one WhatsApp message is dispatched to GOWA at a time to reduce suspend risk.
     *
     * @return array<int, object>
     */
    public function middleware(): array
    {
        $releaseAfter = max(5, (int) config('services.whatsapp.min_delay_seconds', 8));

        return [
            (new WithoutOverlapping('whatsapp-gowa-sender'))->releaseAfter($releaseAfter),
        ];
    }

    public function handle(WhatsAppService $whatsAppService): void
    {
        $log = NotificationLog::query()->find($this->notificationLogId);

        if (! $log || $log->status === NotificationLog::STATUS_SENT) {
            return;
        }

        $whatsAppService->sendLog($log);
    }
}
