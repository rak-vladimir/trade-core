<?php

namespace Tests\Feature\Api\V1\Warehouse;

use App\Models\Order;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\UnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\ApiTestCase;

class WarehouseCrudTest extends ApiTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            CurrencySeeder::class,
            UnitSeeder::class,
        ]);
    }

    public function test_creates_warehouse(): void
    {
        $response = $this->postJson('/api/v1/warehouses', [
            'code'    => 'WH-001',
            'name'    => 'Main Warehouse',
            'address' => 'Main street, 1',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.code', 'WH-001')
            ->assertJsonPath('data.name', 'Main Warehouse')
            ->assertJsonPath('data.address', 'Main street, 1')
            ->assertJsonPath('data.is_active', true);

        $this->assertDatabaseHas('warehouses', [
            'code'      => 'WH-001',
            'name'      => 'Main Warehouse',
            'is_active' => true,
        ]);
    }

    public function test_requires_warehouse_code_and_name(): void
    {
        $this->postJson('/api/v1/warehouses', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code', 'name']);
    }

    public function test_rejects_duplicate_warehouse_code(): void
    {
        Warehouse::factory()->create([
            'code' => 'WH-001',
        ]);

        $this->postJson('/api/v1/warehouses', [
            'code' => 'WH-001',
            'name' => 'Another Warehouse',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code']);
    }

    public function test_returns_warehouse_details(): void
    {
        $warehouse = Warehouse::factory()->create();

        $this->getJson("/api/v1/warehouses/{$warehouse->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $warehouse->id)
            ->assertJsonPath('data.code', $warehouse->code)
            ->assertJsonPath('data.name', $warehouse->name);
    }

    public function test_updates_warehouse(): void
    {
        $warehouse = Warehouse::factory()->create([
            'code' => 'WH-001',
            'name' => 'Old Name',
        ]);

        $this->putJson("/api/v1/warehouses/{$warehouse->id}", [
            'name'      => 'Updated Name',
            'address'   => 'New address',
            'is_active' => false,
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Updated Name')
            ->assertJsonPath('data.address', 'New address')
            ->assertJsonPath('data.is_active', false);

        $this->assertDatabaseHas('warehouses', [
            'id'        => $warehouse->id,
            'code'      => 'WH-001',
            'name'      => 'Updated Name',
            'is_active' => false,
        ]);
    }

    public function test_allows_warehouse_to_keep_its_code_when_updated(): void
    {
        $warehouse = Warehouse::factory()->create([
            'code' => 'WH-001',
        ]);

        $this->putJson("/api/v1/warehouses/{$warehouse->id}", [
            'code' => 'WH-001',
        ])
            ->assertOk()
            ->assertJsonPath('data.code', 'WH-001');
    }

    public function test_rejects_duplicate_warehouse_code_when_updated(): void
    {
        $first = Warehouse::factory()->create([
            'code' => 'WH-001',
        ]);

        $second = Warehouse::factory()->create([
            'code' => 'WH-002',
        ]);

        $this->putJson("/api/v1/warehouses/{$second->id}", [
            'code' => $first->code,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code']);
    }

    public function test_deletes_warehouse_without_dependencies(): void
    {
        $warehouse = Warehouse::factory()->create();

        $this->deleteJson("/api/v1/warehouses/{$warehouse->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('warehouses', [
            'id' => $warehouse->id,
        ]);
    }

    public function test_rejects_deleting_warehouse_with_stock_records(): void
    {
        $warehouse = Warehouse::factory()->create();
        $product = Product::factory()->create();

        DB::table('stocks')->insert([
            'warehouse_id' => $warehouse->id,
            'product_id'   => $product->id,
            'quantity'     => 0,
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);

        $this->deleteJson("/api/v1/warehouses/{$warehouse->id}")
            ->assertConflict();

        $this->assertDatabaseHas('warehouses', [
            'id' => $warehouse->id,
        ]);
    }

    public function test_rejects_unauthenticated_warehouse_management(): void
    {
        $this->unauthenticate();

        $warehouse = Warehouse::factory()->create();

        $this->postJson('/api/v1/warehouses', [
            'code' => 'WH-001',
            'name' => 'Main Warehouse',
        ])->assertUnauthorized();

        $this->getJson("/api/v1/warehouses/{$warehouse->id}")
            ->assertUnauthorized();
    }

    public function test_rejects_deleting_warehouse_with_incoming_stock_movements(): void
    {
        $warehouse = Warehouse::factory()->create();
        $product = Product::factory()->create();

        StockMovement::factory()
            ->receipt()
            ->create([
                'product_id'      => $product->id,
                'to_warehouse_id' => $warehouse->id,
            ]);

        $this->deleteJson("/api/v1/warehouses/{$warehouse->id}")
            ->assertConflict();

        $this->assertDatabaseHas('warehouses', [
            'id' => $warehouse->id,
        ]);
    }

    public function test_rejects_deleting_warehouse_with_outgoing_stock_movements(): void
    {
        $warehouse = Warehouse::factory()->create();
        $product = Product::factory()->create();

        StockMovement::factory()
            ->writeOff()
            ->create([
                'product_id'        => $product->id,
                'from_warehouse_id' => $warehouse->id,
            ]);

        $this->deleteJson("/api/v1/warehouses/{$warehouse->id}")
            ->assertConflict();

        $this->assertDatabaseHas('warehouses', [
            'id' => $warehouse->id,
        ]);
    }

    public function test_rejects_deleting_warehouse_with_orders(): void
    {
        $warehouse = Warehouse::factory()->create();

        Order::factory()->create([
            'warehouse_id' => $warehouse->id,
        ]);

        $this->deleteJson("/api/v1/warehouses/{$warehouse->id}")
            ->assertConflict();

        $this->assertDatabaseHas('warehouses', [
            'id' => $warehouse->id,
        ]);
    }
}
