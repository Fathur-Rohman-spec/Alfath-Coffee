<?php

namespace Database\Factories;

use App\Domain\Menu\Models\Menu;
use App\Domain\Menu\Models\MenuCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Menu> */
class MenuFactory extends Factory
{
    protected $model = Menu::class;

    public function definition(): array
    {
        $hpp = fake()->numberBetween(4, 15) * 1000;

        return [
            'category_id' => MenuCategory::factory(),
            'nama_menu' => fake()->unique()->words(2, true),
            'gambar' => null,
            'harga_beli_hpp' => $hpp,
            'harga_jual' => $hpp + 8000,
            'status_aktif' => true,
        ];
    }

    public function nonaktif(): static
    {
        return $this->state(fn () => ['status_aktif' => false]);
    }
}
