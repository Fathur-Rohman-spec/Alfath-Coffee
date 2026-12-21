<?php

namespace App\Http\Controllers\Laporan;

use App\Domain\Laporan\Services\DashboardService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboard) {}

    public function summary(Request $request): JsonResponse
    {
        $data = $request->validate(
            ['tanggal' => ['nullable', 'date_format:Y-m-d']],
            ['tanggal.date_format' => 'Format tanggal harus YYYY-MM-DD.'],
        );

        return response()->json(['data' => $this->dashboard->ringkasan($data['tanggal'] ?? null)]);
    }
}
