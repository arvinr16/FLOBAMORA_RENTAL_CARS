<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\BookingManagementController;
use App\Http\Controllers\Admin\ComplaintManagementController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\PromoLoyaltyController;
use App\Http\Controllers\Admin\ReviewManagementController;
use App\Http\Controllers\Admin\VehicleController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SecureDocumentController;
use Illuminate\Support\Facades\Route;

// Halaman publik
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/produk', [HomeController::class, 'catalog'])->name('catalog');
Route::get('/testimoni', [ReviewController::class, 'index'])->name('reviews.index');
Route::get('/pengaduan', [ComplaintController::class, 'index'])->name('complaints.index');

Route::get('/booking/{vehicle:slug?}', [BookingController::class, 'create'])->name('booking.create');
Route::post('/booking/calculate', [BookingController::class, 'calculate'])->name('booking.calculate');

// Autentikasi
Route::get('/masuk', [AuthController::class, 'index'])->name('auth.index');
Route::post('/masuk', [AuthController::class, 'login'])->name('auth.login');
Route::post('/daftar', [AuthController::class, 'register'])->name('auth.register');
Route::post('/keluar', [AuthController::class, 'logout'])->middleware('auth')->name('auth.logout');

// Halaman pelanggan
Route::middleware('auth')->group(function () {
    Route::post('/booking', [BookingController::class, 'store'])->name('booking.store');
    Route::get('/booking/{booking}/detail', [BookingController::class, 'show'])->name('booking.show');
    Route::get('/booking/{booking}/invoice', [BookingController::class, 'invoice'])->name('booking.invoice');
    Route::post('/booking/{booking}/bukti-bayar', [BookingController::class, 'uploadPaymentProof'])->name('booking.payment-proof');

    Route::get('/akun', [AccountController::class, 'index'])->name('account.index');
    Route::put('/akun/profil', [AccountController::class, 'updateProfile'])->name('account.update');
    Route::post('/akun/tukar-poin', [AccountController::class, 'redeemPoints'])->name('account.redeem');
    Route::post('/akun/notifikasi-dibaca', [AccountController::class, 'markNotificationsRead'])->name('account.notifications.read');

    Route::post('/testimoni', [ReviewController::class, 'store'])->name('reviews.store');

    Route::post('/pengaduan', [ComplaintController::class, 'store'])->name('complaints.store');
    Route::post('/pengaduan/{complaint}/konfirmasi', [ComplaintController::class, 'respondSatisfaction'])->name('complaints.satisfaction');

    Route::get('/dokumen/booking/{booking}/{type}', [SecureDocumentController::class, 'showBookingDocument'])
        ->whereIn('type', ['ktp', 'sim', 'payment'])
        ->name('documents.booking');
    Route::get('/dokumen/user/{customer}/{type}', [SecureDocumentController::class, 'showUserDocument'])
        ->whereIn('type', ['ktp', 'sim'])
        ->name('documents.user');
});

// Panel admin & owner
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:admin,owner'])
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/laporan', [DashboardController::class, 'reports'])->name('reports');

        Route::get('/armada', [VehicleController::class, 'index'])->name('vehicles.index');
        Route::post('/armada', [VehicleController::class, 'store'])->name('vehicles.store');
        Route::put('/armada/{vehicle}', [VehicleController::class, 'update'])->name('vehicles.update');
        Route::delete('/armada/{vehicle}', [VehicleController::class, 'destroy'])->name('vehicles.destroy');

        Route::get('/pemesanan', [BookingManagementController::class, 'index'])->name('bookings.index');
        Route::patch('/pemesanan/{booking}/status', [BookingManagementController::class, 'updateStatus'])->name('bookings.status');

        Route::get('/pelanggan', [CustomerController::class, 'index'])->name('customers.index');
        Route::patch('/pelanggan/{customer}/verifikasi', [CustomerController::class, 'verifyIdentity'])->name('customers.verify');
        Route::post('/pelanggan/{customer}/win-back', [CustomerController::class, 'sendWinBack'])->name('customers.winback');
        Route::post('/pelanggan/{customer}/poin', [CustomerController::class, 'adjustPoints'])->name('customers.points');

        Route::get('/pengaduan', [ComplaintManagementController::class, 'index'])->name('complaints.index');
        Route::post('/pengaduan/{complaint}/tanggapi', [ComplaintManagementController::class, 'respond'])->name('complaints.respond');
        Route::post('/pengaduan/{complaint}/keputusan-owner', [ComplaintManagementController::class, 'ownerDecision'])
            ->middleware('role:owner')
            ->name('complaints.owner-decision');

        Route::get('/promo', [PromoLoyaltyController::class, 'index'])->name('promos.index');
        Route::post('/promo', [PromoLoyaltyController::class, 'storePromo'])->name('promos.store');
        Route::patch('/promo/{promo}/toggle', [PromoLoyaltyController::class, 'togglePromo'])->name('promos.toggle');
        Route::delete('/promo/{promo}', [PromoLoyaltyController::class, 'destroyPromo'])->name('promos.destroy');
        Route::post('/voucher/{voucher}/verifikasi', [PromoLoyaltyController::class, 'verifyVoucher'])->name('vouchers.verify');

        Route::get('/ulasan', [ReviewManagementController::class, 'index'])->name('reviews.index');
        Route::patch('/ulasan/{review}', [ReviewManagementController::class, 'update'])->name('reviews.update');
    });
