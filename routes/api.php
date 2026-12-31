<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DeletionRequestController;
use App\Http\Controllers\Api\LaundryStorageController;
use App\Http\Controllers\Api\PublicTrackingController;
use App\Http\Controllers\Api\RackController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\ServiceCategoryController;
use App\Http\Controllers\Api\StorageLogController;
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
// Pelacakan Cucian Publik (/api/tracking/{kode}) & Master Rak Gudang (/api/racks).
Route::get('/tracking/{kode}', [PublicTrackingController::class, 'show'])
    ->middleware('throttle:30,1')
    ->name('api.tracking.show');

Route::middleware(['auth:sanctum', 'role:pemilik,manajemen_gudang'])->prefix('racks')->name('api.racks.')->group(function (): void {
    Route::get('/', [RackController::class, 'index'])->name('index');
    Route::post('/', [RackController::class, 'store'])->name('store');
    Route::get('/{rack}', [RackController::class, 'show'])->whereNumber('rack')->name('show');
    Route::put('/{rack}', [RackController::class, 'update'])->whereNumber('rack')->name('update');
    Route::patch('/{rack}/toggle', [RackController::class, 'toggleStatus'])->whereNumber('rack')->name('toggle');
});

// === ZONA DYANDRA (API) ===
// Gudang Cucian, Transaksi Inti, Pembayaran, Pengambilan & Ajukan Hapus.
Route::middleware(['auth:sanctum', 'role:pemilik,kasir,manajemen_gudang'])
    ->prefix('laundries')
    ->name('api.laundries.')
    ->controller(LaundryStorageController::class)
    ->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('/{cucian}', 'show')->whereNumber('cucian')->name('show');

        Route::middleware('role:pemilik,kasir')->group(function (): void {
            Route::post('/', 'store')->name('store');
            Route::put('/{cucian}', 'update')->whereNumber('cucian')->name('update');
            Route::patch('/{cucian}/pay', 'pay')->whereNumber('cucian')->name('pay');
            Route::patch('/{cucian}/refund', 'confirmRefund')->whereNumber('cucian')->name('refund');
            Route::patch('/{cucian}/pickup', 'pickup')->whereNumber('cucian')->name('pickup');
        });

        Route::middleware('role:kasir')->group(function (): void {
            Route::post('/{cucian}/request-edit', 'requestEdit')->whereNumber('cucian')->name('request-edit');
            Route::post('/{cucian}/request-delete', 'requestEdit')->whereNumber('cucian')->name('request-delete');
        });
    });

// === ZONA ADHWA (API) ===
// Master Paket Layanan & Tarif (/api/services) serta Verifikasi Penghapusan (/api/deletions).
Route::middleware(['auth:sanctum', 'role:pemilik'])->prefix('services')->name('api.services.')->group(function (): void {
    Route::get('/', [ServiceCategoryController::class, 'index'])->name('index');
    Route::post('/', [ServiceCategoryController::class, 'store'])->name('store');
    Route::get('/{service}', [ServiceCategoryController::class, 'show'])->whereNumber('service')->name('show');
    Route::put('/{service}', [ServiceCategoryController::class, 'update'])->whereNumber('service')->name('update');
    Route::patch('/{service}/toggle', [ServiceCategoryController::class, 'toggleStatus'])->whereNumber('service')->name('toggle');
});

Route::middleware(['auth:sanctum', 'role:pemilik,manajemen_gudang'])->prefix('edit-approvals')->name('api.edit-approvals.')->group(function (): void {
    Route::get('/', [DeletionRequestController::class, 'index'])->name('index');
    Route::post('/{permintaan}/reject', [DeletionRequestController::class, 'reject'])->whereNumber('permintaan')->name('reject');
    Route::post('/{permintaan}/approve', [DeletionRequestController::class, 'approve'])->whereNumber('permintaan')->name('approve');
    Route::delete('/direct/{cucian}', [DeletionRequestController::class, 'directDelete'])->whereNumber('cucian')->name('direct');
});

Route::middleware(['auth:sanctum', 'role:pemilik,manajemen_gudang'])->prefix('deletions')->name('api.deletions.')->group(function (): void {
    Route::get('/', [DeletionRequestController::class, 'index'])->name('index');
    Route::post('/{permintaan}/reject', [DeletionRequestController::class, 'reject'])->whereNumber('permintaan')->name('reject');
    Route::post('/{permintaan}/approve', [DeletionRequestController::class, 'approve'])->whereNumber('permintaan')->name('approve');
    Route::delete('/direct/{cucian}', [DeletionRequestController::class, 'directDelete'])->whereNumber('cucian')->name('direct');
});

// === ZONA JEFRI (API) ===
// Penempatan & Histori Rak (/api/storages) serta Laporan JSON (/api/reports).
Route::middleware(['auth:sanctum', 'role:pemilik,manajemen_gudang'])->prefix('storages')->name('api.storages.')->group(function (): void {
    Route::get('/', [StorageLogController::class, 'index'])->name('index');
    Route::post('/', [StorageLogController::class, 'store'])->name('store');
    Route::post('/{penempatan}/move', [StorageLogController::class, 'move'])->whereNumber('penempatan')->name('move');
});

Route::middleware(['auth:sanctum', 'role:pemilik'])->group(function (): void {
    Route::get('/reports', [ReportController::class, 'index'])->name('api.reports.index');
});
