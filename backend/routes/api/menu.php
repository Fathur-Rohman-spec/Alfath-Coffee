<?php

use App\Http\Controllers\Menu\MenuCategoryController;
use App\Http\Controllers\Menu\MenuController;
use Illuminate\Support\Facades\Route;

/*
| Rute domain B (Menu & Kategori). Dimuat dari routes/api.php, jadi otomatis berawalan /api.
*/

Route::middleware(['auth:sanctum', 'aktif'])->group(function () {
    // Owner dan Karyawan (kasir butuh daftar menu dan kategori untuk order)
    Route::get('menu-categories', [MenuCategoryController::class, 'index']);
    Route::get('menus', [MenuController::class, 'index']);
    Route::get('menus/{menu}', [MenuController::class, 'show']);

    // Khusus Owner
    Route::middleware('role:owner')->group(function () {
        Route::post('menu-categories', [MenuCategoryController::class, 'store']);
        Route::put('menu-categories/{kategori}', [MenuCategoryController::class, 'update']);
        Route::delete('menu-categories/{kategori}', [MenuCategoryController::class, 'destroy']);

        Route::post('menus', [MenuController::class, 'store']);
        Route::put('menus/{menu}', [MenuController::class, 'update']);
        Route::patch('menus/{menu}/status', [MenuController::class, 'status']);
        Route::delete('menus/{menu}', [MenuController::class, 'destroy']);
    });
});
