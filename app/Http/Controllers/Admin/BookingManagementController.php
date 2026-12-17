<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\LoyaltyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BookingManagementController extends Controller
{
    public function __construct(private readonly LoyaltyService $loyaltyService) {}

    public function index(Request $request)
    {
        $status = $request->query('status', 'semua');

        $query = Booking::with(['user', 'vehicle', 'promo', 'voucher'])->latest();

        if (in_array($status, ['pending', 'confirmed', 'ongoing', 'completed', 'cancelled'], true)) {
            $query->where('status', $status);
        }

        $bookings = $query->paginate(15)->withQueryString();

        return view('admin.bookings', compact('bookings', 'status'));
    }

    public function updateStatus(Request $request, Booking $booking)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:pending,confirmed,ongoing,completed,cancelled'],
            'document_status' => ['required', 'in:pending,verified,rejected'],
            'payment_status' => ['required', 'in:unpaid,pending_verification,paid,invoiced,refunded'],
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $previousStatus = $booking->status;
        $newStatus = $validated['status'];

        $booking->update([
            'status' => $newStatus,
            'document_status' => $validated['document_status'],
            'payment_status' => $validated['payment_status'],
            'admin_notes' => $validated['admin_notes'] ?? $booking->admin_notes,
            'verified_by' => Auth::id(),
        ]);

        if ($validated['document_status'] === 'verified' && $booking->user->identity_status !== 'verified') {
            $booking->user->update(['identity_status' => 'verified']);
        }

        // Kembalikan stok unit jika booking selesai atau dibatalkan
        $wasOccupyingUnit = in_array($previousStatus, ['pending', 'confirmed', 'ongoing'], true);
        $nowReleased = in_array($newStatus, ['completed', 'cancelled'], true);

        if ($wasOccupyingUnit && $nowReleased && $booking->vehicle) {
            $booking->vehicle->update([
                'available_units' => min($booking->vehicle->total_units, $booking->vehicle->available_units + 1),
            ]);
        }

        if ($newStatus === 'completed' && ! $booking->points_awarded) {
            $this->loyaltyService->processCompletedBookingRewards($booking);
        } elseif ($newStatus === 'confirmed' && $previousStatus !== 'confirmed') {
            $this->loyaltyService->notify(
                $booking->user,
                'whatsapp',
                'booking',
                "Booking {$booking->booking_code} Dikonfirmasi!",
                "Dokumen & pesanan {$booking->vehicle?->name} Anda telah diverifikasi oleh Admin Sleman. Unit dijadwalkan siap pada {$booking->start_date?->translatedFormat('d M Y')} di {$booking->pickup_location}."
            );
        }

        return back()->with('success', "Status booking {$booking->booking_code} diperbarui menjadi {$booking->status_label}.");
    }
}
