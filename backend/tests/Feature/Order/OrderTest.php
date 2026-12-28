<?php

namespace Tests\Feature\Order;

use App\Domain\Menu\Models\Menu;
use App\Domain\Menu\Models\MenuCategory;
use App\Domain\Order\Models\Order;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    private Menu $kopi;   // jual 18.000, HPP 6.000

    private Menu $teh;    // jual 8.000, HPP 2.000

    protected function setUp(): void
    {
        parent::setUp();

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

    private function kasir(): User
    {
        return tap(
            User::factory()->create(['nama' => 'Siti Kasir']),
            fn ($u) => Sanctum::actingAs($u)
        );
    }

    /** Isian order yang sah: 2 Kopi Susu + 1 Teh Tarik = 44.000. */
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

    public function test_tamu_ditolak(): void
    {
        $this->getJson('/api/orders')->assertUnauthorized();
        $this->postJson('/api/orders', [])->assertUnauthorized();
        $this->getJson('/api/orders/1')->assertUnauthorized();
    }

    public function test_karyawan_menyimpan_order_tunai_dengan_total_dihitung_server(): void
    {
        $kasir = $this->kasir();

        $res = $this->postJson(
            '/api/orders',
            $this->isian([
                'nama_pelanggan' => 'Budi',
                'catatan' => 'Jangan pedas',
            ])
        );

        $res->assertCreated()
            ->assertJsonPath('data.subtotal', 44000)
            ->assertJsonPath('data.diskon', 4000)
            ->assertJsonPath('data.total_bayar', 40000)
            ->assertJsonPath('data.jumlah_dibayar', 50000)
            ->assertJsonPath('data.kembalian', 10000)
            ->assertJsonPath('data.metode_pembayaran', 'cash')
            ->assertJsonPath('data.nama_pelanggan', 'Budi')
            ->assertJsonPath('data.kasir.id', $kasir->id)
            ->assertJsonPath('data.kasir.nama', 'Siti Kasir')
            ->assertJsonCount(2, 'data.items');

        $order = Order::firstOrFail();

        $this->assertSame(
            'A'.str_pad((string) $order->id, 3, '0', STR_PAD_LEFT),
            $order->nomor_order
        );

        $this->assertSame(
            $order->nomor_order,
            $res->json('data.nomor_order')
        );
    }

    public function test_kasir_diambil_dari_token_bukan_dari_klien(): void
    {
        $kasir = $this->kasir();
        $lain = User::factory()->create();

        $this->postJson(
            '/api/orders',
            $this->isian([
                'kasir_id' => $lain->id,
                'nama_kasir' => 'Palsu',
            ])
        )
            ->assertCreated()
            ->assertJsonPath('data.kasir.id', $kasir->id)
            ->assertJsonPath('data.kasir.nama', 'Siti Kasir');
    }

    public function test_hpp_dan_laba_hanya_untuk_owner(): void
    {
        $this->kasir();

        $id = $this->postJson('/api/orders', $this->isian())
            ->json('data.id');

        $this->getJson("/api/orders/{$id}")
            ->assertJsonPath('data.items.0.hpp_satuan', null)
            ->assertJsonPath('data.total_hpp', null)
            ->assertJsonPath('data.laba', null);

        Sanctum::actingAs(User::factory()->owner()->create());

        // HPP = 2 x 6.000 + 1 x 2.000 = 14.000.
        // Laba = 44.000 - 4.000 - 14.000 = 26.000 (T9).
        $this->getJson("/api/orders/{$id}")
            ->assertJsonPath('data.items.0.hpp_satuan', 6000)
            ->assertJsonPath('data.total_hpp', 14000)
            ->assertJsonPath('data.laba', 26000);
    }

    public function test_diskon_tidak_boleh_melebihi_subtotal_atau_negatif(): void
    {
        $this->kasir();

        $this->postJson(
            '/api/orders',
            $this->isian(['diskon' => 44001])
        )
            ->assertUnprocessable()
            ->assertJsonPath(
                'errors.diskon.0',
                'Diskon tidak boleh melebihi subtotal.'
            );

        $this->postJson(
            '/api/orders',
            $this->isian(['diskon' => -1])
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('diskon');

        // Diskon persis sama dengan subtotal masih sah.
        $this->postJson(
            '/api/orders',
            $this->isian([
                'diskon' => 44000,
                'jumlah_dibayar' => 0,
            ])
        )
            ->assertCreated()
            ->assertJsonPath('data.total_bayar', 0);
    }

    public function test_menu_nonaktif_terhapus_atau_tidak_ada_ditolak_dan_tidak_ada_order_tersimpan(): void
    {
        $this->kasir();

        $this->teh->update(['status_aktif' => false]);

        $this->postJson('/api/orders', $this->isian())
            ->assertUnprocessable()
            ->assertJsonPath('errors', [
                'items.1.menu_id' => [
                    'Menu "Teh Tarik" sedang nonaktif.',
                ],
            ]);

        $this->teh->update(['status_aktif' => true]);
        $this->teh->delete();

        $this->postJson('/api/orders', $this->isian())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items.1.menu_id');

        $this->postJson(
            '/api/orders',
            $this->isian([
                'items' => [
                    ['menu_id' => 99999, 'jumlah' => 1],
                ],
            ])
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items.0.menu_id');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
    }

    public function test_isian_wajib_dan_batas_nilai(): void
    {
        $this->kasir();

        $this->postJson('/api/orders', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'tipe_order',
                'items',
                'metode_pembayaran',
            ]);

        $this->postJson(
            '/api/orders',
            $this->isian(['items' => []])
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items');

        $this->postJson(
            '/api/orders',
            $this->isian(['tipe_order' => 'delivery'])
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('tipe_order');

        $this->postJson(
            '/api/orders',
            $this->isian(['metode_pembayaran' => 'kartu'])
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('metode_pembayaran');

        $this->postJson(
            '/api/orders',
            $this->isian([
                'items' => [
                    ['menu_id' => $this->kopi->id, 'jumlah' => 0],
                ],
            ])
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items.0.jumlah');

        $this->postJson(
            '/api/orders',
            $this->isian([
                'items' => [
                    [
                        'menu_id' => $this->kopi->id,
                        'jumlah' => 1,
                        'tingkat_gula' => 'banyak',
                    ],
                ],
            ])
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items.0.tingkat_gula');
    }

    public function test_kunci_idempotensi_mencegah_order_ganda(): void
    {
        $this->kasir();

        $header = ['Idempotency-Key' => 'kunci-uji-1'];

        $a = $this->postJson('/api/orders', $this->isian(), $header)
            ->assertCreated();

        $b = $this->postJson('/api/orders', $this->isian(), $header)
            ->assertCreated();

        $this->assertSame(
            $a->json('data.id'),
            $b->json('data.id')
        );

        $this->assertDatabaseCount('orders', 1);

        // Kunci berbeda = order baru.
        $this->postJson(
            '/api/orders',
            $this->isian(),
            ['Idempotency-Key' => 'kunci-uji-2']
        )->assertCreated();

        $this->assertDatabaseCount('orders', 2);
    }

    public function test_idempotensi_tetap_bertahan_saat_cache_dihapus_dan_mendukung_waktu_transaksi_offline(): void
    {
        $this->kasir();

        $waktuOffline = now()->subHours(8)->startOfSecond()->toIso8601String();
        $header = ['Idempotency-Key' => 'offline-sync-uuid-1'];

        $a = $this->postJson('/api/orders', $this->isian([
            'waktu_transaksi' => $waktuOffline,
        ]), $header)->assertCreated();

        // Simulasikan cache kedaluwarsa/terhapus (> 6 jam).
        Cache::flush();

        $b = $this->postJson('/api/orders', $this->isian([
            'waktu_transaksi' => $waktuOffline,
        ]), $header)->assertCreated();

        $this->assertSame($a->json('data.id'), $b->json('data.id'));
        $this->assertSame(
            Carbon::parse($waktuOffline)->toIso8601String(),
            $a->json('data.created_at')
        );
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_waktu_transaksi_di_masa_depan_ditolak(): void
    {
        $this->kasir();

        $this->postJson('/api/orders', $this->isian([
            'waktu_transaksi' => now()->addHour()->toIso8601String(),
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('waktu_transaksi');
    }

    public function test_daftar_order_dengan_filter_tanggal_dan_kasir(): void
    {
        $this->kasir();

        $a = User::factory()->create();
        $b = User::factory()->create();

        Order::factory()->create([
            'kasir_id' => $a->id,
            'created_at' => '2026-11-10 09:00:00',
        ]);

        Order::factory()->create([
            'kasir_id' => $b->id,
            'created_at' => '2026-11-10 10:00:00',
        ]);

        Order::factory()->create([
            'kasir_id' => $a->id,
            'created_at' => '2026-11-11 10:00:00',
        ]);

        $this->getJson('/api/orders')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure(['meta']);

        $this->getJson('/api/orders?tanggal=2026-11-10')
            ->assertJsonCount(2, 'data');

        $this->getJson("/api/orders?kasir_id={$a->id}")
            ->assertJsonCount(2, 'data');

        $this->getJson(
            "/api/orders?tanggal=2026-11-10&kasir_id={$a->id}"
        )
            ->assertJsonCount(1, 'data');

        $this->getJson('/api/orders?tanggal=kemarin')
            ->assertUnprocessable();
    }

    public function test_order_tidak_bisa_diubah_atau_dihapus(): void
    {
        $this->kasir();

        $order = Order::factory()->create();

        $this->putJson("/api/orders/{$order->id}", [])
            ->assertStatus(405);

        $this->patchJson("/api/orders/{$order->id}", [])
            ->assertStatus(405);

        $this->deleteJson("/api/orders/{$order->id}")
            ->assertStatus(405);

        $this->getJson('/api/orders/99999')
            ->assertNotFound();
    }

    public function test_order_lama_tetap_ada_setelah_akun_kasir_dihapus(): void
    {
        $this->kasir();

        $kasir = User::factory()->create(['nama' => 'Kasir Lama']);

        Sanctum::actingAs($kasir);

        $id = $this->postJson('/api/orders', $this->isian())
            ->json('data.id');

        Sanctum::actingAs(User::factory()->owner()->create());

        $kasir->delete(); // hard delete (T12)

        $this->getJson("/api/orders/{$id}")
            ->assertOk()
            ->assertJsonPath('data.kasir.id', null)
            ->assertJsonPath('data.kasir.nama', 'Kasir Lama');
    }
}
