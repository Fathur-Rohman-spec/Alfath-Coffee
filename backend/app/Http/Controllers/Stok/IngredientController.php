<?php

namespace App\Http\Controllers\Stok;

use App\Domain\Stok\Models\Ingredient;
use App\Domain\Stok\Services\IngredientService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Stok\IngredientRequest;
use App\Http\Resources\Stok\IngredientResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class IngredientController extends Controller
{
    public function __construct(private readonly IngredientService $bahan) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $filter = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        return IngredientResource::collection(
            $this->bahan->paginate($filter, (int) ($filter['per_page'] ?? 15)),
        );
    }

    public function show(Ingredient $ingredient): IngredientResource
    {
        return new IngredientResource($ingredient->load('latestRecord'));
    }

    public function store(IngredientRequest $request): JsonResponse
    {
        $data = $request->validated();

        $bahan = $this->bahan->buat(
            $request->user(),
            collect($data)->except(['gambar', 'stok_awal'])->all(),
            $request->file('gambar'),
            isset($data['stok_awal']) ? (float) $data['stok_awal'] : null,
        );

        return (new IngredientResource($bahan))->response()->setStatusCode(201);
    }

    public function update(IngredientRequest $request, Ingredient $ingredient): IngredientResource
    {
        $bahan = $this->bahan->ubah(
            $ingredient,
            collect($request->validated())->except(['gambar', 'stok_awal'])->all(),
            $request->file('gambar'),
        );

        return new IngredientResource($bahan);
    }

    public function destroy(Ingredient $ingredient): Response
    {
        $this->bahan->hapus($ingredient);

        return response()->noContent();
    }
}
