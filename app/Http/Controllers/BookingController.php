<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\LoyaltyVoucher;
use App\Models\Promo;
use App\Models\Vehicle;
use App\Services\BookingPricingService;
use App\Services\DocumentSecurityService;
use App\Services\LoyaltyService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{
    public function __construct(
        private readonly BookingPricingService $pricingService,
        private readonly DocumentSecurityService $docService,
        private readonly LoyaltyService $loyaltyService
    ) {}

    public function create(Request $request, ?Vehicle $vehicle = null)
    {
        $vehicles = Vehicle::where('is_active', true)->orderByDesc('is_featured')->orderBy('daily_price')->get();
        $selectedVehicle = $vehicle ?: $vehicles->firstWhere('slug', 'toyota-innova-reborn-24') ?: $vehicles->first();

        $user = Auth::user();
        $usableVouchers = $user
            ? LoyaltyVoucher::where('user_id', $user->id)
                ->where('status', 'active')
                ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->get()
            : collect();

        $availablePromos = Promo::where('is_active', true)
            ->where(fn ($q) => $q->whereNull('valid_until')->orWhere('valid_until', '>=', now()->toDateString()))
            ->get()
            ->filter(fn (Promo $p) => ! $user || $this->pricingService->isEligibleForPromo($user, $p));

        $prefillPromo = strtoupper((string) $request->query('promo', ''));
        $prefillService = $request->query('layanan', 'harian');
        $prefillPickup = $request->query('lokasi', 'Garasi Wedomartani, Ngemplak, Sleman');
        $prefillTour = $request->boolean('tour', false);

        return view('pages.booking', compact(
            'vehicles',
            'selectedVehicle',
            'usableVouchers',
            'availablePromos',
            'prefillPromo',
            'prefillService',
            'prefillPickup',
            'prefillTour'
        ));
    }

    public function calculate(Request $request)
    {
        $validated = $request->validate([
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'service_type' => ['required', 'in:harian,mingguan,bulanan,tahunan,tour'],
            'duration_days' => ['required', 'integer', 'min:1', 'max:365'],
            'with_driver' => ['nullable', 'boolean'],
            'with_tour_package' => ['nullable', 'boolean'],
            'pickup_location' => ['nullable', 'string'],
            'promo_code' => ['nullable', 'string'],
            'voucher_id' => ['nullable', 'integer'],
        ]);

        $vehicle = Vehicle::findOrFail($validated['vehicle_id']);
        $result = $this->pricingService->calculate(
            $vehicle,
            Auth::user(),
            $validated['service_type'],
            (int) $validated['duration_days'],
            (bool) ($validated['with_driver'] ?? false),
            (bool) ($validated['with_tour_package'] ?? false),
            (string) ($validated['pickup_location'] ?? 'Garasi Wedomartani, Ngemplak, Sleman'),
            $validated['promo_code'] ?? null,
            $validated['voucher_id'] ?? null
        );

        return response()->json([
            'base_price' => $result['base_price'],
            'driver_fee' => $result['driver_fee'],
            'tour_fee' => $result['tour_fee'],
            'delivery_fee' => $result['delivery_fee'],
            'subtotal' => $result['subtotal'],
            'member_discount_percent' => $result['member_discount_percent'],
            'member_discount_amount' => $result['member_discount_amount'],
            'promo_discount_amount' => $result['promo_discount_amount'],
            'promo_message' => $result['promo_message'],
            'promo_error' => $result['promo_error'],
            'voucher_discount_amount' => $result['voucher_discount_amount'],
            'total_price' => $result['total_price'],
            'estimated_points' => $result['estimated_points'],
            'available_units' => $vehicle->available_units,
            'requires_driver' => $vehicle->requires_driver,
        ]);
    }

    public function store(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'service_type' => ['required', 'in:harian,mingguan,bulanan,tahunan,tour'],
            'pickup_location' => ['required', 'string', 'max:200'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'duration_days' => ['required', 'integer', 'min:1', 'max:365'],
            'with_driver' => ['nullable', 'boolean'],
            'with_tour_package' => ['nullable', 'boolean'],
            'tour_route' => ['nullable', 'string', 'max:200'],
            'promo_code' => ['nullable', 'string', 'max:40'],
            'voucher_id' => ['nullable', 'integer'],
            'payment_method' => ['required', 'in:qris,transfer_bank,virtual_account,invoice_instansi'],
            'ktp_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'sim_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'start_date.after_or_equal' => 'Tanggal mulai sewa tidak boleh sebelum hari ini.',
            'ktp_file.max' => 'Ukuran file e-KTP maksimal 5 MB.',
            'sim_file.max' => 'Ukuran file SIM A maksimal 5 MB.',
        ]);

        $vehicle = Vehicle::findOrFail($validated['vehicle_id']);

        if ($vehicle->available_units <= 0) {
            return back()->withInput()->with('error', "Maaf, seluruh unit {$vehicle->name} sedang disewa saat ini. Silakan pilih unit lain yang ready.");
        }

        $withDriver = $vehicle->requires_driver || $request->boolean('with_driver');
        $withTour = $request->boolean('with_tour_package') || $validated['service_type'] === 'tour';

        $hasExistingKtp = ! empty($user->ktp_path) || $user->identity_status === 'verified';
        if (! $withDriver && ! $hasExistingKtp && ! $request->hasFile('ktp_file')) {
            return back()->withInput()->withErrors([
                'ktp_file' => 'Untuk layanan lepas kunci, mohon unggah foto e-KTP Anda (terenkripsi AES-256).',
            ]);
        }

        if ($validated['payment_method'] === 'invoice_instansi' && $user->segment !== 'instansi') {
            return back()->withInput()->withErrors([
                'payment_method' => 'Metode Invoicing Bulanan hanya tersedia untuk segmen Instansi / Dinas.',
            ]);
        }

        $pricing = $this->pricingService->calculate(
            $vehicle,
            $user,
            $validated['service_type'],
            (int) $validated['duration_days'],
            $withDriver,
            $withTour,
            $validated['pickup_location'],
            $validated['promo_code'] ?? null,
            ! empty($validated['voucher_id']) ? (int) $validated['voucher_id'] : null
        );

        $ktpPath = $user->ktp_path;
        $simPath = $user->sim_path;

        if ($request->hasFile('ktp_file')) {
            $ktpPath = $this->docService->storeEncrypted($request->file('ktp_file'), 'ktp');
            $user->ktp_path = $ktpPath;
            if ($user->identity_status === 'unverified') {
                $user->identity_status = 'pending';
            }
            $user->save();
        }

        if ($request->hasFile('sim_file')) {
            $simPath = $this->docService->storeEncrypted($request->file('sim_file'), 'sim');
            $user->sim_path = $simPath;
            if ($user->identity_status === 'unverified') {
                $user->identity_status = 'pending';
            }
            $user->save();
        }

        $booking = DB::transaction(function () use ($user, $vehicle, $validated, $withDriver, $withTour, $pricing, $ktpPath, $simPath) {
            $vehicle->lockForUpdate();
            $vehicle->decrement('available_units');
            $vehicle->increment('total_bookings');

            $seq = str_pad((string) (Booking::max('id') + 98), 3, '0', STR_PAD_LEFT);
            $bookingCode = 'FLB-' . now()->format('Y') . '-' . $seq;
            $invoiceNumber = 'INV/FLB/' . now()->format('Y') . '/' . $seq;

            $startDate = Carbon::parse($validated['start_date']);
            $endDate = $startDate->copy()->addDays((int) $validated['duration_days']);

            $booking = Booking::create([
                'booking_code' => $bookingCode,
                'user_id' => $user->id,
                'vehicle_id' => $vehicle->id,
                'service_type' => $validated['service_type'],
                'with_driver' => $withDriver,
                'with_tour_package' => $withTour,
                'tour_route' => $withTour ? (($validated['tour_route'] ?? null) ?: 'Candi Prambanan, Tebing Breksi, & Lava Tour Merapi') : null,
                'pickup_location' => $validated['pickup_location'],
                'start_date' => $startDate,
                'end_date' => $endDate,
                'duration_days' => (int) $validated['duration_days'],
                'base_price' => $pricing['base_price'],
                'driver_fee' => $pricing['driver_fee'],
                'tour_fee' => $pricing['tour_fee'],
                'delivery_fee' => $pricing['delivery_fee'],
                'member_discount_percent' => $pricing['member_discount_percent'],
                'member_discount_amount' => $pricing['member_discount_amount'],
                'promo_id' => $pricing['promo']?->id,
                'promo_code' => $pricing['promo']?->code,
                'promo_discount_amount' => $pricing['promo_discount_amount'],
                'voucher_id' => $pricing['voucher']?->id,
                'voucher_discount_amount' => $pricing['voucher_discount_amount'],
                'total_price' => $pricing['total_price'],
                'cross_sell_revenue' => $pricing['cross_sell_revenue'],
                'payment_method' => $validated['payment_method'],
                'payment_status' => $validated['payment_method'] === 'invoice_instansi' ? 'invoiced' : 'pending_verification',
                'ktp_path' => $ktpPath,
                'sim_path' => $simPath,
                'document_status' => $user->identity_status === 'verified' ? 'verified' : 'pending',
                'status' => 'pending',
                'points_earned' => $pricing['estimated_points'],
                'invoice_number' => $invoiceNumber,
                'notes' => $validated['notes'] ?? null,
            ]);

            if ($pricing['promo']) {
                $pricing['promo']->increment('used_count');
            }

            if ($pricing['voucher']) {
                $pricing['voucher']->update([
                    'status' => 'used',
                    'used_in_booking_id' => $booking->id,
                ]);
            }

            $this->loyaltyService->notify(
                $user,
                'whatsapp',
                'booking',
                "Booking {$booking->booking_code} Berhasil Dibuat",
                "Pesanan {$vehicle->name} ({$booking->duration_days} hari) total Rp " . number_format($booking->total_price, 0, ',', '.') . ' telah masuk ke sistem. Admin garasi Wedomartani segera memverifikasi dokumen dan pembayaran Anda.'
            );

            return $booking;
        });

        return redirect()->route('booking.show', $booking)
            ->with('success', "Booking {$booking->booking_code} berhasil dibuat! Estimasi +{$booking->points_earned} Poin Loyalitas akan dikreditkan setelah masa sewa selesai.");
    }

    public function show(Booking $booking)
    {
        $user = Auth::user();
        if (! $user->isStaff() && $booking->user_id !== $user->id) {
            abort(403);
        }

        $booking->load(['vehicle', 'user', 'promo', 'voucher', 'review', 'complaints']);

        return view('pages.booking-detail', compact('booking'));
    }

    public function invoice(Booking $booking)
    {
        $user = Auth::user();
        if (! $user->isStaff() && $booking->user_id !== $user->id) {
            abort(403);
        }

        $booking->load(['vehicle', 'user', 'promo', 'voucher']);

        return view('pages.invoice', compact('booking'));
    }

    public function uploadPaymentProof(Request $request, Booking $booking)
    {
        if ($booking->user_id !== Auth::id()) {
            abort(403);
        }

        $request->validate([
            'payment_proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $path = $this->docService->storeEncrypted($request->file('payment_proof'), 'payments');
        $booking->update([
            'payment_proof_path' => $path,
            'payment_status' => 'pending_verification',
        ]);

        return back()->with('success', 'Bukti pembayaran berhasil diunggah dengan aman. Admin sedang memverifikasi.');
    }
}
