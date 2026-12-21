<?php

namespace Tests\Feature\Laporan;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use MembuatDataPenjualan;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataPenjualan();
    }

    private function owner(): void
    {
        Sanctum::actingAs(User::factory()->owner()->create());
    }

    public function test_tamu_ditolak_dan_karyawan_tidak_boleh_melihat_laporan(): void
    {
        $this->getJson('/api/reports/daily?tanggal=2026-11-14')->assertUnauthorized();
        $this->getJson('/api/reports/weekly?tanggal=2026-11-14')->assertUnauthorized();
        $this->getJson('/api/reports/monthly?bulan=2026-11')->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create()); // Karyawan
        $this->getJson('/api/reports/daily?tanggal=2026-11-14')->assertForbidden();
        $this->getJson('/api/reports/weekly?tanggal=2026-11-14')->assertForbidden();
        $this->getJson('/api/reports/monthly?bulan=2026-11')->assertForbidden();
    }

    public function test_harian_rumus_laba_dan_batas_tanggal(): void
    {
        $this->owner();

        // 14 Nov hanya O1 dan O2; O3 (23.59.59 hari sebelumnya) dan O4 (00.00.00 hari berikutnya) tidak ikut.
        $this->getJson('/api/reports/daily?tanggal=2026-11-14')
            ->assertOk()
            ->assertJsonPath('data.periode', '14 November 2026')
            ->assertJsonPath('data.jumlah_order', 2)
            ->assertJsonPath('data.penjualan_kotor', 62000)
            ->assertJsonPath('data.diskon', 4000)
            ->assertJsonPath('data.total_hpp', 20000)
            ->assertJsonPath('data.laba_kotor', 42000)      // 62.000 - 20.000
            ->assertJsonPath('data.laba_bersih', 38000)     // 62.000 - 4.000 - 20.000
            ->assertJsonPath('data.per_metode.cash', 40000)
            ->assertJsonPath('data.per_metode.qris', 18000);
    }

    public function test_harian_per_jam_08_sampai_20(): void
    {
        $this->owner();

        $jam = $this->getJson('/api/reports/daily?tanggal=2026-11-14')->json('data.per_jam');

        $this->assertCount(13, $jam);
        $this->assertSame('08', $jam[0]['jam']);
        $this->assertSame('20', $jam[12]['jam']);
        $this->assertSame(44000, $jam[1]['penjualan']);     // jam 09
        $this->assertSame(18000, $jam[6]['penjualan']);     // jam 14
        $this->assertSame(0, $jam[2]['penjualan']);
    }

    public function test_harian_per_menu_urut_terjual_dan_menu_terhapus_tetap_tampil(): void
    {
        $this->owner();

        $this->getJson('/api/reports/daily?tanggal=2026-11-14')
            ->assertJsonPath('data.per_menu.0.nama_menu', 'Kopi Susu')     // menunya sudah dihapus
            ->assertJsonPath('data.per_menu.0.jumlah_terjual', 3)
            ->assertJsonPath('data.per_menu.0.penjualan', 54000)
            ->assertJsonPath('data.per_menu.1.nama_menu', 'Teh Tarik')
            ->assertJsonPath('data.per_menu.1.jumlah_terjual', 1)
            ->assertJsonPath('data.per_menu.1.penjualan', 8000);
    }

    public function test_harian_per_kategori_memuat_semua_kategori_dengan_persen(): void
    {
        $this->owner();

        $kat = $this->getJson('/api/reports/daily?tanggal=2026-11-14')->json('data.per_kategori');

        $this->assertSame(['Coffee', 'Non-Coffee', 'Snack'], array_column($kat, 'kategori'));
        $this->assertSame([54000, 8000, 0], array_column($kat, 'penjualan'));
        $this->assertSame([87.1, 12.9, 0], array_column($kat, 'persen'));
    }

    public function test_hari_tanpa_order_semua_nol(): void
    {
        $this->owner();

        $this->getJson('/api/reports/daily?tanggal=2026-12-25')
            ->assertOk()
            ->assertJsonPath('data.jumlah_order', 0)
            ->assertJsonPath('data.penjualan_kotor', 0)
            ->assertJsonPath('data.laba_bersih', 0)
            ->assertJsonPath('data.per_menu', [])
            ->assertJsonPath('data.per_kategori.0.persen', 0);
    }

    public function test_mingguan_senin_sampai_minggu(): void
    {
        $this->owner();

        // 12 Nov (Kamis) berada di pekan Senin 9 Nov - Minggu 15 Nov (keputusan T23).
        $res = $this->getJson('/api/reports/weekly?tanggal=2026-11-12')
            ->assertOk()
            ->assertJsonPath('data.periode', '9 Nov – 15 Nov 2026')
            ->assertJsonPath('data.ringkasan.jumlah_order', 5)
            ->assertJsonPath('data.ringkasan.penjualan_kotor', 96000)
            ->assertJsonPath('data.ringkasan.diskon', 7000)
            ->assertJsonPath('data.ringkasan.total_hpp', 30000)
            ->assertJsonPath('data.ringkasan.laba_kotor', 66000)
            ->assertJsonPath('data.ringkasan.laba_bersih', 59000);

        $grafik = $res->json('data.grafik');
        $this->assertSame(['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'], array_column($grafik, 'label'));
        $this->assertSame([18000, 0, 0, 0, 8000, 62000, 8000], array_column($grafik, 'penjualan'));
        $this->assertSame([9000, 0, 0, 0, 6000, 38000, 6000], array_column($grafik, 'laba_bersih'));

        $rekap = $res->json('data.rekap');
        $this->assertSame(['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'], array_column($rekap, 'periode'));
        $this->assertSame([
            'periode' => 'Sabtu', 'pesanan' => 2, 'penjualan' => 62000, 'hpp' => 20000,
            'laba_kotor' => 42000, 'diskon' => 4000, 'laba_bersih' => 38000,
        ], $rekap[5]);
    }

    public function test_mingguan_tanggal_mana_pun_dalam_pekan_memberi_hasil_sama(): void
    {
        $this->owner();

        $senin = $this->getJson('/api/reports/weekly?tanggal=2026-11-09')->json('data');
        $minggu = $this->getJson('/api/reports/weekly?tanggal=2026-11-15')->json('data');

        $this->assertSame($senin, $minggu);
    }

    public function test_bulanan_per_rentang_tanggal(): void
    {
        $this->owner();

        $res = $this->getJson('/api/reports/monthly?bulan=2026-11')
            ->assertOk()
            ->assertJsonPath('data.periode', 'November 2026')
            ->assertJsonPath('data.ringkasan.jumlah_order', 6)
            ->assertJsonPath('data.ringkasan.penjualan_kotor', 114000)
            ->assertJsonPath('data.ringkasan.total_hpp', 36000)
            ->assertJsonPath('data.ringkasan.laba_kotor', 78000)
            ->assertJsonPath('data.ringkasan.laba_bersih', 71000);

        $rekap = $res->json('data.rekap');
        $this->assertSame(
            ['Minggu 1 (1 - 7 Nov)', 'Minggu 2 (8 - 14 Nov)', 'Minggu 3 (15 - 21 Nov)', 'Minggu 4 (22 - 30 Nov)'],
            array_column($rekap, 'periode'),
        );
        $this->assertSame([0, 5, 1, 0], array_column($rekap, 'pesanan'));
        $this->assertSame([0, 106000, 8000, 0], array_column($rekap, 'penjualan'));
        $this->assertSame([0, 65000, 6000, 0], array_column($rekap, 'laba_bersih'));
        $this->assertSame(['Mgg 1', 'Mgg 2', 'Mgg 3', 'Mgg 4'], array_column($res->json('data.grafik'), 'label'));
    }

    public function test_bulanan_kategori_menu_terhapus_dan_tanpa_kategori(): void
    {
        $this->owner();

        $kat = $this->getJson('/api/reports/monthly?bulan=2026-11')->json('data.ringkasan.per_kategori');

        $this->assertSame(['Coffee', 'Non-Coffee', 'Snack', 'Tanpa kategori'], array_column($kat, 'kategori'));
        $this->assertSame([72000, 24000, 0, 18000], array_column($kat, 'penjualan'));
        $this->assertSame([63.2, 21.1, 0, 15.8], array_column($kat, 'persen'));
    }

    public function test_bulanan_rentang_akhir_mengikuti_panjang_bulan(): void
    {
        $this->owner();

        $this->getJson('/api/reports/monthly?bulan=2027-02')
            ->assertJsonPath('data.rekap.3.periode', 'Minggu 4 (22 - 28 Feb)');
    }

    public function test_validasi_parameter(): void
    {
        $this->owner();

        $this->getJson('/api/reports/daily')->assertUnprocessable()->assertJsonValidationErrors(['tanggal']);
        $this->getJson('/api/reports/daily?tanggal=14-11-2026')->assertUnprocessable();
        $this->getJson('/api/reports/daily?tanggal=2026-02-30')->assertUnprocessable();
        $this->getJson('/api/reports/weekly')->assertUnprocessable()->assertJsonValidationErrors(['tanggal']);
        $this->getJson('/api/reports/monthly')->assertUnprocessable()->assertJsonValidationErrors(['bulan']);
        $this->getJson('/api/reports/monthly?bulan=2026-13')->assertUnprocessable();
        $this->getJson('/api/reports/monthly?bulan=2026-1')->assertUnprocessable();
    }
}
