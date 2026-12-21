<?php

use App\Http\Controllers\Stok\IngredientController;
use App\Http\Controllers\Stok\StockController;
use Illuminate\Support\Facades\Route;

/*
| Rute domain D (Stok). Dimuat dari routes/api.php, jadi otomatis berawalan /api.
| Owner dan Karyawan sama-sama boleh (matriks hak akses). Tidak ada rute ubah/hapus catatan stok.
*/

Route::middleware(['auth:sanctum', 'aktif'])->group(function () {
    Route::get('ingredients', [IngredientController::class, 'index']);
    Route::get('ingredients/{ingredient}', [IngredientController::class, 'show']);
    Route::post('ingredients', [IngredientController::class, 'store']);
    Route::put('ingredients/{ingredient}', [IngredientController::class, 'update']);
    Route::delete('ingredients/{ingredient}', [IngredientController::class, 'destroy']);

    Route::get('stock/alerts', [StockController::class, 'alerts']);
    Route::get('stock/summary', [StockController::class, 'summary']);
    Route::get('stock-records', [StockController::class, 'index']);
    Route::post('stock-records', [StockController::class, 'store']);
    Route::post('stock-records/batch', [StockController::class, 'batch']);
});
