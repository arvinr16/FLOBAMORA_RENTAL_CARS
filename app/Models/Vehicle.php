<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehicle extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'brand',
        'category',
        'segment_tag',
        'badge_label',
        'transmission',
        'seats',
        'fuel_type',
        'year',
        'total_units',
        'available_units',
        'daily_price',
        'driver_daily_fee',
        'weekly_price',
        'monthly_price',
        'tour_package_price',
        'requires_driver',
        'delivery_note',
        'description',
        'features',
        'image_path',
        'rating_avg',
        'total_bookings',
        'is_featured',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'features' => 'array',
            'requires_driver' => 'boolean',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'rating_avg' => 'float',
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

    public function getAvailabilityStatusAttribute(): string
    {
        if ($this->available_units <= 0) {
            return 'habis';
        }
        if ($this->available_units <= 2) {
            return 'terbatas';
        }

        return 'ready';
    }

    public function getAvailabilityBadgeTextAttribute(): string
    {
        if ($this->available_units <= 0) {
            return 'Sedang Disewa Semua';
        }
        if ($this->available_units <= 2) {
            return "Sisa {$this->available_units} Unit";
        }

        return "Ready • {$this->available_units} Unit";
    }

    public function getImageUrlAttribute(): string
    {
        if (str_starts_with($this->image_path, 'http')) {
            return $this->image_path;
        }

        return asset($this->image_path);
    }

    public function getWithDriverDailyPriceAttribute(): int
    {
        return (int) ($this->daily_price + $this->driver_daily_fee);
    }

    public function recalculateRating(): void
    {
        $avg = $this->reviews()->where('is_approved', true)->avg('rating');
        if ($avg !== null) {
            $this->update(['rating_avg' => round((float) $avg, 2)]);
        }
    }
}
