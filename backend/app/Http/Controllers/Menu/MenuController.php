<?php

namespace App\Http\Controllers\Menu;

use App\Domain\Menu\Models\Menu;
use App\Domain\Menu\Services\MenuService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Menu\MenuRequest;
use App\Http\Resources\Menu\MenuResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class MenuController extends Controller
{
    public function __construct(private readonly MenuService $menu) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        // Query string mengirim "true"/"false"; aturan boolean Laravel hanya menerima true/false/1/0.
        if ($request->has('aktif')) {
            $request->merge(['aktif' => filter_var($request->query('aktif'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE)]);
        }

        $filter = $request->validate([
            'category_id' => ['nullable', 'integer'],
            'aktif' => ['nullable', 'boolean'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        return MenuResource::collection($this->menu->paginate($filter));
    }

    public function store(MenuRequest $request): MenuResource
    {
        $menu = $this->menu->buat(
            collect($request->validated())->except('gambar')->all(),
            $request->file('gambar'),
        );

        return new MenuResource($menu);
    }

    public function show(Menu $menu): MenuResource
    {
        return new MenuResource($menu->load('category'));
    }

    public function update(MenuRequest $request, Menu $menu): MenuResource
    {
        $menu = $this->menu->ubah(
            $menu,
            collect($request->validated())->except('gambar')->all(),
            $request->file('gambar'),
        );

        return new MenuResource($menu);
    }

    public function status(Request $request, Menu $menu): MenuResource
    {
        $data = $request->validate(['status_aktif' => ['required', 'boolean']]);

        return new MenuResource($this->menu->setStatus($menu, (bool) $data['status_aktif']));
    }

    public function destroy(Menu $menu): Response
    {
        $this->menu->hapus($menu);

        return response()->noContent();
    }
}
