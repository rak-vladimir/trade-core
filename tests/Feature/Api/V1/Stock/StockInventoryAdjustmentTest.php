<?php

namespace Tests\Feature\Api\V1\Stock;

use App\Models\Product;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\UnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\ApiTestCase;

class StockInventoryAdjustmentTest extends ApiTestCase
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

    public function test_rejects_unauthenticated_inventory_adjustment(): void
    {
        $this->unauthenticate();

        $this->postJson('/api/v1/stock-movements/inventory-adjustments', [])
            ->assertUnauthorized();
    }

    public function test_adjusts_stock_and_returns_movement_resource(): void
    {
        $stock = Stock::factory()->create([
            'quantity'          => '10.0000',
            'reserved_quantity' => '3.0000',
        ]);

        $this->postJson('/api/v1/stock-movements/inventory-adjustments', [
            'product_id'       => $stock->product_id,
            'warehouse_id'     => $stock->warehouse_id,
            'counted_quantity' => '15.0000',
            'reference'        => 'INV-001',
            'comment'          => 'Inventory count',
        ])
            ->assertCreated()
            ->assertJsonPath('data.type', 'inventory_adjustment')
            ->assertJsonPath('data.quantity', '5.0000')
            ->assertJsonPath('data.quantity_before', '10.0000')
            ->assertJsonPath('data.quantity_after', '15.0000')
            ->assertJsonPath('data.from_warehouse', null)
            ->assertJsonPath('data.to_warehouse.id', $stock->warehouse_id)
            ->assertJsonPath('data.product.id', $stock->product_id)
            ->assertJsonPath('data.reference', 'INV-001')
            ->assertJsonPath('data.comment', 'Inventory count');

        $this->assertDatabaseHas('stocks', [
            'id'                => $stock->id,
            'quantity'          => '15.0000',
            'reserved_quantity' => '3.0000',
        ]);
    }

    public function test_returns_no_content_when_counted_quantity_matches_stock(): void
    {
        $stock = Stock::factory()->create([
            'quantity'          => '10.0000',
            'reserved_quantity' => '3.0000',
        ]);

        $this->postJson('/api/v1/stock-movements/inventory-adjustments', [
            'product_id'       => $stock->product_id,
            'warehouse_id'     => $stock->warehouse_id,
            'counted_quantity' => '10.0000',
        ])
            ->assertNoContent();

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_rejects_counted_quantity_below_reserved_quantity(): void
    {
        $stock = Stock::factory()->create([
            'quantity'          => '10.0000',
            'reserved_quantity' => '4.0000',
        ]);

        $this->postJson('/api/v1/stock-movements/inventory-adjustments', [
            'product_id'       => $stock->product_id,
            'warehouse_id'     => $stock->warehouse_id,
            'counted_quantity' => '3.0000',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('counted_quantity');

        $this->assertDatabaseHas('stocks', [
            'id'                => $stock->id,
            'quantity'          => '10.0000',
            'reserved_quantity' => '4.0000',
        ]);

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_validates_inventory_adjustment_payload(): void
    {
        $product = Product::factory()->create();
        $warehouse = Warehouse::factory()->create();

        $payload = [
            'product_id'   => $product->id,
            'warehouse_id' => $warehouse->id,
        ];

        foreach (['-1', 'abc', '1e3', '1.12345'] as $quantity) {
            $this->postJson('/api/v1/stock-movements/inventory-adjustments', [
                ...$payload,
                'counted_quantity' => $quantity,
            ])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('counted_quantity');
        }

        $this->postJson('/api/v1/stock-movements/inventory-adjustments', [
            ...$payload,
            'counted_quantity' => '0',
        ])
            ->assertNoContent();
    }

    public function test_filters_inventory_adjustments_in_movement_history(): void
    {
        $stock = Stock::factory()->create([
            'quantity' => '10.0000',
        ]);

        $this->postJson('/api/v1/stock-movements/inventory-adjustments', [
            'product_id'       => $stock->product_id,
            'warehouse_id'     => $stock->warehouse_id,
            'counted_quantity' => '12.0000',
        ])->assertCreated();

        StockMovement::factory()->create();

        $this->getJson('/api/v1/stock-movements?type=inventory_adjustment')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.type', 'inventory_adjustment');
    }
}
