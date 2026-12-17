<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\User;
use App\Services\DocumentSecurityService;
use Illuminate\Support\Facades\Auth;

class SecureDocumentController extends Controller
{
    public function __construct(private readonly DocumentSecurityService $docService) {}

    public function showBookingDocument(Booking $booking, string $type)
    {
        $user = Auth::user();
        if (! $user->isStaff() && $booking->user_id !== $user->id) {
            abort(403, 'Akses ditolak. Dokumen identitas dilindungi enkripsi AES-256.');
        }

        $path = match ($type) {
            'ktp' => $booking->ktp_path,
            'sim' => $booking->sim_path,
            'payment' => $booking->payment_proof_path,
            default => null,
        };

        if (! $path) {
            abort(404, 'Dokumen tidak ditemukan.');
        }

        return $this->streamDecrypted($path);
    }

    public function showUserDocument(User $customer, string $type)
    {
        $user = Auth::user();
        if (! $user->isStaff() && $customer->id !== $user->id) {
            abort(403, 'Akses ditolak. Dokumen identitas dilindungi enkripsi AES-256.');
        }

        $path = match ($type) {
            'ktp' => $customer->ktp_path,
            'sim' => $customer->sim_path,
            default => null,
        };

        if (! $path) {
            abort(404, 'Dokumen tidak ditemukan.');
        }

        return $this->streamDecrypted($path);
    }

    private function streamDecrypted(string $path)
    {
        $decrypted = $this->docService->readDecrypted($path);
        if (! $decrypted) {
            abort(404, 'Berkas terenkripsi tidak ditemukan.');
        }

        return response($decrypted['binary'], 200, [
            'Content-Type' => $decrypted['mime'],
            'Content-Disposition' => 'inline; filename="' . basename($decrypted['original_name']) . '"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, private',
        ]);
    }
}
