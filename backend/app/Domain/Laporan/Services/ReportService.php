<?php

namespace App\Domain\Laporan\Services;

use App\Domain\Laporan\Support\Periode;
use App\Domain\Menu\Models\MenuCategory;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Laporan penjualan (FR-09), khusus Owner. Hanya membaca orders dan order_items (milik domain C).
 *
 * Rumus (keputusan T9):
 *   penjualan_kotor = jumlah orders.subtotal (sebelum diskon, T21)
 *   total_hpp       = jumlah order_items.hpp_satuan x jumlah
 *   laba_kotor      = penjualan_kotor - total_hpp
 *   laba_bersih     = penjualan_kotor - diskon - total_hpp
 *
 * Semua uang dijumlah dalam sen (bilangan bulat) lalu dibagi 100 di akhir. Pengelompokan dilakukan
 * di PHP dari baris mentah supaya sama di MySQL dan SQLite (uji) tanpa fungsi tanggal khusus DB.
 */
class ReportService
{
    private const TANPA_KATEGORI = 'Tanpa kategori';

    /** @return array{laba_kotor: int, laba_bersih: int} Dalam sen, untuk seluruh penjualan. */
    public function labaSeluruhPeriode(): array
    {
        // Agregat terpisah agar subtotal dan diskon tidak berulang untuk order dengan banyak item.
        $total = DB::table('orders')
            ->selectRaw('SUM(subtotal) as penjualan, SUM(diskon) as diskon')
            ->selectSub(DB::table('order_items')->selectRaw('SUM(hpp_satuan * jumlah)'), 'hpp')
            ->first();

        return self::labaSen(self::sen($total->penjualan), self::sen($total->hpp), self::sen($total->diskon));
    }

    /** @return array{laba_kotor: int, laba_bersih: int} */
    private static function labaSen(int $penjualan, int $hpp, int $diskon): array
    {
        $kotor = $penjualan - $hpp;

        return ['laba_kotor' => $kotor, 'laba_bersih' => $kotor - $diskon];
    }

    /** @return array<string, mixed> */
    public function harian(string $tanggal): array
    {
        $hari = Carbon::createFromFormat('Y-m-d', $tanggal)->startOfDay();
        [$orders, $items] = $this->ambil($hari, $hari->copy()->endOfDay());

        $laporan = $this->ringkasan(Periode::tanggalPanjang($hari), $orders, $items);
        $laporan['per_jam'] = $this->perJam($orders);

        return $laporan;
    }

    /** @return array<string, mixed> Senin-Minggu pada minggu yang memuat $tanggal (keputusan T23). */
    public function mingguan(string $tanggal): array
    {
        $senin = Carbon::createFromFormat('Y-m-d', $tanggal)->startOfDay()->startOfWeek(Carbon::MONDAY);
        $minggu = $senin->copy()->addDays(6);
        [$orders, $items] = $this->ambil($senin, $minggu->copy()->endOfDay());

        $kelompok = [];
        for ($i = 0; $i < 7; $i++) {
            $hari = $senin->copy()->addDays($i);
            $kelompok[] = [
                'kunci' => $hari->toDateString(),
                'label' => Periode::hariPendek($hari),
                'rekap' => Periode::hari($hari),
            ];
        }

        $periode = Periode::rentang($senin, $minggu);

        return $this->seri($periode, $orders, $items, $kelompok, fn (string $tgl) => $tgl);
    }

    /** @return array<string, mixed> Rekap per rentang tanggal 1-7, 8-14, 15-21, 22-akhir bulan. */
    public function bulanan(string $bulan): array
    {
        $awal = Carbon::createFromFormat('!Y-m', $bulan)->startOfMonth();
        $akhir = $awal->copy()->endOfMonth();
        [$orders, $items] = $this->ambil($awal, $akhir);

        $batas = [[1, 7], [8, 14], [15, 21], [22, $akhir->day]];
        $kelompok = [];
        foreach ($batas as $i => [$dari, $sampai]) {
            $kelompok[] = [
                'kunci' => (string) $i,
                'label' => 'Mgg '.($i + 1),
                'rekap' => 'Minggu '.($i + 1)." ({$dari} - {$sampai} ".Periode::bulanPendek($awal).')',
            ];
        }

        $kunciMinggu = fn (string $tgl) => (string) min(3, intdiv(((int) substr($tgl, 8, 2)) - 1, 7));

        return $this->seri(Periode::bulanTahun($awal), $orders, $items, $kelompok, $kunciMinggu);
    }

