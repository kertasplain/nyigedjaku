<?php

namespace App\Services;

use App\Jobs\SendWhatsAppNotificationJob;
use App\Models\NotificationLog;
use App\Models\RoomBooking;
use App\Models\SubmissionLink;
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

    public function extractPersonalPhone(?string $phone): string
    {
        $trimmed = trim((string) $phone);

        if ($trimmed === '' || preg_match('/@(g\.us|broadcast|lid)$/i', $trimmed)) {
            return '';
        }

        if (preg_match('/@s\.whatsapp\.net$/i', $trimmed)) {
            $trimmed = preg_replace('/@s\.whatsapp\.net$/i', '', $trimmed) ?? $trimmed;
            $trimmed = preg_replace('/:\d+$/', '', $trimmed) ?? $trimmed;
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

    public function buildWaMeUrl(?string $phone, string $message): string
    {
        $digits = $this->extractPersonalPhone($phone);
        $encoded = rawurlencode($message);

        if ($digits !== '') {
            return "https://wa.me/{$digits}?text={$encoded}";
        }

        return "https://wa.me/?text={$encoded}";
    }

    public function resolvePublicContactPhone(string $serviceType = SubmissionLink::TYPE_ALL): string
    {
        foreach (['cs', 'superadmin'] as $role) {
            foreach ($this->getActiveUserPhones([$role]) as $phone) {
                $personal = $this->extractPersonalPhone($phone);
                if ($personal !== '') {
                    return $personal;
                }
            }
        }

        $sitePhone = $this->extractPersonalPhone((string) app(SiteSettingService::class)->get('contact_phone', ''));
        if ($sitePhone !== '') {
            return $sitePhone;
        }

        return $this->extractPersonalPhone((string) config('services.whatsapp.admin_phone'));
    }

    public function buildPublicInquiryWaUrl(string $serviceType = SubmissionLink::TYPE_ALL, ?string $roomName = null, ?string $date = null): string
    {
        $appName = (string) app(SiteSettingService::class)->get('app_name', 'DISPUSPA Kabupaten Magelang');
        $phone = $this->resolvePublicContactPhone($serviceType);

        if ($serviceType === SubmissionLink::TYPE_VISIT) {
            $greeting = 'Halo Customer Service '.$appName.', saya ingin mengajukan *Jadwal Kunjungan*.';
            if ($date) {
                $greeting .= "\nRencana tanggal: {$date}";
            }
            $greeting .= "\nMohon informasi ketersediaan jadwal serta tautan formulir pengajuan. Terima kasih.";
        } elseif ($serviceType === SubmissionLink::TYPE_BOOKING) {
            $greeting = 'Halo Customer Service '.$appName.', saya ingin mengajukan *Peminjaman Gedung*.';
            if ($roomName) {
                $greeting .= "\nRuangan yang diminati: {$roomName}";
            }
            if ($date) {
                $greeting .= "\nRencana tanggal: {$date}";
            }
            $greeting .= "\nMohon informasi ketersediaan ruangan serta tautan formulir pengajuan. Terima kasih.";
        } else {
            $greeting = 'Halo Customer Service '.$appName.', saya ingin mengajukan *Peminjaman Gedung / Jadwal Kunjungan*.';
            if ($date) {
                $greeting .= "\nRencana tanggal: {$date}";
            }
            $greeting .= "\nMohon informasi ketersediaan serta tautan formulir pengajuan. Terima kasih.";
        }

        return $this->buildWaMeUrl($phone, $greeting);
    }

    public function buildSubmissionLinkMessage(SubmissionLink $link): string
    {
        $appName = (string) app(SiteSettingService::class)->get('app_name', 'DISPUSPA Kabupaten Magelang');
        $institutionName = (string) app(SiteSettingService::class)->get('institution_full_name', 'DISPUSPA Kabupaten Magelang');
        $recipient = $link->recipient_name ? "Bapak/Ibu {$link->recipient_name}" : 'Bapak/Ibu';
        $expiry = $link->expires_at?->translatedFormat('d F Y, H:i').' WIB';

        return "Yth. {$recipient},\n\n"
            ."Berikut adalah tautan formulir pengajuan *{$link->typeLabel()}* pada {$appName}:\n"
            .$link->publicUrl()."\n\n"
            .'Mohon lengkapi data serta unggah surat permohonan (PDF/JPG/PNG, maks. 3 MB).'
            .($expiry ? "\nTautan berlaku hingga: *{$expiry}* (sekali pakai)." : '')
            .($link->notes ? "\nCatatan petugas: {$link->notes}" : '')
            ."\n\nTerima kasih.\n— {$institutionName}";
    }

    public function buildSubmissionLinkWaUrl(SubmissionLink $link): string
    {
        return $this->buildWaMeUrl($link->recipient_phone, $this->buildSubmissionLinkMessage($link));
    }

    /**
     * @return array{ok: bool, log: NotificationLog|null, status: int|null, response: string}
     */
    public function sendSubmissionLinkViaGowa(SubmissionLink $link, ?string $recipientPhone = null): array
    {
        $phone = $this->extractPersonalPhone($recipientPhone ?? $link->recipient_phone);

        if ($phone === '') {
            return [
                'ok' => false,
                'log' => null,
                'status' => null,
                'response' => 'Nomor WhatsApp tujuan tidak valid.',
            ];
        }

        $this->reserveNextSendSlot();

        $log = NotificationLog::query()->create([
            'notifiable_type' => SubmissionLink::class,
            'notifiable_id' => $link->id,
            'recipient_phone' => $phone,
            'event' => NotificationLog::EVENT_SUBMISSION_LINK,
            'message' => $this->buildSubmissionLinkMessage($link),
            'status' => NotificationLog::STATUS_PENDING,
            'scheduled_at' => now(),
        ]);

        $statusCode = $this->sendLog($log);
        $log->refresh();

        return [
            'ok' => $log->status === NotificationLog::STATUS_SENT,
            'log' => $log,
            'status' => $statusCode,
            'response' => (string) ($log->response_body ?? ''),
        ];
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
     * Collect normalized WhatsApp phone numbers of active users matching any given role or permission.
     *
     * @param  array<int, string>  $roles
     * @param  array<int, string>  $permissions
     * @return array<int, string>
     */
    private function getActiveUserPhones(array $roles = [], array $permissions = []): array
    {
        $phones = [];

        foreach ($roles as $role) {
            try {
                $userPhones = User::role($role)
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
                // Role might not be seeded in isolated tests.
            }
        }

        foreach ($permissions as $permission) {
            try {
                $userPhones = User::permission($permission)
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
                // Permission might not be seeded in isolated tests.
            }
        }

        return array_values(array_unique($phones));
    }

    /**
     * Collect normalized WhatsApp recipients for Admin / Superadmin (WA_ADMIN_PHONE + active superadmin users).
     *
     * @return array<int, string>
     */
    public function getAdminRecipients(): array
    {
        $phones = [];

        $adminPhone = $this->normalizePhone((string) config('services.whatsapp.admin_phone'));
        if ($adminPhone !== '') {
            $phones[] = $adminPhone;
        }

        return array_values(array_unique(array_merge(
            $phones,
            $this->getActiveUserPhones(['superadmin'])
        )));
    }

    /**
     * Collect normalized WhatsApp recipients for room booking verifiers (Kasubbag Umpeg / bookings.verify).
     *
     * @return array<int, string>
     */
    public function getBookingVerifierRecipients(): array
    {
        return $this->getActiveUserPhones(['kasubbag_umpeg'], ['bookings.verify']);
    }

    /**
     * Collect normalized WhatsApp recipients for read-only room booking viewers (bookings.view).
     *
     * @return array<int, string>
     */
    public function getBookingViewerRecipients(): array
    {
        return $this->getActiveUserPhones([], ['bookings.view']);
    }

    /**
     * Collect normalized WhatsApp recipients for visit schedule verifiers (Petugas Layanan / visits.verify).
     *
     * @return array<int, string>
     */
    public function getVisitVerifierRecipients(): array
    {
        return $this->getActiveUserPhones(['petugas_layanan'], ['visits.verify']);
    }

    /**
     * Collect normalized WhatsApp recipients for read-only visit schedule viewers (visits.view).
     *
     * @return array<int, string>
     */
    public function getVisitViewerRecipients(): array
    {
        return $this->getActiveUserPhones([], ['visits.view']);
    }

    /**
     * Collect normalized WhatsApp recipients for active Petugas Lapangan (+ attendance.record) and configured env list/group.
     *
     * @return array<int, string>
     */
    public function getFieldOfficerRecipients(): array
    {
        $phones = $this->getActiveUserPhones(['petugas_lapangan'], ['attendance.record']);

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
     * Collect normalized WhatsApp recipients for active Kabid Perpustakaan users.
     *
     * @return array<int, string>
     */
    public function getKabidPerpustakaanRecipients(): array
    {
        return $this->getActiveUserPhones(['kabid_perpustakaan']);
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
            $time = substr((string) $notifiable->start_time, 0, 5).'–'.substr((string) $notifiable->end_time, 0, 5).' WIB';

            return match ($event) {
                NotificationLog::EVENT_SUBMITTED => "*PEMBERITAHUAN PENGAJUAN PEMINJAMAN GEDUNG BARU*\n"
                    ."Yth. Admin / Superadmin,\n\n"
                    ."Terdapat pengajuan peminjaman gedung baru yang masuk melalui {$appName} dengan rincian sebagai berikut:\n"
                    ."• Kode Booking: *{$notifiable->booking_code}*\n"
                    ."• Nama Kegiatan: {$notifiable->event_title}\n"
                    ."• Instansi / Organisasi: {$notifiable->organization}\n"
                    ."• Nama Pemohon: {$notifiable->borrower_name}\n"
                    ."• Ruangan: {$roomName}\n"
                    ."• Tanggal: {$date}\n"
                    ."• Waktu: {$time}\n\n"
                    ."Saat ini pengajuan berstatus *Menunggu Verifikasi Kasubbag Umpeg*. Mohon berkenan memantau melalui panel internal {$appName}.\n"
                    .'Terima kasih.',
                NotificationLog::EVENT_SUBMITTED_VERIFIER => "*PERMOHONAN VERIFIKASI PEMINJAMAN GEDUNG*\n"
                    ."Yth. Kasubbag Umpeg / Verifikator Peminjaman Gedung,\n\n"
                    ."Dengan hormat, kami informasikan bahwa terdapat pengajuan peminjaman gedung baru yang memerlukan verifikasi Bapak/Ibu:\n"
                    ."• Kode Booking: *{$notifiable->booking_code}*\n"
                    ."• Nama Kegiatan: {$notifiable->event_title}\n"
                    ."• Instansi / Organisasi: {$notifiable->organization}\n"
                    ."• Nama Pemohon: {$notifiable->borrower_name}\n"
                    ."• Ruangan: {$roomName}\n"
                    ."• Tanggal: {$date}\n"
                    ."• Waktu: {$time}\n\n"
                    ."Mohon kesediaan Bapak/Ibu untuk memeriksa surat permohonan serta melakukan verifikasi (setujui/tolak) melalui panel internal {$appName}.\n"
                    ."Atas perhatian dan kerja samanya, kami ucapkan terima kasih.\n"
                    ."— {$institutionName}",
                NotificationLog::EVENT_SUBMITTED_PIC => "*KONFIRMASI PENERIMAAN PENGAJUAN PEMINJAMAN GEDUNG*\n"
                    ."Yth. Bapak/Ibu {$notifiable->borrower_name},\n\n"
                    ."Pengajuan peminjaman gedung Anda telah kami terima dan saat ini sedang menunggu proses verifikasi oleh *Kasubbag Umpeg*.\n"
                    ."• Kode Booking: *{$notifiable->booking_code}*\n"
                    ."• Nama Kegiatan: {$notifiable->event_title}\n"
                    ."• Ruangan: {$roomName}\n"
                    ."• Tanggal: {$date}\n"
                    ."• Waktu: {$time}\n\n"
                    ."Mohon simpan kode booking tersebut untuk memantau status pengajuan Anda melalui laman monitoring {$appName}.\n"
                    ."Terima kasih atas kepercayaan Anda.\n"
                    ."— {$institutionName}",
                NotificationLog::EVENT_SUBMITTED_OFFICER => "*INFORMASI PENGAJUAN PEMINJAMAN GEDUNG BARU*\n"
                    ."Yth. Petugas {$institutionName},\n\n"
                    ."Dengan hormat, kami sampaikan bahwa terdapat pengajuan peminjaman gedung baru yang masuk dan saat ini sedang menunggu verifikasi *Kasubbag Umpeg*:\n"
                    ."• Kode Booking: *{$notifiable->booking_code}*\n"
                    ."• Nama Kegiatan: {$notifiable->event_title}\n"
                    ."• Instansi / Organisasi: {$notifiable->organization} ({$notifiable->borrower_name})\n"
                    ."• Ruangan: {$roomName}\n"
                    ."• Tanggal: {$date}\n"
                    ."• Waktu: {$time}\n\n"
                    ."Pemberitahuan tindak lanjut akan dikirimkan kembali setelah pengajuan selesai diverifikasi.\n"
                    ."Terima kasih atas perhatian dan kesiapsiagaannya.\n"
                    ."— {$appName}",
                NotificationLog::EVENT_APPROVED => "*PEMBERITAHUAN PERSETUJUAN PEMINJAMAN GEDUNG*\n"
                    ."Yth. Bapak/Ibu {$notifiable->borrower_name},\n\n"
                    ."Dengan hormat, kami sampaikan bahwa pengajuan peminjaman gedung Anda telah *DISETUJUI* dengan rincian sebagai berikut:\n"
                    ."• Kode Booking: *{$notifiable->booking_code}*\n"
                    ."• Nama Kegiatan: {$notifiable->event_title}\n"
                    ."• Ruangan: {$roomName}\n"
                    ."• Tanggal: {$date}\n"
                    ."• Waktu: {$time}\n\n"
                    ."Mohon hadir tepat waktu dan melapor kepada petugas lapangan (check-in) saat kedatangan.\n"
                    ."Terima kasih.\n"
                    ."— {$institutionName}",
                NotificationLog::EVENT_APPROVED_OFFICER => "*PEMBERITAHUAN JADWAL PEMINJAMAN GEDUNG DISETUJUI*\n"
                    ."Yth. Petugas Lapangan,\n\n"
                    ."Pengajuan peminjaman gedung berikut telah *DISETUJUI* oleh Kasubbag Umpeg. Mohon kesediaannya untuk mempersiapkan ruangan dan melakukan pencatatan check-in/check-out:\n"
                    ."• Kode Booking: *{$notifiable->booking_code}*\n"
                    ."• Nama Kegiatan: {$notifiable->event_title}\n"
                    ."• Instansi / Pemohon: {$notifiable->organization} ({$notifiable->borrower_name})\n"
                    ."• Ruangan: {$roomName}\n"
                    ."• Tanggal: {$date}\n"
                    ."• Waktu: {$time}\n\n"
                    ."Atas kerja samanya, kami ucapkan terima kasih.\n"
                    ."— {$institutionName}",
                NotificationLog::EVENT_REJECTED => "*PEMBERITAHUAN PENOLAKAN PEMINJAMAN GEDUNG*\n"
                    ."Yth. Bapak/Ibu {$notifiable->borrower_name},\n\n"
                    ."Dengan hormat, mohon maaf pengajuan peminjaman gedung dengan kode *{$notifiable->booking_code}* untuk kegiatan {$notifiable->event_title} pada tanggal {$date} belum dapat kami setujui."
                    .(($notifiable->rejection_reason ?: $notifiable->notes) ? "\nCatatan Penolakan: ".($notifiable->rejection_reason ?: $notifiable->notes) : '')
                    ."\n\nSilakan mengajukan jadwal lain melalui {$appName}. Terima kasih.\n"
                    ."— {$institutionName}",
                NotificationLog::EVENT_CANCELLED => "*PEMBERITAHUAN PEMBATALAN PEMINJAMAN GEDUNG*\n"
                    ."Yth. Bapak/Ibu {$notifiable->borrower_name},\n\n"
                    ."Dengan ini kami beritahukan bahwa jadwal peminjaman gedung *{$notifiable->booking_code}* ({$notifiable->event_title}, {$roomName}, {$date} pukul {$time}) telah *DIBATALKAN*.\n"
                    ."Terima kasih atas pengertiannya.\n"
                    ."— {$institutionName}",
                NotificationLog::EVENT_CANCELLED_OFFICER => "*INFORMASI PEMBATALAN PEMINJAMAN GEDUNG*\n"
                    ."Yth. Petugas Lapangan,\n\n"
                    ."Dengan hormat, kami informasikan bahwa jadwal peminjaman gedung berikut telah *DIBATALKAN*:\n"
                    ."• Kode Booking: *{$notifiable->booking_code}*\n"
                    ."• Nama Kegiatan: {$notifiable->event_title}\n"
                    ."• Ruangan: {$roomName}\n"
                    ."• Jadwal: {$date} pukul {$time}\n\n"
                    ."Terima kasih atas perhatiannya.\n"
                    ."— {$institutionName}",
                NotificationLog::EVENT_REMINDER_H1 => "*PENGINGAT H-1 PEMINJAMAN GEDUNG*\n"
                    ."Yth. Bapak/Ibu {$notifiable->borrower_name},\n\n"
                    ."Kami mengingatkan bahwa jadwal peminjaman gedung Anda akan dilaksanakan besok dengan rincian:\n"
                    ."• Kode Booking: *{$notifiable->booking_code}*\n"
                    ."• Nama Kegiatan: {$notifiable->event_title}\n"
                    ."• Ruangan: {$roomName}\n"
                    ."• Tanggal: {$date}\n"
                    ."• Waktu: {$time}\n\n"
                    ."Sampai jumpa di {$institutionName}. Terima kasih.",
                default => "Informasi Peminjaman Gedung {$notifiable->booking_code} — {$notifiable->event_title}.",
            };
        }

        if ($notifiable instanceof VisitSchedule) {
            $date = $notifiable->visit_date->translatedFormat('d F Y');
            $time = substr((string) $notifiable->start_time, 0, 5).'–'.substr((string) $notifiable->end_time, 0, 5).' WIB';

            return match ($event) {
                NotificationLog::EVENT_SUBMITTED => "*PEMBERITAHUAN PENGAJUAN KUNJUNGAN BARU*\n"
                    ."Yth. Admin / Superadmin,\n\n"
                    ."Terdapat pengajuan jadwal kunjungan baru yang masuk melalui {$appName} dengan rincian sebagai berikut:\n"
                    ."• Kode Kunjungan: *{$notifiable->visit_code}*\n"
                    ."• Sekolah / Instansi: {$notifiable->institution_name}\n"
                    ."• Nama PIC: {$notifiable->pic_name}\n"
                    ."• Tanggal: {$date}\n"
                    ."• Waktu: {$time}\n"
                    ."• Estimasi Peserta: {$notifiable->estimated_visitors} orang\n\n"
                    ."Saat ini pengajuan berstatus *Menunggu Verifikasi Petugas Layanan*. Mohon berkenan memantau melalui panel internal {$appName}.\n"
                    .'Terima kasih.',
                NotificationLog::EVENT_SUBMITTED_VERIFIER => "*PERMOHONAN VERIFIKASI JADWAL KUNJUNGAN*\n"
                    ."Yth. Petugas Layanan / Verifikator Kunjungan,\n\n"
                    ."Dengan hormat, kami informasikan bahwa terdapat pengajuan jadwal kunjungan baru yang memerlukan verifikasi Bapak/Ibu:\n"
                    ."• Kode Kunjungan: *{$notifiable->visit_code}*\n"
                    ."• Sekolah / Instansi: {$notifiable->institution_name}\n"
                    ."• Nama PIC: {$notifiable->pic_name}\n"
                    ."• Tanggal: {$date}\n"
                    ."• Waktu: {$time}\n"
                    ."• Estimasi Peserta: {$notifiable->estimated_visitors} orang\n\n"
                    ."Mohon kesediaan Bapak/Ibu untuk memeriksa surat permohonan serta melakukan verifikasi (setujui/tolak) melalui panel internal {$appName}.\n"
                    ."Atas perhatian dan kerja samanya, kami ucapkan terima kasih.\n"
                    ."— {$institutionName}",
                NotificationLog::EVENT_SUBMITTED_KABID => "*INFORMASI PENGAJUAN KUNJUNGAN BARU*\n"
                    ."Yth. Kabid Perpustakaan,\n\n"
                    ."Dengan hormat, kami laporkan bahwa terdapat pengajuan jadwal kunjungan baru yang masuk melalui {$appName}:\n"
                    ."• Kode Kunjungan: *{$notifiable->visit_code}*\n"
                    ."• Sekolah / Instansi: {$notifiable->institution_name}\n"
                    ."• Nama PIC: {$notifiable->pic_name}\n"
                    ."• Tanggal: {$date}\n"
                    ."• Waktu: {$time}\n"
                    ."• Estimasi Peserta: {$notifiable->estimated_visitors} orang\n\n"
                    ."Saat ini pengajuan sedang dalam proses verifikasi oleh *Petugas Layanan*. Pemberitahuan lanjutan akan kami sampaikan setelah jadwal disetujui.\n"
                    ."Atas perhatian Bapak/Ibu, kami ucapkan terima kasih.\n"
                    ."— {$institutionName}",
                NotificationLog::EVENT_SUBMITTED_PIC => "*KONFIRMASI PENERIMAAN PENGAJUAN KUNJUNGAN*\n"
                    ."Yth. Bapak/Ibu {$notifiable->pic_name},\n\n"
                    ."Pengajuan jadwal kunjungan *{$notifiable->institution_name}* telah kami terima dan saat ini sedang menunggu proses verifikasi oleh *Petugas Layanan*.\n"
                    ."• Kode Kunjungan: *{$notifiable->visit_code}*\n"
                    ."• Tanggal: {$date}\n"
                    ."• Waktu: {$time}\n"
                    ."• Estimasi Peserta: {$notifiable->estimated_visitors} orang\n\n"
                    ."Mohon simpan kode kunjungan tersebut untuk memantau status pengajuan Anda melalui laman monitoring {$appName}.\n"
                    ."Terima kasih atas kepercayaan Anda.\n"
                    ."— {$institutionName}",
                NotificationLog::EVENT_SUBMITTED_OFFICER => "*INFORMASI PENGAJUAN KUNJUNGAN BARU*\n"
                    ."Yth. Petugas {$institutionName},\n\n"
                    ."Dengan hormat, kami sampaikan bahwa terdapat pengajuan jadwal kunjungan baru yang masuk dan saat ini sedang menunggu verifikasi *Petugas Layanan*:\n"
                    ."• Kode Kunjungan: *{$notifiable->visit_code}*\n"
                    ."• Sekolah / Instansi: {$notifiable->institution_name}\n"
                    ."• Nama PIC: {$notifiable->pic_name}\n"
                    ."• Tanggal: {$date}\n"
                    ."• Waktu: {$time}\n"
                    ."• Estimasi Peserta: {$notifiable->estimated_visitors} orang\n\n"
                    ."Pemberitahuan tindak lanjut akan dikirimkan kembali setelah pengajuan selesai diverifikasi.\n"
                    ."Terima kasih atas perhatian dan kesiapsiagaannya.\n"
                    ."— {$appName}",
                NotificationLog::EVENT_APPROVED => "*PEMBERITAHUAN PERSETUJUAN JADWAL KUNJUNGAN*\n"
                    ."Yth. Bapak/Ibu {$notifiable->pic_name},\n\n"
                    ."Dengan hormat, kami sampaikan bahwa pengajuan kunjungan *{$notifiable->institution_name}* telah *DISETUJUI* dengan rincian sebagai berikut:\n"
                    ."• Kode Kunjungan: *{$notifiable->visit_code}*\n"
                    ."• Tanggal: {$date}\n"
                    ."• Waktu: {$time}\n"
                    ."• Estimasi Peserta: {$notifiable->estimated_visitors} orang\n\n"
                    ."Mohon hadir tepat waktu dan melapor kepada petugas lapangan (check-in) saat kedatangan.\n"
                    ."Terima kasih.\n"
                    ."— {$institutionName}",
                NotificationLog::EVENT_APPROVED_OFFICER => "*PEMBERITAHUAN JADWAL KUNJUNGAN DISETUJUI*\n"
                    ."Yth. Petugas Lapangan,\n\n"
                    ."Jadwal kunjungan berikut telah *DISETUJUI* oleh Petugas Layanan. Mohon kesediaannya untuk mempersiapkan penyambutan serta melakukan pencatatan check-in/check-out:\n"
                    ."• Kode Kunjungan: *{$notifiable->visit_code}*\n"
                    ."• Sekolah / Instansi: {$notifiable->institution_name}\n"
                    ."• Nama PIC: {$notifiable->pic_name}\n"
                    ."• Tanggal: {$date}\n"
                    ."• Waktu: {$time}\n"
                    ."• Estimasi Peserta: {$notifiable->estimated_visitors} orang\n\n"
                    ."Atas kerja samanya, kami ucapkan terima kasih.\n"
                    ."— {$institutionName}",
                NotificationLog::EVENT_APPROVED_KABID => "*LAPORAN JADWAL KUNJUNGAN DISETUJUI*\n"
                    ."Yth. Kabid Perpustakaan,\n\n"
                    ."Dengan hormat, kami sampaikan bahwa jadwal kunjungan berikut telah diverifikasi dan *DISETUJUI* oleh Petugas Layanan:\n"
                    ."• Kode Kunjungan: *{$notifiable->visit_code}*\n"
                    ."• Sekolah / Instansi: {$notifiable->institution_name}\n"
                    ."• Nama PIC: {$notifiable->pic_name}\n"
                    ."• Tanggal: {$date}\n"
                    ."• Waktu: {$time}\n"
                    ."• Estimasi Peserta: {$notifiable->estimated_visitors} orang\n\n"
                    ."Rincian lengkap dan surat permohonan dapat dilihat pada menu Kunjungan Diterima di panel internal.\n"
                    ."Atas perhatian Bapak/Ibu, kami ucapkan terima kasih.\n"
                    ."— {$institutionName}",
                NotificationLog::EVENT_REJECTED => "*PEMBERITAHUAN PENOLAKAN JADWAL KUNJUNGAN*\n"
                    ."Yth. Bapak/Ibu {$notifiable->pic_name},\n\n"
                    ."Dengan hormat, mohon maaf pengajuan jadwal kunjungan *{$notifiable->visit_code}* ({$notifiable->institution_name}, {$date}) belum dapat kami setujui."
                    .($notifiable->rejection_reason ? "\nCatatan Penolakan: {$notifiable->rejection_reason}" : '')
                    ."\n\nSilakan mengajukan jadwal lain melalui {$appName}. Terima kasih.\n"
                    ."— {$institutionName}",
                NotificationLog::EVENT_CANCELLED => "*PEMBERITAHUAN PEMBATALAN JADWAL KUNJUNGAN*\n"
                    ."Yth. Bapak/Ibu {$notifiable->pic_name},\n\n"
                    ."Dengan ini kami beritahukan bahwa jadwal kunjungan *{$notifiable->visit_code}* ({$notifiable->institution_name}, {$date} pukul {$time}) telah *DIBATALKAN*.\n"
                    ."Terima kasih atas pengertiannya.\n"
                    ."— {$institutionName}",
                NotificationLog::EVENT_CANCELLED_OFFICER => "*INFORMASI PEMBATALAN JADWAL KUNJUNGAN*\n"
                    ."Yth. Petugas Lapangan,\n\n"
                    ."Dengan hormat, kami informasikan bahwa jadwal kunjungan berikut telah *DIBATALKAN*:\n"
                    ."• Kode Kunjungan: *{$notifiable->visit_code}*\n"
                    ."• Sekolah / Instansi: {$notifiable->institution_name}\n"
                    ."• Jadwal: {$date} pukul {$time}\n\n"
                    ."Terima kasih atas perhatiannya.\n"
                    ."— {$institutionName}",
                NotificationLog::EVENT_CANCELLED_KABID => "*LAPORAN PEMBATALAN JADWAL KUNJUNGAN*\n"
                    ."Yth. Kabid Perpustakaan,\n\n"
                    ."Dengan hormat, kami informasikan bahwa jadwal kunjungan berikut telah *DIBATALKAN*:\n"
                    ."• Kode Kunjungan: *{$notifiable->visit_code}*\n"
                    ."• Sekolah / Instansi: {$notifiable->institution_name}\n"
                    ."• Jadwal: {$date} pukul {$time}\n\n"
                    ."Atas perhatian Bapak/Ibu, kami ucapkan terima kasih.\n"
                    ."— {$institutionName}",
                NotificationLog::EVENT_REMINDER_H1 => "*PENGINGAT H-1 JADWAL KUNJUNGAN*\n"
                    ."Yth. Bapak/Ibu {$notifiable->pic_name},\n\n"
                    ."Kami mengingatkan bahwa jadwal kunjungan *{$notifiable->institution_name}* akan dilaksanakan besok dengan rincian:\n"
                    ."• Kode Kunjungan: *{$notifiable->visit_code}*\n"
                    ."• Tanggal: {$date}\n"
                    ."• Waktu: {$time}\n"
                    ."• Estimasi Peserta: {$notifiable->estimated_visitors} orang\n\n"
                    ."Sampai jumpa di {$institutionName}. Terima kasih.",
                default => "Informasi Kunjungan {$notifiable->visit_code} — {$notifiable->institution_name}.",
            };
        }

        return "Notifikasi sistem {$institutionName}.";
    }

    /**
     * Dispatch staggered, deduplicated notifications on new submission to all relevant roles:
     * - Admin / Superadmin (WA_ADMIN_PHONE + active superadmin users)
     * - Applicant / PIC ($notifiable->phone)
     * - RoomBooking: Kasubbag Umpeg / bookings.verify, bookings.view, Petugas Lapangan (+ env)
     * - VisitSchedule: Petugas Layanan / visits.verify, Kabid Perpustakaan, visits.view, Petugas Lapangan (+ env)
     */
    public function dispatchSubmissionNotifications(Model $notifiable): void
    {
        $notified = [];

        $dispatchUnique = function (array $phones, string $event) use ($notifiable, &$notified): void {
            foreach ($phones as $phone) {
                $normalized = $this->normalizePhone((string) $phone);
                if ($normalized === '' || in_array($normalized, $notified, true)) {
                    continue;
                }
                $this->dispatchNotification($notifiable, $event, $normalized);
                $notified[] = $normalized;
            }
        };

        $dispatchUnique($this->getAdminRecipients(), NotificationLog::EVENT_SUBMITTED);

        $picPhone = $this->normalizePhone((string) ($notifiable->phone ?? ''));
        if ($picPhone !== '') {
            $dispatchUnique([$picPhone], NotificationLog::EVENT_SUBMITTED_PIC);
        }

        if ($notifiable instanceof RoomBooking) {
            $dispatchUnique($this->getBookingVerifierRecipients(), NotificationLog::EVENT_SUBMITTED_VERIFIER);
            $dispatchUnique($this->getBookingViewerRecipients(), NotificationLog::EVENT_SUBMITTED_OFFICER);
            $dispatchUnique($this->getFieldOfficerRecipients(), NotificationLog::EVENT_SUBMITTED_OFFICER);
        } elseif ($notifiable instanceof VisitSchedule) {
            $dispatchUnique($this->getVisitVerifierRecipients(), NotificationLog::EVENT_SUBMITTED_VERIFIER);
            $dispatchUnique($this->getKabidPerpustakaanRecipients(), NotificationLog::EVENT_SUBMITTED_KABID);
            $dispatchUnique($this->getVisitViewerRecipients(), NotificationLog::EVENT_SUBMITTED_OFFICER);
            $dispatchUnique($this->getFieldOfficerRecipients(), NotificationLog::EVENT_SUBMITTED_OFFICER);
        } else {
            $dispatchUnique($this->getFieldOfficerRecipients(), NotificationLog::EVENT_SUBMITTED_OFFICER);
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

        if ($notifiable instanceof VisitSchedule) {
            $kabidEvent = match ($status) {
                VisitSchedule::STATUS_APPROVED => NotificationLog::EVENT_APPROVED_KABID,
                VisitSchedule::STATUS_CANCELLED => NotificationLog::EVENT_CANCELLED_KABID,
                default => null,
            };

            if ($kabidEvent !== null) {
                foreach ($this->getKabidPerpustakaanRecipients() as $kabidPhone) {
                    if (in_array($kabidPhone, $notified, true)) {
                        continue;
                    }
                    $this->dispatchNotification($notifiable, $kabidEvent, $kabidPhone);
                    $notified[] = $kabidPhone;
                }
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
