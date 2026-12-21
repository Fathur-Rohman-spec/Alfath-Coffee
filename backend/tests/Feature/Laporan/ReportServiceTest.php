<?php

namespace Tests\Feature\Laporan;

use App\Domain\Laporan\Services\ReportService;
use App\Domain\Order\Models\Order;
use App\Domain\Order\Models\OrderItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportServiceTest extends TestCase
{
    use RefreshDatabase;

    private function laporan(): ReportService
    {
        return $this->app->make(ReportService::class);
    }

    public function test_uang_pecahan_dijumlah_dalam_sen_tanpa_galat(): void
    {
        $order = Order::factory()->create([
            'subtotal' => 0.30, 'diskon' => 0.10, 'total_bayar' => 0.20,
            'created_at' => '2026-11-14 10:00:00',
        ]);
        OrderItem::factory()->create([
            'order_id' => $order->id, 'jumlah' => 3, 'harga_jual_satuan' => 0.10,
            'hpp_satuan' => 0.10, 'subtotal_item' => 0.30,
        ]);

        $r = $this->laporan()->harian('2026-11-14');

        $this->assertSame(0.3, $r['penjualan_kotor']);
        $this->assertSame(0.1, $r['diskon']);
        $this->assertSame(0.3, $r['total_hpp']);
        $this->assertSame(0.0, $r['laba_kotor']);
        $this->assertSame(-0.1, $r['laba_bersih']);
    }

    public function test_grafik_per_jam_melebar_bila_ada_penjualan_di_luar_jam_buka(): void
    {
        Order::factory()->create(['subtotal' => 5000, 'created_at' => '2026-11-14 06:30:00']);
        Order::factory()->create(['subtotal' => 7000, 'created_at' => '2026-11-14 21:10:00']);

        $jam = $this->laporan()->harian('2026-11-14')['per_jam'];

        $this->assertCount(16, $jam);                               // 06 sampai 21
        $this->assertSame('06', $jam[0]['jam']);
        $this->assertSame(5000.0, $jam[0]['penjualan']);
        $this->assertSame('21', $jam[15]['jam']);
        $this->assertSame(7000.0, $jam[15]['penjualan']);
    }

    public function test_pekan_lintas_tahun_ditulis_dengan_kedua_tahun(): void
    {
        // 31 Des 2026 adalah Kamis: pekan Senin 28 Des 2026 - Minggu 3 Jan 2027.
        $this->assertSame('28 Des 2026 – 3 Jan 2027', $this->laporan()->mingguan('2026-12-31')['periode']);
    }
}
