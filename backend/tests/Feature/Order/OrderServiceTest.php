<?php

namespace Tests\Feature\Order;

use App\Domain\Menu\Models\Menu;
use App\Domain\Menu\Models\MenuCategory;
use App\Domain\Order\Models\Order;
use App\Domain\Order\Services\OrderService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** Menguji aturan bisnis langsung pada OrderService, tanpa lewat HTTP. */
class OrderServiceTest extends TestCase
{
    use RefreshDatabase;

    private OrderService $service;

    private User $kasir;

    private Menu $kopi;    // jual 18.000, HPP 6.000

    private Menu $teh;     // jual 8.000, HPP 2.000

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(OrderService::class);
        $this->kasir = User::factory()->create(['nama' => 'Siti Kasir']);
        $this->kopi = Menu::factory()->create([
            'category_id' => MenuCategory::factory()->kopi(),
            'nama_menu' => 'Kopi Susu',
            'harga_jual' => 18000,
            'harga_beli_hpp' => 6000,
        ]);

        $this->teh = Menu::factory()->create([
            'category_id' => MenuCategory::factory()->nonKopi(),
            'nama_menu' => 'Teh Tarik',
            'harga_jual' => 8000,
            'harga_beli_hpp' => 2000,
        ]);
    }

    /** Isian sah: 2 Kopi Susu + 1 Teh Tarik = 44.000, diskon 4.000, tunai 50.000. */
    private function isian(array $ganti = []): array
    {
        return array_replace([
            'tipe_order' => 'dine_in',
            'items' => [
                ['menu_id' => $this->kopi->id, 'jumlah' => 2],
                ['menu_id' => $this->teh->id, 'jumlah' => 1],
            ],
            'diskon' => 4000,
            'metode_pembayaran' => 'cash',
            'jumlah_dibayar' => 50000,
        ], $ganti);
    }

    /** Menjalankan simpan() yang diharapkan ditolak, lalu mengembalikan daftar galatnya. */
    private function galat(array $data): array
    {
        try {
            $this->service->simpan($this->kasir, $data);
        } catch (ValidationException $e) {
            return $e->errors();
        }

        $this->fail('Seharusnya ditolak dengan ValidationException.');
    }

    public function test_total_dan_kembalian_dihitung_dari_harga_database(): void
    {
        $order = $this->service->simpan($this->kasir, $this->isian([
            // Harga kiriman klien harus diabaikan.
            'items' => [
                ['menu_id' => $this->kopi->id, 'jumlah' => 2, 'harga_jual_satuan' => 1],
                ['menu_id' => $this->teh->id, 'jumlah' => 1],
            ],
        ]));

        $this->assertSame(44000.0, (float) $order->subtotal);
        $this->assertSame(4000.0, (float) $order->diskon);
        $this->assertSame(40000.0, (float) $order->total_bayar);
        $this->assertSame(10000.0, (float) $order->kembalian);
        $this->assertSame(
            'A'.str_pad((string) $order->id, 3, '0', STR_PAD_LEFT),
            $order->nomor_order
        );
        $this->assertSame($this->kasir->id, $order->kasir_id);
        $this->assertSame('Siti Kasir', $order->nama_kasir);
    }

    public function test_uang_pecahan_tidak_menimbulkan_galat_pembulatan(): void
    {
        // 3 x 0,10 dengan float biasa menghasilkan 0,30000000000000004.
        // Dalam sen hasilnya tepat 0,30.
        $murah = Menu::factory()->create([
            'harga_jual' => 0.10,
            'harga_beli_hpp' => 0.05,
        ]);

        $order = $this->service->simpan($this->kasir, $this->isian([
            'items' => [
                ['menu_id' => $murah->id, 'jumlah' => 3],
            ],
            'diskon' => 0.10,
            'jumlah_dibayar' => 1,
        ]));

        $this->assertSame('0.30', $order->subtotal);
        $this->assertSame('0.20', $order->total_bayar);
        $this->assertSame('0.80', $order->kembalian);
    }

    public function test_riwayat_memakai_snapshot_saat_menu_diubah_atau_dihapus(): void
    {
        $order = $this->service->simpan($this->kasir, $this->isian());

        $this->kopi->update([
            'nama_menu' => 'Kopi Baru',
            'harga_jual' => 99000,
            'harga_beli_hpp' => 90000,
        ]);

        $this->kopi->delete(); // soft delete (T5)

        $item = Order::with('items')
            ->findOrFail($order->id)
            ->items
            ->firstWhere('nama_menu', 'Kopi Susu');

        $this->assertNotNull($item);
        $this->assertSame(18000.0, (float) $item->harga_jual_satuan);
        $this->assertSame(6000.0, (float) $item->hpp_satuan);
        $this->assertSame(36000.0, (float) $item->subtotal_item);
    }

    public function test_batas_diskon_adalah_subtotal(): void
    {
        $this->assertArrayHasKey(
            'diskon',
            $this->galat($this->isian(['diskon' => 44000.01]))
        );

        $order = $this->service->simpan(
            $this->kasir,
            $this->isian([
                'diskon' => 44000,
                'jumlah_dibayar' => 0,
            ])
        );

        $this->assertSame(0.0, (float) $order->total_bayar);
    }

    public function test_tunai_harus_cukup(): void
    {
        $this->assertArrayHasKey(
            'jumlah_dibayar',
            $this->galat($this->isian(['jumlah_dibayar' => 39999.99]))
        );

        $pas = $this->service->simpan(
            $this->kasir,
            $this->isian(['jumlah_dibayar' => 40000])
        );

        $this->assertSame(0.0, (float) $pas->kembalian);

        $lebih = $this->service->simpan(
            $this->kasir,
            $this->isian(['jumlah_dibayar' => 100000])
        );

        $this->assertSame(60000.0, (float) $lebih->kembalian);
    }

    public function test_qris_dibayar_pas_walau_jumlah_dibayar_tidak_dikirim(): void
    {
        $order = $this->service->simpan(
            $this->kasir,
            $this->isian([
                'metode_pembayaran' => 'qris',
                'jumlah_dibayar' => null,
            ])
        );

        $this->assertSame(40000.0, (float) $order->jumlah_dibayar);
        $this->assertSame(0.0, (float) $order->kembalian);
    }

    public function test_menu_nonaktif_atau_terhapus_membatalkan_seluruh_order(): void
    {
        $this->teh->update(['status_aktif' => false]);

        $galat = $this->galat($this->isian());

        $this->assertSame(
            ['Menu "Teh Tarik" sedang nonaktif.'],
            $galat['items.1.menu_id']
        );

        $this->teh->update(['status_aktif' => true]);
        $this->teh->delete();

        $this->assertArrayHasKey(
            'items.1.menu_id',
            $this->galat($this->isian())
        );

        // Atomik: tidak ada order atau item setengah jadi.
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
    }

    public function test_gula_dan_es_default_normal_dan_bisa_no(): void
    {
        $order = $this->service->simpan($this->kasir, $this->isian([
            'items' => [
                ['menu_id' => $this->kopi->id, 'jumlah' => 1],
                [
                    'menu_id' => $this->kopi->id,
                    'jumlah' => 1,
                    'tingkat_gula' => 'no',
                    'tingkat_es' => 'no',
                ],
            ],
            'diskon' => 0,
            'jumlah_dibayar' => 36000,
        ]));

        $this->assertSame('normal', $order->items[0]->tingkat_gula);
        $this->assertSame('normal', $order->items[0]->tingkat_es);
        $this->assertSame('no', $order->items[1]->tingkat_gula);
        $this->assertSame('no', $order->items[1]->tingkat_es);
    }

    public function test_preferensi_mengikuti_jenis_kategori_menu(): void
    {
        $nasi = Menu::factory()->create([
            'category_id' => MenuCategory::factory()->create(['nama_kategori' => 'Makanan']),
            'nama_menu' => 'Nasi Goreng',
            'harga_jual' => 20000,
            'harga_beli_hpp' => 9000,
        ]);

        $semua = [
            'tingkat_gula' => 'less',
            'tingkat_es' => 'no',
            'jumlah_shot' => 2,
            'catatan_tambahan' => 'Tidak pedas',
        ];

        $order = $this->service->simpan($this->kasir, $this->isian([
            'items' => [
                ['menu_id' => $this->kopi->id, 'jumlah' => 1] + $semua,
                ['menu_id' => $this->teh->id, 'jumlah' => 1] + $semua,
                ['menu_id' => $nasi->id, 'jumlah' => 1] + $semua,
            ],
            'diskon' => 0,
            'jumlah_dibayar' => 46000,
        ]));

        [$kopi, $teh, $makanan] = [
            $order->items[0],
            $order->items[1],
            $order->items[2],
        ];

        // Coffee: semua preferensi tersimpan.
        $this->assertSame(
            ['less', 'no', 2],
            [$kopi->tingkat_gula, $kopi->tingkat_es, $kopi->jumlah_shot]
        );

        // Non-Coffee: tanpa shot.
        $this->assertSame(
            ['less', 'no', null],
            [$teh->tingkat_gula, $teh->tingkat_es, $teh->jumlah_shot]
        );

        // Kategori lainnya: hanya catatan tambahan.
        $this->assertSame(
            [null, null, null],
            [$makanan->tingkat_gula, $makanan->tingkat_es, $makanan->jumlah_shot]
        );

        $this->assertSame('Tidak pedas', $makanan->catatan_tambahan);
    }

    public function test_menu_kategori_lain_tidak_mendapat_bawaan_normal(): void
    {
        $nasi = Menu::factory()->create([
            'nama_menu' => 'Nasi Goreng',
            'harga_jual' => 20000,
            'harga_beli_hpp' => 9000,
        ]);

        $order = $this->service->simpan($this->kasir, $this->isian([
            'items' => [
                ['menu_id' => $nasi->id, 'jumlah' => 1],
            ],
            'diskon' => 0,
            'jumlah_dibayar' => 20000,
        ]));

        $this->assertNull($order->items[0]->tingkat_gula);
        $this->assertNull($order->items[0]->tingkat_es);
    }

    public function test_preferensi_tersimpan_dan_teks_kosong_menjadi_null(): void
    {
        $order = $this->service->simpan(
            $this->kasir,
            $this->isian([
                'nama_pelanggan' => '   ',
                'catatan' => '',
                'items' => [[
                    'menu_id' => $this->kopi->id,
                    'jumlah' => 1,
                    'tingkat_gula' => 'less',
                    'tingkat_es' => 'normal',
                    'jumlah_shot' => 2,
                    'catatan_tambahan' => 'Es dipisah',
                ]],
                'diskon' => 0,
                'jumlah_dibayar' => 18000,
            ])
        );

        $this->assertNull($order->nama_pelanggan);
        $this->assertNull($order->catatan);

        $item = $order->items->first();

        $this->assertSame('less', $item->tingkat_gula);
        $this->assertSame('normal', $item->tingkat_es);
        $this->assertSame(2, $item->jumlah_shot);
        $this->assertSame('Es dipisah', $item->catatan_tambahan);
    }

    public function test_kunci_idempotensi_tidak_membuat_order_ganda(): void
    {
        $a = $this->service->simpan(
            $this->kasir,
            $this->isian(),
            'kunci-1'
        );

        $b = $this->service->simpan(
            $this->kasir,
            $this->isian(),
            'kunci-1'
        );

        $this->assertSame($a->id, $b->id);
        $this->assertDatabaseCount('orders', 1);

        // Kasir lain dengan kunci yang sama = order sendiri.
        $lain = User::factory()->create();

        $c = $this->service->simpan(
            $lain,
            $this->isian(),
            'kunci-1'
        );

        $this->assertNotSame($a->id, $c->id);
        $this->assertDatabaseCount('orders', 2);
    }

    public function test_idempotensi_disimpan_permanen_di_database_meski_cache_kosong(): void
    {
        $kunciPanjang = str_repeat('k', 220);

        $a = $this->service->simpan($this->kasir, $this->isian(), $kunciPanjang);

        Cache::flush();

        $b = $this->service->simpan($this->kasir, $this->isian(), $kunciPanjang);

        $this->assertSame($a->id, $b->id);
        $this->assertNotNull($a->idempotency_key);
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_waktu_transaksi_offline_tercatat_pada_created_at(): void
    {
        $waktu = now()->subDays(2)->setTime(14, 15, 0);

        $order = $this->service->simpan($this->kasir, $this->isian([
            'waktu_transaksi' => $waktu->toIso8601String(),
        ]), 'offline-time-1');

        $this->assertSame($waktu->toDateTimeString(), $order->created_at?->toDateTimeString());
    }
}
