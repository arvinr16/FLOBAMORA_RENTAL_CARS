<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Review;
use App\Services\LoyaltyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReviewController extends Controller
{
    public function __construct(private readonly LoyaltyService $loyaltyService) {}

    public function index(Request $request)
    {
        $user = Auth::user();
        $selectedBookingId = $request->query('booking');

        $eligibleBookings = $user
            ? Booking::with('vehicle')
                ->where('user_id', $user->id)
                ->where('status', 'completed')
                ->whereDoesntHave('review')
                ->latest()
                ->get()
            : collect();

        $reviews = Review::with(['user', 'vehicle', 'booking'])
            ->where('is_approved', true)
            ->latest()
            ->paginate(9);

        $avgRating = round((float) (Review::where('is_approved', true)->avg('rating') ?: 4.9), 1);
        $totalCount = 380 + Review::where('is_approved', true)->count();

        return view('pages.reviews', compact(
            'eligibleBookings',
            'selectedBookingId',
            'reviews',
            'avgRating',
            'totalCount'
        ));
    }

    public function store(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'booking_id' => ['required', 'exists:bookings,id'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['required', 'string', 'min:10', 'max:1000'],
            'show_on_home' => ['nullable', 'boolean'],
        ], [
            'booking_id.required' => 'Pilih riwayat sewa yang sudah selesai terlebih dahulu.',
            'comment.min' => 'Tuliskan ulasan minimal 10 karakter.',
        ]);

        $booking = Booking::where('id', $validated['booking_id'])
            ->where('user_id', $user->id)
            ->where('status', 'completed')
            ->firstOrFail();

        if ($booking->review) {
            return back()->with('error', 'Anda sudah memberikan ulasan untuk transaksi ini.');
        }

        $review = Review::create([
            'booking_id' => $booking->id,
            'user_id' => $user->id,
            'vehicle_id' => $booking->vehicle_id,
            'rating' => (int) $validated['rating'],
            'comment' => $validated['comment'],
            'show_on_home' => $request->boolean('show_on_home', true),
            'is_approved' => true,
            'points_awarded' => 25,
        ]);

        $booking->vehicle->recalculateRating();

        $this->loyaltyService->awardPoints(
            $user,
            25,
            'review_bonus',
            "Bonus +25 Poin ulasan terverifikasi booking {$booking->booking_code}",
            'review',
            $review->id
        );

        return redirect()->route('reviews.index')
            ->with('success', 'Terima kasih atas ulasan Anda! Bonus +25 Poin Loyalitas telah otomatis ditambahkan ke akun Anda.');
    }
}
