<?php

namespace App\Http\Resources\Menu;

use App\Domain\Menu\Models\MenuCategory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin MenuCategory */
class MenuCategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nama_kategori' => $this->nama_kategori,
            'jenis' => $this->jenis,
            'jumlah_menu' => $this->menus_count ?? $this->hitungJumlahMenu(),
        ];
    }
}
