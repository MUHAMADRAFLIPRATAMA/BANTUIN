<?php

declare(strict_types=1);

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DeviceController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\PasswordResetController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\TermsController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API KampusJasa
|--------------------------------------------------------------------------
| Prefix /api. Autentikasi token Sanctum. Setiap route terlindungi wajib
| memiliki middleware peran + policy (NFR-08).
*/

Route::get('/health', HealthController::class)->name('api.health');

// --- Publik: autentikasi ---
Route::prefix('auth')->name('api.auth.')->group(function (): void {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register')->name('register');
    Route::post('/verify-otp', [AuthController::class, 'verifyOtp'])->middleware('throttle:otp')->name('verify-otp');
    Route::post('/resend-otp', [AuthController::class, 'resendOtp'])->middleware('throttle:otp')->name('resend-otp');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login');
    Route::post('/refresh', [AuthController::class, 'refresh'])->middleware('throttle:api')->name('refresh');

    Route::post('/forgot-password', [PasswordResetController::class, 'forgot'])->middleware('throttle:password-reset')->name('forgot-password');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:password-reset')->name('reset-password');
    Route::post('/reset-password/otp', [PasswordResetController::class, 'sendOtp'])->middleware('throttle:otp')->name('reset-password.otp.send');
    Route::post('/reset-password/otp/verify', [PasswordResetController::class, 'resetWithOtp'])->middleware('throttle:password-reset')->name('reset-password.otp.verify');
});

// --- Publik: S&K ---
Route::get('/terms/current', [TermsController::class, 'current'])->name('api.terms.current');
Route::get('/terms/{nomorVersi}', [TermsController::class, 'show'])->name('api.terms.show');

// --- Terautentikasi ---
Route::middleware(['auth:sanctum', 'auth.idle'])->group(function (): void {
    Route::get('/me', [AuthController::class, 'me'])->name('api.me');

    Route::post('/auth/logout', [AuthController::class, 'logout'])->name('api.auth.logout');
    Route::post('/auth/logout-all', [AuthController::class, 'logoutAll'])->name('api.auth.logout-all');
    Route::post('/auth/role', [AuthController::class, 'switchRole'])->name('api.auth.role');

    Route::prefix('profile')->name('api.profile.')->group(function (): void {
        Route::get('/', [ProfileController::class, 'show'])->name('show');
        Route::patch('/', [ProfileController::class, 'update'])->name('update');
        Route::post('/avatar', [ProfileController::class, 'avatar'])->middleware('throttle:upload')->name('avatar');
        Route::post('/email', [ProfileController::class, 'requestEmailChange'])->middleware('throttle:otp')->name('email.request');
        Route::post('/email/verify', [ProfileController::class, 'verifyEmailChange'])->middleware('throttle:otp')->name('email.verify');
        Route::post('/password', [ProfileController::class, 'changePassword'])->middleware('throttle:password-reset')->name('password');
    });

    Route::delete('/account', [AccountController::class, 'destroy'])->name('api.account.destroy');

    Route::get('/devices', [DeviceController::class, 'index'])->name('api.devices.index');
    Route::delete('/devices/{tokenId}', [DeviceController::class, 'destroy'])->whereNumber('tokenId')->name('api.devices.destroy');

    Route::post('/terms/accept', [TermsController::class, 'accept'])->name('api.terms.accept');
    Route::get('/terms/acceptances/mine', [TermsController::class, 'myAcceptances'])->name('api.terms.acceptances.mine');
});
