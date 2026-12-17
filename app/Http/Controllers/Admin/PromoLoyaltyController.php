<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LoyaltyVoucher;
use App\Models\Promo;
use App\Services\LoyaltyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PromoLoyaltyController extends Controller
{
    public function __construct(private readonly LoyaltyService $loyaltyService) {}

    public function index()
    {
        $promos = Promo::latest()->get();
        $pendingVouchers = LoyaltyVoucher::with('user')
            ->where('status', 'pending_admin')
            ->latest()
            ->get();
        $recentVouchers = LoyaltyVoucher::with('user')->latest()->take(15)->get();

        return view('admin.promos', compact('promos', 'pendingVouchers', 'recentVouchers'));
    }

    public function storePromo(Request $request)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:promos,code'],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
            'target_segment' => ['required', 'in:all,wisatawan,instansi,mahasiswa,new_customer,inactive_90d'],
            'discount_type' => ['required', 'in:percentage,fixed'],
            'discount_value' => ['required', 'integer', 'min:1'],
            'max_discount' => ['nullable', 'integer', 'min:0'],
            'min_transaction' => ['nullable', 'integer', 'min:0'],
            'valid_until' => ['nullable', 'date'],
        ]);

        Promo::create([
            'code' => strtoupper(trim($validated['code'])),
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'target_segment' => $validated['target_segment'],
            'discount_type' => $validated['discount_type'],
            'discount_value' => $validated['discount_value'],
            'max_discount' => ($validated['max_discount'] ?? null) ?: null,
            'min_transaction' => ($validated['min_transaction'] ?? null) ?: 0,
            'valid_from' => now()->toDateString(),
            'valid_until' => ($validated['valid_until'] ?? null) ?: null,
            'is_active' => true,
            'created_by' => Auth::id(),
        ]);

        return back()->with('success', 'Kode promo terpersonalisasi baru berhasil diterbitkan.');
    }

    public function togglePromo(Promo $promo)
    {
        $promo->update(['is_active' => ! $promo->is_active]);

        return back()->with('success', "Status promo {$promo->code} diperbarui.");
    }

    public function destroyPromo(Promo $promo)
    {
        $code = $promo->code;
        $promo->delete();

        return back()->with('success', "Promo {$code} telah dihapus.");
    }

    public function verifyVoucher(Request $request, LoyaltyVoucher $voucher)
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'notes' => ['nullable', 'string', 'max:300'],
        ]);

        if ($voucher->status !== 'pending_admin') {
            return back()->with('error', 'Voucher ini sudah diproses sebelumnya.');
        }

        if ($validated['decision'] === 'approve') {
            $voucher->update([
                'status' => 'active',
                'verified_by' => Auth::id(),
                'verified_at' => now(),
                'notes' => ($validated['notes'] ?? null) ?: 'Jadwal sopir tersedia dan disetujui Admin Sleman. Voucher berstatus Tertukar.',
            ]);

            $this->loyaltyService->notify(
                $voucher->user,
                'whatsapp',
                'loyalty',
                "Voucher {$voucher->code} Disetujui (Tertukar)!",
                "Penukaran 400 Poin untuk Gratis Biaya Sopir 1 Hari (Kode: {$voucher->code}) telah diverifikasi Admin. Gunakan saat pemesanan berikutnya!"
            );

            return back()->with('success', "Voucher {$voucher->code} disetujui dan berstatus Tertukar.");
        }

        // Kembalikan poin jika pengajuan ditolak
        $voucher->update([
            'status' => 'rejected',
            'verified_by' => Auth::id(),
            'verified_at' => now(),
            'notes' => ($validated['notes'] ?? null) ?: 'Jadwal sopir sedang penuh; poin dikembalikan ke saldo Anda.',
        ]);

        if ($voucher->points_spent > 0) {
            $this->loyaltyService->awardPoints(
                $voucher->user,
                $voucher->points_spent,
                'manual_adjustment',
                "Pengembalian poin penukaran voucher {$voucher->code} yang dibatalkan",
                'voucher',
                $voucher->id
            );
        }

        return back()->with('success', "Voucher {$voucher->code} ditolak dan {$voucher->points_spent} poin telah dikembalikan ke pelanggan.");
    }
}
