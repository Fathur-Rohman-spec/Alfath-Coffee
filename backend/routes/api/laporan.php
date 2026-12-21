<?php

use App\Http\Controllers\Laporan\DashboardController;
use App\Http\Controllers\Laporan\ReportController;
use Illuminate\Support\Facades\Route;

/*
| Rute domain D (Laporan & Dashboard). Dimuat dari routes/api.php, jadi otomatis berawalan /api.
*/

Route::middleware(['auth:sanctum', 'aktif'])->group(function () {
    // Owner dan Karyawan (FR-13, keputusan T15)
    Route::get('dashboard/summary', [DashboardController::class, 'summary']);

    // Khusus Owner (FR-09)
    Route::middleware('role:owner')->group(function () {
        Route::get('reports/daily', [ReportController::class, 'daily']);
        Route::get('reports/weekly', [ReportController::class, 'weekly']);
        Route::get('reports/monthly', [ReportController::class, 'monthly']);
    });
});
