<?php

namespace App\Domain\Menu\Services;

use App\Domain\Menu\Models\MenuCategory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MenuCategoryService
{
    /**
     * Semua kategori beserta jumlah menunya, urut nama.
     *
     * @return Collection<int, MenuCategory>
     */
    public function daftar(): Collection
    {
        return MenuCategory::query()
            ->withCount(['menus' => fn ($q) => $q->withTrashed()])
            ->orderBy('nama_kategori')
            ->get();
    }

    public function tambah(string $nama): MenuCategory
    {
        return MenuCategory::create([
            'nama_kategori' => $nama,
            'jenis' => MenuCategory::LAINNYA,
        ])->loadCount(['menus' => fn ($q) => $q->withTrashed()]);
    }

    public function ubah(MenuCategory $kategori, string $nama): MenuCategory
    {
        $kategori->update(['nama_kategori' => $nama]);

        return $kategori->loadCount(['menus' => fn ($q) => $q->withTrashed()]);
    }

    /**
     * Hapus hanya bila tidak dipakai menu mana pun (FR-14, keputusan T24).
     * Lapisan kedua: FK restrict di database menolak bila ada yang lolos.
     *
     * @throws ValidationException
     */
    public function hapus(MenuCategory $kategori): void
    {
        DB::transaction(function () use ($kategori) {
            if ($kategori->bawaan()) {
                throw ValidationException::withMessages([
                    'nama_kategori' => 'Kategori bawaan tidak dapat dihapus.',
                ]);
            }

            // hitungJumlahMenu() (class diagram): syarat hapus adalah hasilnya 0.
            $jumlah = $kategori->hitungJumlahMenu();

            if ($jumlah > 0) {
                throw ValidationException::withMessages([
                    'nama_kategori' => "Kategori masih dipakai {$jumlah} menu.",
                ]);
            }

            $kategori->delete();
        });
    }
}
