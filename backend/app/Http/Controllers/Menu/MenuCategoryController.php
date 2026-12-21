<?php

namespace App\Http\Controllers\Menu;

use App\Domain\Menu\Models\MenuCategory;
use App\Domain\Menu\Services\MenuCategoryService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Menu\MenuCategoryRequest;
use App\Http\Resources\Menu\MenuCategoryResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class MenuCategoryController extends Controller
{
    public function __construct(private readonly MenuCategoryService $kategori) {}

    public function index(): AnonymousResourceCollection
    {
        return MenuCategoryResource::collection($this->kategori->daftar());
    }

    public function store(MenuCategoryRequest $request): MenuCategoryResource
    {
        return new MenuCategoryResource($this->kategori->tambah($request->validated('nama_kategori')));
    }

    public function update(MenuCategoryRequest $request, MenuCategory $kategori): MenuCategoryResource
    {
        return new MenuCategoryResource($this->kategori->ubah($kategori, $request->validated('nama_kategori')));
    }

    public function destroy(MenuCategory $kategori): Response
    {
        $this->kategori->hapus($kategori);

        return response()->noContent();
    }
}
