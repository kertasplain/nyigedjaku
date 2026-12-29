<?php

namespace App\Console\Commands;

use App\Models\NotificationLog;
use App\Models\RoomBooking;
use App\Models\VisitSchedule;
use App\Services\WhatsAppService;
use Illuminate\Console\Command;

class SendH1RemindersCommand extends Command
{
    protected $signature = 'dispuspa:send-h1-reminders';

    protected $description = 'Kirim pengingat WhatsApp H-1 untuk jadwal kunjungan dan peminjaman gedung yang sudah disetujui.';

    public function handle(WhatsAppService $whatsAppService): int
    {
        $tomorrow = now()->addDay()->toDateString();
        $dispatched = 0;

        $bookings = RoomBooking::query()
            ->with('room')
            ->approved()
            ->whereDate('booking_date', $tomorrow)
            ->get();

        foreach ($bookings as $booking) {
            $alreadySent = NotificationLog::query()
                ->where('notifiable_type', RoomBooking::class)
                ->where('notifiable_id', $booking->id)
                ->where('event', NotificationLog::EVENT_REMINDER_H1)
                ->exists();

            if ($alreadySent) {
                continue;
            }

            $whatsAppService->dispatchNotification($booking, NotificationLog::EVENT_REMINDER_H1);
            $dispatched++;
        }

        $visits = VisitSchedule::query()
            ->approved()
            ->whereDate('visit_date', $tomorrow)
            ->get();

        foreach ($visits as $visit) {
            $alreadySent = NotificationLog::query()
                ->where('notifiable_type', VisitSchedule::class)
                ->where('notifiable_id', $visit->id)
                ->where('event', NotificationLog::EVENT_REMINDER_H1)
                ->exists();

            if ($alreadySent) {
                continue;
            }

            $whatsAppService->dispatchNotification($visit, NotificationLog::EVENT_REMINDER_H1);
            $dispatched++;
        }

        $this->info("Berhasil menjadwalkan {$dispatched} pengingat H-1 untuk tanggal {$tomorrow}.");

        return self::SUCCESS;
    }
}
