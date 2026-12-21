<?php

namespace Database\Factories;

use App\Domain\Stok\Models\Ingredient;
use App\Domain\Stok\Models\StockRecord;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<StockRecord> */
class StockRecordFactory extends Factory
{
    protected $model = StockRecord::class;

    public function definition(): array
    {
        return [
            'ingredient_id' => Ingredient::factory(),
            'user_id' => null,
            'nama_user' => 'Petugas Uji',
            'jenis' => 'opening',
            'jumlah' => 1000,
            'waktu_input' => now(),
        ];
    }
}
