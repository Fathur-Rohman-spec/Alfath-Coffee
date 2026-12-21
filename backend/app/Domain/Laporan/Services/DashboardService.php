<?php

namespace App\Domain\Laporan\Services;

use App\Domain\Order\Models\Order;
use App\Domain\Stok\Services\StockService;

/**
 * Ringkasan dashboard satu hari (FR-13). Dilihat Owner dan Karyawan, termasuk laba kotor dan
 * laba bersih (keputusan T15). Angka harian memakai ReportService supaya sama persis dengan Laporan Harian.
 */
class DashboardService
{
    public function __construct(
        private readonly ReportService $laporan,
        private readonly StockService $stok,
    ) {}

    /** @return array<string, mixed> */
    public function ringkasan(?string $tanggal = null): array
    {
        $tanggal ??= now()->toDateString();
        $harian = $this->laporan->harian($tanggal);

        return [
            'tanggal' => $tanggal,
            'total_pesanan' => $harian['jumlah_order'],
            'total_penjualan' => $harian['penjualan_kotor'],   // sebelum diskon (keputusan T21)
            'total_diskon' => $harian['diskon'],
            'laba_kotor' => $harian['laba_kotor'],
            'laba_bersih' => $harian['laba_bersih'],
            'stok_menipis' => $this->stok->jumlahMenipis(),
            'penjualan_per_jam' => array_map(
                fn (array $j) => ['jam' => $j['jam'], 'total' => $j['penjualan']],
                $harian['per_jam'],
            ),
            'menu_terlaris' => array_map(
                fn (array $m) => ['nama_menu' => $m['nama_menu'], 'jumlah_terjual' => $m['jumlah_terjual']],
                array_slice($harian['per_menu'], 0, 5),
            ),
            'pesanan_terbaru' => $this->pesananTerbaru($tanggal),
        ];
    }

    /**
     * Empat order terbaru pada tanggal itu.
     *
     * @return list<array<string, mixed>>
     */
    private function pesananTerbaru(string $tanggal): array
    {
        return Order::query()
            ->with('items')
            ->whereDate('created_at', $tanggal)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(4)
            ->get()
            ->map(fn (Order $o) => [
                'nomor_order' => $o->nomor_order,
                'waktu' => $o->created_at?->toIso8601String(),
                'nama_pelanggan' => $o->nama_pelanggan,
                'ringkasan_menu' => $o->items->map(fn ($i) => "{$i->nama_menu} ×{$i->jumlah}")->implode(', '),
                'metode_pembayaran' => $o->metode_pembayaran,   // menggantikan kolom Status (T17)
                'total_bayar' => (float) $o->total_bayar,
            ])
            ->all();
    }
}
