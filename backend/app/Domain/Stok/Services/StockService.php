<?php

namespace App\Domain\Stok\Services;

use App\Domain\Stok\Models\Ingredient;
use App\Domain\Stok\Models\StockRecord;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Catatan stok manual (keputusan T6): opening saat toko buka, closing saat hendak tutup.
 * Stok tidak berkurang otomatis oleh order. Stok terakhir sebuah bahan = catatan terbarunya.
 */
class StockService
{
    /** Catat satu bahan. */
    public function catat(User $petugas, int $ingredientId, string $jenis, float|int|string $jumlah): StockRecord
    {
        return StockRecord::create([
            'ingredient_id' => $ingredientId,
            'user_id' => $petugas->id,
            'nama_user' => $petugas->nama,        // salinan nama (keputusan T12)
            'jenis' => $jenis,
            'jumlah' => $jumlah,
            'waktu_input' => now(),
        ]);
    }

    /**
     * Catat banyak bahan sekaligus dengan satu jenis dan satu waktu. Atomik: gagal satu, gagal semua.
     *
     * @param  list<array{ingredient_id: int|string, jumlah: float|int|string}>  $items
     * @return list<StockRecord>
     */
    public function catatBatch(User $petugas, string $jenis, array $items): array
    {
        return DB::transaction(function () use ($petugas, $jenis, $items) {
            $waktu = now();
            $hasil = [];

            foreach ($items as $item) {
                $hasil[] = StockRecord::create([
                    'ingredient_id' => (int) $item['ingredient_id'],
                    'user_id' => $petugas->id,
                    'nama_user' => $petugas->nama,
                    'jenis' => $jenis,
                    'jumlah' => $item['jumlah'],
                    'waktu_input' => $waktu,
                ]);
            }

            return $hasil;
        });
    }

    /**
     * Riwayat input stok, terbaru dulu.
     *
     * @param  array{ingredient_id?: int|string|null, tanggal?: string|null}  $filter
     */
    public function riwayat(array $filter, int $perPage = 15): LengthAwarePaginator
    {
        return StockRecord::query()
            ->when($filter['ingredient_id'] ?? null, fn ($q, $id) => $q->where('ingredient_id', $id))
            ->when($filter['tanggal'] ?? null, fn ($q, $tgl) => $q->whereDate('waktu_input', $tgl))
            ->orderByDesc('waktu_input')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    /** Bahan menipis (stok terakhir <= stok minimum), urut nama. */
    public function menipis(): Collection
    {
        return Ingredient::query()
            ->with('latestRecord')
            ->orderBy('nama_bahan')
            ->get()
            ->filter(fn (Ingredient $b) => $b->menipis())
            ->values();
    }

    public function jumlahMenipis(): int
    {
        return $this->menipis()->count();
    }

    /**
     * Kartu Kelola Stok: total bahan, stok aman, stok menipis (aman = total - menipis).
     *
     * @return array{total_bahan: int, stok_aman: int, stok_menipis: int}
     */
    public function ringkasan(): array
    {
        $total = Ingredient::query()->count();
        $menipis = $this->jumlahMenipis();

        return [
            'total_bahan' => $total,
            'stok_aman' => $total - $menipis,
            'stok_menipis' => $menipis,
        ];
    }
}
