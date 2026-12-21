<?php

namespace App\Http\Controllers\Pengaturan;

use App\Domain\Pengaturan\Services\StoreSettingService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pengaturan\UpdateStoreSettingRequest;
use App\Http\Resources\StoreSettingResource;

class StoreSettingController extends Controller
{
    public function __construct(private readonly StoreSettingService $settings) {}

    public function show(): StoreSettingResource
    {
        return new StoreSettingResource($this->settings->current());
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
