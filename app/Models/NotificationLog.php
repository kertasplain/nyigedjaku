<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class NotificationLog extends Model
{
    public const EVENT_SUBMITTED = 'submitted';

    public const EVENT_APPROVED = 'approved';

    public const EVENT_REJECTED = 'rejected';

    public const EVENT_CANCELLED = 'cancelled';

    public const EVENT_REMINDER_H1 = 'reminder_h1';

    public const EVENTS = [
        self::EVENT_SUBMITTED,
        self::EVENT_APPROVED,
        self::EVENT_REJECTED,
        self::EVENT_CANCELLED,
        self::EVENT_REMINDER_H1,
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
        'response_body',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
        ];
    }

    public function notifiable(): MorphTo
    {
        return $this->morphTo();
    }
}
