<?php

namespace Tests\Feature\Menu;

use App\Domain\Menu\Models\Menu;
use App\Domain\Menu\Models\MenuCategory;
use App\Models\User;
use Database\Seeders\MenuCategorySeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MenuCategoryTest extends TestCase
{
    use RefreshDatabase;

    private function masukSebagaiOwner(): void
    {
        Sanctum::actingAs(User::factory()->owner()->create());
    }

    public function test_tamu_ditolak(): void
    {
        $this->getJson('/api/menu-categories')->assertUnauthorized();
        $this->postJson('/api/menu-categories', ['nama_kategori' => 'X'])->assertUnauthorized();
    }

    public function test_karyawan_boleh_membaca_tetapi_tidak_boleh_menulis(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $kategori = MenuCategory::factory()->create();

        $this->getJson('/api/menu-categories')->assertOk();
        $this->postJson('/api/menu-categories', ['nama_kategori' => 'Baru'])->assertForbidden();
        $this->putJson("/api/menu-categories/{$kategori->id}", ['nama_kategori' => 'Ubah'])->assertForbidden();
        $this->deleteJson("/api/menu-categories/{$kategori->id}")->assertForbidden();
    }

    public function test_daftar_memuat_jumlah_menu_dan_urut_nama(): void
    {
        $this->masukSebagaiOwner();
        $b = MenuCategory::factory()->create(['nama_kategori' => 'Non-Coffee']);
        $a = MenuCategory::factory()->create(['nama_kategori' => 'Coffee']);
        Menu::factory()->count(2)->create(['category_id' => $a->id]);

        $this->getJson('/api/menu-categories')
            ->assertOk()
            ->assertJsonPath('data.0.nama_kategori', 'Coffee')
            ->assertJsonPath('data.0.jumlah_menu', 2)
            ->assertJsonPath('data.1.nama_kategori', 'Non-Coffee')
            ->assertJsonPath('data.1.jumlah_menu', 0);
    }

    public function test_owner_menambah_kategori(): void
    {
        $this->masukSebagaiOwner();

        $this->postJson('/api/menu-categories', ['nama_kategori' => '   Dessert   '])
            ->assertCreated()
            ->assertJsonPath('data.nama_kategori', 'Dessert')
            ->assertJsonPath('data.jumlah_menu', 0);

        $this->assertDatabaseHas('menu_categories', ['nama_kategori' => 'Dessert']);
    }

    public function test_nama_wajib_dan_unik_tanpa_membedakan_huruf(): void
    {
        $this->masukSebagaiOwner();
        MenuCategory::factory()->create(['nama_kategori' => 'Coffee']);

        $this->postJson('/api/menu-categories', ['nama_kategori' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('nama_kategori');

        $this->postJson('/api/menu-categories', ['nama_kategori' => 'coFFee'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.nama_kategori.0', 'Nama kategori sudah dipakai.');
    }

    public function test_ubah_nama_boleh_sama_dengan_dirinya_sendiri_tetapi_tidak_dengan_lain(): void
    {
        $this->masukSebagaiOwner();
        $coffee = MenuCategory::factory()->create(['nama_kategori' => 'Coffee']);
        MenuCategory::factory()->create(['nama_kategori' => 'Non-Coffee']);

        $this->putJson("/api/menu-categories/{$coffee->id}", ['nama_kategori' => 'Coffee'])->assertOk();
        $this->putJson("/api/menu-categories/{$coffee->id}", ['nama_kategori' => 'Kopi'])
            ->assertOk()
            ->assertJsonPath('data.nama_kategori', 'Kopi');
        $this->putJson("/api/menu-categories/{$coffee->id}", ['nama_kategori' => 'non-coffee'])
            ->assertUnprocessable();
    }

    public function test_kategori_yang_tidak_dipakai_bisa_dihapus(): void
    {
        $this->masukSebagaiOwner();
        $kategori = MenuCategory::factory()->create();

        $this->deleteJson("/api/menu-categories/{$kategori->id}")->assertNoContent();

        $this->assertDatabaseMissing('menu_categories', ['id' => $kategori->id]);
    }

    public function test_kategori_bawaan_tidak_bisa_dihapus_walau_tidak_dipakai(): void
    {
        $this->masukSebagaiOwner();

        $kopi = MenuCategory::factory()->kopi()->create(['nama_kategori' => 'Coffee']);
        $non = MenuCategory::factory()->nonKopi()->create(['nama_kategori' => 'Non-Coffee']);

        $this->deleteJson("/api/menu-categories/{$kopi->id}")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Kategori bawaan tidak dapat dihapus.');

        $this->deleteJson("/api/menu-categories/{$non->id}")
            ->assertUnprocessable();

        $this->assertDatabaseHas('menu_categories', ['id' => $kopi->id]);
        $this->assertDatabaseHas('menu_categories', ['id' => $non->id]);
    }

    public function test_jenis_tampil_di_respons_dan_tidak_bisa_diubah_lewat_api(): void
    {
        $this->masukSebagaiOwner();

        $baru = $this->postJson('/api/menu-categories', [
            'nama_kategori' => 'Makanan',
            'jenis' => 'kopi',
        ])
            ->assertCreated()
            ->assertJsonPath('data.jenis', 'lainnya');

        $kopi = MenuCategory::factory()->kopi()->create(['nama_kategori' => 'Coffee']);

        $this->putJson("/api/menu-categories/{$kopi->id}", [
            'nama_kategori' => 'Kopi',
            'jenis' => 'lainnya',
        ])
            ->assertOk()
            ->assertJsonPath('data.nama_kategori', 'Kopi')
            ->assertJsonPath('data.jenis', 'kopi');

        $this->assertDatabaseHas('menu_categories', [
            'id' => $baru->json('data.id'),
            'jenis' => 'lainnya',
        ]);
    }

    public function test_seeder_membuat_coffee_dan_non_coffee_dengan_jenisnya(): void
    {
        $this->seed(MenuCategorySeeder::class);
        $this->seed(MenuCategorySeeder::class);

        $this->assertSame(2, MenuCategory::count());

        $this->assertDatabaseHas('menu_categories', [
            'nama_kategori' => 'Coffee',
            'jenis' => 'kopi',
        ]);

        $this->assertDatabaseHas('menu_categories', [
            'nama_kategori' => 'Non-Coffee',
            'jenis' => 'non_kopi',
        ]);
    }

    public function test_kategori_yang_masih_dipakai_menu_tidak_bisa_dihapus(): void
    {
        $this->masukSebagaiOwner();
        $kategori = MenuCategory::factory()->create();
        Menu::factory()->count(2)->create(['category_id' => $kategori->id]);

        $this->deleteJson("/api/menu-categories/{$kategori->id}")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Kategori masih dipakai 2 menu.');

        $this->assertDatabaseHas('menu_categories', ['id' => $kategori->id]);
    }

    public function test_menu_yang_di_soft_delete_tetap_menahan_kategori(): void
    {
        $this->masukSebagaiOwner();
        $kategori = MenuCategory::factory()->create();
        Menu::factory()->create(['category_id' => $kategori->id])->delete();

        $this->assertSame(1, $kategori->hitungJumlahMenu());
        $this->deleteJson("/api/menu-categories/{$kategori->id}")->assertUnprocessable();
    }

    public function test_database_menolak_hapus_kategori_yang_dipakai_walau_lolos_aplikasi(): void
    {
        $kategori = MenuCategory::factory()->create();
        Menu::factory()->create(['category_id' => $kategori->id]);

        $this->expectException(QueryException::class);

        $kategori->delete(); // FK restrict (lapisan kedua)
    }
}
