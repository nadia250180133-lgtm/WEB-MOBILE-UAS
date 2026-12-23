<?php

use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\NotificationApiController;
use App\Http\Controllers\Api\PaymentGatewayApiController;
use App\Http\Controllers\Api\ShipmentApiController;
use App\Http\Controllers\Api\TransactionApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| LET'S PAY Mobile API Routes (Synced with Flutter)
|--------------------------------------------------------------------------
*/

Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'app' => "LET'S PAY API",
        'timestamp' => now()->toIso8601String(),
    ]);
});

// Public Auth Routes
Route::post('/auth/register', [AuthApiController::class, 'register']);
Route::post('/auth/login', [AuthApiController::class, 'login']);
Route::post('/auth/google', [AuthApiController::class, 'googleLogin']);

// Public Payment Gateway Webhook (Midtrans)
Route::post('/payments/midtrans/webhook', [PaymentGatewayApiController::class, 'midtransWebhook']);

// Protected Routes (Sanctum Bearer Token)
Route::middleware('auth:sanctum')->group(function () {
    // Profile, Balance & Account
    Route::get('/auth/me', [AuthApiController::class, 'me']);
    Route::get('/profile', [AuthApiController::class, 'me']);
    Route::put('/profile', [AuthApiController::class, 'updateProfile']);
    Route::put('/auth/profile', [AuthApiController::class, 'updateProfile']);
    Route::get('/balance', [AuthApiController::class, 'balance']);
    Route::get('/accounts/lookup', [AuthApiController::class, 'lookupAccount']);

    // Security & Auth Session
    Route::post('/auth/logout', [AuthApiController::class, 'logout']);
    Route::post('/auth/verify-pin', [AuthApiController::class, 'verifyPin']);
    Route::put('/auth/pin', [AuthApiController::class, 'updatePin']);
    Route::put('/auth/password', [AuthApiController::class, 'updatePassword']);
    Route::put('/auth/settings', [AuthApiController::class, 'updateSettings']);
    Route::post('/auth/fcm-token', [AuthApiController::class, 'updateFcmToken']);

    // Payment Gateway (Midtrans Automated Payment)
    Route::post('/payments/topup/gateway', [PaymentGatewayApiController::class, 'createTopupGateway']);
    Route::get('/payments/status/{orderId}', [PaymentGatewayApiController::class, 'checkStatus']);

    // Expedition / Shipments (RajaOngkir)
    Route::get('/shipments/cities', [ShipmentApiController::class, 'cities']);
    Route::post('/shipments/cost', [ShipmentApiController::class, 'calculateCost']);
    Route::get('/shipments', [ShipmentApiController::class, 'index']);
    Route::post('/shipments', [ShipmentApiController::class, 'store']);
    Route::get('/shipments/{trackingNumber}/track', [ShipmentApiController::class, 'track']);

    // Transactions (Unified + Dedicated per-feature endpoints)
    Route::get('/transactions', [TransactionApiController::class, 'index']);
    Route::post('/transactions', [TransactionApiController::class, 'store']);
    Route::post('/transactions/transfer', [TransactionApiController::class, 'transfer']);
    Route::post('/transactions/topup', [TransactionApiController::class, 'topup']);
    Route::post('/transactions/virtual-account', [TransactionApiController::class, 'virtualAccount']);
    Route::post('/transactions/pulsa-data', [TransactionApiController::class, 'pulsaData']);
    Route::post('/transactions/pln', [TransactionApiController::class, 'pln']);
    Route::post('/transactions/bpjs', [TransactionApiController::class, 'bpjs']);
    Route::get('/transactions/{transaction}', [TransactionApiController::class, 'show']);

    // Notifications
    Route::get('/notifications', [NotificationApiController::class, 'index']);
    Route::post('/notifications', [NotificationApiController::class, 'store']);
    Route::patch('/notifications/{id}/read', [NotificationApiController::class, 'markAsRead']);
});
