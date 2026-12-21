<?php

namespace App\Services\Sales;

use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Warehouse;
use App\Rules\PositiveQuantity;
use App\Rules\QuantityDecimalPlaces;
use App\Services\Inventory\StockMovementService;
use App\Services\Inventory\StockReservationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

readonly class OrderService
{
    public function __construct(
        private StockMovementService    $stockMovementService,
        private StockReservationService $stockReservationService,
    ) {}

    public function create(array $data, int $userId): Order
    {
        return DB::transaction(function () use ($data, $userId) {
            $customer = Customer::query()
                ->whereKey($data['customer_id'])
                ->lockForUpdate()
                ->first();

            if (!$customer || !$customer->is_active) {
                throw ValidationException::withMessages([
                    'customer_id' => 'The selected customer is unavailable.',
                ]);
            }

            $productIds = collect($data['items'])
                ->pluck('product_id')
                ->map(fn($id) => (int)$id)
                ->all();

            $products = Product::query()
                ->with('unit:id,decimal_places')
                ->whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($products->count() !== count($productIds)) {
                throw ValidationException::withMessages([
                    'items' => 'Some products are unavailable.',
                ]);
            }

            foreach ($products as $product) {
                if (!$product->is_active || $product->trashed()) {
                    throw ValidationException::withMessages([
                        'items' => "Product ID {$product->id} is unavailable.",
                    ]);
                }
            }

            $currencyIds = $products->pluck('currency_id')->unique();

            if ($currencyIds->count() !== 1) {
                throw ValidationException::withMessages([
                    'items' => 'All products in an order must use the same currency.',
                ]);
            }

            $warehouse = Warehouse::query()
                ->whereKey($data['warehouse_id'])
                ->lockForUpdate()
                ->first();

            if (!$warehouse || !$warehouse->is_active) {
                throw ValidationException::withMessages([
                    'warehouse_id' => 'The selected warehouse is unavailable.',
                ]);
            }

            $maxAmount = '9999999999999999.9999';
            $orderTotal = '0.0000';
            $orderItems = [];

            foreach ($data['items'] as $index => $item) {
                $productId = (int)$item['product_id'];
                $product = $products->get($productId);
                $quantity = (string)$item['quantity'];

                Validator::make(
                    ['items' => [$index => ['quantity' => $quantity]]],
                    [
                        "items.{$index}.quantity" => [
                            new PositiveQuantity,
                            new QuantityDecimalPlaces($product),
                        ],
                    ],
                )->validate();

                $totalPrice = bcround(
                    bcmul($quantity, $product->price, 8),
                    4,
                );

                if (bccomp($totalPrice, $maxAmount, 4) > 0) {
                    throw ValidationException::withMessages([
                        'items' => "The total price for product ID {$productId} exceeds the supported amount.",
                    ]);
                }

                $orderTotal = bcadd($orderTotal, $totalPrice, 4);

                if (bccomp($orderTotal, $maxAmount, 4) > 0) {
                    throw ValidationException::withMessages([
                        'items' => 'The order total exceeds the supported amount.',
                    ]);
                }

                $orderItems[] = [
                    'product_id'  => $productId,
                    'product'     => $product,
                    'quantity'    => $quantity,
                    'total_price' => $totalPrice,
                ];
            }

            $order = Order::query()->create([
                'number'       => 'ORD-' . now()->format('Ymd') . '-' . Str::upper(Str::random(6)),
                'customer_id'  => $customer->id,
                'currency_id'  => $currencyIds->first(),
                'warehouse_id' => $warehouse->id,
                'user_id'      => $userId,
                'status'       => OrderStatus::Draft,
                'total_amount' => $orderTotal,
                'comment'      => $data['comment'] ?? null,
            ]);

            foreach ($orderItems as $item) {
                $order->items()->create([
                    'product_id'  => $item['product_id'],
                    'quantity'    => $item['quantity'],
                    'unit_price'  => $item['product']->price,
                    'total_price' => $item['total_price'],
                ]);
            }

            return $this->loadOrderRelations($order);
        });
    }

    public function confirm(Order $order): Order
    {
        return DB::transaction(function () use ($order) {
            $order = Order::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            if ($order->status !== OrderStatus::Draft) {
                throw ValidationException::withMessages([
                    'status' => 'This order cannot be confirmed.',
                ]);
            }

            $customer = Customer::query()
                ->whereKey($order->customer_id)
                ->lockForUpdate()
                ->first();

            if (!$customer || !$customer->is_active) {
                throw ValidationException::withMessages([
                    'customer_id' => 'The selected customer is unavailable.',
                ]);
            }

            $items = $order->items()
                ->orderBy('product_id')
                ->get();

            $productIds = $items->pluck('product_id')->all();

            $products = Product::query()
                ->whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($products->count() !== count($productIds)) {
                throw ValidationException::withMessages([
                    'items' => 'Some products are unavailable.',
                ]);
            }

            foreach ($products as $product) {
                if (!$product->is_active || $product->trashed()) {
                    throw ValidationException::withMessages([
                        'items' => "Product ID {$product->id} is unavailable.",
                    ]);
                }
            }

            $warehouse = Warehouse::query()
                ->whereKey($order->warehouse_id)
                ->lockForUpdate()
                ->first();

            if (!$warehouse || !$warehouse->is_active) {
                throw ValidationException::withMessages([
                    'warehouse_id' => 'The selected warehouse is unavailable.',
                ]);
            }

            foreach ($items as $item) {
                $this->stockReservationService->reserve(
                    productId: $item->product_id,
                    warehouseId: $order->warehouse_id,
                    quantity: $item->quantity,
                    errorField: 'items',
                );
            }

            $order->update([
                'status' => OrderStatus::Confirmed,
            ]);

            return $this->loadOrderRelations($order);
        });
    }

    public function ship(Order $order, int $userId): Order
    {
        return DB::transaction(function () use ($order, $userId) {
            $order = Order::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            if (!$order->status->canBeShipped()) {
                throw ValidationException::withMessages([
                    'status' => 'This order cannot be shipped.',
                ]);
            }

            $items = $order->items()
                ->orderBy('product_id')
                ->get();

            foreach ($items as $item) {
                $this->stockMovementService->writeOffReserved(
                    productId: $item->product_id,
                    warehouseId: $order->warehouse_id,
                    quantity: $item->quantity,
                    userId: $userId,
                    reference: $order->number,
                    comment: "Shipment of order {$order->number}",
                );
            }

            $order->update([
                'status' => OrderStatus::Shipped,
            ]);

            return $this->loadOrderRelations($order);
        });
    }

    public function cancel(Order $order): Order
    {
        return DB::transaction(function () use ($order) {
            $order = Order::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            if (!$order->status->canBeCancelled()) {
                throw ValidationException::withMessages([
                    'status' => 'This order cannot be cancelled.',
                ]);
            }

            if ($order->status === OrderStatus::Confirmed) {
                $items = $order->items()
                    ->orderBy('product_id')
                    ->get();

                foreach ($items as $item) {
                    $this->stockReservationService->release(
                        productId: $item->product_id,
                        warehouseId: $order->warehouse_id,
                        quantity: $item->quantity,
                    );
                }
            }

            $order->update([
                'status' => OrderStatus::Cancelled,
            ]);

            return $this->loadOrderRelations($order);
        });
    }

    private function loadOrderRelations(Order $order): Order
    {
        return $order->load([
            'customer',
            'currency',
            'warehouse',
            'user',
            'items.product.unit',
        ]);
    }
}
