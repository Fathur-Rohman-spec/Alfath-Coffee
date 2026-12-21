<?php

namespace App\Domain\Stok\Models;

use App\Models\User;
use Database\Factories\StockRecordFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockRecord extends Model
{
    use HasFactory;

    protected $table = 'stock_records';

    protected $fillable = ['ingredient_id', 'user_id', 'nama_user', 'jenis', 'jumlah', 'waktu_input'];

    protected function casts(): array
    {
        return [
            'jumlah' => 'decimal:2',
            'waktu_input' => 'datetime',
        ];
    }

    protected static function newFactory(): StockRecordFactory
    {
        return StockRecordFactory::new();
    }

    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class, 'ingredient_id')->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
