<?php

use App\Http\Controllers\Akun\UserController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Dompet\WalletController;
use App\Http\Controllers\Nota\NotaController;
use App\Http\Controllers\Pengaturan\StoreSettingController;
use Illuminate\Support\Facades\Route;

/*
| Semua rute di berkas ini otomatis berawalan /api.
|
| Pola: rute yang butuh login ada di grup ['auth:sanctum', 'aktif'];
| rute khusus Owner ditambah 'role:owner'.
*/

Route::prefix('auth')->group(function () {
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    Route::middleware(['auth:sanctum', 'aktif'])->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
    });
});

// Branding publik yang diperlukan halaman login sebelum autentikasi.
Route::get('store-branding', [StoreSettingController::class, 'branding']);

Route::middleware(['auth:sanctum', 'aktif'])->group(function () {
    // Owner dan Karyawan
    Route::get('store-settings', [StoreSettingController::class, 'show']);
    Route::get('orders/{order}/nota', [NotaController::class, 'show']);

    // Khusus Owner
    Route::middleware('role:owner')->group(function () {
        Route::get('wallet', [WalletController::class, 'index']);
        Route::post('wallet/transactions', [WalletController::class, 'store']);
        Route::apiResource('users', UserController::class);
        Route::put('store-settings', [StoreSettingController::class, 'update']);
    });
});

require __DIR__.'/api/menu.php'; // B — Menu & Kategori

require __DIR__.'/api/order.php'; // C — Order & Pembayaran

require __DIR__.'/api/stok.php'; // D — Stok

require __DIR__.'/api/laporan.php'; // D — Laporan & Dashboard
