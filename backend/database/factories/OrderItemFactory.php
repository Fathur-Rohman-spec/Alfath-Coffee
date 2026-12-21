<?php

namespace Database\Factories;

use App\Domain\Order\Models\Order;
use App\Domain\Order\Models\OrderItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<OrderItem> */
class OrderItemFactory extends Factory
{
    protected $model = OrderItem::class;

    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'menu_id' => null,
            'nama_menu' => 'Kopi Susu',
            'jumlah' => 2,
            'harga_jual_satuan' => 15000,
            'hpp_satuan' => 6000,
            'subtotal_item' => 30000,
        ];
    }
}
