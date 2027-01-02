<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Dashboard\RoleDashboardController;
use App\Http\Controllers\Host\HostSiteController;
use App\Http\Controllers\Restaurant\CapacityController;
use App\Http\Controllers\Restaurant\PlanController;
use App\Http\Controllers\Restaurant\RestaurantProfileController;
use App\Http\Controllers\Restaurant\ServiceAreaController;
use App\Http\Controllers\Restaurant\SubscriptionController;
use Illuminate\Support\Facades\Route;

// Pemeriksaan API
Route::get('/health', function () {
    return response()->json([
        'success' => true,
        'application' => 'MAGGORA API',
        'version' => '1.0.0',
        'status' => 'healthy',
        'timestamp' => now()->toISOString(),
    ]);
});

// Autentikasi
Route::post('/register', [AuthController::class, 'register'])
    ->middleware('throttle:10,1');

Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:5,1');

// Pengguna Terautentikasi
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Restaurant
    Route::prefix('restaurant')
        ->middleware('user.role:restaurant')
        ->group(function () {
            // Dashboard
            Route::get('/dashboard', [RoleDashboardController::class, 'restaurant']);

            // Profil Usaha
            Route::get('/profile', [RestaurantProfileController::class, 'show']);
            Route::put('/profile', [RestaurantProfileController::class, 'update']);

            // Jangkauan Layanan
            Route::post('/service-area/check', [ServiceAreaController::class, 'check'])
                ->middleware('throttle:10,1');

            // Kapasitas Host
            Route::post('/capacity/check', [CapacityController::class, 'check'])
                ->middleware('throttle:20,1');

            // Katalog Paket
            Route::get('/plans', [PlanController::class, 'index']);

            // Langganan
            Route::get('/subscription', [SubscriptionController::class, 'index']);

            Route::post('/subscription', [SubscriptionController::class, 'store'])
                ->middleware('throttle:10,1');

            Route::post('/subscription/{subscription}/cancel', [SubscriptionController::class, 'cancel'])
                ->middleware('throttle:10,1');
        });

    // Collector
    Route::prefix('collector')
        ->middleware('user.role:collector')
        ->group(function () {
            Route::get('/dashboard', [RoleDashboardController::class, 'collector']);
        });

    // Host
    Route::prefix('host')
        ->middleware('user.role:host')
        ->group(function () {
            // Dashboard
            Route::get('/dashboard', [RoleDashboardController::class, 'host']);

            // Fasilitas Pengolahan
            Route::get('/site', [HostSiteController::class, 'show']);
            Route::put('/site', [HostSiteController::class, 'update'])
                ->middleware('throttle:10,1');
        });

    // Offtaker
    Route::prefix('offtaker')
        ->middleware('user.role:offtaker')
        ->group(function () {
            Route::get('/dashboard', [RoleDashboardController::class, 'offtaker']);
        });
});