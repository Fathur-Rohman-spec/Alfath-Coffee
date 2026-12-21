<?php

namespace Database\Factories;

use App\Domain\Stok\Models\Ingredient;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Ingredient> */
class IngredientFactory extends Factory
{
    protected $model = Ingredient::class;

    public function definition(): array
    {
        return [
            'nama_bahan' => fake()->unique()->words(2, true),
            'satuan' => 'gr',
            'stok_minimum' => 500,
            'gambar' => null,
        ];
    }
}
