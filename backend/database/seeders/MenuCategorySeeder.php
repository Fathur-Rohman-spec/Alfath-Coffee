<?php

namespace Database\Seeders;

use App\Domain\Menu\Models\MenuCategory;
use Illuminate\Database\Seeder;

class MenuCategorySeeder extends Seeder
{
    /**
     * Kategori awal. Hanya data awal: Owner bebas menambah, mengubah, atau menghapusnya (FR-14).
     * firstOrCreate membuat seeder aman dijalankan berulang.
     */
    public function run(): void
    {
        $awal = [
            'Coffee' => MenuCategory::KOPI,
            'Non-Coffee' => MenuCategory::NON_KOPI,
        ];

        foreach ($awal as $nama => $jenis) {
            MenuCategory::query()->firstOrCreate(
                ['nama_kategori' => $nama],
                ['jenis' => $jenis],
            );
        }
    }
}
