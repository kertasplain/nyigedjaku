<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class NotificationLog extends Model
{
    public const EVENT_SUBMITTED = 'submitted';

    public const EVENT_SUBMITTED_VERIFIER = 'submitted_verifier';

    public const EVENT_SUBMITTED_KABID = 'submitted_kabid';

    public const EVENT_SUBMITTED_PIC = 'submitted_pic';

    public const EVENT_SUBMITTED_OFFICER = 'submitted_officer';

    public const EVENT_APPROVED = 'approved';

    public const EVENT_APPROVED_OFFICER = 'approved_officer';

    public const EVENT_APPROVED_KABID = 'approved_kabid';

    public const EVENT_REJECTED = 'rejected';

    public const EVENT_CANCELLED = 'cancelled';

    public const EVENT_CANCELLED_OFFICER = 'cancelled_officer';

    public const EVENT_CANCELLED_KABID = 'cancelled_kabid';

    public const EVENT_REMINDER_H1 = 'reminder_h1';

    public const EVENT_TEST = 'test';

    public const EVENT_SUBMISSION_LINK = 'submission_link';

    public const EVENTS = [
        self::EVENT_SUBMITTED,
        self::EVENT_SUBMITTED_VERIFIER,
        self::EVENT_SUBMITTED_KABID,
        self::EVENT_SUBMITTED_PIC,
        self::EVENT_SUBMITTED_OFFICER,
        self::EVENT_APPROVED,
        self::EVENT_APPROVED_OFFICER,
        self::EVENT_APPROVED_KABID,
        self::EVENT_REJECTED,
        self::EVENT_CANCELLED,
        self::EVENT_CANCELLED_OFFICER,
        self::EVENT_CANCELLED_KABID,
        self::EVENT_REMINDER_H1,
        self::EVENT_SUBMISSION_LINK,
        self::EVENT_TEST,
    ];

    public static function eventLabel(string $event): string
    {
        return match ($event) {
            self::EVENT_SUBMITTED => 'Pengajuan Baru (Admin / Superadmin)',
            self::EVENT_SUBMITTED_VERIFIER => 'Pengajuan Baru (Verifikator)',
            self::EVENT_SUBMITTED_KABID => 'Pengajuan Baru (Kabid Perpustakaan)',
            self::EVENT_SUBMITTED_PIC => 'Pengajuan Diterima (Pemohon / PIC)',
            self::EVENT_SUBMITTED_OFFICER => 'Pengajuan Baru (Petugas Terkait)',
            self::EVENT_APPROVED => 'Disetujui (Pemohon / PIC)',
            self::EVENT_APPROVED_OFFICER => 'Disetujui (Petugas Lapangan)',
            self::EVENT_APPROVED_KABID => 'Disetujui (Kabid Perpustakaan)',
            self::EVENT_REJECTED => 'Ditolak (Pemohon / PIC)',
            self::EVENT_CANCELLED => 'Dibatalkan (Pemohon / PIC)',
            self::EVENT_CANCELLED_OFFICER => 'Dibatalkan (Petugas Lapangan)',
            self::EVENT_CANCELLED_KABID => 'Dibatalkan (Kabid Perpustakaan)',
            self::EVENT_REMINDER_H1 => 'Pengingat H-1',
            self::EVENT_SUBMISSION_LINK => 'Kirim Link Formulir (GOWA)',
            self::EVENT_TEST => 'Pesan Uji Gateway',
            default => $event,
        };
    }

    public const STATUS_PENDING = 'pending';

    public const STATUS_SENT = 'sent';

    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'notifiable_type',
        'notifiable_id',
        'recipient_phone',
        'event',
        'message',
        'status',
        'scheduled_at',
        'response_body',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    public function notifiable(): MorphTo
    {
        return $this->morphTo();
    }
}
