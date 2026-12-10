<?php

namespace Tests\Feature\Api\V1\Catalog;

use App\Models\Category;
use App\Models\Currency;
use App\Models\Product;
use App\Models\Unit;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\UnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\ApiTestCase;

class ProductIndexTest extends ApiTestCase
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

    public function test_guest_cannot_get_products(): void
    {
        $this->unauthenticate();

        $this->getJson('/api/v1/products')
            ->assertUnauthorized();
    }

    public function test_authenticated_user_can_get_products(): void
    {
        $this->getJson('/api/v1/products')
            ->assertOk()
            ->assertJsonStructure([
                'data',
                'links',
                'meta',
            ]);
    }

    public function test_authenticated_user_can_search_products_by_name(): void
    {
        Product::factory()->create([
            'name' => 'Wireless Keyboard',
            'sku'  => 'TEST-KEYBOARD-001',
        ]);

        Product::factory()->create([
            'name' => 'Office Chair',
            'sku'  => 'TEST-CHAIR-001',
        ]);

        $this->getJson('/api/v1/products?search=Wireless')
            ->assertOk()
            ->assertJsonFragment([
                'name' => 'Wireless Keyboard',
                'sku'  => 'TEST-KEYBOARD-001',
            ])
            ->assertJsonMissing([
                'name' => 'Office Chair',
                'sku'  => 'TEST-CHAIR-001',
            ]);
    }

    public function test_authenticated_user_can_search_products_by_sku(): void
    {
        Product::factory()->create([
            'name' => 'Wireless Keyboard',
            'sku'  => 'TEST-KEYBOARD-001',
        ]);

        Product::factory()->create([
            'name' => 'Office Chair',
            'sku'  => 'TEST-CHAIR-001',
        ]);

        $this->getJson('/api/v1/products?search=TEST-CHAIR')
            ->assertOk()
            ->assertJsonFragment([
                'name' => 'Office Chair',
                'sku'  => 'TEST-CHAIR-001',
            ])
            ->assertJsonMissing([
                'name' => 'Wireless Keyboard',
                'sku'  => 'TEST-KEYBOARD-001',
            ]);
    }

    public function test_authenticated_user_can_filter_products_by_category(): void
    {
        $category = Category::factory()->create([
            'name' => 'Electronics',
        ]);

        $otherCategory = Category::factory()->create([
            'name' => 'Furniture',
        ]);

        Product::factory()->create([
            'category_id' => $category->id,
            'name'        => 'Wireless Keyboard',
            'sku'         => 'TEST-KEYBOARD-001',
        ]);

        Product::factory()->create([
            'category_id' => $otherCategory->id,
            'name'        => 'Office Chair',
            'sku'         => 'TEST-CHAIR-001',
        ]);

        $this->getJson("/api/v1/products?category_id={$category->id}")
            ->assertOk()
            ->assertJsonFragment([
                'sku' => 'TEST-KEYBOARD-001',
            ])
            ->assertJsonMissing([
                'sku' => 'TEST-CHAIR-001',
            ]);
    }

    public function test_authenticated_user_can_filter_products_by_parent_category(): void
    {
        $parentCategory = Category::factory()->create([
            'name' => 'Electronics',
        ]);

        $childCategory = Category::factory()->create([
            'name'      => 'Computers',
            'parent_id' => $parentCategory->id,
        ]);

        Product::factory()->create([
            'category_id' => $parentCategory->id,
            'name'        => 'Smartphone',
            'sku'         => 'TEST-PHONE-001',
        ]);

        Product::factory()->create([
            'category_id' => $childCategory->id,
            'name'        => 'Laptop',
            'sku'         => 'TEST-LAPTOP-001',
        ]);

        $this->getJson("/api/v1/products?category_id={$parentCategory->id}")
            ->assertOk()
            ->assertJsonFragment([
                'sku' => 'TEST-PHONE-001',
            ])
            ->assertJsonFragment([
                'sku' => 'TEST-LAPTOP-001',
            ]);
    }

    public function test_authenticated_user_can_filter_products_by_unit(): void
    {
        $piece = Unit::query()->where('code', 'piece')->firstOrFail();
        $kilogram = Unit::query()->where('code', 'kilogram')->firstOrFail();

        Product::factory()->create([
            'unit_id' => $piece->id,
            'sku'     => 'TEST-PIECE-001',
        ]);

        Product::factory()->create([
            'unit_id' => $kilogram->id,
            'sku'     => 'TEST-KILOGRAM-001',
        ]);

        $this->getJson("/api/v1/products?unit_id={$piece->id}")
            ->assertOk()
            ->assertJsonFragment(['sku' => 'TEST-PIECE-001'])
            ->assertJsonMissing(['sku' => 'TEST-KILOGRAM-001']);
    }

    public function test_authenticated_user_can_filter_products_by_currency(): void
    {
        $kzt = Currency::query()->where('code', 'KZT')->firstOrFail();
        $usd = Currency::query()->where('code', 'USD')->firstOrFail();

        Product::factory()->create([
            'currency_id' => $kzt->id,
            'sku'         => 'TEST-KZT-001',
        ]);

        Product::factory()->create([
            'currency_id' => $usd->id,
            'sku'         => 'TEST-USD-001',
        ]);

        $this->getJson("/api/v1/products?currency_id={$kzt->id}")
            ->assertOk()
            ->assertJsonFragment(['sku' => 'TEST-KZT-001'])
            ->assertJsonMissing(['sku' => 'TEST-USD-001']);
    }

    public function test_authenticated_user_can_filter_products_by_active_status(): void
    {
        Product::factory()->create([
            'is_active' => true,
            'sku'       => 'TEST-ACTIVE-001',
        ]);

        Product::factory()->create([
            'is_active' => false,
            'sku'       => 'TEST-INACTIVE-001',
        ]);

        $this->getJson('/api/v1/products?is_active=0')
            ->assertOk()
            ->assertJsonFragment(['sku' => 'TEST-INACTIVE-001'])
            ->assertJsonMissing(['sku' => 'TEST-ACTIVE-001']);
    }

    public function test_authenticated_user_can_sort_products_by_name(): void
    {
        Product::factory()->create([
            'name' => 'Wireless Mouse',
            'sku'  => 'TEST-MOUSE-001',
        ]);

        Product::factory()->create([
            'name' => 'Keyboard',
            'sku'  => 'TEST-KEYBOARD-001',
        ]);

        $this->getJson('/api/v1/products?sort=name&direction=asc')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Keyboard')
            ->assertJsonPath('data.1.name', 'Wireless Mouse');
    }

    public function test_authenticated_user_can_paginate_products(): void
    {
        Product::factory()->count(3)->create();

        $this->getJson('/api/v1/products?per_page=2&page=1')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.last_page', 2);
    }

    public function test_it_rejects_invalid_sort_parameter(): void
    {
        $this->getJson('/api/v1/products?sort=unknown')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('sort');
    }

    public function test_it_rejects_invalid_sort_direction(): void
    {
        $this->getJson('/api/v1/products?direction=random')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('direction');
    }

    public function test_it_rejects_per_page_greater_than_100(): void
    {
        $this->getJson('/api/v1/products?per_page=101')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('per_page');
    }

    public function test_filtering_by_category_excludes_products_from_inactive_children(): void
    {
        $parent = Category::factory()->create([
            'is_active' => true,
        ]);

        $inactiveChild = Category::factory()->create([
            'parent_id' => $parent->id,
            'is_active' => false,
        ]);

        $product = Product::factory()->create([
            'category_id' => $inactiveChild->id,
            'is_active'   => true,
        ]);

        $this->getJson("/api/v1/products?category_id={$parent->id}")
            ->assertOk()
            ->assertJsonMissing([
                'id'  => $product->id,
                'sku' => $product->sku,
            ]);
    }

    public function test_it_rejects_inactive_category_filter(): void
    {
        $category = Category::factory()->create([
            'is_active' => false,
        ]);

        $this->getJson("/api/v1/products?category_id={$category->id}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('category_id');
    }

    public function test_authenticated_user_can_sort_products_by_sku(): void
    {
        Product::factory()->create([
            'sku' => 'SKU-B',
        ]);

        Product::factory()->create([
            'sku' => 'SKU-A',
        ]);

        $this->getJson('/api/v1/products?sort=sku&direction=asc')
            ->assertOk()
            ->assertJsonPath('data.0.sku', 'SKU-A')
            ->assertJsonPath('data.1.sku', 'SKU-B');
    }

    public function test_authenticated_user_can_sort_products_by_price(): void
    {
        Product::factory()->create([
            'sku'   => 'PRICE-100',
            'price' => '100.0000',
        ]);

        Product::factory()->create([
            'sku'   => 'PRICE-50',
            'price' => '50.0000',
        ]);

        $this->getJson('/api/v1/products?sort=price&direction=asc')
            ->assertOk()
            ->assertJsonPath('data.0.sku', 'PRICE-50')
            ->assertJsonPath('data.1.sku', 'PRICE-100');
    }


    public function test_product_resource_returns_reference_ids_instead_of_nested_resources(): void
    {
        $category = Category::factory()->create();
        $unit = Unit::query()->where('code', 'piece')->firstOrFail();
        $currency = Currency::query()->where('code', 'KZT')->firstOrFail();

        $product = Product::factory()->create([
            'category_id' => $category->id,
            'unit_id'     => $unit->id,
            'currency_id' => $currency->id,
        ]);

        $this->getJson('/api/v1/products')
            ->assertOk()
            ->assertJsonPath('data.0.id', $product->id)
            ->assertJsonPath('data.0.category_id', $category->id)
            ->assertJsonPath('data.0.unit_id', $unit->id)
            ->assertJsonPath('data.0.currency_id', $currency->id)
            ->assertJsonMissingPath('data.0.category')
            ->assertJsonMissingPath('data.0.unit')
            ->assertJsonMissingPath('data.0.currency');
    }
}
