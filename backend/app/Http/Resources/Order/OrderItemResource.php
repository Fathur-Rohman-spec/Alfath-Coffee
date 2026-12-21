<?php

namespace App\Http\Resources\Order;

use App\Domain\Order\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin OrderItem */
class OrderItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $owner = (bool) $request->user()?->isOwner();

        return [
            'id' => $this->id,
            'menu_id' => $this->menu_id,
            'nama_menu' => $this->nama_menu,
            'jumlah' => $this->jumlah,
            'harga_jual_satuan' => (float) $this->harga_jual_satuan,

            // HPP hanya untuk Owner.
            'hpp_satuan' => $owner ? (float) $this->hpp_satuan : null,

            'subtotal_item' => (float) $this->subtotal_item,
            'tingkat_gula' => $this->tingkat_gula,
            'tingkat_es' => $this->tingkat_es,
            'jumlah_shot' => $this->jumlah_shot,
            'catatan_tambahan' => $this->catatan_tambahan,
        ];
    }
}
