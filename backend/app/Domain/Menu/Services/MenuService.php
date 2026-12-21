<?php

namespace App\Domain\Menu\Services;

use App\Domain\Menu\Models\Menu;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;

class MenuService
{
    private const DISK = 'public';

    private const FOLDER = 'menu';

    /**
     * @param  array{category_id?: int|string|null, aktif?: bool|null, q?: string|null}  $filter
     */
    public function paginate(array $filter, int $perPage = 15): LengthAwarePaginator
    {
        return Menu::query()
            ->with('category')
            ->when($filter['category_id'] ?? null, fn ($q, $id) => $q->where('category_id', $id))
            ->when(isset($filter['aktif']), fn ($q) => $q->where('status_aktif', (bool) $filter['aktif']))
            ->when($filter['q'] ?? null, fn ($q, $kata) => $q->where('nama_menu', 'like', "%{$kata}%"))
            ->orderBy('nama_menu')
            ->paginate($perPage);
    }

    /**
     * @param  array<string, mixed>  $data  kolom yang sudah divalidasi (tanpa berkas)
     */
    public function buat(array $data, ?UploadedFile $gambar): Menu
    {
        if ($gambar) {
            $data['gambar'] = $gambar->store(self::FOLDER, self::DISK);
        }

        return Menu::create($data)->refresh()->load('category');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function ubah(Menu $menu, array $data, ?UploadedFile $gambar): Menu
    {
        if ($gambar) {
            $this->hapusBerkas($menu->gambar);
            $data['gambar'] = $gambar->store(self::FOLDER, self::DISK);
        }

        $menu->update($data);

        return $menu->refresh()->load('category');
    }

    public function setStatus(Menu $menu, bool $aktif): Menu
    {
        $menu->update(['status_aktif' => $aktif]);

        return $menu->refresh()->load('category');
    }

    /**
     * Soft delete (keputusan T5). Baris dan berkas gambar dibiarkan agar riwayat order tetap utuh.
     */
    public function hapus(Menu $menu): void
    {
        $menu->delete();
    }

    private function hapusBerkas(?string $path): void
    {
        if ($path) {
            Storage::disk(self::DISK)->delete($path);
        }
    }
}
