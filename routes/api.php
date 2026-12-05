<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AdminDashboardController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\ProdukController;
use App\Http\Controllers\Api\EdukasiController;
use App\Http\Controllers\Api\PesananController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ResepController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\TokoController;

// ==========================================
// PUBLIC ROUTES (tidak butuh token)
// ==========================================
Route::middleware('throttle:10,1')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/auth/google', [AuthController::class, 'googleAuth']);
});

Route::middleware('throttle:5,1')->group(function () {
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);
});

// Info Toko & Kalkulasi Ongkir
Route::get('/toko', [TokoController::class, 'info']);
Route::post('/toko/hitung-ongkir', [TokoController::class, 'hitungOngkir']);

// Katalog Produk Terpadu (Public — mendukung ?jenis=tahu|limbah)
Route::get('/produk', [ProdukController::class, 'index']);
Route::get('/produk/{id}', [ProdukController::class, 'show']);

// Alias kompatibilitas untuk klien versi lama
Route::get('/produk-tahu', [ProdukController::class, 'tahuIndex']);
Route::get('/produk-tahu/{id}', [ProdukController::class, 'show']);
Route::get('/limbah', [ProdukController::class, 'limbahIndex']);
Route::get('/limbah/{id}', [ProdukController::class, 'show']);

// Artikel Edukasi (Public)
Route::get('/edukasi', [EdukasiController::class, 'index']);
Route::get('/edukasi/{id}', [EdukasiController::class, 'show']);

// Resep Olahan Tahu (Public)
Route::get('/resep', [ResepController::class, 'index']);
Route::get('/resep/{id}', [ResepController::class, 'show']);

// Ulasan / Reviews (Public View)
Route::get('/reviews', [ReviewController::class, 'index']);

// ==========================================
// PROTECTED ROUTES (wajib token)
// ==========================================
Route::middleware('auth:sanctum')->group(function () {
    // User info, Profile & Logout
    Route::get('/user', [AuthController::class, 'me']);
    Route::match(['put', 'post'], '/user/profile', [AuthController::class, 'updateProfile']);
    Route::put('/user/password', [AuthController::class, 'changePassword']);
    Route::delete('/user', [AuthController::class, 'deleteAccount'])
        ->middleware('no-admin-customer-action');
    Route::post('/logout', [AuthController::class, 'logout']);

    // Keranjang Belanja (Persistent DB)
    Route::get('/promo/first-order', [TokoController::class, 'cekPromo']);
    Route::get('/cart', [CartController::class, 'index']);
    Route::post('/cart', [CartController::class, 'store'])
        ->middleware('no-admin-customer-action');
    Route::put('/cart', [CartController::class, 'update'])
        ->middleware('no-admin-customer-action');
    Route::delete('/cart/item', [CartController::class, 'removeItem'])
        ->middleware('no-admin-customer-action');
    Route::delete('/cart', [CartController::class, 'clear'])
        ->middleware('no-admin-customer-action');

    // Pesanan / Order Management
    Route::get('/pesanan', [PesananController::class, 'index']);
    Route::get('/pesanan/{id}', [PesananController::class, 'show']);
    Route::post('/pesanan', [PesananController::class, 'store'])
        ->middleware('no-admin-customer-action');
    Route::post('/pesanan/{id}/cancel', [PesananController::class, 'cancel'])
        ->middleware('no-admin-customer-action');
    Route::post('/pesanan/{id}/upload-bukti', [PesananController::class, 'uploadBukti'])
        ->middleware('no-admin-customer-action');
    Route::get('/pesanan/{id}/tracking', [PesananController::class, 'tracking']);
    Route::get('/pesanan/{id}/invoice', [PesananController::class, 'invoice']);

    // Notifikasi
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);

    // Beri Ulasan / Review
    Route::post('/reviews', [ReviewController::class, 'store'])
        ->middleware('no-admin-customer-action');

    // Like Artikel Edukasi
    Route::post('/edukasi/{id}/like', [EdukasiController::class, 'toggleLike'])
        ->middleware('no-admin-customer-action');

    // Like Resep Olahan Tahu
    Route::post('/resep/{id}/like', [ResepController::class, 'toggleLike'])
        ->middleware('no-admin-customer-action');

    // Admin-only API endpoints (wajib role admin)
    Route::middleware('admin')->group(function () {
        // Admin Overview (Read-Only untuk Mobile)
        Route::get('/admin/overview', [AdminDashboardController::class, 'overview']);

        // Admin CRUD Produk Terpadu (tahu & limbah)
        Route::post('/produk', [ProdukController::class, 'store']);
        Route::put('/produk/{id}', [ProdukController::class, 'update']);
        Route::patch('/produk/{id}', [ProdukController::class, 'update']);
        Route::delete('/produk/{id}', [ProdukController::class, 'destroy']);

        // Alias kompatibilitas Admin CRUD Produk Tahu
        Route::post('/produk-tahu', [ProdukController::class, 'store']);
        Route::put('/produk-tahu/{id}', [ProdukController::class, 'update']);
        Route::patch('/produk-tahu/{id}', [ProdukController::class, 'update']);
        Route::delete('/produk-tahu/{id}', [ProdukController::class, 'destroy']);
    });
});
