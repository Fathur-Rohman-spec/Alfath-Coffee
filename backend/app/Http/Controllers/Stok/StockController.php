<?php

namespace App\Http\Controllers\Stok;

use App\Domain\Stok\Services\StockService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Stok\StockBatchRequest;
use App\Http\Requests\Stok\StockRecordRequest;
use App\Http\Resources\Stok\IngredientResource;
use App\Http\Resources\Stok\StockRecordResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class StockController extends Controller
{
    public function __construct(private readonly StockService $stok) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $filter = $request->validate([
            'ingredient_id' => ['nullable', 'integer'],
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
        ]);

        return StockRecordResource::collection($this->stok->riwayat($filter));
    }

    public function store(StockRecordRequest $request): JsonResponse
    {
        $data = $request->validated();
        $catatan = $this->stok->catat($request->user(), (int) $data['ingredient_id'], $data['jenis'], $data['jumlah']);

        return (new StockRecordResource($catatan))->response()->setStatusCode(201);
    }

    public function batch(StockBatchRequest $request): JsonResponse
    {
        $data = $request->validated();
        $hasil = $this->stok->catatBatch($request->user(), $data['jenis'], $data['items']);

        return StockRecordResource::collection(collect($hasil))->response()->setStatusCode(201);
    }

    public function alerts(): AnonymousResourceCollection
    {
        return IngredientResource::collection($this->stok->menipis());
    }

    public function summary(): JsonResponse
    {
        return response()->json(['data' => $this->stok->ringkasan()]);
    }
}
