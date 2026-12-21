<?php

namespace App\Http\Controllers\Nota;

use App\Domain\Order\Models\Order;
use App\Domain\Pengaturan\Services\StoreSettingService;
use App\Http\Controllers\Controller;
use App\Http\Resources\Order\OrderResource;
use App\Http\Resources\StoreSettingResource;
use Illuminate\Http\JsonResponse;

/**
 * Data nota untuk dicetak (FR-08): order milik domain C + pengaturan toko milik A.
 * Dikerjakan SETELAH domain C (modul C1-C3) ter-merge.
 */
class NotaController extends Controller
{
    public function __construct(private readonly StoreSettingService $settings) {}

    public function show(Order $order): JsonResponse
    {
        $order->loadMissing('items');

        return response()->json([
            'data' => [
                'order' => new OrderResource($order),
                'toko' => new StoreSettingResource($this->settings->current()),
            ],
        ]);
    }
}
