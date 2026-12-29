<?php

namespace App\Models;

use Database\Factories\BlackoutDateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BlackoutDate extends Model
{
    /** @use HasFactory<BlackoutDateFactory> */
    use HasFactory;

    public const SCOPE_ALL = 'all';

    public const SCOPE_BOOKING = 'booking';

    public const SCOPE_VISIT = 'visit';

    public const SCOPES = [
        self::SCOPE_ALL,
        self::SCOPE_BOOKING,
        self::SCOPE_VISIT,
    ];

    protected $fillable = [
        'date',
        'reason',
        'scope',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    public function scopeLabel(): string
    {
        return match ($this->scope) {
            self::SCOPE_BOOKING => 'Peminjaman Gedung',
            self::SCOPE_VISIT => 'Jadwal Kunjungan',
            default => 'Semua Layanan',
        };
    }
}
