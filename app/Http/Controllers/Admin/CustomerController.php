<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LoyaltyVoucher;
use App\Models\User;
use App\Services\LoyaltyService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CustomerController extends Controller
{
    public function __construct(private readonly LoyaltyService $loyaltyService) {}

    public function index(Request $request)
    {
        $segment = $request->query('segmen', 'semua');
        $level = $request->query('level', 'semua');
        $filter = $request->query('filter', 'semua');

        $query = User::where('role', 'customer')
            ->withCount(['bookings' => fn ($q) => $q->where('status', '!=', 'cancelled')])
            ->withSum(['bookings as total_spent' => fn ($q) => $q->where('status', '!=', 'cancelled')], 'total_price')
            ->latest();

        if (in_array($segment, ['wisatawan', 'instansi', 'mahasiswa'], true)) {
            $query->where('segment', $segment);
        }

        if (in_array($level, ['bronze', 'silver', 'gold'], true)) {
            $query->where('member_level', $level);
        }

        if ($filter === 'inactive_90d') {
            $query->whereNotNull('last_rental_at')->where('last_rental_at', '<=', now()->subDays(90));
        } elseif ($filter === 'expiring_points') {
            $query->where('loyalty_points', '>', 0)
                ->whereNotNull('points_expire_at')
                ->whereBetween('points_expire_at', [now(), now()->addDays(30)]);
        }

        $customers = $query->paginate(15)->withQueryString();

        return view('admin.customers', compact('customers', 'segment', 'level', 'filter'));
    }

    public function verifyIdentity(Request $request, User $customer)
    {
        $validated = $request->validate([
            'identity_status' => ['required', 'in:verified,rejected,pending'],
            'identity_notes' => ['nullable', 'string', 'max:300'],
        ]);

        $customer->update($validated);

        $msg = $validated['identity_status'] === 'verified'
            ? 'Dokumen e-KTP & SIM A Anda telah diverifikasi oleh Admin Flobamora. Kini Anda bisa melakukan booking lepas kunci instan!'
            : 'Dokumen identitas Anda memerlukan pembaruan: ' . (($validated['identity_notes'] ?? null) ?: 'Silakan unggah ulang foto e-KTP/SIM yang lebih jelas.');

        $this->loyaltyService->notify($customer, 'whatsapp', 'identity', 'Status Verifikasi Identitas', $msg);

        return back()->with('success', "Status identitas {$customer->name} diperbarui.");
    }

    public function sendWinBack(User $customer)
    {
        $code = 'WINBACK-' . strtoupper(Str::random(5));

        LoyaltyVoucher::create([
            'user_id' => $customer->id,
            'code' => $code,
            'type' => 'winback_reward',
            'title' => 'Voucher Reaktivasi Win-Back Rp 100.000',
            'points_spent' => 0,
            'discount_amount' => 100000,
            'status' => 'active',
            'expires_at' => now()->addDays(30),
            'notes' => 'Kampanye Win-Back pelanggan tidak aktif >90 hari.',
        ]);

        $this->loyaltyService->notify(
            $customer,
            'whatsapp',
            'winback',
            'Kangen Jogja? Voucher Rp 100.000 Khusus Anda!',
            "Halo {$customer->name}, sudah lebih dari 90 hari sejak perjalanan terakhir Anda bersama Flobamora Jogja. Gunakan voucher {$code} (Potongan Rp 100.000) atau kode KEMBALI20 (Diskon 20%) untuk perjalanan berikutnya!"
        );

        return back()->with('success', "Voucher reaktivasi Win-Back ({$code}) berhasil dikirim ke {$customer->name} via WhatsApp & Dashboard Akun.");
    }

    public function adjustPoints(Request $request, User $customer)
    {
        $validated = $request->validate([
            'points' => ['required', 'integer', 'min:10', 'max:2000'],
            'reason' => ['required', 'string', 'max:200'],
        ]);

        $this->loyaltyService->awardPoints(
            $customer,
            (int) $validated['points'],
            'manual_adjustment',
            $validated['reason']
        );

        return back()->with('success', "+{$validated['points']} Poin berhasil ditambahkan ke akun {$customer->name}.");
    }
}
