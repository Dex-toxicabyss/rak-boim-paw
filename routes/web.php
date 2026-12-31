<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeletionRequestController;
use App\Http\Controllers\LaundryStorageController;
use App\Http\Controllers\PublicTrackingController;
use App\Http\Controllers\RackController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ServiceCategoryController;
use App\Http\Controllers\StorageLogController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// === ZONA RAFFATA ===
// Root Redirect, Auth (UC-01), RoleCheck, Dashboard (UC-02) & Kelola Akun (UC-10)
Route::get('/', function () {
    return auth()->check()
     ? redirect()->route('dashboard')
     : redirect()->route('login');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:6,1')
        ->name('login.store');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'role:pemilik,manajemen_gudang,kasir'])->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
});

Route::middleware(['auth', 'role:pemilik'])->prefix('users')->name('users.')->group(function (): void {
    Route::get('/', [UserController::class, 'index'])->name('index');
    Route::get('/create', [UserController::class, 'create'])->name('create');
    Route::post('/', [UserController::class, 'store'])->name('store');
    Route::get('/{user}/edit', [UserController::class, 'edit'])->name('edit');
    Route::put('/{user}', [UserController::class, 'update'])->name('update');
    Route::patch('/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('toggle-status');
});

// === ZONA SYAHDAN ===
// Master Rak Gudang (UC-07) & Cek Status Cucian Publik (/cek-cucian, UC-03)
Route::get('/cek-cucian', [PublicTrackingController::class, 'index'])->name('public.tracking');

Route::middleware(['auth', 'role:pemilik,manajemen_gudang'])->prefix('racks')->name('racks.')->group(function (): void {
    Route::get('/', [RackController::class, 'index'])->name('index');
    Route::get('/create', [RackController::class, 'create'])->name('create');
    Route::post('/', [RackController::class, 'store'])->name('store');
    Route::get('/{rack}/edit', [RackController::class, 'edit'])->name('edit');
    Route::put('/{rack}', [RackController::class, 'update'])->name('update');
    Route::patch('/{rack}/toggle', [RackController::class, 'toggleStatus'])->name('toggle');
});

// === ZONA DYANDRA ===
// Gudang Cucian, Transaksi Inti, Pembayaran (UC-04), Pengambilan (UC-05) & Ajukan Hapus (UC-06)
Route::middleware(['auth', 'role:pemilik,kasir,manajemen_gudang'])
    ->prefix('laundries')
    ->name('laundries.')
    ->controller(LaundryStorageController::class)
    ->group(function (): void {
        // Semua peran internal boleh melihat daftar & detail nota.
        Route::get('/', 'index')->name('index');
        Route::get('/{cucian}', 'show')->whereNumber('cucian')->name('show');

        // Hanya Pemilik & Kasir yang boleh membuat, mengubah, menerima bayar, dan menyerahkan cucian.
        Route::middleware('role:pemilik,kasir')->group(function (): void {
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{cucian}/edit', 'edit')->whereNumber('cucian')->name('edit');
            Route::put('/{cucian}', 'update')->whereNumber('cucian')->name('update');
            Route::patch('/{cucian}/pay', 'pay')->whereNumber('cucian')->name('pay');
            Route::patch('/{cucian}/refund', 'confirmRefund')->whereNumber('cucian')->name('refund');
            Route::patch('/{cucian}/pickup', 'pickup')->whereNumber('cucian')->name('pickup');
        });

        // Hanya Kasir yang boleh mengajukan revisi / aju banding nota.
        Route::middleware('role:kasir')->group(function (): void {
            Route::post('/{cucian}/request-edit', 'requestEdit')->whereNumber('cucian')->name('request-edit');
            Route::post('/{cucian}/request-delete', 'requestEdit')->whereNumber('cucian')->name('request-delete');
        });
    });

// === ZONA ADHWA ===
// Verifikasi & Hapus Data Cucian (UC-09) & Master Paket Layanan & Tarif (UC-11)
Route::middleware(['auth', 'role:pemilik'])->prefix('services')->name('services.')->group(function (): void {
    Route::get('/', [ServiceCategoryController::class, 'index'])->name('index');
    Route::get('/create', [ServiceCategoryController::class, 'create'])->name('create');
    Route::post('/', [ServiceCategoryController::class, 'store'])->name('store');
    Route::get('/{service}/edit', [ServiceCategoryController::class, 'edit'])->name('edit');
    Route::put('/{service}', [ServiceCategoryController::class, 'update'])->name('update');
    Route::patch('/{service}/toggle', [ServiceCategoryController::class, 'toggleStatus'])->name('toggle');
});

Route::middleware(['auth', 'role:pemilik,manajemen_gudang'])->prefix('edit-approvals')->name('edit-approvals.')->group(function (): void {
    Route::get('/', [DeletionRequestController::class, 'index'])->name('index');
    Route::post('/{permintaan}/reject', [DeletionRequestController::class, 'reject'])->name('reject');
    Route::post('/{permintaan}/approve', [DeletionRequestController::class, 'approve'])->name('approve');
    Route::delete('/direct/{cucian}', [DeletionRequestController::class, 'directDelete'])->name('direct');
});

Route::middleware(['auth', 'role:pemilik,manajemen_gudang'])->prefix('deletions')->name('deletions.')->group(function (): void {
    Route::get('/', [DeletionRequestController::class, 'index'])->name('index');
    Route::post('/{permintaan}/reject', [DeletionRequestController::class, 'reject'])->name('reject');
    Route::post('/{permintaan}/approve', [DeletionRequestController::class, 'approve'])->name('approve');
    Route::delete('/direct/{cucian}', [DeletionRequestController::class, 'directDelete'])->name('direct');
});

// === ZONA JEFRI ===
// Penempatan & Histori Rak (UC-08) & Laporan/Ekspor CSV (UC-12, UC-13)
Route::middleware(['auth', 'role:pemilik,manajemen_gudang'])->group(function () {
    Route::get('/storages', [StorageLogController::class, 'index'])->name('storages.index');
    Route::post('/storages', [StorageLogController::class, 'store'])->name('storages.store');
    Route::post('/storages/{penempatan}/move', [StorageLogController::class, 'move'])->name('storages.move');
});

Route::middleware(['auth', 'role:pemilik'])->group(function () {
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export/csv', [ReportController::class, 'exportCsv'])->name('reports.export.csv');
});
