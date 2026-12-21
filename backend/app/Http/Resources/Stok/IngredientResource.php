<?php

namespace App\Http\Resources\Stok;

use App\Domain\Stok\Models\Ingredient;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Ingredient */
class IngredientResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $catatan = $this->latestRecord;

        return [
            'id' => $this->id,
            'nama_bahan' => $this->nama_bahan,
            'satuan' => $this->satuan,
            'stok_minimum' => (float) $this->stok_minimum,
            'stok_terakhir' => $this->stokTerakhir(),
            'update_terakhir' => $catatan?->waktu_input?->toIso8601String(),
            'menipis' => $this->menipis(),
            // Alamat relatif: frontend memproksi /storage ke backend (T14).
            'gambar_url' => $this->gambar ? '/storage/'.$this->gambar : null,
        ];
    }
}
