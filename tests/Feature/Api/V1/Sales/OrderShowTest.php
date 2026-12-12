<?php

namespace Tests\Feature\Api\V1\Sales;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\UnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\ApiTestCase;

class OrderShowTest extends ApiTestCase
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

    public function test_returns_order_with_all_related_fields(): void
    {
        $order = Order::factory()->create([
            'total_amount' => '125.0000',
            'comment'      => 'Priority delivery',
        ]);

        $this->getJson("/api/v1/orders/{$order->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $order->id)
            ->assertJsonPath('data.number', $order->number)
            ->assertJsonPath('data.status', $order->status->value)
            ->assertJsonPath('data.total_amount', '125.0000')
            ->assertJsonPath('data.comment', 'Priority delivery')
            ->assertJsonPath('data.customer.id', $order->customer_id)
            ->assertJsonPath('data.customer.name', $order->customer->name)
            ->assertJsonPath('data.currency.id', $order->currency_id)
            ->assertJsonPath('data.currency.code', $order->currency->code)
            ->assertJsonPath('data.currency.symbol', $order->currency->symbol)
            ->assertJsonPath('data.currency.decimal_places', $order->currency->decimal_places)
            ->assertJsonPath('data.warehouse.id', $order->warehouse_id)
            ->assertJsonPath('data.warehouse.code', $order->warehouse->code)
            ->assertJsonPath('data.warehouse.name', $order->warehouse->name)
            ->assertJsonPath('data.user.id', $order->user_id)
            ->assertJsonPath('data.user.name', $order->user->name)
            ->assertJsonPath('data.items', [])
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'number',
                    'status',
                    'total_amount',
                    'comment',
                    'customer'  => ['id', 'name'],
                    'currency'  => ['id', 'code', 'symbol', 'decimal_places'],
                    'warehouse' => ['id', 'code', 'name'],
                    'user'      => ['id', 'name'],
                    'items',
                    'created_at',
                    'updated_at',
                ],
            ]);
    }

    public function test_returns_order_items_with_product_fields(): void
    {
        $order = Order::factory()->create();

        $product = Product::factory()->create([
            'price' => '15.0000',
        ]);

        $item = OrderItem::factory()->create([
            'order_id'    => $order->id,
            'product_id'  => $product->id,
            'quantity'    => '3.0000',
            'unit_price'  => '15.0000',
            'total_price' => '45.0000',
        ]);

        $this->getJson("/api/v1/orders/{$order->id}")
            ->assertOk()
            ->assertJsonPath('data.items.0.id', $item->id)
            ->assertJsonPath('data.items.0.product.id', $product->id)
            ->assertJsonPath('data.items.0.product.sku', $product->sku)
            ->assertJsonPath('data.items.0.product.name', $product->name)
            ->assertJsonPath('data.items.0.quantity', '3.0000')
            ->assertJsonPath('data.items.0.unit_price', '15.0000')
            ->assertJsonPath('data.items.0.total_price', '45.0000')
            ->assertJsonPath('data.items.0.product.unit.decimal_places', $product->unit->decimal_places)
            ->assertJsonMissingPath('data.items.0.product.price')
            ->assertJsonMissingPath('data.items.0.product.description')
            ->assertJsonStructure([
                'data' => [
                    'items' => [
                        '*' => [
                            'id',
                            'quantity',
                            'unit_price',
                            'total_price',
                            'product' => [
                                'id',
                                'sku',
                                'name',
                                'unit' => [
                                    'decimal_places',
                                ],
                            ],
                        ],
                    ],
                ],
            ]);
    }

    public function test_returns_order_with_multiple_items(): void
    {
        $order = Order::factory()->create();

        $firstProduct = Product::factory()->create();
        $secondProduct = Product::factory()->create();

        $firstItem = OrderItem::factory()->create([
            'order_id'   => $order->id,
            'product_id' => $firstProduct->id,
        ]);

        $secondItem = OrderItem::factory()->create([
            'order_id'   => $order->id,
            'product_id' => $secondProduct->id,
        ]);

        $this->getJson("/api/v1/orders/{$order->id}")
            ->assertOk()
            ->assertJsonCount(2, 'data.items')
            ->assertJsonFragment([
                'id'  => $firstItem->id,
                'sku' => $firstProduct->sku,
            ])
            ->assertJsonFragment([
                'id'  => $secondItem->id,
                'sku' => $secondProduct->sku,
            ]);
    }

    public function test_returns_not_found_for_nonexistent_order(): void
    {
        $this->getJson('/api/v1/orders/999999')
            ->assertNotFound();
    }

    public function test_rejects_unauthenticated_order_view(): void
    {
        $this->unauthenticate();

        $order = Order::factory()->create();

        $this->getJson("/api/v1/orders/{$order->id}")
            ->assertUnauthorized();
    }
}
