<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Vehicle;
use App\Services\DocumentSecurityService;
use App\Services\LoyaltyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AccountController extends Controller
{
    public function __construct(
        private readonly LoyaltyService $loyaltyService,
        private readonly DocumentSecurityService $docService
    ) {}

    public function index()
    {
        $user = Auth::user();

        if ($user->isCustomer()) {
            $this->loyaltyService->ensureBirthdayReward($user);
        }

        $bookings = Booking::with(['vehicle', 'review'])
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        $vouchers = $user->vouchers()->latest()->get();
        $pointLogs = $user->pointLogs()->latest()->take(12)->get();
        $notifications = $user->crmNotifications()->latest()->take(8)->get();

        $recommendedVehicle = match ($user->segment) {
            'instansi' => Vehicle::where('slug', 'toyota-innova-reborn-24')->first(),
            'mahasiswa' => Vehicle::where('slug', 'honda-brio-satya')->first(),
            default => Vehicle::where('slug', 'toyota-avanza-15-g')->first(),
        } ?? Vehicle::where('is_active', true)->first();

        return view('pages.account', compact(
            'user',
            'bookings',
            'vouchers',
            'pointLogs',
            'notifications',
            'recommendedVehicle'
        ));
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:25'],
            'segment' => ['required', 'in:wisatawan,instansi,mahasiswa'],
            'institution_name' => ['nullable', 'string', 'max:150'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'address' => ['nullable', 'string', 'max:255'],
            'ktp_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'sim_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $user->fill([
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'segment' => $validated['segment'],
            'institution_name' => $validated['institution_name'] ?? null,
            'birth_date' => $validated['birth_date'] ?? null,
            'address' => $validated['address'] ?? null,
        ]);

        if ($request->hasFile('ktp_file')) {
            $user->ktp_path = $this->docService->storeEncrypted($request->file('ktp_file'), 'ktp');
            $user->identity_status = 'pending';
        }

        if ($request->hasFile('sim_file')) {
            $user->sim_path = $this->docService->storeEncrypted($request->file('sim_file'), 'sim');
            $user->identity_status = 'pending';
        }

        $user->save();
        $this->loyaltyService->ensureBirthdayReward($user);

        return back()->with('success', 'Profil dan dokumen keamanan Anda berhasil diperbarui.');
    }

    public function redeemPoints(Request $request)
    {
        $validated = $request->validate([
            'reward_type' => ['required', 'in:discount_10k,free_driver_1d'],
        ]);

        $result = $this->loyaltyService->redeemPoints(Auth::user(), $validated['reward_type']);

        if (! $result['ok']) {
            return back()->with('error', $result['message']);
        }

        return back()->with('success', $result['message']);
    }

    public function markNotificationsRead()
    {
        Auth::user()->crmNotifications()->where('is_read', false)->update(['is_read' => true]);

        return back()->with('success', 'Semua notifikasi ditandai telah dibaca.');
    }
}
