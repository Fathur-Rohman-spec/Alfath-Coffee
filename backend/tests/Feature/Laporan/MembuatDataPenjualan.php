<?php

namespace Tests\Feature\Laporan;

use App\Domain\Menu\Models\Menu;
use App\Domain\Menu\Models\MenuCategory;
use App\Domain\Order\Models\Order;
use App\Domain\Order\Models\OrderItem;

/**
 * Data penjualan tetap untuk uji laporan dan dashboard. Tanggal diberikan eksplisit, jadi hasilnya
 * tidak bergantung pada jam atau zona waktu mesin penguji.
 *
 * Kopi Susu: jual 18.000, HPP 6.000 (kategori Coffee, menu sudah dihapus: tetap terhitung, T5)
 * Teh Tarik: jual 8.000, HPP 2.000 (kategori Non-Coffee)
 *
 * Kategori "Snack" sengaja tanpa penjualan. Pekan 9-15 Nov 2026 (Senin-Minggu):
 *   O1 Sab 14 Nov 09:15 Kopi x2 + Teh x1, diskon 4.000, tunai         subtotal 44.000
 *   O2 Sab 14 Nov 14:30 Kopi x1, QRIS                                 subtotal 18.000
 *   O3 Jum 13 Nov 23:59:59 Teh x1, tunai                              subtotal 8.000
 *   O4 Min 15 Nov 00:00:00 Teh x1, QRIS                               subtotal 8.000
 *   O5 Sen 9 Nov 10:00 Kopi x1, diskon 3.000, tunai                   subtotal 18.000
 *   O6 Min 8 Nov 12:00 Kopi x1 (menu_id NULL = tanpa kategori)        subtotal 18.000 (pekan sebelumnya)
 */
trait MembuatDataPenjualan
{
    private Menu $kopi;

    private Menu $teh;

    private function siapkanDataPenjualan(): void
    {
        $coffee = MenuCategory::factory()->create(['nama_kategori' => 'Coffee']);
        $non = MenuCategory::factory()->create(['nama_kategori' => 'Non-Coffee']);
        MenuCategory::factory()->create(['nama_kategori' => 'Snack']);

        $this->kopi = Menu::factory()->create(['category_id' => $coffee->id, 'nama_menu' => 'Kopi Susu', 'harga_jual' => 18000, 'harga_beli_hpp' => 6000]);
        $this->teh = Menu::factory()->create(['category_id' => $non->id, 'nama_menu' => 'Teh Tarik', 'harga_jual' => 8000, 'harga_beli_hpp' => 2000]);

        $this->buatOrder('A001', '2026-11-14 09:15:00', [[$this->kopi, 2], [$this->teh, 1]], 4000, 'cash');
        $this->buatOrder('A002', '2026-11-14 14:30:00', [[$this->kopi, 1]], 0, 'qris');
        $this->buatOrder('A003', '2026-11-13 23:59:59', [[$this->teh, 1]], 0, 'cash');
        $this->buatOrder('A004', '2026-11-15 00:00:00', [[$this->teh, 1]], 0, 'qris');
        $this->buatOrder('A005', '2026-11-09 10:00:00', [[$this->kopi, 1]], 3000, 'cash');
        $this->buatOrder('A006', '2026-11-08 12:00:00', [[$this->kopi, 1]], 0, 'cash', menuTerhubung: false);

        // Menu dihapus sesudah dijual: penjualannya tetap masuk laporan dan kategorinya (T5).
        $this->kopi->delete();
    }

    /**
     * @param  list<array{0: Menu, 1: int}>  $baris  pasangan [menu, jumlah]
     */
    private function buatOrder(string $nomor, string $waktu, array $baris, int $diskon, string $metode, bool $menuTerhubung = true): Order
    {
        $subtotal = array_sum(array_map(fn ($b) => (float) $b[0]->harga_jual * $b[1], $baris));

        $order = Order::factory()->create([
            'nomor_order' => $nomor,
            'nama_pelanggan' => 'Pelanggan '.$nomor,
            'subtotal' => $subtotal,
            'diskon' => $diskon,
            'total_bayar' => $subtotal - $diskon,
            'metode_pembayaran' => $metode,
            'jumlah_dibayar' => $subtotal - $diskon,
            'kembalian' => 0,
            'created_at' => $waktu,
            'updated_at' => $waktu,
        ]);

        foreach ($baris as [$menu, $jumlah]) {
            OrderItem::factory()->create([
                'order_id' => $order->id,
                'menu_id' => $menuTerhubung ? $menu->id : null,
                'nama_menu' => $menu->nama_menu,
                'jumlah' => $jumlah,
                'harga_jual_satuan' => $menu->harga_jual,
                'hpp_satuan' => $menu->harga_beli_hpp,
                'subtotal_item' => (float) $menu->harga_jual * $jumlah,
            ]);
        }

        return $order;
    }
}
