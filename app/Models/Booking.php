<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    protected $fillable = [
        'booking_code',
        'user_id',
        'vehicle_id',
        'service_type',
        'with_driver',
        'with_tour_package',
        'tour_route',
        'pickup_location',
        'start_date',
        'end_date',
        'duration_days',
        'base_price',
        'driver_fee',
        'tour_fee',
        'delivery_fee',
        'member_discount_percent',
        'member_discount_amount',
        'promo_id',
        'promo_code',
        'promo_discount_amount',
        'voucher_id',
        'voucher_discount_amount',
        'total_price',
        'cross_sell_revenue',
        'payment_method',
        'payment_status',
        'payment_proof_path',
        'ktp_path',
        'sim_path',
        'document_status',
        'status',
        'points_earned',
        'points_awarded',
        'invoice_number',
        'notes',
        'admin_notes',
        'verified_by',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'with_driver' => 'boolean',
            'with_tour_package' => 'boolean',
            'points_awarded' => 'boolean',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function promo(): BelongsTo
    {
        return $this->belongsTo(Promo::class);
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(LoyaltyVoucher::class, 'voucher_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'pending' => 'Menunggu Verifikasi',
            'confirmed' => 'Terjadwal',
            'ongoing' => 'Sedang Berjalan',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
            default => ucfirst($this->status),
        };
    }

    public function getServiceSummaryAttribute(): string
    {
        $parts = [];
        $parts[] = match ($this->service_type) {
            'mingguan' => 'Paket Mingguan',
            'bulanan' => 'Kontrak Bulanan',
            'tahunan' => 'Kontrak Tahunan',
            'tour' => 'Paket Tour Jogja',
            default => $this->with_driver ? 'Dengan Sopir Jogja' : 'Lepas Kunci',
        };

        if ($this->with_driver && $this->service_type !== 'harian') {
            $parts[] = 'Dengan Sopir';
        }
        if ($this->with_tour_package && $this->service_type !== 'tour') {
            $parts[] = 'Tour Jogja';
        }

        return implode(' + ', $parts);
    }

    public function getPaymentMethodLabelAttribute(): string
    {
        return match ($this->payment_method) {
            'qris' => 'QRIS Instan',
            'transfer_bank' => 'Transfer Bank (BCA / Mandiri / BRI)',
            'virtual_account' => 'Virtual Account',
            'invoice_instansi' => 'Invoicing Bulanan Instansi (Faktur)',
            default => strtoupper($this->payment_method),
        };
    }
}
