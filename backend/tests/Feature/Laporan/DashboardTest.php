<?php

namespace Tests\Feature\Laporan;

use App\Domain\Stok\Models\Ingredient;
use App\Domain\Stok\Models\StockRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use MembuatDataPenjualan;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPenjualan();
    }

    public function test_tamu_ditolak(): void
    {
        $this->getJson('/api/dashboard/summary')->assertUnauthorized();
    }

    public function test_karyawan_dan_owner_sama_sama_melihat_laba(): void
    {
        foreach ([User::factory()->create(), User::factory()->owner()->create()] as $user) {
            Sanctum::actingAs($user);

            $this->getJson('/api/dashboard/summary?tanggal=2026-11-14')
                ->assertOk()
                ->assertJsonPath('data.laba_kotor', 42000)      // keputusan T15
                ->assertJsonPath('data.laba_bersih', 38000);
        }
    }

    public function test_angka_kartu_untuk_satu_hari(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/dashboard/summary?tanggal=2026-11-14')
            ->assertOk()
            ->assertJsonPath('data.tanggal', '2026-11-14')
            ->assertJsonPath('data.total_pesanan', 2)
            ->assertJsonPath('data.total_penjualan', 62000)    // sebelum diskon (T21)
            ->assertJsonPath('data.total_diskon', 4000)
            ->assertJsonPath('data.penjualan_per_jam.1.jam', '09')
            ->assertJsonPath('data.penjualan_per_jam.1.total', 44000)
            ->assertJsonCount(13, 'data.penjualan_per_jam');
    }

    public function test_tanpa_parameter_memakai_hari_ini(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->travelTo('2026-11-14 16:00:00');

        $this->getJson('/api/dashboard/summary')
            ->assertOk()
            ->assertJsonPath('data.tanggal', '2026-11-14')
            ->assertJsonPath('data.total_pesanan', 2);
    }

    public function test_menu_terlaris_maksimal_lima_urut_terjual(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/dashboard/summary?tanggal=2026-11-14')
            ->assertJsonCount(2, 'data.menu_terlaris')
            ->assertJsonPath('data.menu_terlaris.0', ['nama_menu' => 'Kopi Susu', 'jumlah_terjual' => 3])
            ->assertJsonPath('data.menu_terlaris.1', ['nama_menu' => 'Teh Tarik', 'jumlah_terjual' => 1]);
    }

    public function test_pesanan_terbaru_memuat_metode_bukan_status(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $res = $this->getJson('/api/dashboard/summary?tanggal=2026-11-14')->assertOk();

        $terbaru = $res->json('data.pesanan_terbaru');
        $this->assertCount(2, $terbaru);
        $this->assertSame('A002', $terbaru[0]['nomor_order']);     // 14.30 lebih baru dari 09.15
        $this->assertSame('qris', $terbaru[0]['metode_pembayaran']);
        $this->assertSame(18000, $terbaru[0]['total_bayar']);
        $this->assertSame('Kopi Susu ×1', $terbaru[0]['ringkasan_menu']);
        $this->assertSame('A001', $terbaru[1]['nomor_order']);
        $this->assertSame(40000, $terbaru[1]['total_bayar']);   // 44.000 - diskon 4.000
        $this->assertStringContainsString('Kopi Susu ×2', $terbaru[1]['ringkasan_menu']);
        $this->assertStringContainsString('Teh Tarik ×1', $terbaru[1]['ringkasan_menu']);
        $this->assertArrayNotHasKey('status', $terbaru[0]);
    }

    public function test_hanya_empat_pesanan_terbaru(): void
    {
        Sanctum::actingAs(User::factory()->create());
        for ($i = 1; $i <= 5; $i++) {
            $this->buatOrder("B00{$i}", "2026-11-16 1{$i}:00:00", [[$this->teh, 1]], 0, 'cash');
        }

        $terbaru = $this->getJson('/api/dashboard/summary?tanggal=2026-11-16')->json('data.pesanan_terbaru');

        $this->assertSame(['B005', 'B004', 'B003', 'B002'], array_column($terbaru, 'nomor_order'));
    }

    public function test_stok_menipis_dihitung_dari_stok_terakhir(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $sirup = Ingredient::factory()->create(['stok_minimum' => 200]);
        $susu = Ingredient::factory()->create(['stok_minimum' => 2000]);
        StockRecord::factory()->create(['ingredient_id' => $sirup->id, 'jumlah' => 150]);
        StockRecord::factory()->create(['ingredient_id' => $susu->id, 'jumlah' => 4000]);

        $this->getJson('/api/dashboard/summary?tanggal=2026-11-14')->assertJsonPath('data.stok_menipis', 1);
    }

    public function test_hari_kosong_dan_validasi_tanggal(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/dashboard/summary?tanggal=2026-12-25')
            ->assertOk()
            ->assertJsonPath('data.total_pesanan', 0)
            ->assertJsonPath('data.laba_bersih', 0)
            ->assertJsonPath('data.menu_terlaris', [])
            ->assertJsonPath('data.pesanan_terbaru', []);

        $this->getJson('/api/dashboard/summary?tanggal=besok')->assertUnprocessable();
    }
}
