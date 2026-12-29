<?php

namespace App\Models;

use Database\Factories\VisitScheduleFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class VisitSchedule extends Model
{
    /** @use HasFactory<VisitScheduleFactory> */
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_APPROVED,
        self::STATUS_REJECTED,
        self::STATUS_CANCELLED,
    ];

    protected $fillable = [
        'visit_code',
        'institution_name',
        'pic_name',
        'phone',
        'visit_date',
        'start_time',
        'end_time',
        'estimated_visitors',
        'actual_visitors',
        'purpose',
        'letter_path',
        'status',
        'rejection_reason',
        'checked_in_at',
        'checked_out_at',
        'security_notes',
        'recorded_by',
        'approved_by',
    ];

    protected function casts(): array
    {
        return [
            'visit_date' => 'date',
            'estimated_visitors' => 'integer',
            'actual_visitors' => 'integer',
            'checked_in_at' => 'datetime',
            'checked_out_at' => 'datetime',
        ];
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function notificationLogs(): MorphMany
    {
        return $this->morphMany(NotificationLog::class, 'notifiable');
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    public function scopeForDate(Builder $query, string $date): Builder
    {
        return $query->whereDate('visit_date', $date);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_APPROVED => 'Disetujui',
            self::STATUS_REJECTED => 'Ditolak',
            self::STATUS_CANCELLED => 'Dibatalkan',
            default => 'Menunggu',
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_APPROVED => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            self::STATUS_REJECTED => 'bg-rose-50 text-rose-700 ring-rose-600/20',
            self::STATUS_CANCELLED => 'bg-slate-100 text-slate-600 ring-slate-500/20',
            default => 'bg-amber-50 text-amber-700 ring-amber-600/20',
        };
    }
}