    // ------------------------------------------------------------------ pengambilan data

    /**
     * Baris mentah pada rentang waktu. Item digabung ke menu dan kategori tanpa menyaring menu terhapus,
     * sehingga menu yang sudah dihapus tetap terhitung (keputusan T5).
     *
     * @return array{0: list<object>, 1: list<object>}
     */
    public function ambil(Carbon $dari, Carbon $sampai): array
    {
        $rentang = [$dari->toDateTimeString(), $sampai->toDateTimeString()];

        $orders = DB::table('orders')
            ->whereBetween('created_at', $rentang)
            ->get(['id', 'created_at', 'subtotal', 'diskon', 'total_bayar', 'metode_pembayaran'])
            ->all();

        $items = DB::table('order_items as i')
            ->join('orders as o', 'o.id', '=', 'i.order_id')
            ->leftJoin('menus as m', 'm.id', '=', 'i.menu_id')
            ->leftJoin('menu_categories as c', 'c.id', '=', 'm.category_id')
            ->whereBetween('o.created_at', $rentang)
            ->get(['o.created_at', 'i.nama_menu', 'i.jumlah', 'i.hpp_satuan', 'i.subtotal_item', 'c.nama_kategori as kategori'])
            ->all();

        return [$orders, $items];
    }

    // ------------------------------------------------------------------ penyusunan laporan

    /**
     * @param  list<object>  $orders
     * @param  list<object>  $items
     * @return array<string, mixed>
     */
    private function ringkasan(string $periode, array $orders, array $items): array
    {
        $kotor = $diskon = $hpp = 0;
        $metode = ['cash' => 0, 'qris' => 0];

        foreach ($orders as $o) {
            $kotor += self::sen($o->subtotal);
            $diskon += self::sen($o->diskon);
            $metode[$o->metode_pembayaran] = ($metode[$o->metode_pembayaran] ?? 0) + self::sen($o->total_bayar);
        }
        foreach ($items as $i) {
            $hpp += self::sen($i->hpp_satuan) * (int) $i->jumlah;
        }

        return [
            'periode' => $periode,
            'jumlah_order' => count($orders),
            'penjualan_kotor' => self::rp($kotor),
            'diskon' => self::rp($diskon),
            'total_hpp' => self::rp($hpp),
            ...array_map(self::rp(...), self::labaSen($kotor, $hpp, $diskon)),
            'per_metode' => ['cash' => self::rp($metode['cash']), 'qris' => self::rp($metode['qris'])],
            'per_menu' => $this->perMenu($items),
            'per_kategori' => $this->perKategori($items),
        ];
    }

    /**
     * @param  list<object>  $items
     * @return list<array{nama_menu: string, jumlah_terjual: int, penjualan: float}>
     */
    private function perMenu(array $items): array
    {
        $hasil = [];
        foreach ($items as $i) {
            $hasil[$i->nama_menu]['jumlah'] = ($hasil[$i->nama_menu]['jumlah'] ?? 0) + (int) $i->jumlah;
            $hasil[$i->nama_menu]['sen'] = ($hasil[$i->nama_menu]['sen'] ?? 0) + self::sen($i->subtotal_item);
        }

        $baris = [];
        foreach ($hasil as $nama => $v) {
            $baris[] = ['nama_menu' => (string) $nama, 'jumlah_terjual' => $v['jumlah'], 'penjualan' => self::rp($v['sen'])];
        }
        usort($baris, fn ($a, $b) => [$b['jumlah_terjual'], $a['nama_menu']] <=> [$a['jumlah_terjual'], $b['nama_menu']]);

        return $baris;
    }

