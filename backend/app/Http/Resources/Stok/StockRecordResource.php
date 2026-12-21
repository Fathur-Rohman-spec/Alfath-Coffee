<?php

namespace App\Http\Resources\Stok;

use App\Domain\Stok\Models\StockRecord;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin StockRecord */
class StockRecordResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ingredient_id' => $this->ingredient_id,
            // id NULL bila akun sudah dihapus; nama dari salinan (T12).
            'user' => ['id' => $this->user_id, 'nama' => $this->nama_user],
            'waktu_input' => $this->waktu_input?->toIso8601String(),
            'jenis' => $this->jenis,
            'jumlah' => (float) $this->jumlah,
        ];
    }
}
