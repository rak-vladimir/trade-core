<?php

namespace App\Http\Controllers\Api\V1\Stock;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\Stock\ProductStockBalanceResource;
use App\Models\Product;
use App\Models\Stock;

class ProductStockBalanceController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Product $product): ProductStockBalanceResource
    {
        $stocks = Stock::query()
            ->with('warehouse:id,code,name')
            ->where('product_id', $product->id)
            ->orderBy('warehouse_id')
            ->get();

        $totalQuantity = $stocks->reduce(
            fn(string $total, Stock $stock): string => bcadd($total, $stock->quantity, 4),
            '0.0000',
        );

        return new ProductStockBalanceResource([
            'product_id'     => $product->id,
            'total_quantity' => $totalQuantity,
            'warehouses'     => $stocks,
        ]);
    }
}
