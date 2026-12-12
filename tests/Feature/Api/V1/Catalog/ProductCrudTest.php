<?php

namespace Tests\Feature\Api\V1\Catalog;

use App\Models\Category;
use App\Models\Currency;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Unit;
use App\Models\Warehouse;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\UnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\ApiTestCase;

class ProductCrudTest extends ApiTestCase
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

    private function productData(array $overrides = []): array
    {
        return array_merge([
            'category_id' => Category::factory()->create()->id,
            'unit_id'     => Unit::query()->where('is_active', true)->firstOrFail()->id,
            'currency_id' => Currency::query()->where('is_active', true)->firstOrFail()->id,
            'sku'         => 'TEST-' . fake()->unique()->numerify('######'),
            'name'        => 'Test product',
            'description' => 'Test description',
            'price'       => '125.5000',
            'is_active'   => true,
        ], $overrides);
    }

    public function test_creates_product(): void
    {
        $data = $this->productData();

        $this->postJson('/api/v1/products', $data)
            ->assertCreated()
            ->assertJsonPath('data.sku', $data['sku'])
            ->assertJsonPath('data.name', $data['name'])
            ->assertJsonPath('data.price', '125.5000')
            ->assertJsonPath('data.category_id', $data['category_id'])
            ->assertJsonPath('data.unit_id', $data['unit_id'])
            ->assertJsonPath('data.currency_id', $data['currency_id']);

        $this->assertDatabaseHas('products', [
            'sku'  => $data['sku'],
            'name' => $data['name'],
        ]);
    }

    public function test_requires_product_fields(): void
    {
        $this->postJson('/api/v1/products', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'category_id',
                'unit_id',
                'currency_id',
                'sku',
                'name',
                'price',
            ]);
    }

    public function test_rejects_duplicate_product_sku(): void
    {
        $product = Product::factory()->create();

        $this->postJson('/api/v1/products', $this->productData([
            'sku' => $product->sku,
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('sku');
    }

    public function test_rejects_inactive_category_for_product(): void
    {
        $category = Category::factory()->create([
            'is_active' => false,
        ]);

        $this->postJson('/api/v1/products', $this->productData([
            'category_id' => $category->id,
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('category_id');
    }

    public function test_rejects_product_price_exceeding_decimal_precision(): void
    {
        $this->postJson('/api/v1/products', $this->productData([
            'price' => '10000000000000000.0000',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('price');
    }

    public function test_returns_product_details(): void
    {
        $product = Product::factory()->create();

        $this->getJson("/api/v1/products/{$product->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $product->id)
            ->assertJsonPath('data.sku', $product->sku)
            ->assertJsonPath('data.category_id', $product->category_id)
            ->assertJsonPath('data.unit_id', $product->unit_id)
            ->assertJsonPath('data.currency_id', $product->currency_id)
            ->assertJsonStructure([
                'data' => [
                    'category_id',
                    'unit_id',
                    'currency_id',
                ],
            ]);
    }

    public function test_updates_product(): void
    {
        $product = Product::factory()->create();

        $this->patchJson("/api/v1/products/{$product->id}", [
            'name'        => 'Updated product',
            'price'       => '250.7500',
            'description' => 'Updated description',
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Updated product')
            ->assertJsonPath('data.price', '250.7500')
            ->assertJsonPath('data.description', 'Updated description');

        $this->assertDatabaseHas('products', [
            'id'    => $product->id,
            'name'  => 'Updated product',
            'price' => '250.7500',
        ]);
    }

    public function test_allows_product_to_keep_its_sku_when_updated(): void
    {
        $product = Product::factory()->create();

        $this->patchJson("/api/v1/products/{$product->id}", [
            'sku' => $product->sku,
        ])->assertOk();
    }

    public function test_soft_deletes_product(): void
    {
        $product = Product::factory()->create();

        $this->deleteJson("/api/v1/products/{$product->id}")
            ->assertNoContent();

        $this->assertSoftDeleted('products', [
            'id' => $product->id,
        ]);
    }

    public function test_rejects_deleting_product_with_stock_records(): void
    {
        $product = Product::factory()->create();
        $warehouse = Warehouse::factory()->create();

        DB::table('stocks')->insert([
            'warehouse_id' => $warehouse->id,
            'product_id'   => $product->id,
            'quantity'     => '0.0000',
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);

        $this->deleteJson("/api/v1/products/{$product->id}")
            ->assertConflict();

        $this->assertDatabaseHas('products', [
            'id'         => $product->id,
            'deleted_at' => null,
        ]);
    }

    public function test_rejects_unauthenticated_product_creation(): void
    {
        $this->unauthenticate();

        $this->postJson('/api/v1/products', [])
            ->assertUnauthorized();
    }

    public function test_rejects_unauthenticated_product_deletion(): void
    {
        $this->unauthenticate();

        $product = Product::factory()->create();

        $this->deleteJson("/api/v1/products/{$product->id}")
            ->assertUnauthorized();
    }

    public function test_product_unit_can_be_changed_without_inventory_history(): void
    {
        $product = Product::factory()->create($this->productData());

        $newUnit = Unit::query()
            ->where('is_active', true)
            ->where('id', '!=', $product->unit_id)
            ->firstOrFail();

        $this->putJson("/api/v1/products/{$product->id}", [
            'unit_id' => $newUnit->id,
        ])
            ->assertOk()
            ->assertJsonPath('data.unit_id', $newUnit->id);

        $this->assertDatabaseHas('products', [
            'id'      => $product->id,
            'unit_id' => $newUnit->id,
        ]);
    }

    public function test_product_unit_cannot_be_changed_when_stock_record_exists(): void
    {
        $product = Product::factory()->create($this->productData());
        $newUnit = Unit::query()
            ->where('is_active', true)
            ->where('id', '!=', $product->unit_id)
            ->firstOrFail();

        $warehouse = Warehouse::factory()->create();

        Stock::factory()->create([
            'product_id'   => $product->id,
            'warehouse_id' => $warehouse->id,
            'quantity'     => '0.0000',
        ]);

        $this->putJson("/api/v1/products/{$product->id}", [
            'unit_id' => $newUnit->id,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('unit_id');

        $this->assertDatabaseHas('products', [
            'id'      => $product->id,
            'unit_id' => $product->unit_id,
        ]);
    }

    public function test_product_unit_cannot_be_changed_when_stock_movement_exists(): void
    {
        $product = Product::factory()->create($this->productData());
        $newUnit = Unit::query()
            ->where('is_active', true)
            ->where('id', '!=', $product->unit_id)
            ->firstOrFail();

        StockMovement::factory()->create([
            'product_id' => $product->id,
        ]);

        $this->putJson("/api/v1/products/{$product->id}", [
            'unit_id' => $newUnit->id,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('unit_id');

        $this->assertDatabaseHas('products', [
            'id'      => $product->id,
            'unit_id' => $product->unit_id,
        ]);
    }

    public function test_product_unit_cannot_be_changed_when_order_item_exists(): void
    {
        $product = Product::factory()->create($this->productData());
        $newUnit = Unit::query()
            ->where('is_active', true)
            ->where('id', '!=', $product->unit_id)
            ->firstOrFail();

        OrderItem::factory()->create([
            'product_id' => $product->id,
        ]);

        $this->putJson("/api/v1/products/{$product->id}", [
            'unit_id' => $newUnit->id,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('unit_id');

        $this->assertDatabaseHas('products', [
            'id'      => $product->id,
            'unit_id' => $product->unit_id,
        ]);
    }

    public function test_product_other_attributes_can_be_updated_when_inventory_history_exists(): void
    {
        $product = Product::factory()->create($this->productData());

        Stock::factory()->create([
            'product_id'   => $product->id,
            'warehouse_id' => Warehouse::factory()->create()->id,
            'quantity'     => '0.0000',
        ]);

        $this->putJson("/api/v1/products/{$product->id}", [
            'name'  => 'Updated product',
            'price' => '125.5000',
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Updated product')
            ->assertJsonPath('data.price', '125.5000');

        $this->assertDatabaseHas('products', [
            'id'    => $product->id,
            'name'  => 'Updated product',
            'price' => '125.5000',
        ]);
    }
}
