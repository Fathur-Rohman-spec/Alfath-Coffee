<?php

namespace App\Domain\Order\Models;

use App\Models\User;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Order yang sudah dibayar. Tidak ada status, ubah, atau hapus (keputusan T3).
 */
class Order extends Model
{
    use HasFactory;

    protected $table = 'orders';

    protected $fillable = [
        'nomor_order',
        'kasir_id',
        'idempotency_key',
        'nama_kasir',
        'nama_pelanggan',
        'catatan',
        'tipe_order',
        'subtotal',
        'diskon',
        'total_bayar',
        'metode_pembayaran',
        'jumlah_dibayar',
        'kembalian',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'diskon' => 'decimal:2',
            'total_bayar' => 'decimal:2',
            'jumlah_dibayar' => 'decimal:2',
            'kembalian' => 'decimal:2',
        ];
    }

    protected static function newFactory(): OrderFactory
    {
        return OrderFactory::new();
    }

    public function kasir(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kasir_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }

    /** Jumlah HPP semua item (hpp_satuan x jumlah), dalam rupiah. Item harus sudah dimuat. */
    public function totalHpp(): float
    {
        $sen = 0;
        foreach ($this->items as $item) {
            $sen += (int) round((float) $item->hpp_satuan * 100) * $item->jumlah;
        }

        return $sen / 100;
    }

    /** Laba bersih order = subtotal - diskon - total HPP (keputusan T9). */
    public function laba(): float
    {
        return (float) $this->subtotal - (float) $this->diskon - $this->totalHpp();
    }
}
