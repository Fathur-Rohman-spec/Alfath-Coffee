<?php

namespace Tests\Feature\Pengaturan;

use App\Domain\Pengaturan\Models\StoreSetting;
use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StoreSettingTest extends TestCase
{
    use RefreshDatabase;

    /** PNG 1x1 piksel asli, agar lolos pemeriksaan isi berkas tanpa ekstensi GD. */
    private const PNG =
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function png(string $nama): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($nama, base64_decode(self::PNG));
    }

    /** Meniru frontend: multipart lewat POST dengan _method=PUT. */
    private function simpan(array $data)
    {
        return $this->post('/api/store-settings', ['_method' => 'PUT'] + $data, ['Accept' => 'application/json']);
    }

    private function masukSebagaiOwner(): User
    {
        return tap(User::factory()->owner()->create(), fn ($u) => Sanctum::actingAs($u));
    }

    private function disk(): FilesystemAdapter
    {
        return Storage::disk('public');
    }

    public function test_tamu_ditolak(): void
    {
        $this->getJson('/api/store-settings')->assertUnauthorized();
        $this->putJson('/api/store-settings', ['nama_toko' => 'X'])->assertUnauthorized();
    }

    public function test_karyawan_boleh_membaca_tetapi_tidak_boleh_mengubah(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/store-settings')->assertOk();
        $this->simpan(['nama_toko' => 'Dibajak'])->assertForbidden();
    }

    public function test_membaca_pertama_kali_membuat_nilai_bawaan(): void
    {
        $this->masukSebagaiOwner();

        $this->getJson('/api/store-settings')
            ->assertOk()
            ->assertJsonPath('data.nama_toko', 'Al-Fath Coffee')
            ->assertJsonPath('data.lebar_nota_mm', 58)
            ->assertJsonPath('data.logo_url', null)
            ->assertJsonPath('data.qris_gambar_url', null);

        $this->assertDatabaseCount('store_settings', 1);
        $this->getJson('/api/store-settings')->assertOk();
        $this->assertDatabaseCount('store_settings', 1); // tetap satu baris
    }

    public function test_owner_menyimpan_teks_dan_tercatat_sebagai_pengubah(): void
    {
        $owner = $this->masukSebagaiOwner();

        $this->simpan([
            'nama_toko' => 'Al-Fath Coffee Sragen',
            'alamat' => 'Jl. Contoh No. 1',
            'kontak' => '0812-0000-0000',
            'nama_wifi' => 'AlFath',
            'sandi_wifi' => 'kopi123',
            'teks_ucapan' => 'Terima kasih!',
            'informasi_tambahan' => 'IG: @alfathcoffee',
        ])
            ->assertOk()
            ->assertJsonPath('data.nama_toko', 'Al-Fath Coffee Sragen')
            ->assertJsonPath('data.sandi_wifi', 'kopi123');

        $this->assertSame($owner->id, StoreSetting::first()->owner_id);
    }

    public function test_nama_toko_wajib(): void
    {
        $this->masukSebagaiOwner();

        $this->simpan(['nama_toko' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors('nama_toko');
    }

    public function test_unggah_logo_dan_qris_tersimpan_dan_url_relatif(): void
    {
        $this->masukSebagaiOwner();

        $respons = $this->simpan([
            'nama_toko' => 'Al-Fath Coffee',
            'logo' => $this->png('logo.png'),
            'qris_gambar' => $this->png('qris.png'),
        ])->assertOk();

        $setting = StoreSetting::first();
        $this->disk()->assertExists($setting->logo);
        $this->disk()->assertExists($setting->qris_gambar);

        $respons->assertJsonPath('data.logo_url', '/storage/'.$setting->logo);
        $respons->assertJsonPath('data.qris_gambar_url', '/storage/'.$setting->qris_gambar);
    }

    public function test_mengganti_gambar_menghapus_berkas_lama(): void
    {
        $this->masukSebagaiOwner();

        $this->simpan(['nama_toko' => 'A', 'qris_gambar' => $this->png('lama.png')])->assertOk();
        $lama = StoreSetting::first()->qris_gambar;

        $this->simpan(['nama_toko' => 'A', 'qris_gambar' => $this->png('baru.png')])->assertOk();
        $baru = StoreSetting::first()->qris_gambar;

        $this->assertNotSame($lama, $baru);
        $this->disk()->assertMissing($lama);
        $this->disk()->assertExists($baru);
    }

    public function test_menyimpan_teks_saja_tidak_menghapus_gambar(): void
    {
        $this->masukSebagaiOwner();
        $this->simpan(['nama_toko' => 'A', 'logo' => $this->png('logo.png')])->assertOk();
        $logo = StoreSetting::first()->logo;

        $this->simpan(['nama_toko' => 'B'])->assertOk();

        $this->assertSame($logo, StoreSetting::first()->logo);
        $this->disk()->assertExists($logo);
    }

    public function test_berkas_bukan_gambar_atau_terlalu_besar_ditolak(): void
    {
        $this->masukSebagaiOwner();

        $this->simpan([
            'nama_toko' => 'A',
            'logo' => UploadedFile::fake()->create('dokumen.pdf', 10, 'application/pdf'),
        ])->assertStatus(422)->assertJsonValidationErrors('logo');

        $this->simpan([
            'nama_toko' => 'A',
            'qris_gambar' => UploadedFile::fake()->create('besar.png', 3000, 'image/png'),
        ])->assertStatus(422)->assertJsonValidationErrors('qris_gambar');
    }

    public function test_hapus_akun_owner_tidak_menghapus_pengaturan(): void
    {
        $owner = $this->masukSebagaiOwner();
        $this->simpan(['nama_toko' => 'A'])->assertOk();

        $owner->delete();

        $this->assertDatabaseCount('store_settings', 1);
        $this->assertNull(StoreSetting::first()->owner_id);
    }
}
