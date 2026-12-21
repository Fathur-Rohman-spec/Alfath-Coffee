<?php

namespace Tests\Feature\Stok;

use App\Domain\Stok\Models\Ingredient;
use App\Domain\Stok\Models\StockRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StockTest extends TestCase
{
    use RefreshDatabase;

    private User $petugas;

    protected function setUp(): void
    {
        parent::setUp();
        $this->petugas = User::factory()->create(['nama' => 'Sari']);
        Sanctum::actingAs($this->petugas);
    }

    public function test_catat_stok_memakai_pengguna_dari_token(): void
    {
        $bahan = Ingredient::factory()->create();

        $this->postJson('/api/stock-records', ['ingredient_id' => $bahan->id, 'jenis' => 'opening', 'jumlah' => 1000])
            ->assertCreated()
            ->assertJsonPath('data.jenis', 'opening')
            ->assertJsonPath('data.jumlah', 1000)
            ->assertJsonPath('data.user.id', $this->petugas->id)
            ->assertJsonPath('data.user.nama', 'Sari')
            ->assertJsonStructure(['data' => ['id', 'ingredient_id', 'waktu_input']]);
    }

    public function test_stok_terakhir_adalah_catatan_terbaru(): void
    {
        $bahan = Ingredient::factory()->create(['stok_minimum' => 100]);

        $this->travelTo(now()->setTime(8, 0));
        $this->postJson('/api/stock-records', ['ingredient_id' => $bahan->id, 'jenis' => 'opening', 'jumlah' => 600])->assertCreated();
        $this->travelTo(now()->setTime(21, 0));
        $this->postJson('/api/stock-records', ['ingredient_id' => $bahan->id, 'jenis' => 'closing', 'jumlah' => 150])->assertCreated();

        $this->getJson('/api/ingredients')
            ->assertJsonPath('data.0.stok_terakhir', 150)
            ->assertJsonPath('data.0.menipis', false);
    }

    public function test_menipis_bila_sama_dengan_atau_di_bawah_minimum(): void
    {
        $pas = Ingredient::factory()->create(['nama_bahan' => 'A pas', 'stok_minimum' => 500]);
        $atas = Ingredient::factory()->create(['nama_bahan' => 'B atas', 'stok_minimum' => 500]);
        StockRecord::factory()->create(['ingredient_id' => $pas->id, 'jumlah' => 500]);
        StockRecord::factory()->create(['ingredient_id' => $atas->id, 'jumlah' => 501]);

        $data = $this->getJson('/api/ingredients')->json('data');
        $this->assertTrue($data[0]['menipis']);   // 500 <= 500 (keputusan T16)
        $this->assertFalse($data[1]['menipis']); // 501 > 500
    }

    public function test_peringatan_dan_ringkasan(): void
    {
        $sirup = Ingredient::factory()->create(['nama_bahan' => 'Sirup', 'stok_minimum' => 200]);
        $cup = Ingredient::factory()->create(['nama_bahan' => 'Cup', 'stok_minimum' => 50]);
        $susu = Ingredient::factory()->create(['nama_bahan' => 'Susu', 'stok_minimum' => 2000]);
        Ingredient::factory()->create(['nama_bahan' => 'Gula']); // belum ada catatan
        StockRecord::factory()->create(['ingredient_id' => $sirup->id, 'jumlah' => 150]);
        StockRecord::factory()->create(['ingredient_id' => $cup->id, 'jumlah' => 40]);
        StockRecord::factory()->create(['ingredient_id' => $susu->id, 'jumlah' => 4000]);

        $this->getJson('/api/stock/alerts')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.nama_bahan', 'Cup')
            ->assertJsonPath('data.1.nama_bahan', 'Sirup');

        $this->getJson('/api/stock/summary')
            ->assertOk()
            ->assertExactJson(['data' => ['total_bahan' => 4, 'stok_aman' => 2, 'stok_menipis' => 2]]);
    }

    public function test_input_massal_satu_jenis_dan_satu_waktu(): void
    {
        $a = Ingredient::factory()->create();
        $b = Ingredient::factory()->create();

        $res = $this->postJson('/api/stock-records/batch', [
            'jenis' => 'closing',
            'items' => [
                ['ingredient_id' => $a->id, 'jumlah' => 120],
                ['ingredient_id' => $b->id, 'jumlah' => 0],
            ],
        ])->assertCreated()->assertJsonCount(2, 'data');

        $this->assertSame($res->json('data.0.waktu_input'), $res->json('data.1.waktu_input'));
        $this->assertSame(2, StockRecord::where('jenis', 'closing')->where('nama_user', 'Sari')->count());
    }

    public function test_input_massal_atomik_dan_menolak_isian_salah(): void
    {
        $a = Ingredient::factory()->create();
        $hapus = Ingredient::factory()->create();
        $hapus->delete();

        $this->postJson('/api/stock-records/batch', [
            'jenis' => 'opening',
            'items' => [['ingredient_id' => $a->id, 'jumlah' => 5], ['ingredient_id' => $hapus->id, 'jumlah' => 5]],
        ])->assertUnprocessable()->assertJsonValidationErrors(['items.1.ingredient_id']);

        $this->postJson('/api/stock-records/batch', [
            'jenis' => 'opening',
            'items' => [['ingredient_id' => $a->id, 'jumlah' => 5], ['ingredient_id' => $a->id, 'jumlah' => 6]],
        ])->assertUnprocessable();

        $this->postJson('/api/stock-records/batch', ['jenis' => 'opening', 'items' => []])->assertUnprocessable();
        $this->postJson('/api/stock-records/batch', ['jenis' => 'lain', 'items' => [['ingredient_id' => $a->id, 'jumlah' => 1]]])
            ->assertUnprocessable()->assertJsonValidationErrors(['jenis']);
        $this->postJson('/api/stock-records/batch', ['jenis' => 'opening', 'items' => [['ingredient_id' => $a->id, 'jumlah' => -1]]])
            ->assertUnprocessable();

        $this->assertSame(0, StockRecord::count()); // tidak ada yang tersimpan
    }

    public function test_catat_satu_menolak_bahan_terhapus_dan_isian_salah(): void
    {
        $bahan = Ingredient::factory()->create();
        $bahan->delete();

        $this->postJson('/api/stock-records', ['ingredient_id' => $bahan->id, 'jenis' => 'opening', 'jumlah' => 1])
            ->assertUnprocessable()->assertJsonValidationErrors(['ingredient_id']);
        $this->postJson('/api/stock-records', [])->assertUnprocessable()
            ->assertJsonValidationErrors(['ingredient_id', 'jenis', 'jumlah']);
    }

    public function test_riwayat_terbaru_dulu_dengan_filter_bahan_dan_tanggal(): void
    {
        $a = Ingredient::factory()->create();
        $b = Ingredient::factory()->create();
        StockRecord::factory()->create(['ingredient_id' => $a->id, 'jumlah' => 1, 'waktu_input' => '2026-11-10 08:00:00']);
        StockRecord::factory()->create(['ingredient_id' => $a->id, 'jumlah' => 2, 'waktu_input' => '2026-11-11 08:00:00']);
        StockRecord::factory()->create(['ingredient_id' => $b->id, 'jumlah' => 3, 'waktu_input' => '2026-11-11 09:00:00']);

        $this->getJson("/api/stock-records?ingredient_id={$a->id}")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.jumlah', 2);

        $this->getJson('/api/stock-records?tanggal=2026-11-11')->assertJsonCount(2, 'data');
        $this->getJson('/api/stock-records?tanggal=11-11-2026')->assertUnprocessable();
    }

    public function test_akun_dihapus_catatan_tetap_dengan_nama_salinan(): void
    {
        $bahan = Ingredient::factory()->create();
        $this->postJson('/api/stock-records', ['ingredient_id' => $bahan->id, 'jenis' => 'opening', 'jumlah' => 10])->assertCreated();

        $this->petugas->tokens()->delete();
        $this->petugas->delete();

        $catatan = StockRecord::first();
        $this->assertNull($catatan->user_id);
        $this->assertSame('Sari', $catatan->nama_user);

        Sanctum::actingAs(User::factory()->owner()->create());
        $this->getJson("/api/stock-records?ingredient_id={$bahan->id}")
            ->assertJsonPath('data.0.user.id', null)
            ->assertJsonPath('data.0.user.nama', 'Sari');
    }

    public function test_catatan_stok_tidak_bisa_diubah_atau_dihapus(): void
    {
        $catatan = StockRecord::factory()->create();

        $this->putJson("/api/stock-records/{$catatan->id}", ['jumlah' => 1])->assertNotFound();
        $this->deleteJson("/api/stock-records/{$catatan->id}")->assertNotFound();
    }
}
