<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

// === ZONA RAFFATA (API) ===
// Auth Sanctum (login/me/logout), Dashboard KPI & Rak, serta CRUD Akun Pengguna (Owner).
Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:6,1')
    ->name('api.login');

Route::middleware(['auth:sanctum'])->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');

    Route::middleware('role:pemilik,manajemen_gudang,kasir')->group(function (): void {
        Route::get('/me', [AuthController::class, 'me'])->name('api.me');
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('api.dashboard');
    });

    Route::middleware('role:pemilik')->prefix('users')->name('api.users.')->group(function (): void {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::post('/', [UserController::class, 'store'])->name('store');
        Route::get('/{user}', [UserController::class, 'show'])->whereNumber('user')->name('show');
        Route::put('/{user}', [UserController::class, 'update'])->whereNumber('user')->name('update');
        Route::patch('/{user}/toggle-status', [UserController::class, 'toggleStatus'])->whereNumber('user')->name('toggle-status');
    });
});

// === ZONA SYAHDAN (API) ===
// Branch: feature/syahdan-api-racks
// Endpoint target: GET /api/tracking/{kode} (publik) & CRUD /api/racks + PATCH /api/racks/{rack}/toggle

// === ZONA DYANDRA (API) ===
// Branch: feature/dyandra-api-laundries
// Endpoint target: CRUD /api/laundries + PATCH /pay, /pickup, POST /request-delete

// === ZONA ADHWA (API) ===
// Branch: feature/adhwa-api-services-deletions
// Endpoint target: CRUD /api/services + /api/deletions (index/approve/reject/direct)

// === ZONA JEFRI (API) ===
// Branch: feature/jefri-api-storages-reports
// Endpoint target: /api/storages (index/store/move) + GET /api/reports
