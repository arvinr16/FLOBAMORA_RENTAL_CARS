<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\LoyaltyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function __construct(private readonly LoyaltyService $loyaltyService) {}

    public function index(Request $request)
    {
        if (Auth::check()) {
            return Auth::user()->isStaff()
                ? redirect()->route('admin.dashboard')
                : redirect()->route('account.index');
        }

        $activeTab = $request->query('tab', 'register');

        return view('pages.auth', compact('activeTab'));
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            $user = Auth::user();

            if ($user->isCustomer()) {
                $this->loyaltyService->ensureBirthdayReward($user);
            }

            if ($user->isStaff()) {
                return redirect()->intended(route('admin.dashboard'))
                    ->with('success', "Selamat datang kembali, {$user->name}.");
            }

            return redirect()->intended(route('account.index'))
                ->with('success', "Selamat datang kembali di Flobamora Jogja, {$user->name}!");
        }

        return back()
            ->withInput($request->only('email'))
            ->with('auth_tab', 'login')
            ->withErrors(['email' => 'Email atau kata sandi yang Anda masukkan tidak sesuai.']);
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'phone' => ['required', 'string', 'min:10', 'max:20'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'segment' => ['required', 'in:wisatawan,instansi,mahasiswa'],
            'institution_name' => ['nullable', 'string', 'max:150'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'referral_code' => ['nullable', 'string', 'max:32'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => 'Nama lengkap sesuai KTP wajib diisi.',
            'phone.required' => 'Nomor WhatsApp aktif wajib diisi.',
            'email.unique' => 'Email ini sudah terdaftar. Silakan masuk ke akun Anda.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $referrer = null;
        if (! empty($validated['referral_code'])) {
            $referrer = User::where('referral_code', strtoupper(trim($validated['referral_code'])))->first();
        }

        $nextNumber = str_pad((string) (User::max('id') + 231), 4, '0', STR_PAD_LEFT);
        $firstWord = strtoupper(preg_replace('/[^A-Za-z]/', '', explode(' ', trim($validated['name']))[0]) ?: 'USER');
        $generatedRef = 'FLB-' . substr($firstWord, 0, 6) . strtoupper(Str::random(3));

        $user = User::create([
            'customer_code' => "CRM-FLB-{$nextNumber}",
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'email' => $validated['email'],
            'role' => 'customer',
            'segment' => $validated['segment'],
            'institution_name' => $validated['institution_name'] ?? null,
            'birth_date' => $validated['birth_date'] ?? null,
            'loyalty_points' => 0,
            'annual_points' => 0,
            'member_level' => 'bronze',
            'referral_code' => $generatedRef,
            'referred_by_user_id' => $referrer?->id,
            'identity_status' => 'unverified',
            'password' => Hash::make($validated['password']),
        ]);

        $this->loyaltyService->notify(
            $user,
            'whatsapp',
            'welcome',
            'Selamat Datang di Rental Mobil Flobamora Jogja!',
            "Akun Anda ({$user->customer_code}) telah aktif sebagai Bronze Member. Gunakan kode promo FLOBAMORAJOGJA untuk diskon 15% pada pemesanan pertama Anda!"
        );

        $this->loyaltyService->ensureBirthdayReward($user);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('account.index')
            ->with('success', 'Pendaftaran berhasil! Akun Anda sudah aktif. Gunakan kode FLOBAMORAJOGJA untuk diskon 15% sewa pertama.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')
            ->with('success', 'Anda telah keluar dari akun.');
    }
}
