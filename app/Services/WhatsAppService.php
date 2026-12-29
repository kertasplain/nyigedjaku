<?php

namespace App\Services;

use App\Jobs\SendWhatsAppNotificationJob;
use App\Models\NotificationLog;
use App\Models\RoomBooking;
use App\Models\User;
use App\Models\VisitSchedule;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class WhatsAppService
{
    public const PACING_CACHE_KEY = 'whatsapp:next_send_at';

    public function normalizePhone(?string $phone): string
    {
        $trimmed = trim((string) $phone);

        if ($trimmed === '') {
            return '';
        }

        // Preserve WhatsApp personal/group JIDs (e.g., 120363...@g.us or 628...@s.whatsapp.net).
        if (preg_match('/@(g\.us|s\.whatsapp\.net)$/i', $trimmed)) {
            return $trimmed;
        }

        $digits = preg_replace('/\D+/', '', $trimmed) ?? '';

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

    public function resolveEndpoint(?string $driver = null, ?string $apiUrl = null): string
    {
        $driver = strtolower((string) ($driver ?? config('services.whatsapp.driver', 'gowa')));
        $url = rtrim(trim((string) ($apiUrl ?? config('services.whatsapp.api_url'))), '/');

        if ($url === '') {
            return '';
        }

        if ($driver === 'gowa' && ! str_ends_with($url, '/send/message')) {
            return $url.'/send/message';
        }

        return $url;
    }

    public function formatGowaPhone(string $normalizedPhone): string
    {
        if (str_contains($normalizedPhone, '@')) {
            return $normalizedPhone;
        }

        return $normalizedPhone.'@s.whatsapp.net';
    }

    /**
     * Collect normalized WhatsApp recipients for active Petugas Lapangan plus configured env list/group.
     *
     * @return array<int, string>
     */
    public function getFieldOfficerRecipients(): array
    {
        $phones = [];

        try {
            $userPhones = User::role('petugas_lapangan')
                ->where('is_active', true)
                ->whereNotNull('phone')
                ->where('phone', '!=', '')
                ->pluck('phone')
                ->all();

            foreach ($userPhones as $phone) {
                $normalized = $this->normalizePhone((string) $phone);
                if ($normalized !== '') {
                    $phones[] = $normalized;
                }
            }
        } catch (Throwable) {
            // Role table might not be seeded in isolated unit tests.
        }

        $configured = (string) config('services.whatsapp.field_officer_phones', '');
        foreach (explode(',', $configured) as $raw) {
            $normalized = $this->normalizePhone($raw);
            if ($normalized !== '') {
                $phones[] = $normalized;
            }
        }

        return array_values(array_unique($phones));
    }

    /**
     * Reserve the next staggered send timestamp so consecutive messages are spaced out to prevent WA suspension.
     */
    public function reserveNextSendSlot(): Carbon
    {
        $minDelay = max(1, (int) config('services.whatsapp.min_delay_seconds', 8));
        $maxDelay = max($minDelay, (int) config('services.whatsapp.max_delay_seconds', 15));
        $rateLimit = max(1, (int) config('services.whatsapp.rate_limit_per_minute', 5));
        $rateLimitGap = (int) ceil(60 / $rateLimit);

        $effectiveMinGap = max($minDelay, $rateLimitGap);
        $effectiveMaxGap = max($effectiveMinGap, $maxDelay);

        $nowTs = now()->timestamp;
        $storedTs = Cache::get(self::PACING_CACHE_KEY);
        $storedTs = is_numeric($storedTs) ? (int) $storedTs : 0;

        $gap = random_int($effectiveMinGap, $effectiveMaxGap);

        if ($storedTs <= $nowTs) {
            $sendAtTs = $nowTs;
            $nextSlotTs = $nowTs + $gap;
        } else {
            $sendAtTs = $storedTs;
            $nextSlotTs = $storedTs + $gap;
        }

        Cache::put(self::PACING_CACHE_KEY, $nextSlotTs, now()->addHours(2));

        return Carbon::createFromTimestamp($sendAtTs);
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
                NotificationLog::EVENT_SUBMITTED_PIC => "*Pengajuan Peminjaman Gedung Diterima*\n"
                    ."Halo {$notifiable->borrower_name}, pengajuan Anda sudah kami terima dan sedang menunggu verifikasi *Kasubbag Umpeg*.\n"
                    ."Kode Booking: *{$notifiable->booking_code}*\n"
                    ."Acara: {$notifiable->event_title}\n"
                    ."Ruangan: {$roomName}\n"
                    ."Tanggal: {$date}\n"
                    ."Waktu: {$time}\n"
                    ."Simpan kode ini untuk referensi. Terima kasih — {$institutionName}.",
                NotificationLog::EVENT_SUBMITTED_OFFICER => "*Info Petugas Lapangan — Pengajuan Peminjaman Baru*\n"
                    ."Terdapat pengajuan peminjaman gedung baru (menunggu verifikasi Kasubbag Umpeg):\n"
                    ."Kode: {$notifiable->booking_code}\n"
                    ."Acara: {$notifiable->event_title}\n"
                    ."Instansi: {$notifiable->organization} ({$notifiable->borrower_name})\n"
                    ."Ruangan: {$roomName}\n"
                    ."Tanggal: {$date}\n"
                    ."Waktu: {$time}",
                NotificationLog::EVENT_APPROVED => "*Peminjaman Gedung Disetujui*\n"
                    ."Halo {$notifiable->borrower_name}, pengajuan Anda telah *DISETUJUI*.\n"
                    ."Kode Booking: *{$notifiable->booking_code}*\n"
                    ."Acara: {$notifiable->event_title}\n"
                    ."Ruangan: {$roomName}\n"
                    ."Tanggal: {$date}\n"
                    ."Waktu: {$time}\n"
                    .'Harap lapor ke petugas lapangan (check-in) saat kedatangan.',
                NotificationLog::EVENT_APPROVED_OFFICER => "*Info Petugas Lapangan — Peminjaman Disetujui*\n"
                    ."Mohon disiapkan untuk jadwal berikut:\n"
                    ."Kode: *{$notifiable->booking_code}*\n"
                    ."Acara: {$notifiable->event_title}\n"
                    ."Instansi: {$notifiable->organization} ({$notifiable->borrower_name})\n"
                    ."Ruangan: {$roomName}\n"
                    ."Tanggal: {$date}\n"
                    ."Waktu: {$time}",
                NotificationLog::EVENT_REJECTED => "*Peminjaman Gedung Ditolak*\n"
                    ."Halo {$notifiable->borrower_name}, mohon maaf pengajuan *{$notifiable->booking_code}* untuk {$notifiable->event_title} ({$date}) belum dapat disetujui."
                    .($notifiable->notes ? "\nCatatan: {$notifiable->notes}" : ''),
                NotificationLog::EVENT_CANCELLED => "*Peminjaman Gedung Dibatalkan*\n"
                    ."Pemberitahuan bahwa jadwal peminjaman *{$notifiable->booking_code}* ({$notifiable->event_title}, {$roomName}, {$date} {$time}) telah *DIBATALKAN*.",
                NotificationLog::EVENT_CANCELLED_OFFICER => "*Info Petugas Lapangan — Peminjaman Dibatalkan*\n"
                    ."Jadwal *{$notifiable->booking_code}* ({$notifiable->event_title}, {$roomName}, {$date} {$time}) telah *DIBATALKAN*.",
                NotificationLog::EVENT_REMINDER_H1 => "*Pengingat H-1 Peminjaman Gedung {$appName}*\n"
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
                NotificationLog::EVENT_SUBMITTED_PIC => "*Pengajuan Kunjungan Diterima*\n"
                    ."Halo {$notifiable->pic_name}, pengajuan kunjungan *{$notifiable->institution_name}* sudah kami terima dan sedang menunggu verifikasi *Kabid Perpustakaan*.\n"
                    ."Kode Kunjungan: *{$notifiable->visit_code}*\n"
                    ."Tanggal: {$date}\n"
                    ."Waktu: {$time}\n"
                    ."Estimasi Peserta: {$notifiable->estimated_visitors} orang\n"
                    ."Simpan kode ini untuk referensi. Terima kasih — {$institutionName}.",
                NotificationLog::EVENT_SUBMITTED_OFFICER => "*Info Petugas Lapangan — Pengajuan Kunjungan Baru*\n"
                    ."Terdapat pengajuan kunjungan baru (menunggu verifikasi Kabid Perpustakaan):\n"
                    ."Kode: {$notifiable->visit_code}\n"
                    ."Instansi: {$notifiable->institution_name}\n"
                    ."PIC: {$notifiable->pic_name}\n"
                    ."Tanggal: {$date}\n"
                    ."Waktu: {$time}\n"
                    ."Estimasi Peserta: {$notifiable->estimated_visitors} orang",
                NotificationLog::EVENT_APPROVED => "*Jadwal Kunjungan Disetujui*\n"
                    ."Halo {$notifiable->pic_name}, kunjungan *{$notifiable->institution_name}* telah *DISETUJUI*.\n"
                    ."Kode Kunjungan: *{$notifiable->visit_code}*\n"
                    ."Tanggal: {$date}\n"
                    ."Waktu: {$time}\n"
                    ."Estimasi Peserta: {$notifiable->estimated_visitors} orang\n"
                    .'Harap lapor ke petugas lapangan (check-in) saat kedatangan.',
                NotificationLog::EVENT_APPROVED_OFFICER => "*Info Petugas Lapangan — Kunjungan Disetujui*\n"
                    ."Mohon disiapkan untuk kedatangan rombongan berikut:\n"
                    ."Kode: *{$notifiable->visit_code}*\n"
                    ."Instansi: {$notifiable->institution_name}\n"
                    ."PIC: {$notifiable->pic_name}\n"
                    ."Tanggal: {$date}\n"
                    ."Waktu: {$time}\n"
                    ."Estimasi Peserta: {$notifiable->estimated_visitors} orang",
                NotificationLog::EVENT_REJECTED => "*Jadwal Kunjungan Ditolak*\n"
                    ."Halo {$notifiable->pic_name}, mohon maaf pengajuan kunjungan *{$notifiable->visit_code}* ({$notifiable->institution_name}, {$date}) belum dapat disetujui.",
                NotificationLog::EVENT_CANCELLED => "*Jadwal Kunjungan Dibatalkan*\n"
                    ."Pemberitahuan bahwa jadwal kunjungan *{$notifiable->visit_code}* ({$notifiable->institution_name}, {$date} {$time}) telah *DIBATALKAN*.",
                NotificationLog::EVENT_CANCELLED_OFFICER => "*Info Petugas Lapangan — Kunjungan Dibatalkan*\n"
                    ."Jadwal kunjungan *{$notifiable->visit_code}* ({$notifiable->institution_name}, {$date} {$time}) telah *DIBATALKAN*.",
                NotificationLog::EVENT_REMINDER_H1 => "*Pengingat H-1 Kunjungan {$appName}*\n"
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

    /**
     * Dispatch staggered notifications on new submission to:
     * 1. Admin / Verifier (WA_ADMIN_PHONE)
     * 2. Applicant / PIC ($notifiable->phone)
     * 3. Active Petugas Lapangan (+ WA_FIELD_OFFICER_PHONES)
     */
    public function dispatchSubmissionNotifications(Model $notifiable): void
    {
        $notified = [];

        $adminPhone = $this->normalizePhone((string) config('services.whatsapp.admin_phone'));
        if ($adminPhone !== '') {
            $this->dispatchNotification($notifiable, NotificationLog::EVENT_SUBMITTED, $adminPhone);
            $notified[] = $adminPhone;
        }

        $picPhone = $this->normalizePhone((string) ($notifiable->phone ?? ''));
        if ($picPhone !== '' && ! in_array($picPhone, $notified, true)) {
            $this->dispatchNotification($notifiable, NotificationLog::EVENT_SUBMITTED_PIC, $picPhone);
            $notified[] = $picPhone;
        }

        foreach ($this->getFieldOfficerRecipients() as $officerPhone) {
            if (in_array($officerPhone, $notified, true)) {
                continue;
            }
            $this->dispatchNotification($notifiable, NotificationLog::EVENT_SUBMITTED_OFFICER, $officerPhone);
            $notified[] = $officerPhone;
        }
    }

    /**
     * Dispatch staggered notifications on approval, rejection, or cancellation.
     * Field officers are notified on approved & cancelled (not rejected).
     */
    public function dispatchStatusNotifications(Model $notifiable, string $status): void
    {
        $picEvent = match ($status) {
            RoomBooking::STATUS_APPROVED => NotificationLog::EVENT_APPROVED,
            RoomBooking::STATUS_REJECTED => NotificationLog::EVENT_REJECTED,
            RoomBooking::STATUS_CANCELLED => NotificationLog::EVENT_CANCELLED,
            default => null,
        };

        $officerEvent = match ($status) {
            RoomBooking::STATUS_APPROVED => NotificationLog::EVENT_APPROVED_OFFICER,
            RoomBooking::STATUS_CANCELLED => NotificationLog::EVENT_CANCELLED_OFFICER,
            default => null,
        };

        $notified = [];

        if ($picEvent !== null) {
            $picPhone = $this->normalizePhone((string) ($notifiable->phone ?? ''));
            if ($picPhone !== '') {
                $this->dispatchNotification($notifiable, $picEvent, $picPhone);
                $notified[] = $picPhone;
            }
        }

        if ($officerEvent !== null) {
            foreach ($this->getFieldOfficerRecipients() as $officerPhone) {
                if (in_array($officerPhone, $notified, true)) {
                    continue;
                }
                $this->dispatchNotification($notifiable, $officerEvent, $officerPhone);
                $notified[] = $officerPhone;
            }
        }
    }

    public function dispatchNotification(Model $notifiable, string $event, ?string $recipientPhone = null): NotificationLog
    {
        $rawPhone = $recipientPhone ?? ($event === NotificationLog::EVENT_SUBMITTED
            ? (string) config('services.whatsapp.admin_phone')
            : (string) ($notifiable->phone ?? ''));

        $phone = $this->normalizePhone($rawPhone);
        $scheduledAt = $this->reserveNextSendSlot();

        $log = NotificationLog::query()->create([
            'notifiable_type' => $notifiable::class,
            'notifiable_id' => $notifiable->getKey(),
            'recipient_phone' => $phone !== '' ? $phone : '-',
            'event' => $event,
            'message' => $this->buildMessage($notifiable, $event),
            'status' => NotificationLog::STATUS_PENDING,
            'scheduled_at' => $scheduledAt,
        ]);

        try {
            SendWhatsAppNotificationJob::dispatch($log->id)->delay($scheduledAt);
        } catch (Throwable $exception) {
            $log->update([
                'status' => NotificationLog::STATUS_FAILED,
                'response_body' => 'Gagal masuk antrian: '.mb_substr($exception->getMessage(), 0, 1900),
            ]);
        }

        return $log;
    }

    /**
     * @return array{ok: bool, status: int|null, response: string}
     */
    public function sendTestMessage(string $recipientPhone, string $message, ?User $actor = null): array
    {
        $phone = $this->normalizePhone($recipientPhone);

        $log = NotificationLog::query()->create([
            'notifiable_type' => User::class,
            'notifiable_id' => $actor?->id ?? 0,
            'recipient_phone' => $phone !== '' ? $phone : '-',
            'event' => NotificationLog::EVENT_TEST,
            'message' => $message,
            'status' => NotificationLog::STATUS_PENDING,
            'scheduled_at' => now(),
        ]);

        $statusCode = $this->sendLog($log);
        $log->refresh();

        return [
            'ok' => $log->status === NotificationLog::STATUS_SENT,
            'status' => $statusCode,
            'response' => (string) ($log->response_body ?? ''),
        ];
    }

    public function sendLog(NotificationLog $log): ?int
    {
        $enabled = (bool) config('services.whatsapp.enabled');
        $driver = strtolower((string) config('services.whatsapp.driver', 'gowa'));
        $endpoint = $this->resolveEndpoint($driver);
        $apiToken = (string) config('services.whatsapp.api_token');
        $basicUser = (string) config('services.whatsapp.basic_auth_user');
        $basicPass = (string) config('services.whatsapp.basic_auth_pass');
        $deviceId = trim((string) config('services.whatsapp.device_id'));
        $timeout = max(1, (int) config('services.whatsapp.timeout', 15));

        if (! $enabled) {
            $log->update([
                'status' => NotificationLog::STATUS_FAILED,
                'response_body' => 'WA_ENABLED=false; pengiriman dinonaktifkan di konfigurasi.',
            ]);

            return null;
        }

        if ($endpoint === '' || $log->recipient_phone === '' || $log->recipient_phone === '-') {
            $log->update([
                'status' => NotificationLog::STATUS_FAILED,
                'response_body' => 'WA_API_URL atau nomor tujuan belum dikonfigurasi.',
            ]);

            return null;
        }

        try {
            $request = Http::timeout($timeout)->acceptJson();

            if ($driver === 'gowa') {
                if ($basicUser !== '') {
                    $request = $request->withBasicAuth($basicUser, $basicPass);
                } elseif ($apiToken !== '' && str_contains($apiToken, ':')) {
                    [$user, $pass] = explode(':', $apiToken, 2);
                    $request = $request->withBasicAuth($user, $pass);
                } elseif ($apiToken !== '') {
                    $request = $request->withToken($apiToken);
                }

                if ($deviceId !== '') {
                    $request = $request->withHeaders(['X-Device-Id' => $deviceId]);
                }

                $payload = [
                    'phone' => $this->formatGowaPhone($log->recipient_phone),
                    'message' => $log->message,
                ];
            } else {
                if ($apiToken !== '') {
                    $request = $request->withToken($apiToken);
                }

                $payload = [
                    'target' => $log->recipient_phone,
                    'phone' => $log->recipient_phone,
                    'message' => $log->message,
                ];
            }

            $response = $request->post($endpoint, $payload);
            $responseBody = mb_substr($response->body(), 0, 2000);

            $gowaCode = $driver === 'gowa' ? $response->json('code') : null;
            $isLogicalSuccess = $gowaCode === null || strtoupper((string) $gowaCode) === 'SUCCESS';

            if ($response->successful() && $isLogicalSuccess) {
                $log->update([
                    'status' => NotificationLog::STATUS_SENT,
                    'response_body' => $responseBody,
                    'sent_at' => now(),
                ]);
            } else {
                $log->update([
                    'status' => NotificationLog::STATUS_FAILED,
                    'response_body' => 'HTTP '.$response->status().': '.$responseBody,
                ]);
            }

            return $response->status();
        } catch (Throwable $exception) {
            $log->update([
                'status' => NotificationLog::STATUS_FAILED,
                'response_body' => mb_substr($exception->getMessage(), 0, 2000),
            ]);

            return null;
        }
    }
}
