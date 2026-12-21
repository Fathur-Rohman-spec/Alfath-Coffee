<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_berhasil_mengembalikan_token_dan_user(): void
    {
        User::factory()->create(['username' => 'budi', 'nama' => 'Budi']);

        $this->postJson('/api/auth/login', ['username' => 'budi', 'password' => 'password'])
            ->assertOk()
            ->assertJsonStructure(['token', 'user' => ['id', 'nama', 'username', 'role', 'status_aktif']])
            ->assertJsonPath('user.username', 'budi')
            ->assertJsonMissingPath('user.password');
    }

    public function test_login_gagal_bila_kata_sandi_salah(): void
    {
        User::factory()->create(['username' => 'budi']);

        $this->postJson('/api/auth/login', ['username' => 'budi', 'password' => 'salah'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('username');
    }

    public function test_login_gagal_bila_username_tidak_ada(): void
    {
        $this->postJson('/api/auth/login', ['username' => 'hantu', 'password' => 'password'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('username');
    }

    public function test_login_ditolak_bila_akun_nonaktif(): void
    {
        User::factory()->nonaktif()->create(['username' => 'budi']);

        $this->postJson('/api/auth/login', ['username' => 'budi', 'password' => 'password'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('username');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_wajib_mengisi_username_dan_kata_sandi(): void
    {
        $this->postJson('/api/auth/login', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['username', 'password']);
    }

    public function test_me_mengembalikan_user_yang_login(): void
    {
        $user = User::factory()->owner()->create();
        $token = $user->createToken('uji')->plainTextToken;

        $this->withToken($token)->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.role', 'owner');
    }

    public function test_me_ditolak_tanpa_token_dan_tetap_json(): void
    {
        // Tanpa header Accept sekalipun, hasilnya 401 JSON (bukan redirect).
        $this->get('/api/auth/me')->assertUnauthorized();
        $this->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_token_akun_nonaktif_ditolak_dan_dicabut(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('uji')->plainTextToken;
        $user->update(['status_aktif' => User::STATUS_NONAKTIF]);

        $this->withToken($token)->getJson('/api/auth/me')->assertUnauthorized();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_logout_mencabut_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('uji')->plainTextToken;

        $this->withToken($token)->postJson('/api/auth/logout')->assertNoContent();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_logout_ditolak_tanpa_token(): void
    {
        $this->postJson('/api/auth/logout')->assertUnauthorized();
    }

    public function test_rute_tidak_dikenal_di_api_mengembalikan_404_json(): void
    {
        $this->getJson('/api/tidak-ada')
            ->assertNotFound()
            ->assertJson(['message' => 'Data tidak ditemukan.']);
    }
}
