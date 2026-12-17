<?php

namespace App\Services;

use App\Models\LoyaltyVoucher;
use App\Models\Promo;
use App\Models\User;
use App\Models\Vehicle;

class BookingPricingService
{
    public function calculate(
        Vehicle $vehicle,
        ?User $user,
        string $serviceType,
        int $durationDays,
        bool $withDriver,
        bool $withTourPackage,
        string $pickupLocation,
        ?string $promoCode = null,
        ?int $voucherId = null
    ): array {
        $durationDays = max(1, $durationDays);

        if ($vehicle->requires_driver) {
            $withDriver = true;
        }

        $basePrice = match ($serviceType) {
            'mingguan' => (int) ceil($durationDays / 7) * $vehicle->weekly_price,
            'bulanan' => (int) ceil($durationDays / 30) * $vehicle->monthly_price,
            'tahunan' => (int) ceil($durationDays / 365) * ($vehicle->monthly_price * 11),
            'tour' => $vehicle->daily_price * $durationDays,
            default => $vehicle->daily_price * $durationDays,
        };

        $driverFee = $withDriver ? ($vehicle->driver_daily_fee * $durationDays) : 0;

        // Diskon 15% untuk paket tour yang dipesan bersama sewa mobil
        $tourFee = 0;
        if ($withTourPackage || $serviceType === 'tour') {
            $tourFee = (int) round($vehicle->tour_package_price * 0.85);
        }

        $deliveryFee = 0;
        if (str_contains($pickupLocation, 'Bandara YIA')) {
            $deliveryFee = ($user && $user->member_level === 'gold') ? 0 : 100000;
        }

        $subtotal = $basePrice + $driverFee + $tourFee + $deliveryFee;

        $memberDiscountPercent = $user ? $user->member_discount_percent : 0;
        $memberDiscountAmount = (int) round($subtotal * ($memberDiscountPercent / 100));

        $afterMember = max(0, $subtotal - $memberDiscountAmount);

        $promo = null;
        $promoDiscountAmount = 0;
        $promoMessage = null;
        $promoError = null;

        if ($promoCode && trim($promoCode) !== '') {
            $normalizedCode = strtoupper(trim($promoCode));
            $promo = Promo::where('code', $normalizedCode)->first();

            if (! $promo || ! $promo->isCurrentlyValid()) {
                $promoError = "Kode promo \"{$normalizedCode}\" tidak ditemukan atau sudah tidak berlaku.";
                $promo = null;
            } elseif ($subtotal < $promo->min_transaction) {
                $promoError = 'Minimal transaksi untuk promo ini adalah Rp ' . number_format($promo->min_transaction, 0, ',', '.') . '.';
                $promo = null;
            } elseif ($user && ! $this->isEligibleForPromo($user, $promo)) {
                $promoError = "Promo \"{$promo->code}\" khusus untuk {$promo->target_segment_label}.";
                $promo = null;
            } else {
                if ($promo->discount_type === 'percentage') {
                    $raw = (int) round($afterMember * ($promo->discount_value / 100));
                    $promoDiscountAmount = $promo->max_discount ? min($raw, $promo->max_discount) : $raw;
                } else {
                    $promoDiscountAmount = min($afterMember, (int) $promo->discount_value);
                }
                $promoMessage = "Promo {$promo->code} diterapkan (-Rp " . number_format($promoDiscountAmount, 0, ',', '.') . ').';
            }
        }

        $afterPromo = max(0, $afterMember - $promoDiscountAmount);

        $voucher = null;
        $voucherDiscountAmount = 0;
        if ($voucherId && $user) {
            $candidate = LoyaltyVoucher::where('id', $voucherId)
                ->where('user_id', $user->id)
                ->first();

            if ($candidate && $candidate->isUsable()) {
                if ($candidate->type === 'free_driver_1d') {
                    if ($withDriver) {
                        $voucher = $candidate;
                        $voucherDiscountAmount = min($driverFee, (int) $vehicle->driver_daily_fee);
                    }
                } else {
                    $voucher = $candidate;
                    $voucherDiscountAmount = min($afterPromo, (int) $candidate->discount_amount);
                }
            }
        }

        $totalPrice = max(0, $afterPromo - $voucherDiscountAmount);

        $crossSellRevenue = 0;
        if ($withDriver && ! $vehicle->requires_driver) {
            $crossSellRevenue += $driverFee;
        }
        if ($withTourPackage || $serviceType === 'tour') {
            $crossSellRevenue += $tourFee;
        }

        $estimatedPoints = (int) (floor($totalPrice / 100000) * 10);

        return [
            'base_price' => $basePrice,
            'driver_fee' => $driverFee,
            'tour_fee' => $tourFee,
            'delivery_fee' => $deliveryFee,
            'subtotal' => $subtotal,
            'member_discount_percent' => $memberDiscountPercent,
            'member_discount_amount' => $memberDiscountAmount,
            'promo' => $promo,
            'promo_discount_amount' => $promoDiscountAmount,
            'promo_message' => $promoMessage,
            'promo_error' => $promoError,
            'voucher' => $voucher,
            'voucher_discount_amount' => $voucherDiscountAmount,
            'total_price' => $totalPrice,
            'cross_sell_revenue' => $crossSellRevenue,
            'estimated_points' => $estimatedPoints,
        ];
    }

    public function isEligibleForPromo(User $user, Promo $promo): bool
    {
        return match ($promo->target_segment) {
            'all' => true,
            'wisatawan' => $user->segment === 'wisatawan',
            'instansi' => $user->segment === 'instansi',
            'mahasiswa' => $user->segment === 'mahasiswa',
            'new_customer' => $user->bookings()->where('status', '!=', 'cancelled')->count() === 0,
            'inactive_90d' => $user->isInactiveOver90Days(),
            default => true,
        };
    }
}
