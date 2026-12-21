<?php

namespace App\Http\Resources\Order;

use App\Domain\Order\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Order */
class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $owner = (bool) $request->user()?->isOwner();
        $adaItem = $this->relationLoaded('items');

        return [
            'id' => $this->id,
            'nomor_order' => $this->nomor_order,

            // ID NULL bila akun kasir sudah dihapus.
            'kasir' => [
                'id' => $this->kasir_id,
                'nama' => $this->nama_kasir,
            ],

            'nama_pelanggan' => $this->nama_pelanggan,
            'catatan' => $this->catatan,
            'tipe_order' => $this->tipe_order,
            'items' => OrderItemResource::collection($this->whenLoaded('items')),

            'subtotal' => (float) $this->subtotal,
            'diskon' => (float) $this->diskon,
            'total_bayar' => (float) $this->total_bayar,
            'metode_pembayaran' => $this->metode_pembayaran,
            'jumlah_dibayar' => (float) $this->jumlah_dibayar,
            'kembalian' => (float) $this->kembalian,

            // HPP dan laba hanya boleh dilihat Owner.
            'total_hpp' => $owner && $adaItem ? $this->totalHpp() : null,
            'laba' => $owner && $adaItem ? $this->laba() : null,

            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
