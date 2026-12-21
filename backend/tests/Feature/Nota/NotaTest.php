<?php

namespace Tests\Feature\Nota;

use App\Domain\Order\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NotaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (! class_exists(Order::class)) {
            $this->markTestSkipped('Menunggu domain C (Order) ter-merge.');
        }
    }

    public function test_tamu_ditolak(): void
    {
        $this->getJson('/api/orders/1/nota')->assertUnauthorized();
    }

    public function test_order_yang_tidak_ada_mengembalikan_404(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/orders/99999/nota')->assertNotFound();
    }

    public function test_karyawan_dan_owner_mendapat_order_dan_toko(): void
    {
        if (! method_exists(Order::class, 'factory')) {
            $this->markTestSkipped('Order::factory() belum disediakan domain C.');
        }

        $order = Order::factory()->create();

        foreach ([User::factory()->create(), User::factory()->owner()->create()] as $user) {
            Sanctum::actingAs($user);

            $this->getJson("/api/orders/{$order->id}/nota")
                ->assertOk()
                ->assertJsonPath('data.order.nomor_order', $order->nomor_order)
                ->assertJsonPath('data.toko.nama_toko', 'Al-Fath Coffee')
                ->assertJsonPath('data.toko.lebar_nota_mm', 58);
        }
    }
}
