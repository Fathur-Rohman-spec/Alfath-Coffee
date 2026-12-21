<?php

namespace Tests\Feature\Menu;

use App\Domain\Menu\Models\Menu;
use App\Domain\Menu\Models\MenuCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MenuTest extends TestCase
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

    private function masukSebagaiOwner(): void
    {
        Sanctum::actingAs(User::factory()->owner()->create());
    }

    /** Meniru frontend: multipart lewat POST dengan _method=PUT. */
    private function ubahMultipart(int $id, array $data)
    {
        return $this->post("/api/menus/{$id}", ['_method' => 'PUT'] + $data, ['Accept' => 'application/json']);
    }

    public function test_tamu_ditolak(): void
    {
        $this->getJson('/api/menus')->assertUnauthorized();
        $this->postJson('/api/menus', [])->assertUnauthorized();
    }

    public function test_karyawan_boleh_membaca_tanpa_hpp_dan_tidak_boleh_menulis(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $menu = Menu::factory()->create(['harga_beli_hpp' => 5000, 'harga_jual' => 15000]);

        $this->getJson('/api/menus')
            ->assertOk()
            ->assertJsonPath('data.0.harga_jual', 15000)
            ->assertJsonPath('data.0.harga_beli_hpp', null)
            ->assertJsonPath('data.0.margin', null);

        $this->postJson('/api/menus', [])->assertForbidden();
        $this->putJson("/api/menus/{$menu->id}", [])->assertForbidden();
        $this->patchJson("/api/menus/{$menu->id}/status", ['status_aktif' => false])->assertForbidden();
        $this->deleteJson("/api/menus/{$menu->id}")->assertForbidden();
    }

    public function test_owner_melihat_hpp_dan_margin(): void
    {
        $this->masukSebagaiOwner();
        Menu::factory()->create(['harga_beli_hpp' => 5000, 'harga_jual' => 15000]);

        $this->getJson('/api/menus')
            ->assertOk()
            ->assertJsonPath('data.0.harga_beli_hpp', 5000)
            ->assertJsonPath('data.0.margin', 10000)
            ->assertJsonStructure(['data' => [['id', 'category' => ['id', 'nama_kategori'], 'nama_menu']], 'meta']);
    }

    public function test_filter_kategori_aktif_dan_pencarian(): void
    {
        $this->masukSebagaiOwner();
        $coffee = MenuCategory::factory()->create();
        $non = MenuCategory::factory()->create();
        Menu::factory()->create(['category_id' => $coffee->id, 'nama_menu' => 'Americano']);
        Menu::factory()->create(['category_id' => $coffee->id, 'nama_menu' => 'Latte', 'status_aktif' => false]);
        Menu::factory()->create(['category_id' => $non->id, 'nama_menu' => 'Teh Tarik']);

        $this->getJson("/api/menus?category_id={$coffee->id}")->assertJsonCount(2, 'data');
        $this->getJson('/api/menus?aktif=true')->assertJsonCount(2, 'data');
        $this->getJson('/api/menus?aktif=false')->assertJsonCount(1, 'data');
        $this->getJson('/api/menus?q=tarik')->assertJsonCount(1, 'data')->assertJsonPath('data.0.nama_menu', 'Teh Tarik');
    }

    public function test_owner_menambah_menu_dengan_gambar(): void
    {
        $this->masukSebagaiOwner();
        $kategori = MenuCategory::factory()->create();

        $res = $this->post('/api/menus', [
            'category_id' => $kategori->id,
            'nama_menu' => 'Kopi Susu',
            'harga_beli_hpp' => 6000,
            'harga_jual' => 18000,
            'status_aktif' => '1',
            'gambar' => $this->png('kopi.png'),
        ], ['Accept' => 'application/json']);

        $res->assertCreated()
            ->assertJsonPath('data.nama_menu', 'Kopi Susu')
            ->assertJsonPath('data.category.id', $kategori->id)
            ->assertJsonPath('data.margin', 12000)
            ->assertJsonPath('data.status_aktif', true);

        $menu = Menu::firstOrFail();
        Storage::disk('public')->assertExists($menu->gambar);
        $this->assertSame('/storage/'.$menu->gambar, $res->json('data.gambar_url'));
    }

    public function test_menu_tanpa_gambar_diperbolehkan(): void
    {
        $this->masukSebagaiOwner();
        $kategori = MenuCategory::factory()->create();

        $this->postJson('/api/menus', [
            'category_id' => $kategori->id,
            'nama_menu' => 'Air Mineral',
            'harga_beli_hpp' => 2000,
            'harga_jual' => 5000,
        ])->assertCreated()->assertJsonPath('data.gambar_url', null)->assertJsonPath('data.status_aktif', true);
    }

    public function test_kategori_wajib_dan_harus_ada_di_daftar(): void
    {
        $this->masukSebagaiOwner();
        $dasar = ['nama_menu' => 'X', 'harga_beli_hpp' => 1000, 'harga_jual' => 2000];

        $this->postJson('/api/menus', $dasar)
            ->assertUnprocessable()
            ->assertJsonPath('errors.category_id.0', 'Pilih kategori dari daftar.');

        $this->postJson('/api/menus', $dasar + ['category_id' => 9999])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('category_id');
    }

    public function test_validasi_harga_dan_gambar(): void
    {
        $this->masukSebagaiOwner();
        $kategori = MenuCategory::factory()->create();

        $this->postJson('/api/menus', ['category_id' => $kategori->id, 'nama_menu' => 'X', 'harga_beli_hpp' => -1, 'harga_jual' => 'abc'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['harga_beli_hpp', 'harga_jual']);

        $this->post('/api/menus', [
            'category_id' => $kategori->id,
            'nama_menu' => 'X',
            'harga_beli_hpp' => 1000,
            'harga_jual' => 2000,
            'gambar' => UploadedFile::fake()->createWithContent('a.pdf', '%PDF-1.4'),
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('gambar');
    }

    public function test_ubah_menu_lewat_post_method_put_mengganti_gambar_lama(): void
    {
        $this->masukSebagaiOwner();
        $kategori = MenuCategory::factory()->create();
        $lain = MenuCategory::factory()->create();
        $menu = Menu::factory()->create(['category_id' => $kategori->id]);
        $menu->update(['gambar' => $this->png('lama.png')->store('menu', 'public')]);
        $lama = $menu->gambar;

        $this->ubahMultipart($menu->id, [
            'category_id' => $lain->id,
            'nama_menu' => 'Nama Baru',
            'harga_beli_hpp' => 7000,
            'harga_jual' => 20000,
            'gambar' => $this->png('baru.png'),
        ])->assertOk()->assertJsonPath('data.category.id', $lain->id)->assertJsonPath('data.nama_menu', 'Nama Baru');

        Storage::disk('public')->assertMissing($lama);
        Storage::disk('public')->assertExists($menu->refresh()->gambar);
    }

    public function test_ubah_tanpa_gambar_mempertahankan_gambar_lama(): void
    {
        $this->masukSebagaiOwner();
        $menu = Menu::factory()->create();
        $menu->update(['gambar' => $this->png('lama.png')->store('menu', 'public')]);

        $this->ubahMultipart($menu->id, [
            'category_id' => $menu->category_id,
            'nama_menu' => 'Ganti Nama',
            'harga_beli_hpp' => 1000,
            'harga_jual' => 2000,
        ])->assertOk();

        Storage::disk('public')->assertExists($menu->refresh()->gambar);
    }

    public function test_aktifkan_dan_nonaktifkan_menu(): void
    {
        $this->masukSebagaiOwner();
        $menu = Menu::factory()->create();

        $this->patchJson("/api/menus/{$menu->id}/status", ['status_aktif' => false])
            ->assertOk()->assertJsonPath('data.status_aktif', false);
        $this->patchJson("/api/menus/{$menu->id}/status", ['status_aktif' => true])
            ->assertOk()->assertJsonPath('data.status_aktif', true);
        $this->patchJson("/api/menus/{$menu->id}/status", [])->assertUnprocessable();
    }

    public function test_hapus_menu_adalah_soft_delete(): void
    {
        $this->masukSebagaiOwner();
        $menu = Menu::factory()->create();

        $this->deleteJson("/api/menus/{$menu->id}")->assertNoContent();

        $this->assertSoftDeleted('menus', ['id' => $menu->id]);
        $this->getJson('/api/menus')->assertJsonCount(0, 'data');
        $this->getJson("/api/menus/{$menu->id}")->assertNotFound();
    }
}
