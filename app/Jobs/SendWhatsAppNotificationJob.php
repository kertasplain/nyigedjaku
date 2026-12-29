<?php

namespace App\Jobs;

use App\Models\NotificationLog;
use App\Services\WhatsAppService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendWhatsAppNotificationJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var array<int, int>
     */
    public array $backoff = [30, 120, 300];

    public function __construct(public readonly int $notificationLogId) {}

    public function handle(WhatsAppService $whatsAppService): void
    {
        $log = NotificationLog::query()->find($this->notificationLogId);

        if (! $log || $log->status === NotificationLog::STATUS_SENT) {
            return;
        }

        $whatsAppService->sendLog($log);
    }
}
