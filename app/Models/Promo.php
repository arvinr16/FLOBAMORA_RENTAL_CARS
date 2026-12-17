<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Promo extends Model
{
    protected $fillable = [
        'code',
        'title',
        'description',
        'target_segment',
        'discount_type',
        'discount_value',
        'max_discount',
        'min_transaction',
        'valid_from',
        'valid_until',
        'usage_limit',
        'used_count',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'valid_from' => 'date',
            'valid_until' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function getTargetSegmentLabelAttribute(): string
    {
        return match ($this->target_segment) {
            'wisatawan' => 'Segmen Wisatawan',
            'instansi' => 'Segmen Instansi / Dinas',
            'mahasiswa' => 'Segmen Mahasiswa & Lokal',
            'new_customer' => 'Pelanggan Baru',
            'inactive_90d' => 'Win-Back (>90 Hari)',
            default => 'Semua Segmen',
        };
    }

    public function isCurrentlyValid(): bool
    {
        if (! $this->is_active) {
            return false;
        }
        $today = now()->startOfDay();
        if ($this->valid_from && $today->lt($this->valid_from)) {
            return false;
        }
        if ($this->valid_until && $today->gt($this->valid_until)) {
            return false;
        }
        if ($this->usage_limit !== null && $this->used_count >= $this->usage_limit) {
            return false;
        }

        return true;
    }
}
