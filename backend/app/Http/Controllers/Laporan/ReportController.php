<?php

namespace App\Http\Controllers\Laporan;

use App\Domain\Laporan\Services\ReportService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Laporan keuangan: khusus Owner (middleware role:owner di rute). */
class ReportController extends Controller
{
    public function __construct(private readonly ReportService $laporan) {}

    public function daily(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->laporan->harian($this->tanggal($request))]);
    }

    public function weekly(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->laporan->mingguan($this->tanggal($request))]);
    }

    public function monthly(Request $request): JsonResponse
    {
        $data = $request->validate(
            ['bulan' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/']],
            ['bulan.required' => 'Bulan wajib diisi.', 'bulan.regex' => 'Format bulan harus YYYY-MM, misalnya 2026-11.'],
        );

        return response()->json(['data' => $this->laporan->bulanan($data['bulan'])]);
    }

    private function tanggal(Request $request): string
    {
        return $request->validate(
            ['tanggal' => ['required', 'date_format:Y-m-d']],
            ['tanggal.required' => 'Tanggal wajib diisi.', 'tanggal.date_format' => 'Format tanggal harus YYYY-MM-DD.'],
        )['tanggal'];
    }
}
