<?php

namespace App\Domain\Menu\Models;

use Database\Factories\MenuCategoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MenuCategory extends Model
{
    use HasFactory;

    public const KOPI = 'kopi';

    public const NON_KOPI = 'non_kopi';

    public const LAINNYA = 'lainnya';

    protected $table = 'menu_categories';

    protected $fillable = ['nama_kategori', 'jenis'];

    protected static function newFactory(): MenuCategoryFactory
    {
        return MenuCategoryFactory::new();
    }

    /** Kategori bawaan (Coffee dan Non-Coffee) tidak boleh dihapus. */
    public function bawaan(): bool
    {
        return $this->jenis !== self::LAINNYA;
    }

    /** Dialog Atur: Sugar dan Ice hanya untuk kopi dan non-kopi. */
    public function pakaiGulaEs(): bool
    {
        return $this->jenis !== self::LAINNYA;
    }

    /** Dialog Atur: Shot hanya untuk kopi. */
    public function pakaiShot(): bool
    {
        return $this->jenis === self::KOPI;
    }

    public function menus(): HasMany
    {
        return $this->hasMany(Menu::class, 'category_id');
    }

    /**
     * Jumlah menu yang memakai kategori ini. Menu yang di-soft-delete tetap dihitung
     * karena barisnya masih ada dan masih menahan kategori (FK restrict).
     */
    public function hitungJumlahMenu(): int
    {
        return $this->menus()->withTrashed()->count();
    }
}