    /**
     * Semua kategori yang ada (juga yang kosong), ditambah "Tanpa kategori" bila ada item yang
     * menunya sudah tidak punya kategori. Persen dari jumlah subtotal item.
     *
     * @param  list<object>  $items
     * @return list<array{kategori: string, penjualan: float, persen: float}>
     */
    private function perKategori(array $items): array
    {
        $sen = [];
        foreach (MenuCategory::query()->orderBy('nama_kategori')->pluck('nama_kategori') as $nama) {
            $sen[$nama] = 0;
        }
        foreach ($items as $i) {
            $nama = $i->kategori ?? self::TANPA_KATEGORI;
            $sen[$nama] = ($sen[$nama] ?? 0) + self::sen($i->subtotal_item);
        }
        if (isset($sen[self::TANPA_KATEGORI]) && $sen[self::TANPA_KATEGORI] === 0) {
            unset($sen[self::TANPA_KATEGORI]);
        }

        $total = array_sum($sen);
        $baris = [];
        foreach ($sen as $nama => $nilai) {
            $baris[] = [
                'kategori' => (string) $nama,
                'penjualan' => self::rp($nilai),
                'persen' => $total > 0 ? round($nilai / $total * 100, 1) : 0.0,
            ];
        }

        return $baris;
    }

    /**
     * Penjualan (subtotal) per jam. Rentang minimal 08-20, melebar bila ada penjualan di luar jam itu.
     *
     * @param  list<object>  $orders
     * @return list<array{jam: string, penjualan: float}>
     */
    public function perJam(array $orders): array
    {
        $sen = [];
        foreach ($orders as $o) {
            $jam = (int) substr($o->created_at, 11, 2);
            $sen[$jam] = ($sen[$jam] ?? 0) + self::sen($o->subtotal);
        }

        $awal = min(8, ...($sen ? array_keys($sen) : [8]));
        $akhir = max(20, ...($sen ? array_keys($sen) : [20]));

        $baris = [];
        for ($j = $awal; $j <= $akhir; $j++) {
            $baris[] = ['jam' => str_pad((string) $j, 2, '0', STR_PAD_LEFT), 'penjualan' => self::rp($sen[$j] ?? 0)];
        }

        return $baris;
    }

    /**
     * Laporan berseri (mingguan/bulanan): ringkasan + grafik + rekap per kelompok.
     *
     * @param  list<object>  $orders
     * @param  list<object>  $items
     * @param  list<array{kunci: string, label: string, rekap: string}>  $kelompok
     * @param  callable(string): string  $kunciDariTanggal  "Y-m-d" -> kunci kelompok
     * @return array<string, mixed>
     */
    private function seri(string $periode, array $orders, array $items, array $kelompok, callable $kunciDariTanggal): array
    {
        $nol = ['pesanan' => 0, 'kotor' => 0, 'diskon' => 0, 'hpp' => 0];
        $jumlah = [];
        foreach ($kelompok as $k) {
            $jumlah[$k['kunci']] = $nol;
        }

        foreach ($orders as $o) {
            $k = $kunciDariTanggal(substr($o->created_at, 0, 10));
            $jumlah[$k]['pesanan']++;
            $jumlah[$k]['kotor'] += self::sen($o->subtotal);
            $jumlah[$k]['diskon'] += self::sen($o->diskon);
        }
        foreach ($items as $i) {
            $k = $kunciDariTanggal(substr($i->created_at, 0, 10));
            $jumlah[$k]['hpp'] += self::sen($i->hpp_satuan) * (int) $i->jumlah;
        }

        $grafik = $rekap = [];
        foreach ($kelompok as $k) {
            $j = $jumlah[$k['kunci']];
            $laba = array_map(self::rp(...), self::labaSen($j['kotor'], $j['hpp'], $j['diskon']));

            $grafik[] = [
                'label' => $k['label'],
                'penjualan' => self::rp($j['kotor']),
                ...$laba,
            ];
            $rekap[] = [
                'periode' => $k['rekap'],
                'pesanan' => $j['pesanan'],
                'penjualan' => self::rp($j['kotor']),
                'hpp' => self::rp($j['hpp']),
                'laba_kotor' => $laba['laba_kotor'],
                'diskon' => self::rp($j['diskon']),
                'laba_bersih' => $laba['laba_bersih'],
            ];
        }

        return [
            'periode' => $periode,
            'ringkasan' => $this->ringkasan($periode, $orders, $items),
            'grafik' => $grafik,
            'rekap' => $rekap,
        ];
    }

    /** Sen -> rupiah sebagai float (tipe kembalian memaksa float, jadi 62000 tidak terkirim sebagai int). */
    private static function rp(int $sen): float
    {
        return $sen / 100;
    }

    /** Rupiah (string "12000.00" atau angka) -> sen bulat. */
    public static function sen(float|int|string|null $nilai): int
    {
        return (int) round(((float) $nilai) * 100);
    }
}
