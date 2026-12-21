<?php

use App\Http\Controllers\Order\OrderController;
use Illuminate\Support\Facades\Route;

/*
| Rute domain C (Order & Pembayaran).
| Dimuat dari routes/api.php, jadi otomatis berawalan /api.
| Owner dan Karyawan sama-sama boleh.
| Sengaja TIDAK ada rute ubah atau hapus (keputusan T3).
| GET /orders/{order}/nota milik domain A (NotaController).
*/

Route::middleware(['auth:sanctum', 'aktif'])->group(function () {
    Route::get('orders', [OrderController::class, 'index']);
    Route::post('orders', [OrderController::class, 'store']);
    Route::get('orders/{order}', [OrderController::class, 'show']);
});
