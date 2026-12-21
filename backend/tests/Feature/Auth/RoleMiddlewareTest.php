<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RoleMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['auth:sanctum', 'aktif', 'role:owner'])
            ->get('/api/_uji/khusus-owner', fn () => response()->json(['ok' => true]));
    }

    public function test_owner_boleh_mengakses_rute_khusus_owner(): void
    {
        $token = User::factory()->owner()->create()->createToken('uji')->plainTextToken;

        $this->withToken($token)->getJson('/api/_uji/khusus-owner')
            ->assertOk()
            ->assertJson(['ok' => true]);
    }

    public function test_karyawan_ditolak_403_di_rute_khusus_owner(): void
    {
        $token = User::factory()->create()->createToken('uji')->plainTextToken;

        $this->withToken($token)->getJson('/api/_uji/khusus-owner')->assertForbidden();
    }

    public function test_tamu_ditolak_401_di_rute_khusus_owner(): void
    {
        $this->getJson('/api/_uji/khusus-owner')->assertUnauthorized();
    }
}
