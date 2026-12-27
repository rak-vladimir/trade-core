<?php

namespace App\Services\Inventory;

use App\Models\Product;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Rules\PositiveQuantity;
use App\Rules\QuantityDecimalPlaces;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class StockMovementService
{
    public function receipt(
        int     $productId,
        int     $warehouseId,
        string  $quantity,
        int     $userId,
        ?string $reference = null,
        ?string $comment = null,
    ): StockMovement
    {
        return DB::transaction(function () use (
            $productId,
            $warehouseId,
            $quantity,
            $userId,
            $reference,
            $comment,
        ): StockMovement {
            $product = $this->lockActiveProduct($productId);

            $this->validateQuantity($product, $quantity);

            $this->lockActiveWarehouses([
                $warehouseId => 'to_warehouse_id',
            ]);

            return $this->increaseStockAndCreateMovement(
                $productId,
                $warehouseId,
                $quantity,
                $userId,
                $reference,
                $comment,
            );
        });
    }

    public function restoreForCancelledOrder(
        int     $productId,
        int     $warehouseId,
        string  $quantity,
        int     $userId,
        ?string $reference = null,
        ?string $comment = null,
    ): StockMovement
    {
        return DB::transaction(function () use (
            $productId,
            $warehouseId,
            $quantity,
            $userId,
            $reference,
            $comment,
        ): StockMovement {
            $product = Product::withTrashed()
                ->with('unit:id,decimal_places')
                ->whereKey($productId)
                ->lockForUpdate()
                ->firstOrFail();

            $this->validateQuantity($product, $quantity);

            return $this->increaseStockAndCreateMovement(
                $productId,
                $warehouseId,
                $quantity,
                $userId,
                $reference,
                $comment,
            );
        });
    }

    public function writeOff(
        int     $productId,
        int     $warehouseId,
        string  $quantity,
        int     $userId,
        ?string $reference = null,
        ?string $comment = null,
        string  $errorField = 'quantity',
    ): StockMovement
    {
        return DB::transaction(function () use (
            $productId,
            $warehouseId,
            $quantity,
            $userId,
            $reference,
            $comment,
            $errorField,
        ): StockMovement {
            $product = $this->lockActiveProduct($productId);

            $this->validateQuantity($product, $quantity, $errorField);

            $this->lockActiveWarehouses([
                $warehouseId => 'from_warehouse_id',
            ]);

            $stock = Stock::query()
                ->where('product_id', $productId)
                ->where('warehouse_id', $warehouseId)
                ->lockForUpdate()
                ->first();

            if (!$stock) {
                $this->throwInsufficientStock($errorField);
            }

            $updated = Stock::query()
                ->whereKey($stock->id)
                ->whereRaw('(quantity - reserved_quantity) >= ?', [$quantity])
                ->decrement('quantity', $quantity);

            if ($updated !== 1) {
                $this->throwInsufficientStock($errorField);
            }

            return $this->createMovement(
                productId: $productId,
                fromWarehouseId: $warehouseId,
                toWarehouseId: null,
                type: 'write_off',
                quantity: $quantity,
                userId: $userId,
                reference: $reference,
                comment: $comment,
            );
        });
    }

    public function writeOffReserved(
        int     $productId,
        int     $warehouseId,
        string  $quantity,
        int     $userId,
        ?string $reference = null,
        ?string $comment = null,
        string  $errorField = 'items',
    ): StockMovement
    {
        return DB::transaction(function () use (
            $productId,
            $warehouseId,
            $quantity,
            $userId,
            $reference,
            $comment,
            $errorField,
        ): StockMovement {
            $product = $this->lockActiveProduct($productId);

            $this->validateQuantity($product, $quantity, $errorField);

            $this->lockActiveWarehouses([
                $warehouseId => 'from_warehouse_id',
            ]);

            $stock = Stock::query()
                ->where('product_id', $productId)
                ->where('warehouse_id', $warehouseId)
                ->lockForUpdate()
                ->first();

            if (!$stock) {
                $this->throwInsufficientStock($errorField);
            }

            // Оба значения изменяются одним SQL UPDATE:
            // это сохраняет CHECK reserved_quantity <= quantity.
            $updated = DB::update(
                '
                UPDATE stocks
                SET
                    quantity = quantity - ?,
                    reserved_quantity = reserved_quantity - ?,
                    updated_at = ?
                WHERE id = ?
                    AND quantity >= ?
                    AND reserved_quantity >= ?
            ',
                [
                    $quantity,
                    $quantity,
                    now(),
                    $stock->id,
                    $quantity,
                    $quantity,
                ],
            );

            if ($updated !== 1) {
                $this->throwInsufficientStock($errorField);
            }

            return $this->createMovement(
                productId: $productId,
                fromWarehouseId: $warehouseId,
                toWarehouseId: null,
                type: 'write_off',
                quantity: $quantity,
                userId: $userId,
                reference: $reference,
                comment: $comment,
            );
        });
    }

    public function transfer(
        int     $productId,
        int     $fromWarehouseId,
        int     $toWarehouseId,
        string  $quantity,
        int     $userId,
        ?string $reference = null,
        ?string $comment = null,
    ): StockMovement
    {
        if ($fromWarehouseId === $toWarehouseId) {
            throw ValidationException::withMessages([
                'to_warehouse_id' => [
                    'The destination warehouse must be different from the source warehouse.',
                ],
            ]);
        }

        return DB::transaction(function () use (
            $productId,
            $fromWarehouseId,
            $toWarehouseId,
            $quantity,
            $userId,
            $reference,
            $comment,
        ): StockMovement {
            $product = $this->lockActiveProduct($productId);

            $this->validateQuantity($product, $quantity);

            // Склады блокируются в стабильном порядке по ID.
            $this->lockActiveWarehouses([
                $fromWarehouseId => 'from_warehouse_id',
                $toWarehouseId   => 'to_warehouse_id',
            ]);

            $this->ensureStockExists($productId, $toWarehouseId);

            $stocks = Stock::query()
                ->where('product_id', $productId)
                ->whereIn('warehouse_id', [
                    $fromWarehouseId,
                    $toWarehouseId,
                ])
                ->orderBy('warehouse_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('warehouse_id');

            $sourceStock = $stocks->get($fromWarehouseId);
            $destinationStock = $stocks->get($toWarehouseId);

            if (!$sourceStock || !$destinationStock) {
                $this->throwInsufficientStock();
            }

            $updated = Stock::query()
                ->whereKey($sourceStock->id)
                ->whereRaw('(quantity - reserved_quantity) >= ?', [$quantity])
                ->decrement('quantity', $quantity);

            if ($updated !== 1) {
                $this->throwInsufficientStock();
            }

            $destinationStock->increment('quantity', $quantity);

            return $this->createMovement(
                productId: $productId,
                fromWarehouseId: $fromWarehouseId,
                toWarehouseId: $toWarehouseId,
                type: 'transfer',
                quantity: $quantity,
                userId: $userId,
                reference: $reference,
                comment: $comment,
            );
        });
    }

    public function inventoryAdjustment(
        int     $productId,
        int     $warehouseId,
        string  $countedQuantity,
        int     $userId,
        ?string $reference = null,
        ?string $comment = null,
    ): ?StockMovement
    {
        return DB::transaction(function () use (
            $productId,
            $warehouseId,
            $countedQuantity,
            $userId,
            $reference,
            $comment,
        ): ?StockMovement {
            $product = $this->lockActiveProduct($productId);

            Validator::make(
                ['counted_quantity' => $countedQuantity],
                [
                    'counted_quantity' => [
                        'required',
                        'regex:/\A[0-9]{1,16}(?:\.[0-9]{1,4})?\z/',
                        new QuantityDecimalPlaces($product),
                    ],
                ],
            )->validate();

            $this->lockActiveWarehouses([
                $warehouseId => 'warehouse_id',
            ]);

            $this->ensureStockExists($productId, $warehouseId);

            $stock = Stock::query()
                ->where('product_id', $productId)
                ->where('warehouse_id', $warehouseId)
                ->lockForUpdate()
                ->firstOrFail();

            $quantityBefore = (string)$stock->quantity;

            $comparison = bccomp($countedQuantity, $quantityBefore, 4);

            if ($comparison === 0) {
                return null;
            }

            if (bccomp($countedQuantity, (string)$stock->reserved_quantity, 4) < 0) {
                throw ValidationException::withMessages([
                    'counted_quantity' => [
                        'The counted quantity cannot be lower than the reserved quantity.',
                    ],
                ]);
            }

            $quantity = $comparison > 0
                ? bcsub($countedQuantity, $quantityBefore, 4)
                : bcsub($quantityBefore, $countedQuantity, 4);

            $stock->update([
                'quantity' => $countedQuantity,
            ]);

            return $this->createMovement(
                productId: $productId,
                fromWarehouseId: $comparison < 0 ? $warehouseId : null,
                toWarehouseId: $comparison > 0 ? $warehouseId : null,
                type: 'inventory_adjustment',
                quantity: $quantity,
                userId: $userId,
                reference: $reference,
                comment: $comment,
                quantityBefore: $quantityBefore,
                quantityAfter: $countedQuantity,
            );
        });
    }

    private function lockActiveProduct(int $productId): Product
    {
        $product = Product::query()
            ->with('unit:id,decimal_places')
            ->whereKey($productId)
            ->where('is_active', true)
            ->lockForUpdate()
            ->first();

        if (!$product) {
            throw ValidationException::withMessages([
                'product_id' => [
                    'The selected product is not active or does not exist.',
                ],
            ]);
        }

        return $product;
    }

    /**
     * @param array<int, string> $warehouseFields Warehouse ID => validation field.
     */
    private function lockActiveWarehouses(array $warehouseFields): void
    {
        $warehouses = Warehouse::query()
            ->whereIn('id', array_keys($warehouseFields))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($warehouseFields as $warehouseId => $field) {
            $warehouse = $warehouses->get($warehouseId);

            if (!$warehouse || !$warehouse->is_active) {
                throw ValidationException::withMessages([
                    $field => [
                        'The selected warehouse is not active or does not exist.',
                    ],
                ]);
            }
        }
    }

    private function ensureStockExists(
        int $productId,
        int $warehouseId,
    ): void
    {
        $now = now();

        DB::table('stocks')->insertOrIgnore([
            'product_id'   => $productId,
            'warehouse_id' => $warehouseId,
            'quantity'     => 0,
            'created_at'   => $now,
            'updated_at'   => $now,
        ]);
    }

    private function createMovement(
        int     $productId,
        ?int    $fromWarehouseId,
        ?int    $toWarehouseId,
        string  $type,
        string  $quantity,
        int     $userId,
        ?string $reference,
        ?string $comment,
        ?string $quantityBefore = null,
        ?string $quantityAfter = null,
    ): StockMovement
    {
        return StockMovement::query()->create([
            'product_id'        => $productId,
            'from_warehouse_id' => $fromWarehouseId,
            'to_warehouse_id'   => $toWarehouseId,
            'type'              => $type,
            'quantity'          => $quantity,
            'reference'         => $reference,
            'comment'           => $comment,
            'user_id'           => $userId,
            'quantity_before'   => $quantityBefore,
            'quantity_after'    => $quantityAfter,
        ]);
    }

    private function throwInsufficientStock(string $field = 'quantity'): never
    {
        throw ValidationException::withMessages([
            $field => [__('validation.insufficient_stock')],
        ]);
    }

    private function increaseStockAndCreateMovement(
        int     $productId,
        int     $warehouseId,
        string  $quantity,
        int     $userId,
        ?string $reference,
        ?string $comment,
    ): StockMovement
    {
        $this->ensureStockExists($productId, $warehouseId);

        $stock = Stock::query()
            ->where('product_id', $productId)
            ->where('warehouse_id', $warehouseId)
            ->lockForUpdate()
            ->firstOrFail();

        $stock->increment('quantity', $quantity);

        return $this->createMovement(
            productId: $productId,
            fromWarehouseId: null,
            toWarehouseId: $warehouseId,
            type: 'receipt',
            quantity: $quantity,
            userId: $userId,
            reference: $reference,
            comment: $comment,
        );
    }

    private function validateQuantity(
        Product $product,
        string  $quantity,
        string  $field = 'quantity',
    ): void
    {
        Validator::make(
            [$field => $quantity],
            [$field => [
                new PositiveQuantity,
                new QuantityDecimalPlaces($product),
            ]],
        )->validate();
    }
}
