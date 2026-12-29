<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Services\RoleService;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Jetstream\HasProfilePhoto;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens;

    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasProfilePhoto;
    use HasRoles;
    use Notifiable;
    use TwoFactorAuthenticatable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_recovery_codes',
        'two_factor_secret',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'profile_photo_url',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function hasPermissionSafely(string $permission): bool
    {
        try {
            return $this->can($permission);
        } catch (PermissionDoesNotExist) {
            return false;
        }
    }

    public function canVerifyBookings(): bool
    {
        return $this->hasRole('kasubbag_umpeg') || $this->hasPermissionSafely('bookings.verify');
    }

    public function canVerifyVisits(): bool
    {
        return $this->hasRole('petugas_layanan') || $this->hasPermissionSafely('visits.verify');
    }

    public function isVisitReceiverOnly(): bool
    {
        return $this->hasRole('kabid_perpustakaan')
            && ! $this->hasRole('superadmin')
            && ! $this->canVerifyVisits();
    }

    /**
     * @return array<int, string>
     */
    public function allowedSubmissionLinkTypes(): array
    {
        if ($this->hasAnyRole(['superadmin', 'cs', 'petugas_lapangan']) || $this->hasPermissionSafely('submission_links.manage')) {
            return [SubmissionLink::TYPE_ALL, SubmissionLink::TYPE_BOOKING, SubmissionLink::TYPE_VISIT];
        }

        $types = [];

        if ($this->canVerifyBookings() || $this->hasPermissionSafely('bookings.view')) {
            $types[] = SubmissionLink::TYPE_BOOKING;
        }

        if ($this->canVerifyVisits() || ($this->hasPermissionSafely('visits.view') && ! $this->isVisitReceiverOnly())) {
            $types[] = SubmissionLink::TYPE_VISIT;
        }

        return $types;
    }

    public function canGenerateSubmissionLinks(): bool
    {
        return $this->allowedSubmissionLinkTypes() !== [];
    }

    public function roleLabel(): string
    {
        foreach (array_keys(RoleService::SYSTEM_ROLES) as $systemRole) {
            if ($this->hasRole($systemRole)) {
                return RoleService::labelFor($systemRole);
            }
        }

        $firstRole = $this->roles->first()?->name;

        return $firstRole ? RoleService::labelFor($firstRole) : 'Pengguna';
    }
}
