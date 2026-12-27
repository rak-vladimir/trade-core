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

class StockInventoryAdjustmentTest extends TestCase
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

    public function test_increases_stock_and_records_inventory_adjustment(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        $warehouse = Warehouse::factory()->create();

        Stock::factory()->create([
            'product_id'        => $product->id,
            'warehouse_id'      => $warehouse->id,
            'quantity'          => '10.0000',
            'reserved_quantity' => '3.0000',
        ]);

        $movement = app(StockMovementService::class)->inventoryAdjustment(
            $product->id,
            $warehouse->id,
            '15.0000',
            $user->id,
        );

        $this->assertDatabaseHas('stocks', [
            'product_id'        => $product->id,
            'warehouse_id'      => $warehouse->id,
            'quantity'          => '15.0000',
            'reserved_quantity' => '3.0000',
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'id'                => $movement->id,
            'type'              => 'inventory_adjustment',
            'quantity'          => '5.0000',
            'quantity_before'   => '10.0000',
            'quantity_after'    => '15.0000',
            'from_warehouse_id' => null,
            'to_warehouse_id'   => $warehouse->id,
        ]);
    }

    public function test_decreases_stock_and_records_inventory_adjustment(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        $warehouse = Warehouse::factory()->create();

        Stock::factory()->create([
            'product_id'        => $product->id,
            'warehouse_id'      => $warehouse->id,
            'quantity'          => '10.0000',
            'reserved_quantity' => '3.0000',
        ]);

        $movement = app(StockMovementService::class)->inventoryAdjustment(
            $product->id,
            $warehouse->id,
            '6.0000',
            $user->id,
        );

        $this->assertDatabaseHas('stocks', [
            'product_id'        => $product->id,
            'warehouse_id'      => $warehouse->id,
            'quantity'          => '6.0000',
            'reserved_quantity' => '3.0000',
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'id'                => $movement->id,
            'type'              => 'inventory_adjustment',
            'quantity'          => '4.0000',
            'quantity_before'   => '10.0000',
            'quantity_after'    => '6.0000',
            'from_warehouse_id' => $warehouse->id,
            'to_warehouse_id'   => null,
        ]);
    }

    public function test_allows_zero_counted_quantity_when_nothing_is_reserved(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        $warehouse = Warehouse::factory()->create();

        Stock::factory()->create([
            'product_id'        => $product->id,
            'warehouse_id'      => $warehouse->id,
            'quantity'          => '5.0000',
            'reserved_quantity' => '0.0000',
        ]);

        $movement = app(StockMovementService::class)->inventoryAdjustment(
            $product->id,
            $warehouse->id,
            '0',
            $user->id,
        );

        $this->assertDatabaseHas('stocks', [
            'product_id'        => $product->id,
            'warehouse_id'      => $warehouse->id,
            'quantity'          => '0.0000',
            'reserved_quantity' => '0.0000',
        ]);

        $this->assertSame('5.0000', $movement->quantity);
        $this->assertSame('5.0000', $movement->quantity_before);
        $this->assertSame('0.0000', $movement->quantity_after);
    }

    public function test_does_not_create_movement_when_counted_quantity_matches_stock(): void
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

        $movement = app(StockMovementService::class)->inventoryAdjustment(
            $product->id,
            $warehouse->id,
            '10.0000',
            $user->id,
        );

        $this->assertNull($movement);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseHas('stocks', [
            'product_id'        => $product->id,
            'warehouse_id'      => $warehouse->id,
            'quantity'          => '10.0000',
            'reserved_quantity' => '2.0000',
        ]);
    }

    public function test_rejects_counted_quantity_below_reserved_quantity(): void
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

        try {
            app(StockMovementService::class)->inventoryAdjustment(
                $product->id,
                $warehouse->id,
                '3.0000',
                $user->id,
            );

            $this->fail('Expected a validation exception.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('counted_quantity', $exception->errors());
        }

        $this->assertDatabaseHas('stocks', [
            'product_id'        => $product->id,
            'warehouse_id'      => $warehouse->id,
            'quantity'          => '10.0000',
            'reserved_quantity' => '4.0000',
        ]);

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_rejects_invalid_counted_quantity_format(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        $warehouse = Warehouse::factory()->create();

        foreach (['-1', 'abc', '1e3', '12345678901234567', '1.12345'] as $quantity) {
            try {
                app(StockMovementService::class)->inventoryAdjustment(
                    $product->id,
                    $warehouse->id,
                    $quantity,
                    $user->id,
                );

                $this->fail("Inventory adjustment accepted invalid quantity [{$quantity}].");
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('counted_quantity', $exception->errors());
            }
        }

        $this->assertDatabaseMissing('stocks', [
            'product_id'   => $product->id,
            'warehouse_id' => $warehouse->id,
        ]);

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_rejects_counted_quantity_exceeding_product_unit_precision(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()
            ->withUnitDecimalPlaces(2)
            ->create();
        $warehouse = Warehouse::factory()->create();

        try {
            app(StockMovementService::class)->inventoryAdjustment(
                $product->id,
                $warehouse->id,
                '1.251',
                $user->id,
            );

            $this->fail('Expected a validation exception.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('counted_quantity', $exception->errors());
        }

        $this->assertDatabaseMissing('stocks', [
            'product_id'   => $product->id,
            'warehouse_id' => $warehouse->id,
        ]);

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_rolls_back_stock_update_when_movement_creation_fails(): void
    {
        $product = Product::factory()->create();
        $warehouse = Warehouse::factory()->create();

        Stock::factory()->create([
            'product_id'        => $product->id,
            'warehouse_id'      => $warehouse->id,
            'quantity'          => '10.0000',
            'reserved_quantity' => '0.0000',
        ]);

        try {
            app(StockMovementService::class)->inventoryAdjustment(
                $product->id,
                $warehouse->id,
                '15.0000',
                PHP_INT_MAX,
            );

            $this->fail('Expected a database exception.');
        } catch (QueryException) {
            // Expected.
        }

        $this->assertDatabaseHas('stocks', [
            'product_id'        => $product->id,
            'warehouse_id'      => $warehouse->id,
            'quantity'          => '10.0000',
            'reserved_quantity' => '0.0000',
        ]);

        $this->assertDatabaseCount('stock_movements', 0);
    }
}
