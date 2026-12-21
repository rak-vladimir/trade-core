<?php

namespace App\Services\Inventory;

use App\Models\Stock;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockReservationService
{
    public function reserve(
        int    $productId,
        int    $warehouseId,
        string $quantity,
        string $errorField = 'items',
    ): void
    {
        $this->validateQuantity($quantity);

        DB::transaction(function () use (
            $productId,
            $warehouseId,
            $quantity,
            $errorField,
        ): void {
            $stock = Stock::query()
                ->where('product_id', $productId)
                ->where('warehouse_id', $warehouseId)
                ->lockForUpdate()
                ->first();

            if (!$stock) {
                $this->throwInsufficientStock($errorField);
            }

            $available = bcsub(
                $stock->quantity,
                $stock->reserved_quantity,
                4,
            );

            if (bccomp($available, $quantity, 4) < 0) {
                $this->throwInsufficientStock($errorField);
            }

            $stock->reserved_quantity = bcadd(
                $stock->reserved_quantity,
                $quantity,
                4,
            );

            $stock->save();
        });
    }

    public function release(
        int    $productId,
        int    $warehouseId,
        string $quantity,
    ): void
    {
        $this->validateQuantity($quantity);

        DB::transaction(function () use (
            $productId,
            $warehouseId,
            $quantity,
        ): void {
            $stock = Stock::query()
                ->where('product_id', $productId)
                ->where('warehouse_id', $warehouseId)
                ->lockForUpdate()
                ->first();

            if (
                !$stock
                || bccomp($stock->reserved_quantity, $quantity, 4) < 0
            ) {
                throw ValidationException::withMessages([
                    'status' => [
                        'The reserved stock is inconsistent with the order.',
                    ],
                ]);
            }

            $stock->reserved_quantity = bcsub(
                $stock->reserved_quantity,
                $quantity,
                4,
            );

            $stock->save();
        });
    }

    private function validateQuantity(string $quantity): void
    {
        if (bccomp($quantity, '0', 4) <= 0) {
            throw ValidationException::withMessages([
                'quantity' => ['The quantity must be greater than zero.'],
            ]);
        }
    }

    private function throwInsufficientStock(string $field): never
    {
        throw ValidationException::withMessages([
            $field => [__('validation.insufficient_stock')],
        ]);
    }
}
