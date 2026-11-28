<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\ServiceController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - LaundryCare (Kelompok 7)
|--------------------------------------------------------------------------
| Semua endpoint diawali dengan /api
| Autentikasi: Laravel Sanctum (Bearer Token)
*/

// ===== Public routes (no auth required) =====
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Health check
Route::get('/health', fn () => response()->json([
    'success' => true,
    'message' => 'LaundryCare API is running.',
    'version' => '1.0.0',
    'timestamp' => now()->toISOString(),
]));

// ===== Public read-only routes (guest bisa lihat layanan) =====
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/categories/{key}', [CategoryController::class, 'show']);
Route::get('/categories/{category}/services', [CategoryController::class, 'services']);

Route::get('/services', [ServiceController::class, 'index']);
Route::get('/services/search', [ServiceController::class, 'search']);
Route::get('/services/{key}', [ServiceController::class, 'show']);

// ===== Authenticated routes (sanctum) =====
Route::middleware('auth:sanctum')->group(function () {

    // API #60: Auth
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/logout-all', [AuthController::class, 'logoutAll']);
    Route::get('/me', [AuthController::class, 'me']);

    // API #61: Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index']);

    // API #64: Search detail sudah di public, diulang untuk konsistensi (auth)
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::put('/profile', [ProfileController::class, 'update']);
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar']);
    Route::delete('/profile', [ProfileController::class, 'destroy']);

    // API #65: Pemesanan Laundry & Input Berat Cucian
    Route::get('/orders', [OrderController::class, 'index']);
    Route::post('/orders', [OrderController::class, 'store']);
    Route::get('/orders/{order}', [OrderController::class, 'show']);
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel']);

    // API #67: Pembayaran (user bisa upload bukti, admin verifikasi)
    Route::post('/orders/{order}/payment', [OrderController::class, 'payment']);

    // API #68: Notifikasi & Riwayat
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/notifications/{notification}', [NotificationController::class, 'show']);
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead']);
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);
    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy']);

    Route::get('/history/transactions', [NotificationController::class, 'transactionHistory']);

    // ===== Admin only routes =====
    Route::middleware('admin')->group(function () {

        // API #62: CRUD Kategori (admin only untuk write)
        Route::post('/categories', [CategoryController::class, 'store']);
        Route::put('/categories/{category}', [CategoryController::class, 'update']);
        Route::patch('/categories/{category}', [CategoryController::class, 'update']);
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy']);

        // API #63: CRUD Layanan dan Harga
        Route::post('/services', [ServiceController::class, 'store']);
        Route::put('/services/{service}', [ServiceController::class, 'update']);
        Route::patch('/services/{service}', [ServiceController::class, 'update']);
        Route::delete('/services/{service}', [ServiceController::class, 'destroy']);

        // API #65 (lanjutan): Update berat cucian item
        Route::put('/orders/{order}/items/{item}', [OrderController::class, 'updateOrderItem']);
        Route::patch('/orders/{order}/items/{item}', [OrderController::class, 'updateOrderItem']);

        // API #66: Penerimaan dan Penolakan Pesanan
        Route::post('/orders/{order}/accept', [OrderController::class, 'accept']);
        Route::post('/orders/{order}/reject', [OrderController::class, 'reject']);

        // API #67: Update status pencucian
        Route::put('/orders/{order}/status', [OrderController::class, 'updateStatus']);
        Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus']);
    });
});
