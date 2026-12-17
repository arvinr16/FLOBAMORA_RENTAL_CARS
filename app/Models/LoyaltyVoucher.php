<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoyaltyVoucher extends Model
{
    protected $fillable = [
        'user_id',
        'code',
        'type',
        'title',
        'points_spent',
        'discount_amount',
        'status',
        'verified_by',
        'verified_at',
        'used_in_booking_id',
        'expires_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'pending_admin' => 'Menunggu Verifikasi Jadwal Sopir',
            'active' => 'Tertukar (Siap Dipakai)',
            'used' => 'Sudah Digunakan',
            'expired' => 'Kedaluwarsa',
            'rejected' => 'Ditolak (Poin Dikembalikan)',
            default => ucfirst($this->status),
        };
    }

    public function isUsable(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }
        if ($this->expires_at && $this->expires_at->isPast()) {
            return false;
        }

        return true;
    }
}
