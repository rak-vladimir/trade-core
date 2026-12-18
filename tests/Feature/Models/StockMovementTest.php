<?php

namespace Tests\Feature\Models;

use App\Models\StockMovement;
use App\Models\Warehouse;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockMovementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            \Database\Seeders\UnitSeeder::class,
            \Database\Seeders\CurrencySeeder::class,
        ]);
    }

    public function test_creates_receipt_movement(): void
    {
        $movement = StockMovement::factory()->create([
            'type'              => 'receipt',
            'from_warehouse_id' => null,
            'to_warehouse_id'   => Warehouse::factory(),
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'id'                => $movement->id,
            'type'              => 'receipt',
            'from_warehouse_id' => null,
            'to_warehouse_id'   => $movement->to_warehouse_id,
        ]);
    }

    public function test_creates_write_off_movement(): void
    {
        $movement = StockMovement::factory()->create([
            'type'              => 'write_off',
            'from_warehouse_id' => Warehouse::factory(),
            'to_warehouse_id'   => null,
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'id'                => $movement->id,
            'type'              => 'write_off',
            'from_warehouse_id' => $movement->from_warehouse_id,
            'to_warehouse_id'   => null,
        ]);
    }

    public function test_creates_transfer_movement(): void
    {
        $movement = StockMovement::factory()->create([
            'type'              => 'transfer',
            'from_warehouse_id' => Warehouse::factory(),
            'to_warehouse_id'   => Warehouse::factory(),
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'id'   => $movement->id,
            'type' => 'transfer',
        ]);

        $this->assertNotSame(
            $movement->from_warehouse_id,
            $movement->to_warehouse_id,
        );
    }

    public function test_rejects_zero_movement_quantity(): void
    {
        $movement = StockMovement::factory()->create();

        $this->expectException(QueryException::class);

        $movement->update([
            'quantity' => 0,
        ]);
    }

    public function test_rejects_invalid_movement_type(): void
    {
        $movement = StockMovement::factory()->create();

        $this->expectException(QueryException::class);

        $movement->update([
            'type' => 'invalid',
        ]);
    }

    public function test_rejects_transfer_between_same_warehouses(): void
    {
        $warehouse = Warehouse::factory()->create();

        $movement = StockMovement::factory()->create();

        $this->expectException(QueryException::class);

        $movement->update([
            'type'              => 'transfer',
            'from_warehouse_id' => $warehouse->id,
            'to_warehouse_id'   => $warehouse->id,
        ]);
    }
}
