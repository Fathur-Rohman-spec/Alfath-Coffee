<?php

namespace App\Domain\Stok\Services;

use App\Domain\Stok\Models\Ingredient;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class IngredientService
{
    private const DISK = 'public';

    private const FOLDER = 'bahan';

    public function __construct(private readonly StockService $stok) {}

    /**
     * @param  array{q?: string|null}  $filter
     */
    public function paginate(array $filter, int $perPage = 15): LengthAwarePaginator
    {
        return Ingredient::query()
            ->with('latestRecord')
            ->when($filter['q'] ?? null, fn ($q, $kata) => $q->where('nama_bahan', 'like', "%{$kata}%"))
            ->orderBy('nama_bahan')
            ->paginate($perPage);
    }

    /**
     * Tambah bahan. $stokAwal (opsional) dicatat sebagai entri opening pertama oleh $petugas.
     *
     * @param  array<string, mixed>  $data  kolom yang sudah divalidasi (tanpa berkas dan stok awal)
     */
    public function buat(User $petugas, array $data, ?UploadedFile $gambar, ?float $stokAwal): Ingredient
    {
        return DB::transaction(function () use ($petugas, $data, $gambar, $stokAwal) {
            if ($gambar) {
                $data['gambar'] = $gambar->store(self::FOLDER, self::DISK);
            }

            $bahan = Ingredient::create($data);

            if ($stokAwal !== null) {
                $this->stok->catat($petugas, $bahan->id, 'opening', $stokAwal);
            }

            return $bahan->load('latestRecord');
        });
    }

    /**
     * Ubah data bahan. Jumlah stok tidak diubah di sini, hanya lewat catatan stok.
     *
     * @param  array<string, mixed>  $data
     */
    public function ubah(Ingredient $bahan, array $data, ?UploadedFile $gambar): Ingredient
    {
        if ($gambar) {
            $this->hapusBerkas($bahan->gambar);
            $data['gambar'] = $gambar->store(self::FOLDER, self::DISK);
        }

        $bahan->update($data);

        return $bahan->refresh()->load('latestRecord');
    }

    /** Soft delete (keputusan T8): baris dan riwayat stok tetap ada. */
    public function hapus(Ingredient $bahan): void
    {
        $bahan->delete();
    }

    private function hapusBerkas(?string $path): void
    {
        if ($path) {
            Storage::disk(self::DISK)->delete($path);
        }
    }
}
