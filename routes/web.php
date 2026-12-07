<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

// =========================================================================
// 0. ZONA PUBLIK & AUTH (Raffata & Syahdan)
// =========================================================================
Route::get('/', function () {
    return redirect()->route('login');
});

// =========================================================================
// 1. ZONA RAFFATA — Auth, Dashboard & Master Users
// =========================================================================
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'role:pemilik,manajemen_gudang,kasir'])->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
});


// =========================================================================
// 2. ZONA DYANDRA — Transaksi Inti (Laundry Storages)
// =========================================================================


// =========================================================================
// 3. ZONA SYAHDAN — Master Rak & Cek Cucian Publik (/cek-cucian)
// =========================================================================


// =========================================================================
// 4. ZONA ADHWA — Master Paket Layanan & Tarif (Service Categories)
// =========================================================================


// =========================================================================
// 5. ZONA JEFRI — Log Setrika (Storage Logs) & Laporan CSV/PDF (/reports)
// =========================================================================

