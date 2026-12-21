<?php

namespace Tests\Feature\Akun;

use App\Domain\Akun\Services\UserService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserCrudTest extends TestCase
{
    use RefreshDatabase;

    private function masukSebagaiOwner(): User
    {
        $owner = User::factory()->owner()->create(['nama' => 'Owner Uji']);
        Sanctum::actingAs($owner);

        return $owner;
    }

    private function dataBaru(array $timpa = []): array
    {
        return array_merge([
            'nama' => 'Siti Aminah',
            'username' => 'siti',
            'password' => 'rahasia123',
            'role' => 'karyawan',
        ], $timpa);
    }

    // ---- hak akses (satu uji per sel matriks) ----

    public function test_tamu_ditolak_401(): void
    {
        $this->getJson('/api/users')->assertUnauthorized();
        $this->postJson('/api/users', $this->dataBaru())->assertUnauthorized();
    }

    public function test_karyawan_ditolak_403_di_semua_endpoint_users(): void
    {
        $target = User::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/users')->assertForbidden();
        $this->postJson('/api/users', $this->dataBaru())->assertForbidden();
        $this->getJson("/api/users/{$target->id}")->assertForbidden();
        $this->putJson("/api/users/{$target->id}", $this->dataBaru())->assertForbidden();
        $this->deleteJson("/api/users/{$target->id}")->assertForbidden();
    }

    // ---- daftar ----

    public function test_owner_melihat_daftar_dengan_paginasi_tanpa_password(): void
    {
        $this->masukSebagaiOwner();
        User::factory()->count(20)->create();

        $this->getJson('/api/users')
            ->assertOk()
            ->assertJsonCount(15, 'data')
            ->assertJsonPath('meta.total', 21)
            ->assertJsonPath('meta.per_page', 15)
            ->assertJsonMissingPath('data.0.password');
    }

    public function test_pencarian_menurut_nama_atau_username(): void
    {
        $this->masukSebagaiOwner();
        User::factory()->create(['nama' => 'Budi Santoso', 'username' => 'budi']);
        User::factory()->create(['nama' => 'Citra', 'username' => 'citra']);

        $this->getJson('/api/users?q=santoso')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.username', 'budi');

        $this->getJson('/api/users?q=citra')->assertJsonCount(1, 'data');
    }

    // ---- tambah ----

    public function test_owner_menambah_akun_dan_password_di_hash(): void
    {
        $this->masukSebagaiOwner();

        $this->postJson('/api/users', $this->dataBaru())
            ->assertCreated()
            ->assertJsonPath('data.username', 'siti')
            ->assertJsonPath('data.status_aktif', 'aktif')
            ->assertJsonMissingPath('data.password');

        $siti = User::where('username', 'siti')->firstOrFail();
        $this->assertTrue(Hash::check('rahasia123', $siti->password));
        $this->assertNotSame('rahasia123', $siti->password);
    }

    public function test_tambah_akun_divalidasi(): void
    {
        $this->masukSebagaiOwner();
        User::factory()->create(['username' => 'siti']);

        $this->postJson('/api/users', $this->dataBaru())
            ->assertStatus(422)
            ->assertJsonValidationErrors('username');

        $this->postJson('/api/users', $this->dataBaru(['username' => 'baru', 'password' => 'pendek']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('password');

        $this->postJson('/api/users', $this->dataBaru(['username' => 'baru', 'role' => 'admin']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('role');
    }

    // ---- lihat ----

    public function test_detail_dan_404_untuk_id_yang_tidak_ada(): void
    {
        $this->masukSebagaiOwner();
        $user = User::factory()->create();

        $this->getJson("/api/users/{$user->id}")->assertOk()->assertJsonPath('data.id', $user->id);
        $this->getJson('/api/users/99999')->assertNotFound();
    }

    // ---- ubah ----

    public function test_owner_mengubah_data_akun_tanpa_mengganti_password_bila_kosong(): void
    {
        $this->masukSebagaiOwner();
        $user = User::factory()->create(['username' => 'lama']);
        $hashLama = $user->password;

        $this->putJson("/api/users/{$user->id}", $this->dataBaru([
            'username' => 'baru', 'nama' => 'Nama Baru', 'password' => '',
        ]))->assertOk()->assertJsonPath('data.nama', 'Nama Baru');

        $user->refresh();
        $this->assertSame('baru', $user->username);
        $this->assertSame($hashLama, $user->password);
    }

    public function test_owner_mengganti_password_dan_token_akun_itu_dicabut(): void
    {
        $this->masukSebagaiOwner();
        $user = User::factory()->create();
        $user->createToken('uji');

        $this->putJson("/api/users/{$user->id}", $this->dataBaru([
            'username' => $user->username, 'password' => 'passwordbaru1',
        ]))->assertOk();

        $this->assertTrue(Hash::check('passwordbaru1', $user->refresh()->password));
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_username_boleh_tetap_sama_saat_mengubah_diri_sendiri_tetapi_tidak_boleh_bentrok(): void
    {
        $owner = $this->masukSebagaiOwner();
        $lain = User::factory()->create(['username' => 'dipakai']);

        $this->putJson("/api/users/{$owner->id}", $this->dataBaru([
            'username' => $owner->username, 'role' => 'owner',
        ]))->assertOk();

        $this->putJson("/api/users/{$lain->id}", $this->dataBaru(['username' => $owner->username]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('username');
    }

    public function test_menonaktifkan_akun_lain_mencabut_tokennya(): void
    {
        $this->masukSebagaiOwner();
        $user = User::factory()->create();
        $user->createToken('uji');

        $this->putJson("/api/users/{$user->id}", $this->dataBaru([
            'username' => $user->username, 'password' => '', 'status_aktif' => 'nonaktif',
        ]))->assertOk()->assertJsonPath('data.status_aktif', 'nonaktif');

        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_owner_tidak_boleh_mengubah_peran_atau_status_dirinya(): void
    {
        $owner = $this->masukSebagaiOwner();

        $this->putJson("/api/users/{$owner->id}", $this->dataBaru([
            'username' => $owner->username, 'role' => 'karyawan',
        ]))->assertStatus(422)->assertJsonValidationErrors('role');

        $this->putJson("/api/users/{$owner->id}", $this->dataBaru([
            'username' => $owner->username, 'role' => 'owner', 'status_aktif' => 'nonaktif',
        ]))->assertStatus(422)->assertJsonValidationErrors('status_aktif');
    }

    // ---- hapus ----

    public function test_owner_menghapus_akun_lain_secara_permanen_beserta_tokennya(): void
    {
        $this->masukSebagaiOwner();
        $user = User::factory()->create();
        $user->createToken('uji');

        $this->deleteJson("/api/users/{$user->id}")->assertNoContent();

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_tidak_boleh_menghapus_akun_sendiri(): void
    {
        $owner = $this->masukSebagaiOwner();

        $this->deleteJson("/api/users/{$owner->id}")
            ->assertStatus(422)
            ->assertJsonValidationErrors('user');

        $this->assertDatabaseHas('users', ['id' => $owner->id]);
    }

    public function test_owner_aktif_terakhir_tidak_bisa_dihapus_atau_diturunkan_lewat_service(): void
    {
        // Lewat HTTP kasus ini tak terjangkau (pelaku selalu Owner aktif lain),
        // jadi pengamannya diuji langsung pada service.
        $satuSatunya = User::factory()->owner()->create();
        $pelaku = User::factory()->create();
        $service = app(UserService::class);

        try {
            $service->delete($pelaku, $satuSatunya);
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('user', $e->errors());
        }

        try {
            $service->update($pelaku, $satuSatunya, ['role' => 'karyawan']);
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('role', $e->errors());
        }

        $this->assertDatabaseHas('users', ['id' => $satuSatunya->id, 'role' => 'owner']);
    }
}
