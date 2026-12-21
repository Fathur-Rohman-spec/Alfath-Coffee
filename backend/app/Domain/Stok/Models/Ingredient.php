<?php

namespace App\Domain\Stok\Models;

use Database\Factories\IngredientFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Bahan baku. Hapus = soft delete (keputusan T8). Stok terakhir diambil dari catatan terbaru,
 * tidak disimpan di tabel ini (keputusan T6: stok diisi manual, tidak terpotong order).
 */
class Ingredient extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'ingredients';

    protected $fillable = ['nama_bahan', 'satuan', 'stok_minimum', 'gambar'];

    protected function casts(): array
    {
        return ['stok_minimum' => 'decimal:2'];
    }

    protected static function newFactory(): IngredientFactory
    {
        return IngredientFactory::new();
    }

    public function records(): HasMany
    {
        return $this->hasMany(StockRecord::class, 'ingredient_id');
    }

    /** Catatan stok terbaru: waktu terbesar, bila sama maka id terbesar. */
    public function latestRecord(): HasOne
    {
        return $this->hasOne(StockRecord::class, 'ingredient_id')
            ->ofMany(['waktu_input' => 'max', 'id' => 'max']);
    }

    /** Stok terakhir atau null bila belum pernah dicatat. Relasi latestRecord harus sudah dimuat. */
    public function stokTerakhir(): ?float
    {
        $catatan = $this->latestRecord;

        return $catatan ? (float) $catatan->jumlah : null;
    }

    /** Menipis = stok terakhir <= stok minimum (keputusan T16). Bahan tanpa catatan belum dinilai. */
    public function menipis(): bool
    {
        $stok = $this->stokTerakhir();

        return $stok !== null && $stok <= (float) $this->stok_minimum;
    }
}
