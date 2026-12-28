<?php

namespace App\Domain\Dompet\Services;

use App\Domain\Dompet\Models\WalletTransaction;
use App\Domain\Laporan\Services\ReportService;
use Illuminate\Support\Facades\DB;

class WalletService
{
    public function __construct(private readonly ReportService $laporan) {}

    /** @return array<string, float|int> */
    private function ringkasan(): array
    {
        $awal = $this->laporan->labaSeluruhPeriode();
        $total = WalletTransaction::query()->selectRaw('jenis, SUM(nominal) as nominal_total')
            ->groupBy('jenis')->pluck('nominal_total', 'jenis');
        $masuk = ReportService::sen($total->get('masuk'));
        $keluar = ReportService::sen($total->get('keluar'));

        return [
            'laba_kotor_awal' => $awal['laba_kotor'] / 100,
            'laba_bersih_awal' => $awal['laba_bersih'] / 100,
            'total_masuk' => $masuk / 100,
            'total_keluar' => $keluar / 100,
            'laba_kotor' => ($awal['laba_kotor'] + $masuk) / 100,
            'laba_bersih' => ($awal['laba_bersih'] + $masuk - $keluar) / 100,
        ];
    }

    /** @return array<string, mixed> */
    public function tampil(int $halaman = 1): array
    {
        return DB::transaction(function () use ($halaman) {
            $riwayat = WalletTransaction::query()->orderByDesc('waktu_transaksi')->orderByDesc('id')
                ->paginate(15, ['id', 'jenis', 'nominal', 'keterangan', 'waktu_transaksi'], page: $halaman);

            return [
                'ringkasan' => $this->ringkasan(),
                'data' => $riwayat->items(),
                'meta' => [
                    'current_page' => $riwayat->currentPage(),
                    'last_page' => $riwayat->lastPage(),
                    'per_page' => $riwayat->perPage(),
                    'total' => $riwayat->total(),
                ],
            ];
        });
    }
}
