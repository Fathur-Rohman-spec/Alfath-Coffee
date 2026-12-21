<?php

namespace App\Domain\Menu\Models;

use Database\Factories\MenuFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Menu extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'menus';

    protected $fillable = [
        'category_id',
        'nama_menu',
        'gambar',
        'harga_beli_hpp',
        'harga_jual',
        'status_aktif',
    ];

    protected function casts(): array
    {
        return [
            'harga_beli_hpp' => 'decimal:2',
            'harga_jual' => 'decimal:2',
            'status_aktif' => 'boolean',
        ];
    }

    protected static function newFactory(): MenuFactory
    {
        return MenuFactory::new();
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MenuCategory::class, 'category_id');
    }
}
