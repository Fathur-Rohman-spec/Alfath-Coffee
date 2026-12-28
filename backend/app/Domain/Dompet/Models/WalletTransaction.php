<?php

namespace App\Domain\Dompet\Models;

use Illuminate\Database\Eloquent\Model;

class WalletTransaction extends Model
{
    protected $fillable = [
        'user_id', 'idempotency_key', 'jenis', 'nominal', 'keterangan', 'waktu_transaksi',
    ];

    protected function casts(): array
    {
        return ['waktu_transaksi' => 'datetime', 'nominal' => 'integer'];
    }
}
