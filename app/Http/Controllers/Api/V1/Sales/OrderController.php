<?php

namespace App\Http\Controllers\Api\V1\Sales;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Sales\IndexOrderRequest;
use App\Http\Requests\Api\V1\Sales\StoreOrderRequest;
use App\Http\Resources\Api\V1\Sales\OrderResource;
use App\Models\Order;
use App\Services\IndexQueryService;
use App\Services\Sales\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OrderController extends Controller
{
    public function __construct(readonly private OrderService $orderService) {}

    public function index(IndexOrderRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();

        $query = Order::query()
            ->with([
                'customer:id,name',
                'currency:id,code,symbol,decimal_places',
                'warehouse:id,code,name',
                'user:id,name',
                'items:id,order_id,product_id,quantity,unit_price,total_price',
                'items.product:id,sku,name,unit_id',
                'items.product.unit:id,code,decimal_places',
            ])
            ->when(
                isset($filters['customer_id']),
                fn($query) => $query->where('customer_id', $filters['customer_id'])
            )
            ->when(
                isset($filters['warehouse_id']),
                fn($query) => $query->where('warehouse_id', $filters['warehouse_id'])
            )
            ->when(
                isset($filters['status']),
                fn($query) => $query->where('status', $filters['status'])
            )
            ->when(
                isset($filters['date_from']),
                fn($query) => $query->whereDate('created_at', '>=', $filters['date_from'])
            )
            ->when(
                isset($filters['date_to']),
                fn($query) => $query->whereDate('created_at', '<=', $filters['date_to'])
            );

        $orders = IndexQueryService::for($query, $filters)
            ->search('number')
            ->sort(['number', 'status', 'total_amount', 'created_at'])
            ->paginate();

        return OrderResource::collection($orders);
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $order = $this->orderService->create(
            $request->validated(),
            (int)$request->user()->id,
        );

        return new OrderResource($order)
            ->response()
            ->setStatusCode(201);
    }

    public function show(Order $order): OrderResource
    {
        return new OrderResource(
            $order->load([
                'customer:id,name',
                'currency:id,code,symbol,decimal_places',
                'warehouse:id,code,name',
                'user:id,name',
                'items:id,order_id,product_id,quantity,unit_price,total_price',
                'items.product:id,sku,name,unit_id',
                'items.product.unit:id,code,decimal_places',
            ])
        );
    }

    public function confirm(Order $order): OrderResource
    {
        return new OrderResource(
            $this->orderService->confirm($order)
        );
    }

    public function ship(Order $order, Request $request): OrderResource
    {
        return new OrderResource(
            $this->orderService->ship($order, (int)$request->user()->id)
        );
    }

    public function cancel(Order $order): OrderResource
    {
        return new OrderResource(
            $this->orderService->cancel($order)
        );
    }
}
