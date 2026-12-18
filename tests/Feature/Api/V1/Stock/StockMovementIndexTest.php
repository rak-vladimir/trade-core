<?php

namespace Tests\Feature\Api\V1\Stock;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\UnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\ApiTestCase;

class StockMovementIndexTest extends ApiTestCase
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

    public function test_rejects_unauthenticated_stock_movement_listing(): void
    {
        $this->unauthenticate();

        $this->getJson('/api/v1/stock-movements')
            ->assertUnauthorized();
    }

    public function test_returns_stock_movements(): void
    {
        $movement = StockMovement::factory()->create([
            'type' => 'receipt',
        ]);

        $this->getJson('/api/v1/stock-movements')
            ->assertOk()
            ->assertJsonPath('data.0.id', $movement->id)
            ->assertJsonPath('data.0.type', 'receipt')
            ->assertJsonPath('data.0.product.id', $movement->product_id);
    }

    public function test_filters_stock_movements_by_type(): void
    {
        $receipt = StockMovement::factory()->receipt()->create();

        StockMovement::factory()->writeOff()->create();
        StockMovement::factory()->transfer()->create();

        $this->getJson('/api/v1/stock-movements?type=receipt')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $receipt->id);
    }

    public function test_filters_stock_movements_by_product(): void
    {
        $product = Product::factory()->create();

        $movement = StockMovement::factory()->create([
            'product_id' => $product->id,
        ]);

        StockMovement::factory()->create();

        $this->getJson("/api/v1/stock-movements?product_id={$product->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $movement->id);
    }

    public function test_filters_stock_movements_by_warehouse(): void
    {
        $warehouse = Warehouse::factory()->create();

        $movement = StockMovement::factory()->create([
            'type'            => 'receipt',
            'to_warehouse_id' => $warehouse->id,
        ]);

        StockMovement::factory()->create([
            'type' => 'receipt',
        ]);

        $this->getJson("/api/v1/stock-movements?warehouse_id={$warehouse->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $movement->id);
    }

    public function test_filters_stock_movements_by_start_date(): void
    {
        $olderMovement = StockMovement::factory()->create([
            'created_at' => now()->subDays(3),
        ]);

        $newerMovement = StockMovement::factory()->create([
            'created_at' => now()->subDay(),
        ]);

        $this->getJson('/api/v1/stock-movements?date_from=' . now()->subDays(2)->toDateString())
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $newerMovement->id);
    }

    public function test_filters_stock_movements_by_end_date(): void
    {
        $olderMovement = StockMovement::factory()->create([
            'created_at' => now()->subDays(3),
        ]);

        StockMovement::factory()->create([
            'created_at' => now()->subDay(),
        ]);

        $this->getJson('/api/v1/stock-movements?date_to=' . now()->subDays(2)->toDateString())
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $olderMovement->id);
    }

    public function test_filters_stock_movements_by_date_range(): void
    {
        StockMovement::factory()->create([
            'created_at' => now()->subDays(5),
        ]);

        $movement = StockMovement::factory()->create([
            'created_at' => now()->subDays(2),
        ]);

        StockMovement::factory()->create([
            'created_at' => now(),
        ]);

        $this->getJson(
            '/api/v1/stock-movements?' . http_build_query([
                'date_from' => now()->subDays(3)->toDateString(),
                'date_to'   => now()->subDay()->toDateString(),
            ]),
        )
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $movement->id);
    }

    public function test_filters_transfers_by_source_and_destination_warehouse(): void
    {
        $fromWarehouse = Warehouse::factory()->create();
        $toWarehouse = Warehouse::factory()->create();

        $movement = StockMovement::factory()->transfer()->create([
            'from_warehouse_id' => $fromWarehouse->id,
            'to_warehouse_id'   => $toWarehouse->id,
        ]);

        StockMovement::factory()->receipt()->create();

        $this->getJson("/api/v1/stock-movements?warehouse_id={$fromWarehouse->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $movement->id);

        $this->getJson("/api/v1/stock-movements?warehouse_id={$toWarehouse->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $movement->id);
    }

    public function test_rejects_invalid_stock_movement_date_range(): void
    {
        $this->getJson('/api/v1/stock-movements?' . http_build_query([
                'date_from' => now()->toDateString(),
                'date_to'   => now()->subDay()->toDateString(),
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('date_to');
    }

    public function test_rejects_invalid_stock_movement_filters(): void
    {
        $this->getJson('/api/v1/stock-movements?type=invalid')
            ->assertUnprocessable();
    }

    public function test_paginates_stock_movements(): void
    {
        StockMovement::factory()->count(3)->create();

        $this->getJson('/api/v1/stock-movements?per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.total', 3);
    }
}
