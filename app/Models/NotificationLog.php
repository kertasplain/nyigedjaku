<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class NotificationLog extends Model
{
    public const EVENT_SUBMITTED = 'submitted';

    public const EVENT_SUBMITTED_PIC = 'submitted_pic';

    public const EVENT_SUBMITTED_OFFICER = 'submitted_officer';

    public const EVENT_APPROVED = 'approved';

    public const EVENT_APPROVED_OFFICER = 'approved_officer';

    public const EVENT_REJECTED = 'rejected';

    public const EVENT_CANCELLED = 'cancelled';

    public const EVENT_CANCELLED_OFFICER = 'cancelled_officer';

    public const EVENT_REMINDER_H1 = 'reminder_h1';

    public const EVENT_TEST = 'test';

    public const EVENTS = [
        self::EVENT_SUBMITTED,
        self::EVENT_SUBMITTED_PIC,
        self::EVENT_SUBMITTED_OFFICER,
        self::EVENT_APPROVED,
        self::EVENT_APPROVED_OFFICER,
        self::EVENT_REJECTED,
        self::EVENT_CANCELLED,
        self::EVENT_CANCELLED_OFFICER,
        self::EVENT_REMINDER_H1,
        self::EVENT_TEST,
    ];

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
