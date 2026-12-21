<?php

namespace App\Http\Controllers\Order;

use App\Domain\Order\Models\Order;
use App\Domain\Order\Services\OrderService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Order\OrderRequest;
use App\Http\Resources\Order\OrderResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $order) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $filter = $request->validate([
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'kasir_id' => ['nullable', 'integer'],
        ]);

        return OrderResource::collection($this->order->paginate($filter));
    }

    public function store(OrderRequest $request): JsonResponse
    {
        $order = $this->order->simpan(
            $request->user(),
            $request->validated(),
            $request->header('Idempotency-Key'),
        );

        return (new OrderResource($order))->response()->setStatusCode(201);
    }

    public function show(Order $order): OrderResource
    {
        return new OrderResource($order->load('items'));
    }
}
