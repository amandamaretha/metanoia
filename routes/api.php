<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\NotaController;
use App\Http\Controllers\Api\PenarikanController;
use App\Http\Controllers\Api\SetoranController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes untuk Aplikasi Mobile Nasabah
|--------------------------------------------------------------------------
|
| Rute-rute berikut diproteksi atau diproses melalui otentikasi Sanctum.
| Mendukung pemanggilan langsung (/api/...) maupun ber-prefix (/api/auth/...).
|
*/

Route::post('/register', [AuthController::class, 'register'])
    ->middleware('throttle:5,1')
    ->name('api.register');
Route::post('/login', [AuthController::class, 'login'])->name('api.login');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');
    Route::get('/me', [AuthController::class, 'me'])->name('api.me');

    Route::get('/penarikan', [PenarikanController::class, 'index'])->name('api.penarikan.index');
    Route::post('/penarikan', [PenarikanController::class, 'store'])->name('api.penarikan.store');
    Route::get('/penarikan/{id}', [PenarikanController::class, 'show'])->name('api.penarikan.show');

    Route::get('/riwayat-setoran', [SetoranController::class, 'index'])->name('api.riwayat-setoran');
    Route::get('/nota/{id}', [NotaController::class, 'show'])->name('api.nota.show');
});

// Alias dengan prefix /auth untuk fleksibilitas klien mobile
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])
        ->middleware('throttle:5,1')
        ->name('api.auth.register');
    Route::post('/login', [AuthController::class, 'login'])->name('api.auth.login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('api.auth.logout');
        Route::get('/me', [AuthController::class, 'me'])->name('api.auth.me');
    });
});
