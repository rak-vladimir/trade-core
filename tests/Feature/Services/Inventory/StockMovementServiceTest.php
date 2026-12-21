<?php

namespace Tests\Feature\Services\Inventory;

use App\Models\Product;
use App\Models\Stock;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Inventory\StockMovementService;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\UnitSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StockMovementServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            UnitSeeder::class,
            CurrencySeeder::class,
        ]);
    }

    public function test_receipt_rejects_quantity_exceeding_product_unit_precision(): void
    {
        $user = User::factory()->create();

        $product = Product::factory()
            ->withUnitDecimalPlaces(2)
            ->create();

        $warehouse = Warehouse::factory()->create();

        try {
            app(StockMovementService::class)->receipt(
                $product->id,
                $warehouse->id,
                '1.251',
                $user->id,
            );

            $this->fail('Expected a validation exception.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('quantity', $exception->errors());
        }

        $this->assertDatabaseCount('stocks', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_write_off_rejects_quantity_exceeding_product_unit_precision(): void
    {
        $user = User::factory()->create();

        $product = Product::factory()
            ->withUnitDecimalPlaces(2)
            ->create();

        $warehouse = Warehouse::factory()->create();

        Stock::factory()->create([
            'product_id'   => $product->id,
            'warehouse_id' => $warehouse->id,
            'quantity'     => '10.0000',
        ]);

        try {
            app(StockMovementService::class)->writeOff(
                $product->id,
                $warehouse->id,
                '1.251',
                $user->id,
            );

            $this->fail('Expected a validation exception.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('quantity', $exception->errors());
        }

        $this->assertDatabaseHas('stocks', [
            'product_id'   => $product->id,
            'warehouse_id' => $warehouse->id,
            'quantity'     => '10.0000',
        ]);

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_transfer_rejects_quantity_exceeding_product_unit_precision(): void
    {
        $user = User::factory()->create();

        $product = Product::factory()
            ->withUnitDecimalPlaces(2)
            ->create();

        $source = Warehouse::factory()->create();
        $destination = Warehouse::factory()->create();

        Stock::factory()->create([
            'product_id'   => $product->id,
            'warehouse_id' => $source->id,
            'quantity'     => '10.0000',
        ]);

        try {
            app(StockMovementService::class)->transfer(
                $product->id,
                $source->id,
                $destination->id,
                '1.251',
                $user->id,
            );

            $this->fail('Expected a validation exception.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('quantity', $exception->errors());
        }

        $this->assertDatabaseHas('stocks', [
            'product_id'   => $product->id,
            'warehouse_id' => $source->id,
            'quantity'     => '10.0000',
        ]);

        $this->assertDatabaseMissing('stocks', [
            'product_id'   => $product->id,
            'warehouse_id' => $destination->id,
        ]);

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_receipt_rejects_non_positive_quantity(): void
    {
        $user = $this->authenticate();
        $product = Product::factory()->create();
        $warehouse = Warehouse::factory()->create();

        foreach (['0', '-1.0000', 'abc', '1e3', '12345678901234567', '1.12345'] as $quantity) {
            try {
                app(StockMovementService::class)->receipt(
                    $product->id,
                    $warehouse->id,
                    $quantity,
                    $user->id,
                );

                $this->fail("Receipt accepted quantity {$quantity}.");
            } catch (ValidationException) {
                // Expected.
            }
        }

        $this->assertDatabaseMissing('stocks', [
            'product_id'   => $product->id,
            'warehouse_id' => $warehouse->id,
        ]);

        $this->assertDatabaseMissing('stock_movements', [
            'product_id' => $product->id,
        ]);
    }

    public function test_write_off_rejects_non_positive_quantity(): void
    {
        $user = $this->authenticate();
        $product = Product::factory()->create();
        $warehouse = Warehouse::factory()->create();

        Stock::factory()->create([
            'product_id'   => $product->id,
            'warehouse_id' => $warehouse->id,
            'quantity'     => '10.0000',
        ]);

        foreach (['0', '-1.0000', 'abc', '1e3', '12345678901234567', '1.12345'] as $quantity) {
            try {
                app(StockMovementService::class)->writeOff(
                    $product->id,
                    $warehouse->id,
                    $quantity,
                    $user->id,
                );

                $this->fail("Write-off accepted quantity {$quantity}.");
            } catch (ValidationException) {
                // Expected.
            }
        }

        $this->assertDatabaseHas('stocks', [
            'product_id'   => $product->id,
            'warehouse_id' => $warehouse->id,
            'quantity'     => '10.0000',
        ]);

        $this->assertDatabaseMissing('stock_movements', [
            'product_id' => $product->id,
        ]);
    }

    public function test_transfer_rejects_non_positive_quantity(): void
    {
        $user = $this->authenticate();
        $product = Product::factory()->create();
        $source = Warehouse::factory()->create();
        $destination = Warehouse::factory()->create();

        Stock::factory()->create([
            'product_id'   => $product->id,
            'warehouse_id' => $source->id,
            'quantity'     => '10.0000',
        ]);

        foreach (['0', '-1.0000', 'abc', '1e3', '12345678901234567', '1.12345'] as $quantity) {
            try {
                app(StockMovementService::class)->transfer(
                    $product->id,
                    $source->id,
                    $destination->id,
                    $quantity,
                    $user->id,
                );

                $this->fail("Transfer accepted quantity {$quantity}.");
            } catch (ValidationException) {
                // Expected.
            }
        }

        $this->assertDatabaseHas('stocks', [
            'product_id'   => $product->id,
            'warehouse_id' => $source->id,
            'quantity'     => '10.0000',
        ]);

        $this->assertDatabaseMissing('stocks', [
            'product_id'   => $product->id,
            'warehouse_id' => $destination->id,
        ]);

        $this->assertDatabaseMissing('stock_movements', [
            'product_id' => $product->id,
        ]);
    }

    public function test_restore_for_cancelled_order_rejects_non_positive_quantity(): void
    {
        $user = $this->authenticate();
        $product = Product::factory()->create();
        $warehouse = Warehouse::factory()->create();

        foreach (['0', '-1.0000', 'abc', '1e3', '12345678901234567', '1.12345'] as $quantity) {
            try {
                app(StockMovementService::class)->restoreForCancelledOrder(
                    $product->id,
                    $warehouse->id,
                    $quantity,
                    $user->id,
                );

                $this->fail("Stock restoration accepted quantity {$quantity}.");
            } catch (ValidationException) {
                // Expected.
            }
        }

        $this->assertDatabaseMissing('stocks', [
            'product_id'   => $product->id,
            'warehouse_id' => $warehouse->id,
        ]);

        $this->assertDatabaseMissing('stock_movements', [
            'product_id' => $product->id,
        ]);
    }

    public function test_receipt_rejects_invalid_quantity_format(): void
    {
        $user = $this->authenticate();
        $product = Product::factory()->create();
        $warehouse = Warehouse::factory()->create();

        foreach (['abc', '1e3', '12345678901234567', '1.12345'] as $quantity) {
            try {
                app(StockMovementService::class)->receipt(
                    $product->id,
                    $warehouse->id,
                    $quantity,
                    $user->id,
                );

                $this->fail("Receipt accepted invalid quantity [{$quantity}].");
            } catch (ValidationException) {
                // Expected.
            }
        }

        $this->assertDatabaseMissing('stocks', [
            'product_id'   => $product->id,
            'warehouse_id' => $warehouse->id,
        ]);

        $this->assertDatabaseMissing('stock_movements', [
            'product_id' => $product->id,
        ]);
    }

    public function test_restore_for_cancelled_order_rejects_quantity_exceeding_product_unit_precision(): void
    {
        $user = User::factory()->create();

        $product = Product::factory()
            ->withUnitDecimalPlaces(2)
            ->create();

        $warehouse = Warehouse::factory()->create();

        Stock::factory()->create([
            'product_id'   => $product->id,
            'warehouse_id' => $warehouse->id,
            'quantity'     => '10.0000',
        ]);

        try {
            app(StockMovementService::class)->restoreForCancelledOrder(
                $product->id,
                $warehouse->id,
                '1.251',
                $user->id,
            );

            $this->fail('Expected a validation exception.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('quantity', $exception->errors());
        }

        $this->assertDatabaseHas('stocks', [
            'product_id'   => $product->id,
            'warehouse_id' => $warehouse->id,
            'quantity'     => '10.0000',
        ]);

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_receipt_rolls_back_stock_when_movement_creation_fails(): void
    {
        $product = Product::factory()->create();
        $warehouse = Warehouse::factory()->create();

        try {
            app(StockMovementService::class)->receipt(
                $product->id,
                $warehouse->id,
                '5.0000',
                PHP_INT_MAX,
            );

            $this->fail('Expected a database exception.');
        } catch (QueryException) {
            // Expected.
        }

        $this->assertDatabaseMissing('stocks', [
            'product_id'   => $product->id,
            'warehouse_id' => $warehouse->id,
        ]);

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_transfer_rolls_back_both_stocks_when_movement_creation_fails(): void
    {
        $product = Product::factory()->create();

        $source = Warehouse::factory()->create();
        $destination = Warehouse::factory()->create();

        Stock::factory()->create([
            'product_id'   => $product->id,
            'warehouse_id' => $source->id,
            'quantity'     => '10.0000',
        ]);

        try {
            app(StockMovementService::class)->transfer(
                $product->id,
                $source->id,
                $destination->id,
                '4.0000',
                PHP_INT_MAX,
            );

            $this->fail('Expected a database exception.');
        } catch (QueryException) {
            // Expected.
        }

        $this->assertDatabaseHas('stocks', [
            'product_id'   => $product->id,
            'warehouse_id' => $source->id,
            'quantity'     => '10.0000',
        ]);

        $this->assertDatabaseMissing('stocks', [
            'product_id'   => $product->id,
            'warehouse_id' => $destination->id,
        ]);

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_write_off_cannot_consume_reserved_stock(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        $warehouse = Warehouse::factory()->create();

        Stock::factory()->create([
            'product_id'        => $product->id,
            'warehouse_id'      => $warehouse->id,
            'quantity'          => '10.0000',
            'reserved_quantity' => '7.0000',
        ]);

        try {
            app(StockMovementService::class)->writeOff(
                $product->id,
                $warehouse->id,
                '4.0000',
                $user->id,
            );

            $this->fail('Expected a validation exception.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('quantity', $exception->errors());
        }

        $this->assertDatabaseHas('stocks', [
            'product_id'        => $product->id,
            'warehouse_id'      => $warehouse->id,
            'quantity'          => '10.0000',
            'reserved_quantity' => '7.0000',
        ]);

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_transfer_cannot_consume_reserved_stock(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        $source = Warehouse::factory()->create();
        $destination = Warehouse::factory()->create();

        Stock::factory()->create([
            'product_id'        => $product->id,
            'warehouse_id'      => $source->id,
            'quantity'          => '10.0000',
            'reserved_quantity' => '7.0000',
        ]);

        try {
            app(StockMovementService::class)->transfer(
                $product->id,
                $source->id,
                $destination->id,
                '4.0000',
                $user->id,
            );

            $this->fail('Expected a validation exception.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('quantity', $exception->errors());
        }

        $this->assertDatabaseHas('stocks', [
            'product_id'        => $product->id,
            'warehouse_id'      => $source->id,
            'quantity'          => '10.0000',
            'reserved_quantity' => '7.0000',
        ]);

        $this->assertDatabaseMissing('stocks', [
            'product_id'   => $product->id,
            'warehouse_id' => $destination->id,
        ]);

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_write_off_reserved_decreases_physical_and_reserved_quantities(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        $warehouse = Warehouse::factory()->create();

        Stock::factory()->create([
            'product_id'        => $product->id,
            'warehouse_id'      => $warehouse->id,
            'quantity'          => '10.0000',
            'reserved_quantity' => '4.0000',
        ]);

        $movement = app(StockMovementService::class)->writeOffReserved(
            $product->id,
            $warehouse->id,
            '3.0000',
            $user->id,
            reference: 'ORD-TEST',
        );

        $this->assertDatabaseHas('stocks', [
            'product_id'        => $product->id,
            'warehouse_id'      => $warehouse->id,
            'quantity'          => '7.0000',
            'reserved_quantity' => '1.0000',
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'id'                => $movement->id,
            'product_id'        => $product->id,
            'from_warehouse_id' => $warehouse->id,
            'to_warehouse_id'   => null,
            'type'              => 'write_off',
            'quantity'          => '3.0000',
            'reference'         => 'ORD-TEST',
        ]);
    }

    public function test_write_off_reserved_rejects_quantity_exceeding_reservation(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        $warehouse = Warehouse::factory()->create();

        Stock::factory()->create([
            'product_id'        => $product->id,
            'warehouse_id'      => $warehouse->id,
            'quantity'          => '10.0000',
            'reserved_quantity' => '2.0000',
        ]);

        try {
            app(StockMovementService::class)->writeOffReserved(
                $product->id,
                $warehouse->id,
                '3.0000',
                $user->id,
            );

            $this->fail('Expected a validation exception.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('items', $exception->errors());
        }

        $this->assertDatabaseHas('stocks', [
            'product_id'        => $product->id,
            'warehouse_id'      => $warehouse->id,
            'quantity'          => '10.0000',
            'reserved_quantity' => '2.0000',
        ]);

        $this->assertDatabaseCount('stock_movements', 0);
    }
}
