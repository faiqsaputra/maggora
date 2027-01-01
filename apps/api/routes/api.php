<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Dashboard\RoleDashboardController;
use App\Http\Controllers\Restaurant\RestaurantProfileController;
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
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Pengguna Terautentikasi
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Restaurant
    Route::middleware('user.role:restaurant')->prefix('restaurant')->group(function () {
        Route::get('/dashboard', [RoleDashboardController::class, 'restaurant']);

        Route::get('/profile', [RestaurantProfileController::class, 'show']);
        Route::put('/profile', [RestaurantProfileController::class, 'update']);
    });

    // Collector
    Route::middleware('user.role:collector')->prefix('collector')->group(function () {
        Route::get('/dashboard', [RoleDashboardController::class, 'collector']);
    });

    // Host
    Route::middleware('user.role:host')->prefix('host')->group(function () {
        Route::get('/dashboard', [RoleDashboardController::class, 'host']);
    });

    // Offtaker
    Route::middleware('user.role:offtaker')->prefix('offtaker')->group(function () {
        Route::get('/dashboard', [RoleDashboardController::class, 'offtaker']);
    });
});