<?php

use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->name('auth.')->group(function () {
    // Public endpoints (rate limiters are defined in AppServiceProvider)
    Route::post('/register', [AuthController::class, 'register'])
        ->middleware('throttle:auth-register')->name('register');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:auth-login')->name('login');
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])
        ->middleware('throttle:password-forgot')->name('forgot-password');
    Route::post('/verify-code', [AuthController::class, 'verifyCode'])
        ->middleware('throttle:password-code')->name('verify-code');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])
        ->middleware('throttle:password-code')->name('reset-password');

    // Authenticated endpoints (Bearer token)
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me'])->name('me');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::post('/logout-all', [AuthController::class, 'logoutAll'])->name('logout-all');
    });
});

// Kept for backward compatibility; returns the same response as GET /api/auth/me.
Route::get('/user', [AuthController::class, 'me'])->middleware('auth:sanctum')->name('user');
