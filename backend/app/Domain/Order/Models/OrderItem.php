<?php

namespace App\Domain\Order\Models;

use App\Domain\Menu\Models\Menu;
use Database\Factories\OrderItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    use HasFactory;

    protected $table = 'order_items';

    protected $fillable = [
        'order_id',
        'menu_id',
        'nama_menu',
        'jumlah',
        'harga_jual_satuan',
        'hpp_satuan',
        'subtotal_item',
        'tingkat_gula',
        'tingkat_es',
        'jumlah_shot',
        'catatan_tambahan',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'harga_jual_satuan' => 'decimal:2',
            'hpp_satuan' => 'decimal:2',
            'subtotal_item' => 'decimal:2',
            'jumlah_shot' => 'integer',
        ];
    }

    protected static function newFactory(): OrderItemFactory
    {
        return OrderItemFactory::new();
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** Menu asal (bisa sudah soft delete; riwayat memakai snapshot kolom di atas). */
    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class)->withTrashed();
    }
}
