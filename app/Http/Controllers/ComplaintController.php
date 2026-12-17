<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Complaint;
use App\Services\LoyaltyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ComplaintController extends Controller
{
    public function __construct(private readonly LoyaltyService $loyaltyService) {}

    public function index()
    {
        $user = Auth::user();

        $bookings = $user
            ? Booking::with('vehicle')->where('user_id', $user->id)->latest()->get()
            : collect();

        $complaints = $user
            ? Complaint::with(['booking.vehicle', 'assignedAdmin', 'ownerDecider'])
                ->where('user_id', $user->id)
                ->latest()
                ->get()
            : collect();

        return view('pages.complaints', compact('bookings', 'complaints'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'booking_id' => ['nullable', 'exists:bookings,id'],
            'category' => ['required', 'string', 'max:100'],
            'subject' => ['required', 'string', 'min:5', 'max:150'],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
        ], [
            'subject.required' => 'Ringkasan judul keluhan wajib diisi.',
            'description.min' => 'Jelaskan kendala Anda minimal 10 karakter agar tim dapat segera menindaklanjuti.',
        ]);

        if (! empty($validated['booking_id'])) {
            Booking::where('id', $validated['booking_id'])->where('user_id', $user->id)->firstOrFail();
        }

        $seq = str_pad((string) (Complaint::max('id') + 42), 3, '0', STR_PAD_LEFT);
        $ticketCode = 'TKT-' . now()->format('Y') . '-' . $seq;

        $complaint = Complaint::create([
            'ticket_code' => $ticketCode,
            'booking_id' => ! empty($validated['booking_id']) ? $validated['booking_id'] : null,
            'user_id' => $user->id,
            'category' => $validated['category'],
            'subject' => $validated['subject'],
            'description' => $validated['description'],
            'status' => 'baru',
        ]);

        $this->loyaltyService->notify(
            $user,
            'whatsapp',
            'ticket',
            "Tiket Keluhan {$complaint->ticket_code} Tercatat",
            "Keluhan Anda \"{$complaint->subject}\" telah tercatat dengan nomor {$complaint->ticket_code}. Target respons Admin PIC Sleman maksimal 1x24 jam."
        );

        return redirect()->route('complaints.index')
            ->with('success', "Tiket keluhan {$complaint->ticket_code} berhasil dibuat dan dikirim ke Admin PIC Sleman (Target respons 1×24 jam).");
    }

    public function respondSatisfaction(Request $request, Complaint $complaint)
    {
        if ($complaint->user_id !== Auth::id()) {
            abort(403);
        }

        $validated = $request->validate([
            'decision' => ['required', 'in:satisfied,escalate'],
            'escalation_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($validated['decision'] === 'satisfied') {
            $complaint->update([
                'status' => 'selesai',
                'customer_satisfied' => true,
                'resolved_at' => now(),
            ]);

            return redirect()->route('complaints.index')
                ->with('success', "Tiket {$complaint->ticket_code} ditutup dengan status Selesai. Terima kasih! Anda juga dapat memberikan ulasan pengalaman Anda di halaman Testimoni (+25 Poin).");
        }

        $complaint->update([
            'status' => 'eskalasi_owner',
            'customer_satisfied' => false,
            'escalation_reason' => ($validated['escalation_reason'] ?? null) ?: 'Pelanggan merasa penanganan belum menyelesaikan kendala dan memohon peninjauan langsung Owner.',
        ]);

        $this->loyaltyService->notify(
            Auth::user(),
            'whatsapp',
            'ticket',
            "Tiket {$complaint->ticket_code} Dieskalasi ke Owner",
            "Tiket {$complaint->ticket_code} telah dinaikkan langsung ke Owner Rental Mobil Flobamora Jogja untuk peninjauan dan keputusan akhir."
        );

        return redirect()->route('complaints.index')
            ->with('success', "Tiket {$complaint->ticket_code} berhasil dieskalasi ke Owner untuk keputusan akhir.");
    }
}
