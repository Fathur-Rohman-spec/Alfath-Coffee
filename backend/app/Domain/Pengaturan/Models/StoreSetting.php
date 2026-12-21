<?php

namespace App\Domain\Pengaturan\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pengaturan toko/nota. Tabel ini hanya berisi satu baris.
 */
class StoreSetting extends Model
{
    protected $table = 'store_settings';

    protected $fillable = [
        'owner_id',
        'nama_toko',
        'alamat',
        'kontak',
        'nama_wifi',
        'sandi_wifi',
        'teks_ucapan',
        'informasi_tambahan',
        'logo',
        'qris_gambar',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }
}
