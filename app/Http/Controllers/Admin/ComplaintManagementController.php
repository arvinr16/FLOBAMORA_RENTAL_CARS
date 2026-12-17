<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Services\LoyaltyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ComplaintManagementController extends Controller
{
    public function __construct(private readonly LoyaltyService $loyaltyService) {}

    public function index(Request $request)
    {
        $status = $request->query('status', 'semua');

        $query = Complaint::with(['user', 'booking.vehicle', 'assignedAdmin', 'ownerDecider'])->latest();

        if (in_array($status, ['baru', 'diproses', 'menunggu_konfirmasi', 'eskalasi_owner', 'selesai'], true)) {
            $query->where('status', $status);
        }

        $complaints = $query->paginate(15)->withQueryString();

        return view('admin.complaints', compact('complaints', 'status'));
    }

    public function respond(Request $request, Complaint $complaint)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:diproses,menunggu_konfirmasi,selesai'],
            'admin_response' => ['required', 'string', 'min:10', 'max:2000'],
            'compensation_points' => ['nullable', 'integer', 'min:0', 'max:500'],
        ]);

        $now = now();
        $responseMinutes = $complaint->response_minutes ?? max(1, (int) $complaint->created_at->diffInMinutes($now));
        $extraPoints = (int) ($validated['compensation_points'] ?? 0);

        $complaint->update([
            'status' => $validated['status'],
            'assigned_admin_id' => Auth::id(),
            'admin_response' => $validated['admin_response'],
            'responded_at' => $complaint->responded_at ?? $now,
            'response_minutes' => $responseMinutes,
            'compensation_points' => $complaint->compensation_points + $extraPoints,
            'resolved_at' => $validated['status'] === 'selesai' ? $now : $complaint->resolved_at,
        ]);

        if ($extraPoints > 0) {
            $this->loyaltyService->awardPoints(
                $complaint->user,
                $extraPoints,
                'complaint_compensation',
                "Kompensasi SLA penanganan tiket {$complaint->ticket_code}",
                'complaint',
                $complaint->id
            );
        }

        $this->loyaltyService->notify(
            $complaint->user,
            'whatsapp',
            'ticket',
            "Tindak Lanjut Tiket {$complaint->ticket_code}",
            "Admin PIC ({$request->user()->name}) telah menanggapi tiket {$complaint->ticket_code}. Silakan cek portal Pengaduan untuk mengonfirmasi kepuasan Anda."
        );

        return back()->with('success', "Tanggapan untuk tiket {$complaint->ticket_code} berhasil disimpan (Waktu respons: {$complaint->formatted_response_time}).");
    }

    public function ownerDecision(Request $request, Complaint $complaint)
    {
        if (! Auth::user()->isOwner()) {
            abort(403, 'Hanya Owner yang dapat memberikan keputusan akhir eskalasi.');
        }

        $validated = $request->validate([
            'owner_decision' => ['required', 'string', 'min:10', 'max:2000'],
            'compensation_points' => ['nullable', 'integer', 'min:0', 'max:1000'],
        ]);

        $extraPoints = (int) ($validated['compensation_points'] ?? 0);

        $complaint->update([
            'owner_decision' => $validated['owner_decision'],
            'owner_decided_by' => Auth::id(),
            'compensation_points' => $complaint->compensation_points + $extraPoints,
            'status' => 'selesai',
            'resolved_at' => now(),
        ]);

        if ($extraPoints > 0) {
            $this->loyaltyService->awardPoints(
                $complaint->user,
                $extraPoints,
                'complaint_compensation',
                "Kompensasi keputusan akhir Owner atas tiket {$complaint->ticket_code}",
                'complaint',
                $complaint->id
            );
        }

        $this->loyaltyService->notify(
            $complaint->user,
            'whatsapp',
            'ticket',
            "Keputusan Akhir Owner — Tiket {$complaint->ticket_code}",
            "Owner Rental Mobil Flobamora telah menetapkan keputusan akhir untuk tiket {$complaint->ticket_code}: {$validated['owner_decision']}"
        );

        return back()->with('success', "Keputusan akhir Owner untuk tiket {$complaint->ticket_code} telah ditetapkan dan tiket ditutup Selesai.");
    }
}
