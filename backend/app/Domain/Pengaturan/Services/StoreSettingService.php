<?php

namespace App\Domain\Pengaturan\Services;

use App\Domain\Pengaturan\Models\StoreSetting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class StoreSettingService
{
    private const DISK = 'public';

    private const FOLDER = 'toko';

    /** Baris pengaturan satu-satunya; dibuat dengan nilai bawaan bila belum ada. */
    public function current(): StoreSetting
    {
        $setting = StoreSetting::query()->firstOrCreate([], [
            'teks_ucapan' => 'Terima kasih sudah berkunjung!',
        ]);

        if ($setting->wasRecentlyCreated) {
            // Muat ulang agar nilai bawaan dari database (mis. nama_toko) ikut terisi.
            $setting->refresh();
            // Agar resource dibalas 200, bukan 201 (baris dibuat diam-diam, bukan oleh klien).
            $setting->wasRecentlyCreated = false;
        }

        return $setting;
    }

    /**
     * @param  array<string, mixed>  $data  kolom teks yang sudah divalidasi
     */
    public function update(User $actor, array $data, ?UploadedFile $logo, ?UploadedFile $qris): StoreSetting
    {
        $setting = $this->current();

        $data['owner_id'] = $actor->id;

        if ($logo) {
            $this->hapusBerkas($setting->logo);
            $data['logo'] = $logo->store(self::FOLDER, self::DISK);
        }

        if ($qris) {
            $this->hapusBerkas($setting->qris_gambar);
            $data['qris_gambar'] = $qris->store(self::FOLDER, self::DISK);
        }

        $setting->update($data);

        return $setting->refresh();
    }

    private function hapusBerkas(?string $path): void
    {
        if ($path) {
            Storage::disk(self::DISK)->delete($path);
        }
    }
}
