<?php

namespace Database\Factories;

use App\Domain\Order\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Order> */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        return [
            'nomor_order' => 'A'.fake()->unique()->numberBetween(100, 999999),
            'kasir_id' => User::factory(),
            'nama_kasir' => 'Kasir Uji',
            'nama_pelanggan' => null,
            'catatan' => null,
            'tipe_order' => 'dine_in',
            'subtotal' => 30000,
            'diskon' => 0,
            'total_bayar' => 30000,
            'metode_pembayaran' => 'cash',
            'jumlah_dibayar' => 50000,
            'kembalian' => 20000,
        ];
    }
}
