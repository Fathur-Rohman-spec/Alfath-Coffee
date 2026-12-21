<?php

namespace Database\Factories;

use App\Domain\Menu\Models\MenuCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MenuCategory> */
class MenuCategoryFactory extends Factory
{
    protected $model = MenuCategory::class;

    public function kopi(): static
    {
        return $this->state(['jenis' => MenuCategory::KOPI]);
    }

    public function nonKopi(): static
    {
        return $this->state(['jenis' => MenuCategory::NON_KOPI]);
    }

    public function definition(): array
    {
        return [
            'nama_kategori' => fake()->unique()->words(2, true),
        ];
    }
}
