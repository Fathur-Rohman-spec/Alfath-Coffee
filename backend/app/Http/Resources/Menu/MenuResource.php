<?php

namespace App\Http\Resources\Menu;

use App\Domain\Menu\Models\Menu;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Menu */
class MenuResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // HPP dan margin hanya untuk Owner (kontrak openapi).
        $owner = (bool) $request->user()?->isOwner();

        return [
            'id' => $this->id,
            'category' => $this->whenLoaded('category', fn () => [
                'id' => $this->category->id,
                'nama_kategori' => $this->category->nama_kategori,
                'jenis' => $this->category->jenis,
            ]),
            'nama_menu' => $this->nama_menu,
            // Alamat relatif: frontend memproksi /storage ke backend (T14).
            'gambar_url' => $this->gambar ? '/storage/'.$this->gambar : null,
            'harga_beli_hpp' => $owner ? (float) $this->harga_beli_hpp : null,
            'harga_jual' => (float) $this->harga_jual,
            'margin' => $owner ? (float) $this->harga_jual - (float) $this->harga_beli_hpp : null,
            'status_aktif' => (bool) $this->status_aktif,
        ];
    }
}
