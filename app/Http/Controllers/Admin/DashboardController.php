<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Complaint;
use App\Models\Promo;
use App\Models\Review;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;

class DashboardController extends Controller
{
    public function index()
    {
        $totalCustomers = User::where('role', 'customer')->count();
        $newCustomersMonth = User::where('role', 'customer')
            ->where('created_at', '>=', now()->subDays(30))
            ->count();

        $totalRevenue = (int) Booking::whereNotIn('status', ['cancelled'])->sum('total_price');
        $crossSellRevenue = (int) Booking::whereNotIn('status', ['cancelled'])->sum('cross_sell_revenue');

        $totalUnits = (int) Vehicle::where('is_active', true)->sum('total_units');
        $availableUnits = (int) Vehicle::where('is_active', true)->sum('available_units');
        $rentedUnits = max(0, $totalUnits - $availableUnits);
        $occupancyRate = $totalUnits > 0 ? round(($rentedUnits / $totalUnits) * 100, 1) : 0;

        $favoriteVehicle = Vehicle::orderByDesc('total_bookings')->first();
        $allVehiclesBookings = max(1, (int) Vehicle::sum('total_bookings'));
        $topVehicles = Vehicle::orderByDesc('total_bookings')->take(3)->get();

        $totalComplaints = Complaint::count();
        $openComplaints = Complaint::whereIn('status', ['baru', 'diproses', 'menunggu_konfirmasi', 'eskalasi_owner'])->count();
        $escalatedComplaints = Complaint::where('status', 'eskalasi_owner')->count();
        $resolvedComplaints = Complaint::where('status', 'selesai')->count();
        $avgResponseMinutes = (int) round((float) (Complaint::whereNotNull('response_minutes')->avg('response_minutes') ?: 0));
        $withinSlaCount = Complaint::where(function ($q) {
            $q->whereNotNull('response_minutes')->where('response_minutes', '<=', 1440);
        })->count();
        $respondedCount = max(1, Complaint::whereNotNull('response_minutes')->count());
        $slaCompliance = round(($withinSlaCount / $respondedCount) * 100);

        $avgRating = round((float) (Review::where('is_approved', true)->avg('rating') ?: 4.9), 1);
        $totalReviews = Review::where('is_approved', true)->count();

        // Segmentasi pelanggan & transaksi
        $segmentCounts = [
            'wisatawan' => User::where('role', 'customer')->where('segment', 'wisatawan')->count(),
            'mahasiswa' => User::where('role', 'customer')->where('segment', 'mahasiswa')->count(),
            'instansi' => User::where('role', 'customer')->where('segment', 'instansi')->count(),
        ];
        $segmentTotal = max(1, array_sum($segmentCounts));
        $segmentPercentages = [
            'wisatawan' => round(($segmentCounts['wisatawan'] / $segmentTotal) * 100),
            'mahasiswa' => round(($segmentCounts['mahasiswa'] / $segmentTotal) * 100),
            'instansi' => round(($segmentCounts['instansi'] / $segmentTotal) * 100),
        ];

        $recentComplaints = Complaint::with(['user', 'booking'])
            ->latest()
            ->take(5)
            ->get();

        $pendingBookingsCount = Booking::where('status', 'pending')->count();
        $inactiveCustomers = User::where('role', 'customer')
            ->whereNotNull('last_rental_at')
            ->where('last_rental_at', '<=', now()->subDays(90))
            ->get();

        $expiringPointsCustomers = User::where('role', 'customer')
            ->where('loyalty_points', '>', 0)
            ->whereNotNull('points_expire_at')
            ->whereBetween('points_expire_at', [now(), now()->addDays(30)])
            ->get();

        $topCustomers = User::where('role', 'customer')
            ->withCount(['bookings' => fn ($q) => $q->where('status', '!=', 'cancelled')])
            ->withSum(['bookings as total_spent' => fn ($q) => $q->where('status', '!=', 'cancelled')], 'total_price')
            ->orderByDesc('total_spent')
            ->take(5)
            ->get();

        return view('admin.dashboard', compact(
            'totalCustomers',
            'newCustomersMonth',
            'totalRevenue',
            'crossSellRevenue',
            'totalUnits',
            'availableUnits',
            'rentedUnits',
            'occupancyRate',
            'favoriteVehicle',
            'allVehiclesBookings',
            'topVehicles',
            'totalComplaints',
            'openComplaints',
            'escalatedComplaints',
            'resolvedComplaints',
            'avgResponseMinutes',
            'slaCompliance',
            'avgRating',
            'totalReviews',
            'segmentCounts',
            'segmentPercentages',
            'recentComplaints',
            'pendingBookingsCount',
            'inactiveCustomers',
            'expiringPointsCustomers',
            'topCustomers'
        ));
    }

    public function reports(Request $request)
    {
        $segment = $request->query('segmen', 'semua');

        $bookingsQuery = Booking::with(['user', 'vehicle', 'promo'])
            ->where('status', '!=', 'cancelled')
            ->latest();

        if (in_array($segment, ['wisatawan', 'instansi', 'mahasiswa'], true)) {
            $bookingsQuery->whereHas('user', fn ($q) => $q->where('segment', $segment));
        }

        $bookings = $bookingsQuery->get();

        $revenueBySegment = [
            'wisatawan' => Booking::where('status', '!=', 'cancelled')->whereHas('user', fn ($q) => $q->where('segment', 'wisatawan'))->sum('total_price'),
            'instansi' => Booking::where('status', '!=', 'cancelled')->whereHas('user', fn ($q) => $q->where('segment', 'instansi'))->sum('total_price'),
            'mahasiswa' => Booking::where('status', '!=', 'cancelled')->whereHas('user', fn ($q) => $q->where('segment', 'mahasiswa'))->sum('total_price'),
        ];

        $topVehicles = Vehicle::orderByDesc('total_bookings')->get();
        $topCustomers = User::where('role', 'customer')
            ->withCount(['bookings' => fn ($q) => $q->where('status', '!=', 'cancelled')])
            ->withSum(['bookings as total_spent' => fn ($q) => $q->where('status', '!=', 'cancelled')], 'total_price')
            ->orderByDesc('total_spent')
            ->take(10)
            ->get();

        $promoPerformance = Promo::orderByDesc('used_count')->get();

        if ($request->query('export') === 'csv') {
            $headers = [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="laporan-crm-flobamora-' . now()->format('Ymd') . '.csv"',
            ];

            $callback = function () use ($bookings) {
                $handle = fopen('php://output', 'w');
                fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));
                fputcsv($handle, ['Kode Booking', 'Invoice', 'Pelanggan', 'Segmen', 'Unit', 'Layanan', 'Mulai', 'Durasi (Hr)', 'Cross-Sell (Rp)', 'Total (Rp)', 'Status']);
                foreach ($bookings as $b) {
                    fputcsv($handle, [
                        $b->booking_code,
                        $b->invoice_number,
                        $b->user?->name,
                        $b->user?->segment_label,
                        $b->vehicle?->name,
                        $b->service_summary,
                        $b->start_date?->format('Y-m-d'),
                        $b->duration_days,
                        $b->cross_sell_revenue,
                        $b->total_price,
                        $b->status_label,
                    ]);
                }
                fclose($handle);
            };

            return Response::stream($callback, 200, $headers);
        }

        return view('admin.reports', compact(
            'bookings',
            'segment',
            'revenueBySegment',
            'topVehicles',
            'topCustomers',
            'promoPerformance'
        ));
    }
}
