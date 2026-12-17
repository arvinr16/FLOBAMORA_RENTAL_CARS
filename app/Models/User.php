<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'customer_code',
        'name',
        'email',
        'phone',
        'role',
        'segment',
        'institution_name',
        'birth_date',
        'address',
        'loyalty_points',
        'annual_points',
        'member_level',
        'points_expire_at',
        'last_rental_at',
        'referral_code',
        'referred_by_user_id',
        'referral_rewarded',
        'ktp_path',
        'sim_path',
        'identity_status',
        'identity_notes',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'birth_date' => 'date',
            'points_expire_at' => 'datetime',
            'last_rental_at' => 'datetime',
            'referral_rewarded' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class);
    }

    public function vouchers(): HasMany
    {
        return $this->hasMany(LoyaltyVoucher::class);
    }

    public function pointLogs(): HasMany
    {
        return $this->hasMany(LoyaltyPointLog::class);
    }

    public function crmNotifications(): HasMany
    {
        return $this->hasMany(CrmNotification::class);
    }

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_by_user_id');
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(User::class, 'referred_by_user_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isOwner(): bool
    {
        return $this->role === 'owner';
    }

    public function isStaff(): bool
    {
        return in_array($this->role, ['admin', 'owner'], true);
    }

    public function isCustomer(): bool
    {
        return $this->role === 'customer';
    }

    public function getSegmentLabelAttribute(): string
    {
        return match ($this->segment) {
            'instansi' => 'Instansi / Dinas',
            'mahasiswa' => 'Mahasiswa & Warga Lokal',
            default => 'Wisatawan',
        };
    }

    public function getMemberLevelLabelAttribute(): string
    {
        return match ($this->member_level) {
            'gold' => 'Gold Member',
            'silver' => 'Silver Member',
            default => 'Bronze Member',
        };
    }

    public function getMemberDiscountPercentAttribute(): int
    {
        return match ($this->member_level) {
            'gold' => 10,
            'silver' => 5,
            default => 0,
        };
    }

    public function getInitialsAttribute(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        $initials = '';
        foreach (array_slice($parts, 0, 2) as $part) {
            $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        }

        return $initials ?: 'FL';
    }

    public function isInactiveOver90Days(): bool
    {
        if (! $this->last_rental_at) {
            return false;
        }

        return $this->last_rental_at->lte(now()->subDays(90));
    }

    public function isPointsExpiringSoon(): bool
    {
        if (! $this->points_expire_at || $this->loyalty_points <= 0) {
            return false;
        }

        return $this->points_expire_at->isFuture() && $this->points_expire_at->lte(now()->addDays(30));
    }

    public function getProgressPercentAttribute(): int
    {
        return match ($this->member_level) {
            'gold' => 100,
            'silver' => (int) min(99, max(50, 50 + (($this->annual_points - 250) / 500) * 50)),
            default => (int) min(49, max(8, ($this->annual_points / 250) * 50)),
        };
    }
}
