<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MatriksHakAksesTest extends TestCase
{
    use RefreshDatabase;

    /** Rute khusus Owner. Id 999999 sengaja tidak ada (menguji urutan 403 vs 404). */
    public static function ruteKhususOwner(): array
    {
        return [
            'GET users' => ['GET', '/api/users'],
            'POST users' => ['POST', '/api/users'],
            'GET users/id' => ['GET', '/api/users/999999'],
            'PUT users/id' => ['PUT', '/api/users/999999'],
            'DELETE users/id' => ['DELETE', '/api/users/999999'],
            'PUT store-settings' => ['PUT', '/api/store-settings'],
            'POST menu-categories' => ['POST', '/api/menu-categories'],
            'PUT menu-categories/id' => ['PUT', '/api/menu-categories/999999'],
            'DELETE menu-categories' => ['DELETE', '/api/menu-categories/999999'],
            'POST menus' => ['POST', '/api/menus'],
            'PUT menus/id' => ['PUT', '/api/menus/999999'],
            'PATCH menus/id/status' => ['PATCH', '/api/menus/999999/status'],
            'DELETE menus/id' => ['DELETE', '/api/menus/999999'],
            'GET reports/daily' => ['GET', '/api/reports/daily'],
            'GET reports/weekly' => ['GET', '/api/reports/weekly'],
            'GET reports/monthly' => ['GET', '/api/reports/monthly'],
        ];
    }

    #[DataProvider('ruteKhususOwner')]
    public function test_karyawan_ditolak_403(string $method, string $url): void
    {
        $token = User::factory()->create()->createToken('uji')->plainTextToken;

        $this->withToken($token)->json($method, $url)->assertForbidden();
    }

    #[DataProvider('ruteKhususOwner')]
    public function test_tamu_ditolak_401(string $method, string $url): void
    {
        $this->json($method, $url)->assertUnauthorized();
    }

    public function test_akun_nonaktif_ditolak_401_dan_tokennya_dihapus(): void
    {
        $user = User::factory()->create(['status_aktif' => 'nonaktif']);
        $token = $user->createToken('uji')->plainTextToken;

        $this->withToken($token)->getJson('/api/menus')->assertUnauthorized();

        $this->assertSame(0, $user->tokens()->count());
    }
}
