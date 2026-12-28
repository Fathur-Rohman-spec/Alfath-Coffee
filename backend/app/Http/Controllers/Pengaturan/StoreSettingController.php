<?php

namespace App\Http\Controllers\Pengaturan;

use App\Domain\Pengaturan\Services\StoreSettingService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pengaturan\UpdateStoreSettingRequest;
use App\Http\Resources\StoreSettingResource;
use Illuminate\Http\JsonResponse;

class StoreSettingController extends Controller
{
    public function __construct(private readonly StoreSettingService $settings) {}

    public function show(): StoreSettingResource
    {
        return new StoreSettingResource($this->settings->current());
    }

    /** Branding yang aman dibaca sebelum login untuk halaman autentikasi. */
    public function branding(): JsonResponse
    {
        $setting = $this->settings->current();

        return response()->json([
            'data' => [
                'nama_toko' => $setting->nama_toko,
                'logo_url' => $setting->logo ? '/storage/'.$setting->logo : null,
            ],
        ]);
    }

    public function update(UpdateStoreSettingRequest $request): StoreSettingResource
    {
        $teks = collect($request->validated())->except(['logo', 'qris_gambar'])->all();

        $setting = $this->settings->update(
            $request->user(),
            $teks,
            $request->file('logo'),
            $request->file('qris_gambar'),
        );

        return new StoreSettingResource($setting);
    }
}
