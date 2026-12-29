<?php

namespace App\Services;

use App\Jobs\SendWhatsAppNotificationJob;
use App\Models\NotificationLog;
use App\Models\RoomBooking;
use App\Models\VisitSchedule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Http;
use Throwable;

class WhatsAppService
{
    public function normalizePhone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';

        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62'.$digits;
        }

        return $digits;
    }

    public function buildMessage(Model $notifiable, string $event): string
    {
        $appName = (string) app(SiteSettingService::class)->get('app_name', 'DISPUSPA Kabupaten Magelang');
        $institutionName = (string) app(SiteSettingService::class)->get('institution_full_name', 'DISPUSPA Kabupaten Magelang');

        if ($notifiable instanceof RoomBooking) {
            $notifiable->loadMissing('room');
            $roomName = $notifiable->room?->name ?? 'Ruangan DISPUSPA';
            $date = $notifiable->booking_date->translatedFormat('d F Y');
            $time = substr((string) $notifiable->start_time, 0, 5).' - '.substr((string) $notifiable->end_time, 0, 5).' WIB';

            return match ($event) {
                NotificationLog::EVENT_SUBMITTED => "*Pengajuan Peminjaman Gedung Baru*\n"
                    ."Kode: {$notifiable->booking_code}\n"
                    ."Acara: {$notifiable->event_title}\n"
                    ."Instansi: {$notifiable->organization}\n"
                    ."Pemohon: {$notifiable->borrower_name}\n"
                    ."Ruangan: {$roomName}\n"
                    ."Tanggal: {$date}\n"
                    ."Waktu: {$time}\n"
                    ."Mohon segera ditinjau di Panel Admin {$appName}.",
                NotificationLog::EVENT_APPROVED => "*Peminjaman Gedung Disetujui*\n"
                    ."Halo {$notifiable->borrower_name}, pengajuan Anda telah *DISETUJUI*.\n"
                    ."Kode Booking: *{$notifiable->booking_code}*\n"
                    ."Acara: {$notifiable->event_title}\n"
                    ."Ruangan: {$roomName}\n"
                    ."Tanggal: {$date}\n"
                    ."Waktu: {$time}\n"
                    .'Harap lapor ke petugas keamanan (check-in) saat kedatangan.',
                NotificationLog::EVENT_REJECTED => "*Peminjaman Gedung Ditolak*\n"
                    ."Halo {$notifiable->borrower_name}, mohon maaf pengajuan *{$notifiable->booking_code}* untuk {$notifiable->event_title} ({$date}) belum dapat disetujui."
                    .($notifiable->notes ? "\nCatatan: {$notifiable->notes}" : ''),
                NotificationLog::EVENT_CANCELLED => "*Peminjaman Gedung Dibatalkan*\n"
                    ."Pemberitahuan bahwa jadwal peminjaman *{$notifiable->booking_code}* ({$notifiable->event_title}, {$roomName}, {$date} {$time}) telah *DIBATALKAN*.",
                NotificationLog::EVENT_REMINDER_H1 => "*Pengingat H-1 Peminjaman Gedung DISPUSPA*\n"
                    ."Mengingatkan jadwal Anda besok:\n"
                    ."Kode Booking: *{$notifiable->booking_code}*\n"
                    ."Acara: {$notifiable->event_title}\n"
                    ."Ruangan: {$roomName}\n"
                    ."Tanggal: {$date}\n"
                    ."Waktu: {$time}\n"
                    ."Sampai jumpa di {$institutionName}.",
                default => "Informasi Peminjaman Gedung {$notifiable->booking_code} - {$notifiable->event_title}.",
            };
        }

        if ($notifiable instanceof VisitSchedule) {
            $date = $notifiable->visit_date->translatedFormat('d F Y');
            $time = substr((string) $notifiable->start_time, 0, 5).' - '.substr((string) $notifiable->end_time, 0, 5).' WIB';

            return match ($event) {
                NotificationLog::EVENT_SUBMITTED => "*Pengajuan Kunjungan Perpustakaan Baru*\n"
                    ."Kode: {$notifiable->visit_code}\n"
                    ."Instansi: {$notifiable->institution_name}\n"
                    ."PIC: {$notifiable->pic_name}\n"
                    ."Tanggal: {$date}\n"
                    ."Waktu: {$time}\n"
                    ."Estimasi Peserta: {$notifiable->estimated_visitors} orang\n"
                    ."Mohon segera ditinjau di Panel Admin {$appName}.",
                NotificationLog::EVENT_APPROVED => "*Jadwal Kunjungan Disetujui*\n"
                    ."Halo {$notifiable->pic_name}, kunjungan *{$notifiable->institution_name}* telah *DISETUJUI*.\n"
                    ."Kode Kunjungan: *{$notifiable->visit_code}*\n"
                    ."Tanggal: {$date}\n"
                    ."Waktu: {$time}\n"
                    ."Estimasi Peserta: {$notifiable->estimated_visitors} orang\n"
                    .'Harap lapor ke petugas keamanan (check-in) saat kedatangan.',
                NotificationLog::EVENT_REJECTED => "*Jadwal Kunjungan Ditolak*\n"
                    ."Halo {$notifiable->pic_name}, mohon maaf pengajuan kunjungan *{$notifiable->visit_code}* ({$notifiable->institution_name}, {$date}) belum dapat disetujui.",
                NotificationLog::EVENT_CANCELLED => "*Jadwal Kunjungan Dibatalkan*\n"
                    ."Pemberitahuan bahwa jadwal kunjungan *{$notifiable->visit_code}* ({$notifiable->institution_name}, {$date} {$time}) telah *DIBATALKAN*.",
                NotificationLog::EVENT_REMINDER_H1 => "*Pengingat H-1 Kunjungan DISPUSPA*\n"
                    ."Mengingatkan jadwal kunjungan *{$notifiable->institution_name}* besok:\n"
                    ."Kode Kunjungan: *{$notifiable->visit_code}*\n"
                    ."Tanggal: {$date}\n"
                    ."Waktu: {$time}\n"
                    ."Estimasi Peserta: {$notifiable->estimated_visitors} orang\n"
                    ."Sampai jumpa di {$institutionName}.",
                default => "Informasi Kunjungan {$notifiable->visit_code} - {$notifiable->institution_name}.",
            };
        }

        return "Notifikasi sistem {$institutionName}.";
    }

    public function dispatchNotification(Model $notifiable, string $event, ?string $recipientPhone = null): NotificationLog
    {
        $rawPhone = $recipientPhone ?? ($event === NotificationLog::EVENT_SUBMITTED
            ? (string) config('services.whatsapp.admin_phone')
            : (string) ($notifiable->phone ?? ''));

        $phone = $this->normalizePhone($rawPhone);

        $log = NotificationLog::query()->create([
            'notifiable_type' => $notifiable::class,
            'notifiable_id' => $notifiable->getKey(),
            'recipient_phone' => $phone !== '' ? $phone : '-',
            'event' => $event,
            'message' => $this->buildMessage($notifiable, $event),
            'status' => NotificationLog::STATUS_PENDING,
        ]);

        try {
            SendWhatsAppNotificationJob::dispatch($log->id);
        } catch (Throwable $exception) {
            $log->update([
                'status' => NotificationLog::STATUS_FAILED,
                'response_body' => 'Gagal masuk antrian: '.mb_substr($exception->getMessage(), 0, 1900),
            ]);
        }

        return $log;
    }

    public function sendLog(NotificationLog $log): void
    {
        $enabled = (bool) config('services.whatsapp.enabled');
        $apiUrl = (string) config('services.whatsapp.api_url');
        $apiToken = (string) config('services.whatsapp.api_token');
        $timeout = max(1, (int) config('services.whatsapp.timeout', 10));

        if (! $enabled) {
            $log->update([
                'status' => NotificationLog::STATUS_FAILED,
                'response_body' => 'WA_ENABLED=false; pengiriman dinonaktifkan di konfigurasi.',
            ]);

            return;
        }

        if ($apiUrl === '' || $log->recipient_phone === '' || $log->recipient_phone === '-') {
            $log->update([
                'status' => NotificationLog::STATUS_FAILED,
                'response_body' => 'WA_API_URL atau nomor tujuan belum dikonfigurasi.',
            ]);

            return;
        }

        try {
            $request = Http::timeout($timeout)->acceptJson();

            if ($apiToken !== '') {
                $request = $request->withToken($apiToken);
            }

            $response = $request->post($apiUrl, [
                'target' => $log->recipient_phone,
                'phone' => $log->recipient_phone,
                'message' => $log->message,
            ]);

            if ($response->successful()) {
                $log->update([
                    'status' => NotificationLog::STATUS_SENT,
                    'response_body' => mb_substr($response->body(), 0, 2000),
                    'sent_at' => now(),
                ]);
            } else {
                $log->update([
                    'status' => NotificationLog::STATUS_FAILED,
                    'response_body' => 'HTTP '.$response->status().': '.mb_substr($response->body(), 0, 2000),
                ]);
            }
        } catch (Throwable $exception) {
            $log->update([
                'status' => NotificationLog::STATUS_FAILED,
                'response_body' => mb_substr($exception->getMessage(), 0, 2000),
            ]);
        }
    }
}
