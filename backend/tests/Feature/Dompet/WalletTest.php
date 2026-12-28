<?php

namespace Tests\Feature\Dompet;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Laporan\MembuatDataPenjualan;
use Tests\TestCase;

class WalletTest extends TestCase
{
    use MembuatDataPenjualan;
    use RefreshDatabase;

    private const MASUK = ['jenis' => 'masuk', 'nominal' => 1000000, 'keterangan' => 'Modal tambahan', 'tanggal' => '2026-11-10'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 12, 25)->setTime(14, 30));
    }

    public function test_hanya_owner_boleh_melihat_dan_mencatat_transaksi(): void
    {
        $this->getJson('/api/wallet')->assertUnauthorized();
        $this->postJson('/api/wallet/transactions', self::MASUK)->assertUnauthorized();
        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/wallet')->assertForbidden();
        $this->postJson('/api/wallet/transactions', self::MASUK)->assertForbidden();
        $this->assertDatabaseCount('wallet_transactions', 0);
    }

    public function test_saldo_seluruh_periode_mengikuti_laporan_tanpa_menggandakan_transaksi(): void
    {
        Sanctum::actingAs(User::factory()->owner()->create());
        $this->siapkanDataPenjualan();
        $this->getJson('/api/wallet')->assertOk()->assertJsonPath('ringkasan.laba_kotor', 78000)
            ->assertJsonPath('ringkasan.laba_bersih', 71000)->assertJsonCount(0, 'data');

        $this->postJson('/api/wallet/transactions', [
            'jenis' => 'keluar', 'nominal' => 500000, 'keterangan' => 'Sewa', 'tanggal' => '2026-12-01',
        ])->assertCreated()->assertJsonPath('ringkasan.laba_kotor', 78000)
            ->assertJsonPath('ringkasan.laba_bersih', -429000);
        $headers = ['Idempotency-Key' => 'modal-1'];
        $this->postJson('/api/wallet/transactions', self::MASUK, $headers)->assertCreated()
            ->assertJsonPath('ringkasan.laba_kotor', 1078000)->assertJsonPath('ringkasan.laba_bersih', 571000)
            ->assertJsonPath('data.0.keterangan', 'Sewa')->assertJsonPath('data.1.waktu_transaksi', '2026-11-10T07:30:00.000000Z');
        $this->postJson('/api/wallet/transactions', self::MASUK, $headers)->assertOk()->assertJsonPath('meta.total', 2);
        $this->postJson('/api/wallet/transactions', [...self::MASUK, 'nominal' => 10], $headers)->assertConflict();
        $this->getJson('/api/wallet')->assertJsonPath('ringkasan.laba_kotor', 1078000)
            ->assertJsonPath('ringkasan.laba_bersih', 571000);

        $this->buatOrder('A007', '2026-12-10 10:00:00', [[$this->teh, 2]], 1000, 'cash');
        $this->getJson('/api/wallet')->assertJsonPath('ringkasan.laba_kotor', 1090000)
            ->assertJsonPath('ringkasan.laba_bersih', 582000)->assertJsonPath('meta.total', 2);
        $this->getJson('/api/reports/monthly?bulan=2026-11')->assertJsonPath('data.ringkasan.laba_bersih', 71000);
    }

    public function test_riwayat_berhalaman_tetap_menghitung_semua_transaksi(): void
    {
        Sanctum::actingAs(User::factory()->owner()->create());
        $this->getJson('/api/wallet')->assertJsonPath('ringkasan.laba_kotor', 0)->assertJsonPath('ringkasan.laba_bersih', 0);
        for ($i = 1; $i <= 16; $i++) {
            $this->postJson('/api/wallet/transactions', [...self::MASUK, 'nominal' => $i])->assertCreated();
        }
        $this->getJson('/api/wallet')->assertJsonPath('data.0.nominal', 16)->assertJsonCount(15, 'data');
        $this->getJson('/api/wallet?page=2')->assertJsonPath('data.0.nominal', 1)
            ->assertJsonPath('ringkasan.laba_bersih', 136)->assertJsonPath('meta.total', 16);
    }

    public function test_transaksi_tidak_valid_ditolak(): void
    {
        Sanctum::actingAs(User::factory()->owner()->create());
        $this->postJson('/api/wallet/transactions', [
            'jenis' => 'salah', 'nominal' => 0, 'keterangan' => '  ', 'tanggal' => '2026-12-26',
        ])->assertUnprocessable()->assertJsonValidationErrors(['jenis', 'nominal', 'keterangan', 'tanggal']);
        $this->postJson('/api/wallet/transactions', [...self::MASUK, 'nominal' => -10])->assertUnprocessable();

        $this->assertDatabaseCount('wallet_transactions', 0);
    }
}
