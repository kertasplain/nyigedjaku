<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class SubmissionLink extends Model
{
    public const TYPE_ALL = 'all';

    public const TYPE_BOOKING = 'booking';

    public const TYPE_VISIT = 'visit';

    public const TYPES = [
        self::TYPE_ALL,
        self::TYPE_BOOKING,
        self::TYPE_VISIT,
    ];

    protected $fillable = [
        'token',
        'type',
        'recipient_name',
        'recipient_phone',
        'notes',
        'expires_at',
        'used_at',
        'submitted_type',
        'submitted_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function submitted(): MorphTo
    {
        return $this->morphTo();
    }

    public function isUsed(): bool
    {
        return $this->used_at !== null;
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isUsable(): bool
    {
        return ! $this->isUsed() && ! $this->isExpired();
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            self::TYPE_BOOKING => 'Peminjaman Gedung',
            self::TYPE_VISIT => 'Jadwal Kunjungan',
            default => 'Peminjaman Gedung / Kunjungan',
        };
    }

    public function statusLabel(): string
    {
        if ($this->isUsed()) {
            return 'Sudah Digunakan';
        }

        if ($this->isExpired()) {
            return 'Kedaluwarsa';
        }

        return 'Aktif';
    }

    public function statusBadgeClass(): string
    {
        if ($this->isUsed()) {
            return 'bg-brand-50 text-brand-700';
        }

        if ($this->isExpired()) {
            return 'bg-rose-50 text-rose-700';
        }

        return 'bg-emerald-50 text-emerald-700';
    }

    public function publicUrl(): string
    {
        return route('public.submission.form', $this->token);
    }
}
