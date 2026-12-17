<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\CrmNotification;
use App\Models\LoyaltyPointLog;
use App\Models\LoyaltyVoucher;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LoyaltyService
{
    public function determineLevel(int $annualPoints): string
    {
        if ($annualPoints >= 750) {
            return 'gold';
        }
        if ($annualPoints >= 250) {
            return 'silver';
        }

        return 'bronze';
    }

    public function awardPoints(
        User $user,
        int $points,
        string $type,
        string $description,
        ?string $referenceType = null,
        ?int $referenceId = null,
        bool $extendExpiry = false
    ): void {
        if ($points <= 0) {
            return;
        }

        DB::transaction(function () use ($user, $points, $type, $description, $referenceType, $referenceId, $extendExpiry) {
            $user->refresh();
            $oldLevel = $user->member_level;

            $user->loyalty_points += $points;
            $user->annual_points += $points;
            $newLevel = $this->determineLevel($user->annual_points);
            $user->member_level = $newLevel;

            if ($extendExpiry || ! $user->points_expire_at) {
                $user->points_expire_at = now()->addMonths(12);
            }

            $user->save();

            LoyaltyPointLog::create([
                'user_id' => $user->id,
                'type' => $type,
                'points' => $points,
                'balance_after' => $user->loyalty_points,
                'description' => $description,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
            ]);

            if ($newLevel !== $oldLevel) {
                $levelTitle = strtoupper($newLevel);
                $benefit = $newLevel === 'gold'
                    ? 'diskon otomatis 10% & gratis antar area Yogyakarta (Stasiun/Bandara)'
                    : 'diskon otomatis 5% & prioritas konfirmasi unit high season';

                $this->notify(
                    $user,
                    'whatsapp',
                    'loyalty',
                    "Selamat! Anda Naik ke {$levelTitle} Member",
                    "Akumulasi poin tahunan Anda mencapai {$user->annual_points} Poin. Nikmati {$benefit} di Rental Mobil Flobamora Jogja."
                );
            }
        });
    }

    public function processCompletedBookingRewards(Booking $booking): void
    {
        if ($booking->points_awarded) {
            return;
        }

        $user = $booking->user;
        $earned = (int) (floor($booking->total_price / 100000) * 10);

        DB::transaction(function () use ($booking, $user, $earned) {
            $booking->update([
                'points_earned' => $earned,
                'points_awarded' => true,
                'completed_at' => $booking->completed_at ?? now(),
            ]);

            $user->update([
                'last_rental_at' => now(),
                'points_expire_at' => now()->addMonths(12),
            ]);

            if ($earned > 0) {
                $this->awardPoints(
                    $user,
                    $earned,
                    'booking_reward',
                    "Poin transaksi selesai booking {$booking->booking_code} (Rp " . number_format($booking->total_price, 0, ',', '.') . ')',
                    'booking',
                    $booking->id,
                    true
                );

                $this->notify(
                    $user,
                    'whatsapp',
                    'loyalty',
                    "+{$earned} Poin Loyalitas Masuk!",
                    "Terima kasih telah menyewa di Flobamora Jogja (Booking {$booking->booking_code}). Saldo Anda bertambah +{$earned} Poin. Bagikan ulasan Anda untuk mendapatkan bonus +25 Poin lagi!"
                );
            }

            // Bonus referral +50 poin saat transaksi pertama selesai
            if ($user->referred_by_user_id && ! $user->referral_rewarded) {
                $referrer = User::find($user->referred_by_user_id);
                if ($referrer) {
                    $this->awardPoints(
                        $referrer,
                        50,
                        'referral_bonus',
                        "Bonus referral: {$user->name} menyelesaikan penyewaan pertama ({$booking->booking_code})",
                        'user',
                        $user->id
                    );

                    $this->notify(
                        $referrer,
                        'whatsapp',
                        'loyalty',
                        'Bonus Referral +50 Poin!',
                        "Rekan Anda ({$user->name}) berhasil menyelesaikan penyewaan pertama dengan kode rujukan Anda. +50 Poin telah masuk ke saldo Anda."
                    );
                }

                $user->update(['referral_rewarded' => true]);
            }
        });
    }

    // Tukar poin: 100 poin = diskon Rp10.000, 400 poin = gratis sopir 1 hari (perlu cek jadwal admin)
    public function redeemPoints(User $user, string $rewardType): array
    {
        $catalog = [
            'discount_10k' => [
                'points' => 100,
                'title' => 'Potongan Tagihan Rp 10.000 (100 Poin)',
                'discount_amount' => 10000,
                'status' => 'active',
                'prefix' => 'VCR-10K-',
            ],
            'free_driver_1d' => [
                'points' => 400,
                'title' => 'Gratis Biaya Sopir 1 Hari (400 Poin)',
                'discount_amount' => 150000,
                'status' => 'pending_admin',
                'prefix' => 'VCR-DRV-',
            ],
        ];

        if (! isset($catalog[$rewardType])) {
            return ['ok' => false, 'message' => 'Pilihan penukaran poin tidak valid.'];
        }

        $item = $catalog[$rewardType];

        if ($user->loyalty_points < $item['points']) {
            $shortage = $item['points'] - $user->loyalty_points;

            return [
                'ok' => false,
                'insufficient' => true,
                'message' => "Saldo poin Anda kurang {$shortage} poin untuk menukar {$item['title']}. Tambah poin melalui transaksi sewa (10 poin / Rp 100rb), kirim ulasan (+25 poin), atau ajak teman dengan kode referral (+50 poin).",
            ];
        }

        $voucher = DB::transaction(function () use ($user, $rewardType, $item) {
            $user->refresh();
            $user->loyalty_points -= $item['points'];
            $user->save();

            $code = $item['prefix'] . strtoupper(Str::random(5));

            $voucher = LoyaltyVoucher::create([
                'user_id' => $user->id,
                'code' => $code,
                'type' => $rewardType,
                'title' => $item['title'],
                'points_spent' => $item['points'],
                'discount_amount' => $item['discount_amount'],
                'status' => $item['status'],
                'expires_at' => now()->addMonths(3),
                'notes' => $rewardType === 'free_driver_1d'
                    ? 'Menunggu verifikasi penjadwalan sopir oleh Admin Sleman.'
                    : 'Voucher aktif dan langsung dapat digunakan pada pemesanan berikutnya.',
            ]);

            LoyaltyPointLog::create([
                'user_id' => $user->id,
                'type' => 'redemption',
                'points' => -$item['points'],
                'balance_after' => $user->loyalty_points,
                'description' => "Penukaran poin: {$item['title']} (Kode {$code})",
                'reference_type' => 'voucher',
                'reference_id' => $voucher->id,
            ]);

            $notifText = $rewardType === 'free_driver_1d'
                ? "Permintaan tukar 400 poin untuk Gratis Sopir 1 Hari (Kode: {$code}) telah dicatat dan sedang diverifikasi penjadwalan sopirnya oleh Admin Sleman."
                : "Selamat! Voucher Potongan Rp 10.000 (Kode: {$code}) berstatus Tertukar dan siap digunakan di halaman booking berikutnya.";

            $this->notify($user, 'whatsapp', 'loyalty', 'Penukaran Poin Loyalitas Berhasil', $notifText);

            return $voucher;
        });

        return [
            'ok' => true,
            'voucher' => $voucher,
            'message' => $rewardType === 'free_driver_1d'
                ? "Penukaran berhasil! Kode voucher {$voucher->code} sedang menunggu verifikasi jadwal sopir oleh Admin."
                : "Penukaran berhasil! Voucher {$voucher->code} berstatus Tertukar dan siap digunakan saat booking.",
        ];
    }

    public function ensureBirthdayReward(User $user): ?LoyaltyVoucher
    {
        if (! $user->isCustomer() || ! $user->birth_date) {
            return null;
        }

        if ((int) $user->birth_date->format('m') !== (int) now()->format('m')) {
            return null;
        }

        $codePrefix = 'BDAY-FLB-' . now()->format('Ym') . '-' . $user->id;
        $existing = LoyaltyVoucher::where('user_id', $user->id)
            ->where('type', 'birthday_75k')
            ->whereYear('created_at', now()->year)
            ->first();

        if ($existing) {
            return $existing;
        }

        $voucher = LoyaltyVoucher::create([
            'user_id' => $user->id,
            'code' => $codePrefix,
            'type' => 'birthday_75k',
            'title' => 'Hadiah Ulang Tahun Flobamora Rp 75.000',
            'points_spent' => 0,
            'discount_amount' => 75000,
            'status' => 'active',
            'expires_at' => now()->endOfMonth(),
            'notes' => 'Hadiah ulang tahun otomatis di bulan kelahiran Anda.',
        ]);

        $this->notify(
            $user,
            'whatsapp',
            'birthday',
            'Selamat Ulang Tahun! Voucher Rp 75.000 Tersedia',
            "Selamat ulang tahun {$user->name}! Voucher potongan Rp 75.000 ({$voucher->code}) telah ditambahkan otomatis ke akun Flobamora Anda."
        );

        return $voucher;
    }

    public function notify(
        User $user,
        string $channel,
        string $category,
        string $title,
        string $message
    ): CrmNotification {
        return CrmNotification::create([
            'user_id' => $user->id,
            'channel' => $channel,
            'category' => $category,
            'title' => $title,
            'message' => $message,
            'is_read' => false,
            'sent_at' => now(),
        ]);
    }
}
