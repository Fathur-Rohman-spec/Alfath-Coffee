<?php

namespace Tests\Feature\Stok;

use App\Domain\Stok\Models\Ingredient;
use App\Domain\Stok\Models\StockRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class IngredientTest extends TestCase
{
    use RefreshDatabase;

    /** PNG 1x1 piksel asli, agar lolos pemeriksaan isi berkas tanpa ekstensi GD. */
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function png(string $nama): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($nama, base64_decode(self::PNG));
    }

    private function masukSebagai(?User $user = null): User
    {
        $user ??= User::factory()->create(['nama' => 'Sari']); // Karyawan
        Sanctum::actingAs($user);

        return $user;
    }

    /** Meniru frontend: multipart lewat POST dengan _method=PUT. */
    private function ubahMultipart(int $id, array $data)
    {
        return $this->post("/api/ingredients/{$id}", ['_method' => 'PUT'] + $data, ['Accept' => 'application/json']);
    }

    public function test_tamu_ditolak(): void
    {
        $this->getJson('/api/ingredients')->assertUnauthorized();
        $this->postJson('/api/ingredients', [])->assertUnauthorized();
        $this->getJson('/api/stock/alerts')->assertUnauthorized();
        $this->getJson('/api/stock/summary')->assertUnauthorized();
        $this->getJson('/api/stock-records')->assertUnauthorized();
        $this->postJson('/api/stock-records', [])->assertUnauthorized();
        $this->postJson('/api/stock-records/batch', [])->assertUnauthorized();
    }

    public function test_karyawan_dan_owner_sama_sama_boleh_mengelola_bahan(): void
    {
        $this->masukSebagai();
        $this->postJson('/api/ingredients', ['nama_bahan' => 'Sirup', 'satuan' => 'ml', 'stok_minimum' => 200])->assertCreated();

        $this->masukSebagai(User::factory()->owner()->create());
        $this->postJson('/api/ingredients', ['nama_bahan' => 'Gula', 'satuan' => 'gr', 'stok_minimum' => 500])->assertCreated();
    }

    public function test_tambah_bahan_dengan_stok_awal_mencatat_opening_oleh_pengguna_token(): void
    {
        $user = $this->masukSebagai();

        $this->postJson('/api/ingredients', [
            'nama_bahan' => 'Biji Kopi', 'satuan' => 'gr', 'stok_minimum' => 500, 'stok_awal' => 2500,
        ])
            ->assertCreated()
            ->assertJsonPath('data.nama_bahan', 'Biji Kopi')
            ->assertJsonPath('data.satuan', 'gr')
            ->assertJsonPath('data.stok_minimum', 500)
            ->assertJsonPath('data.stok_terakhir', 2500)
            ->assertJsonPath('data.menipis', false)
            ->assertJsonStructure(['data' => ['id', 'update_terakhir', 'gambar_url']]);

        $this->assertDatabaseHas('stock_records', [
            'jenis' => 'opening', 'jumlah' => 2500, 'user_id' => $user->id, 'nama_user' => 'Sari',
        ]);
    }

    public function test_tanpa_stok_awal_stok_kosong_dan_belum_dianggap_menipis(): void
    {
        $this->masukSebagai();

        $this->postJson('/api/ingredients', ['nama_bahan' => 'Cup', 'satuan' => 'pcs', 'stok_minimum' => 50])
            ->assertCreated()
            ->assertJsonPath('data.stok_terakhir', null)
            ->assertJsonPath('data.update_terakhir', null)
            ->assertJsonPath('data.menipis', false);

        $this->assertSame(0, StockRecord::count());
    }

    public function test_validasi_isian_bahan(): void
    {
        $this->masukSebagai();

        $this->postJson('/api/ingredients', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nama_bahan', 'satuan', 'stok_minimum']);

        $this->postJson('/api/ingredients', ['nama_bahan' => 'X', 'satuan' => 'galon', 'stok_minimum' => -1, 'stok_awal' => -5])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['satuan', 'stok_minimum', 'stok_awal']);

        $this->post('/api/ingredients', [
            'nama_bahan' => 'X', 'satuan' => 'gr', 'stok_minimum' => 1,
            'gambar' => UploadedFile::fake()->create('x.gif', 10, 'image/gif'),
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors(['gambar']);
    }

    public function test_nama_bahan_unik_di_antara_bahan_aktif(): void
    {
        $this->masukSebagai();
        $lama = Ingredient::factory()->create(['nama_bahan' => 'Susu']);

        $this->postJson('/api/ingredients', ['nama_bahan' => 'Susu', 'satuan' => 'ml', 'stok_minimum' => 1])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nama_bahan']);

        // Bahan yang sudah dihapus tidak menghalangi nama yang sama.
        $lama->delete();
        $this->postJson('/api/ingredients', ['nama_bahan' => 'Susu', 'satuan' => 'ml', 'stok_minimum' => 1])->assertCreated();
    }

    public function test_ubah_bahan_tidak_mengubah_stok_dan_boleh_memakai_nama_sendiri(): void
    {
        $this->masukSebagai();
        $bahan = Ingredient::factory()->create(['nama_bahan' => 'Sirup', 'satuan' => 'ml', 'stok_minimum' => 200]);
        StockRecord::factory()->create(['ingredient_id' => $bahan->id, 'jumlah' => 150]);

        $this->ubahMultipart($bahan->id, ['nama_bahan' => 'Sirup', 'satuan' => 'liter', 'stok_minimum' => 300, 'stok_awal' => 99999])
            ->assertOk()
            ->assertJsonPath('data.satuan', 'liter')
            ->assertJsonPath('data.stok_minimum', 300)
            ->assertJsonPath('data.stok_terakhir', 150)
            ->assertJsonPath('data.menipis', true);

        $this->assertSame(1, StockRecord::count()); // stok_awal diabaikan saat ubah
    }

    public function test_gambar_diunggah_dan_diganti(): void
    {
        $this->masukSebagai();

        $res = $this->post('/api/ingredients', [
            'nama_bahan' => 'Sirup', 'satuan' => 'ml', 'stok_minimum' => 200, 'gambar' => $this->png('a.png'),
        ], ['Accept' => 'application/json'])->assertCreated();

        $url = $res->json('data.gambar_url');
        $this->assertStringStartsWith('/storage/bahan/', $url);
        $lama = substr($url, strlen('/storage/'));
        Storage::disk('public')->assertExists($lama);

        $id = $res->json('data.id');
        $this->ubahMultipart($id, [
            'nama_bahan' => 'Sirup', 'satuan' => 'ml', 'stok_minimum' => 200, 'gambar' => $this->png('b.png'),
        ])->assertOk();

        Storage::disk('public')->assertMissing($lama);
    }

    public function test_hapus_adalah_soft_delete_dan_riwayat_tetap_ada(): void
    {
        $this->masukSebagai();
        $bahan = Ingredient::factory()->create();
        StockRecord::factory()->create(['ingredient_id' => $bahan->id]);

        $this->deleteJson("/api/ingredients/{$bahan->id}")->assertNoContent();

        $this->assertSoftDeleted('ingredients', ['id' => $bahan->id]);
        $this->assertSame(1, StockRecord::count());
        $this->getJson('/api/ingredients')->assertJsonCount(0, 'data');
        $this->deleteJson("/api/ingredients/{$bahan->id}")->assertNotFound();
        $this->ubahMultipart($bahan->id, ['nama_bahan' => 'X', 'satuan' => 'gr', 'stok_minimum' => 1])->assertNotFound();
    }

    public function test_detail_satu_bahan_dan_404_bila_terhapus(): void
    {
        $this->masukSebagai();
        $bahan = Ingredient::factory()->create(['nama_bahan' => 'Sirup', 'stok_minimum' => 200]);
        StockRecord::factory()->create(['ingredient_id' => $bahan->id, 'jumlah' => 150]);

        $this->getJson("/api/ingredients/{$bahan->id}")
            ->assertOk()
            ->assertJsonPath('data.nama_bahan', 'Sirup')
            ->assertJsonPath('data.stok_terakhir', 150)
            ->assertJsonPath('data.menipis', true);

        $bahan->delete();
        $this->getJson("/api/ingredients/{$bahan->id}")->assertNotFound();
    }

    public function test_daftar_urut_nama_dengan_pencarian_dan_per_page(): void
    {
        $this->masukSebagai();
        Ingredient::factory()->create(['nama_bahan' => 'Susu']);
        Ingredient::factory()->create(['nama_bahan' => 'Gula']);
        Ingredient::factory()->create(['nama_bahan' => 'Sirup Vanila']);

        $this->getJson('/api/ingredients')
            ->assertOk()
            ->assertJsonPath('data.0.nama_bahan', 'Gula')
            ->assertJsonPath('data.2.nama_bahan', 'Susu')
            ->assertJsonStructure(['data', 'meta' => ['current_page', 'last_page', 'per_page', 'total']]);

        $this->getJson('/api/ingredients?q=sir')->assertJsonCount(1, 'data')->assertJsonPath('data.0.nama_bahan', 'Sirup Vanila');
        $this->getJson('/api/ingredients?per_page=2')->assertJsonCount(2, 'data')->assertJsonPath('meta.last_page', 2);
        $this->getJson('/api/ingredients?per_page=500')->assertUnprocessable();
    }
}
