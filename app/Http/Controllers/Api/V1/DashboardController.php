<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\Sales\OrderResource;
use App\Http\Resources\Api\V1\Stock\StockMovementResource;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $startOfMonth = now()->startOfMonth();

        $ordersByStatus = Order::query()
            ->select('status')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $sales = Order::query()
            ->join('currencies', 'orders.currency_id', '=', 'currencies.id')
            ->whereBetween('orders.created_at', [
                $startOfMonth,
                $startOfMonth->copy()->endOfMonth(),
            ])
            ->whereIn('orders.status', [
                OrderStatus::Confirmed->value,
                OrderStatus::Shipped->value,
            ])
            ->select([
                'currencies.id as currency_id',
                'currencies.code as currency_code',
                'currencies.symbol as currency_symbol',
                'currencies.decimal_places as currency_decimal_places',
            ])
            ->selectRaw('SUM(orders.total_amount) as total_amount')
            ->groupBy(
                'currencies.id',
                'currencies.code',
                'currencies.symbol',
                'currencies.decimal_places',
            )
            ->orderBy('currencies.code')
            ->get();

        $latestOrders = Order::query()
            ->with([
                'customer:id,name',
                'currency:id,code,symbol,decimal_places',
                'warehouse:id,code,name',
                'user:id,name',
                'items:id,order_id,product_id,quantity,unit_price,total_price',
                'items.product:id,sku,name,unit_id',
                'items.product.unit:id,code,decimal_places',
            ])
            ->latest()
            ->latest('id')
            ->limit(5)
            ->get();

        $latestMovements = StockMovement::query()
            ->with([
                'product:id,sku,name,unit_id',
                'product.unit:id,code,decimal_places',
                'fromWarehouse:id,code,name',
                'toWarehouse:id,code,name',
                'user:id,name',
            ])
            ->latest()
            ->latest('id')
            ->limit(5)
            ->get();

        return response()->json([
            'data' => [
                'counts' => [
                    'products'   => Product::query()->count(),
                    'customers'  => Customer::query()->count(),
                    'warehouses' => Warehouse::query()->count(),
                    'orders'     => Order::query()->count(),
                ],

                'orders_by_status' => collect(OrderStatus::cases())
                    ->mapWithKeys(fn(OrderStatus $status) => [
                        $status->value => (int)$ordersByStatus->get($status->value, 0),
                    ]),

                'sales' => $sales,

                'latest_orders' => OrderResource::collection($latestOrders)
                    ->resolve($request),

                'latest_stock_movements' => StockMovementResource::collection($latestMovements)
                    ->resolve($request),
            ],
        ]);
    }
}
