<?php

namespace App\Http\Controllers;

use App\Models\Promo;
use App\Models\Review;
use App\Models\Vehicle;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index()
    {
        $featuredVehicles = Vehicle::where('is_active', true)
            ->orderByDesc('is_featured')
            ->orderByDesc('total_bookings')
            ->take(3)
            ->get();

        $totalReadyUnits = (int) Vehicle::where('is_active', true)->sum('available_units');
        $minDailyPrice = (int) (Vehicle::where('is_active', true)->min('daily_price') ?: 275000);

        $reviews = Review::with(['user', 'vehicle'])
            ->where('is_approved', true)
            ->where('show_on_home', true)
            ->latest()
            ->take(3)
            ->get();

        $avgRating = round((float) (Review::where('is_approved', true)->avg('rating') ?: 4.9), 1);
        $totalReviewsCount = 380 + Review::where('is_approved', true)->count();

        $highlightPromo = Promo::where('code', 'FLOBAMORAJOGJA')->where('is_active', true)->first();

        return view('pages.home', compact(
            'featuredVehicles',
            'totalReadyUnits',
            'minDailyPrice',
            'reviews',
            'avgRating',
            'totalReviewsCount',
            'highlightPromo'
        ));
    }

    public function catalog(Request $request)
    {
        $segment = $request->query('segmen', 'semua');
        $service = $request->query('layanan', 'semua');
        $pickup = $request->query('lokasi', '');
        $search = trim((string) $request->query('q', ''));
        $sort = $request->query('urut', 'populer');

        $query = Vehicle::where('is_active', true);

        if (in_array($segment, ['wisatawan', 'instansi', 'mahasiswa'], true)) {
            $query->where(function ($q) use ($segment) {
                $q->where('segment_tag', $segment)
                    ->orWhere('segment_tag', 'semua');
            });
        }

        if ($service === 'lepas_kunci') {
            $query->where('requires_driver', false);
        } elseif ($service === 'dengan_sopir') {
            // Semua armada mendukung layanan dengan sopir
        } elseif ($service === 'tour') {
            $query->where('tour_package_price', '>', 0);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('brand', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        match ($sort) {
            'termurah' => $query->orderBy('daily_price'),
            'termahal' => $query->orderByDesc('daily_price'),
            'rating' => $query->orderByDesc('rating_avg'),
            default => $query->orderByDesc('total_bookings'),
        };

        $vehicles = $query->get();
        $activePromos = Promo::where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('valid_until')->orWhere('valid_until', '>=', now()->toDateString());
            })
            ->get();

        return view('pages.catalog', compact(
            'vehicles',
            'segment',
            'service',
            'pickup',
            'search',
            'sort',
            'activePromos'
        ));
    }
}
