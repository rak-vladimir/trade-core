<?php

namespace Tests\Feature\Api\V1\Stock;

use App\Models\Product;
use App\Models\Stock;
use App\Models\Warehouse;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\UnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\ApiTestCase;

class StockIndexTest extends ApiTestCase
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

    public function test_rejects_unauthenticated_stock_listing(): void
    {
        $this->unauthenticate();

        $this->getJson('/api/v1/stocks')
            ->assertUnauthorized();
    }

    public function test_returns_stocks(): void
    {
        $stock = Stock::factory()->create();

        $this->getJson('/api/v1/stocks')
            ->assertOk()
            ->assertJsonPath('data.0.id', $stock->id)
            ->assertJsonPath('data.0.warehouse.id', $stock->warehouse_id)
            ->assertJsonPath('data.0.warehouse.name', $stock->warehouse->name)
            ->assertJsonPath('data.0.product.id', $stock->product_id)
            ->assertJsonPath('data.0.product.sku', $stock->product->sku)
            ->assertJsonPath('data.0.product.name', $stock->product->name)
            ->assertJsonPath('data.0.product.unit_id', $stock->product->unit_id)
            ->assertJsonPath('data.0.product.unit.id', $stock->product->unit_id)
            ->assertJsonPath('data.0.product.unit.code', $stock->product->unit->code)
            ->assertJsonPath('data.0.product.unit.decimal_places', $stock->product->unit->decimal_places)
            ->assertJsonPath('data.0.quantity', $stock->quantity)
            ->assertJsonPath('data.0.warehouse.code', $stock->warehouse->code)
            ->assertJsonMissingPath('data.0.warehouse.address')
            ->assertJsonMissingPath('data.0.product.description')
            ->assertJsonMissingPath('data.0.product.price')
            ->assertJsonMissingPath('data.0.product.is_active')
            ->assertJsonMissingPath('data.0.product.unit.is_active');
    }

    public function test_returns_reserved_and_available_quantities(): void
    {
        Stock::factory()->create([
            'quantity'          => '10.0000',
            'reserved_quantity' => '7.0000',
        ]);

        $this->getJson('/api/v1/stocks')
            ->assertOk()
            ->assertJsonPath('data.0.quantity', '10.0000')
            ->assertJsonPath('data.0.reserved_quantity', '7.0000')
            ->assertJsonPath('data.0.available_quantity', '3.0000');
    }

    public function test_filters_stocks_by_warehouse(): void
    {
        $warehouse = Warehouse::factory()->create();

        $stock = Stock::factory()->create([
            'warehouse_id' => $warehouse->id,
        ]);

        Stock::factory()->create();

        $this->getJson("/api/v1/stocks?warehouse_id={$warehouse->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $stock->id);
    }

    public function test_filters_stocks_by_product(): void
    {
        $product = Product::factory()->create();

        $stock = Stock::factory()->create([
            'product_id' => $product->id,
        ]);

        Stock::factory()->create();

        $this->getJson("/api/v1/stocks?product_id={$product->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $stock->id);
    }

    public function test_searches_stocks_by_product_name(): void
    {
        $product = Product::factory()->create([
            'name' => 'Wireless Keyboard',
        ]);

        $stock = Stock::factory()->create([
            'product_id' => $product->id,
        ]);

        Stock::factory()->create();

        $this->getJson('/api/v1/stocks?search=Wireless')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $stock->id);
    }

    public function test_searches_stocks_by_product_sku(): void
    {
        $product = Product::factory()->create([
            'sku' => 'KEYBOARD-001',
        ]);

        $stock = Stock::factory()->create([
            'product_id' => $product->id,
        ]);

        Stock::factory()->create();

        $this->getJson('/api/v1/stocks?search=KEYBOARD-001')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $stock->id);
    }

    public function test_sorts_stocks_by_quantity(): void
    {
        $warehouse = Warehouse::factory()->create();

        $lowStock = Stock::factory()->create([
            'warehouse_id' => $warehouse->id,
            'quantity'     => 10,
        ]);

        $highStock = Stock::factory()->create([
            'warehouse_id' => $warehouse->id,
            'quantity'     => 100,
        ]);

        $this->getJson('/api/v1/stocks?sort=quantity&direction=asc')
            ->assertOk()
            ->assertJsonPath('data.0.id', $lowStock->id)
            ->assertJsonPath('data.1.id', $highStock->id);
    }

    public function test_rejects_invalid_stock_filters(): void
    {
        $this->getJson('/api/v1/stocks?warehouse_id=999999')
            ->assertUnprocessable();
    }

    public function test_paginates_stocks(): void
    {
        Stock::factory()->count(3)->create();

        $this->getJson('/api/v1/stocks?per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.total', 3);
    }
}
