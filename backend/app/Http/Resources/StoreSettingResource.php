<?php

namespace App\Http\Resources;

use App\Domain\Pengaturan\Models\StoreSetting;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin StoreSetting */
class StoreSettingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'nama_toko' => $this->nama_toko,
            'alamat' => $this->alamat,
            'kontak' => $this->kontak,
            'nama_wifi' => $this->nama_wifi,
            'sandi_wifi' => $this->sandi_wifi,
            'teks_ucapan' => $this->teks_ucapan,
            'informasi_tambahan' => $this->informasi_tambahan,
            'lebar_nota_mm' => 58, // tetap (keputusan T10)
            // Alamat relatif: frontend memproksi /storage ke backend (hosting-agnostik, T14).
            'logo_url' => $this->logo ? '/storage/'.$this->logo : null,
            'qris_gambar_url' => $this->qris_gambar ? '/storage/'.$this->qris_gambar : null,
        ];
    }
}
