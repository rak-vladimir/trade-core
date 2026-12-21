<?php

namespace Tests\Feature\Api\V1\Sales;

use App\Models\Currency;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Stock;
use App\Models\Warehouse;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\UnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\ApiTestCase;

class OrderStoreTest extends ApiTestCase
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

    public function test_rejects_unauthenticated_order_creation(): void
    {
        $this->unauthenticate();

        $response = $this->postJson('/api/v1/orders', []);
        $response->assertUnauthorized();

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_creates_order_without_changing_stock(): void
    {
        $user = $this->authenticate();
        $customer = Customer::factory()->create();
        $warehouse = Warehouse::factory()->create();
        $product = Product::factory()->create([
            'price' => '12.5000',
        ]);

        Stock::factory()->create([
            'warehouse_id' => $warehouse->id,
            'product_id'   => $product->id,
            'quantity'     => '10.0000',
        ]);

        $response = $this->postJson('/api/v1/orders', [
            'customer_id'  => $customer->id,
            'warehouse_id' => $warehouse->id,
            'items'        => [
                [
                    'product_id' => $product->id,
                    'quantity'   => '2.0000',
                ],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.currency.id', $product->currency_id)
            ->assertJsonPath('data.items.0.product.id', $product->id);

        $order = Order::query()->firstOrFail();

        $this->assertDatabaseHas('orders', [
            'id'           => $order->id,
            'customer_id'  => $customer->id,
            'warehouse_id' => $warehouse->id,
            'user_id'      => $user->id,
            'currency_id'  => $product->currency_id,
            'status'       => 'draft',
            'total_amount' => '25.0000',
        ]);

        $this->assertDatabaseHas('order_items', [
            'order_id'    => $order->id,
            'product_id'  => $product->id,
            'quantity'    => '2.0000',
            'unit_price'  => '12.5000',
            'total_price' => '25.0000',
        ]);

        $this->assertDatabaseHas('stocks', [
            'warehouse_id'      => $warehouse->id,
            'product_id'        => $product->id,
            'quantity'          => '10.0000',
            'reserved_quantity' => '0.0000',
        ]);

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_rejects_order_confirmation_when_stock_is_insufficient(): void
    {
        $this->authenticate();

        $customer = Customer::factory()->create();
        $warehouse = Warehouse::factory()->create();
        $product = Product::factory()->create();

        Stock::factory()->create([
            'warehouse_id' => $warehouse->id,
            'product_id'   => $product->id,
            'quantity'     => '1.0000',
        ]);

        $this->postJson('/api/v1/orders', [
            'customer_id'  => $customer->id,
            'warehouse_id' => $warehouse->id,
            'items'        => [
                [
                    'product_id' => $product->id,
                    'quantity'   => '2.0000',
                ],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.status', 'draft');

        $order = Order::query()->firstOrFail();

        $this->postJson("/api/v1/orders/{$order->id}/confirm")
            ->assertUnprocessable();

        $this->assertDatabaseHas('orders', [
            'id'     => $order->id,
            'status' => 'draft',
        ]);

        $this->assertDatabaseHas('stocks', [
            'warehouse_id'      => $warehouse->id,
            'product_id'        => $product->id,
            'quantity'          => '1.0000',
            'reserved_quantity' => '0.0000',
        ]);

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_rejects_order_confirmation_without_stock_record(): void
    {
        $this->authenticate();

        $customer = Customer::factory()->create();
        $warehouse = Warehouse::factory()->create();
        $product = Product::factory()->create();

        $this->postJson('/api/v1/orders', [
            'customer_id'  => $customer->id,
            'warehouse_id' => $warehouse->id,
            'items'        => [
                [
                    'product_id' => $product->id,
                    'quantity'   => '1.0000',
                ],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.status', 'draft');

        $order = Order::query()->firstOrFail();

        $this->postJson("/api/v1/orders/{$order->id}/confirm")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items');

        $this->assertDatabaseHas('orders', [
            'id'     => $order->id,
            'status' => 'draft',
        ]);

        $this->assertDatabaseCount('order_items', 1);
        $this->assertDatabaseCount('stock_movements', 0);

        $this->assertDatabaseMissing('stocks', [
            'warehouse_id' => $warehouse->id,
            'product_id'   => $product->id,
        ]);
    }

    public function test_rolls_back_order_confirmation_when_any_product_has_insufficient_stock(): void
    {
        $this->authenticate();

        $customer = Customer::factory()->create();
        $warehouse = Warehouse::factory()->create();

        $currency = Currency::query()->firstOrFail();

        $firstProduct = Product::factory()->create([
            'currency_id' => $currency->id,
        ]);

        $secondProduct = Product::factory()->create([
            'currency_id' => $currency->id,
        ]);

        Stock::factory()->create([
            'warehouse_id' => $warehouse->id,
            'product_id'   => $firstProduct->id,
            'quantity'     => '10.0000',
        ]);

        Stock::factory()->create([
            'warehouse_id' => $warehouse->id,
            'product_id'   => $secondProduct->id,
            'quantity'     => '1.0000',
        ]);

        $this->postJson('/api/v1/orders', [
            'customer_id'  => $customer->id,
            'warehouse_id' => $warehouse->id,
            'items'        => [
                [
                    'product_id' => $firstProduct->id,
                    'quantity'   => '2.0000',
                ],
                [
                    'product_id' => $secondProduct->id,
                    'quantity'   => '2.0000',
                ],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.status', 'draft');

        $order = Order::query()->firstOrFail();

        $this->postJson("/api/v1/orders/{$order->id}/confirm")
            ->assertUnprocessable();

        $this->assertDatabaseHas('orders', [
            'id'     => $order->id,
            'status' => 'draft',
        ]);

        $this->assertDatabaseHas('stocks', [
            'warehouse_id'      => $warehouse->id,
            'product_id'        => $firstProduct->id,
            'quantity'          => '10.0000',
            'reserved_quantity' => '0.0000',
        ]);

        $this->assertDatabaseHas('stocks', [
            'warehouse_id'      => $warehouse->id,
            'product_id'        => $secondProduct->id,
            'quantity'          => '1.0000',
            'reserved_quantity' => '0.0000',
        ]);

        $this->assertDatabaseCount('order_items', 2);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_rejects_order_with_products_in_different_currencies(): void
    {
        $customer = Customer::factory()->create();
        $warehouse = Warehouse::factory()->create();

        $currencies = Currency::query()
            ->orderBy('id')
            ->take(2)
            ->get();

        $this->assertCount(2, $currencies);

        $firstProduct = Product::factory()->create([
            'currency_id' => $currencies[0]->id,
        ]);

        $secondProduct = Product::factory()->create([
            'currency_id' => $currencies[1]->id,
        ]);

        foreach ([$firstProduct, $secondProduct] as $product) {
            Stock::factory()->create([
                'warehouse_id' => $warehouse->id,
                'product_id'   => $product->id,
                'quantity'     => '10.0000',
            ]);
        }

        $response = $this->postJson('/api/v1/orders', [
            'customer_id'  => $customer->id,
            'warehouse_id' => $warehouse->id,
            'items'        => [
                [
                    'product_id' => $firstProduct->id,
                    'quantity'   => '1.0000',
                ],
                [
                    'product_id' => $secondProduct->id,
                    'quantity'   => '1.0000',
                ],
            ],
        ]);

        $response->assertUnprocessable();

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('stock_movements', 0);

        $this->assertDatabaseHas('stocks', [
            'warehouse_id' => $warehouse->id,
            'product_id'   => $firstProduct->id,
            'quantity'     => '10.0000',
        ]);

        $this->assertDatabaseHas('stocks', [
            'warehouse_id' => $warehouse->id,
            'product_id'   => $secondProduct->id,
            'quantity'     => '10.0000',
        ]);
    }

    public function test_rejects_order_creation_for_inactive_customer(): void
    {
        $customer = Customer::factory()->inactive()->create();
        $warehouse = Warehouse::factory()->create();
        $product = Product::factory()->create();

        $response = $this->postJson('/api/v1/orders', [
            'customer_id'  => $customer->id,
            'warehouse_id' => $warehouse->id,
            'items'        => [
                [
                    'product_id' => $product->id,
                    'quantity'   => '1.0000',
                ],
            ],
        ]);

        $response->assertUnprocessable();

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_rejects_order_creation_for_inactive_warehouse(): void
    {
        $customer = Customer::factory()->create();
        $warehouse = Warehouse::factory()->create([
            'is_active' => false,
        ]);
        $product = Product::factory()->create();

        $response = $this->postJson('/api/v1/orders', [
            'customer_id'  => $customer->id,
            'warehouse_id' => $warehouse->id,
            'items'        => [
                [
                    'product_id' => $product->id,
                    'quantity'   => '1.0000',
                ],
            ],
        ]);

        $response->assertUnprocessable();

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_rejects_order_creation_with_inactive_product(): void
    {
        $customer = Customer::factory()->create();
        $warehouse = Warehouse::factory()->create();
        $product = Product::factory()->create([
            'is_active' => false,
        ]);

        $response = $this->postJson('/api/v1/orders', [
            'customer_id'  => $customer->id,
            'warehouse_id' => $warehouse->id,
            'items'        => [
                [
                    'product_id' => $product->id,
                    'quantity'   => '1.0000',
                ],
            ],
        ]);

        $response->assertUnprocessable();

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_rejects_order_when_item_total_exceeds_decimal_limit(): void
    {
        $customer = Customer::factory()->create();
        $warehouse = Warehouse::factory()->create();

        $product = Product::factory()->create([
            'price' => '9999999999999999.9999',
        ]);

        Stock::factory()->create([
            'warehouse_id' => $warehouse->id,
            'product_id'   => $product->id,
            'quantity'     => '2.0000',
        ]);

        $response = $this->postJson('/api/v1/orders', [
            'customer_id'  => $customer->id,
            'warehouse_id' => $warehouse->id,
            'items'        => [
                [
                    'product_id' => $product->id,
                    'quantity'   => '2.0000',
                ],
            ],
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('items');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('stock_movements', 0);

        $this->assertDatabaseHas('stocks', [
            'warehouse_id' => $warehouse->id,
            'product_id'   => $product->id,
            'quantity'     => '2.0000',
        ]);
    }

    public function test_rejects_order_when_order_total_exceeds_decimal_limit(): void
    {
        $customer = Customer::factory()->create();
        $warehouse = Warehouse::factory()->create();

        $currency = Currency::query()->firstOrFail();

        $products = Product::factory()->count(2)->create([
            'currency_id' => $currency->id,
            'price'       => '6000000000000000.0000',
        ]);

        foreach ($products as $product) {
            Stock::factory()->create([
                'warehouse_id' => $warehouse->id,
                'product_id'   => $product->id,
                'quantity'     => '1.0000',
            ]);
        }

        $response = $this->postJson('/api/v1/orders', [
            'customer_id'  => $customer->id,
            'warehouse_id' => $warehouse->id,
            'items'        => $products->map(fn(Product $product) => [
                'product_id' => $product->id,
                'quantity'   => '1.0000',
            ])->all(),
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('items');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('stock_movements', 0);

        foreach ($products as $product) {
            $this->assertDatabaseHas('stocks', [
                'warehouse_id' => $warehouse->id,
                'product_id'   => $product->id,
                'quantity'     => '1.0000',
            ]);
        }
    }

    public function test_rejects_duplicate_products_in_order(): void
    {
        $customer = Customer::factory()->create();
        $warehouse = Warehouse::factory()->create();
        $product = Product::factory()->create();

        Stock::factory()->create([
            'warehouse_id' => $warehouse->id,
            'product_id'   => $product->id,
            'quantity'     => '10.0000',
        ]);

        $this->postJson('/api/v1/orders', [
            'customer_id'  => $customer->id,
            'warehouse_id' => $warehouse->id,
            'items'        => [
                [
                    'product_id' => $product->id,
                    'quantity'   => '2.0000',
                ],
                [
                    'product_id' => $product->id,
                    'quantity'   => '3.0000',
                ],
            ],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items.1.product_id');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('stock_movements', 0);

        $this->assertDatabaseHas('stocks', [
            'warehouse_id' => $warehouse->id,
            'product_id'   => $product->id,
            'quantity'     => '10.0000',
        ]);
    }

    public function test_rejects_invalid_order_item_quantities(): void
    {
        $customer = Customer::factory()->create();
        $warehouse = Warehouse::factory()->create();
        $product = Product::factory()->create();

        Stock::factory()->create([
            'warehouse_id' => $warehouse->id,
            'product_id'   => $product->id,
            'quantity'     => '10.0000',
        ]);

        foreach ([
                     '0',
                     '-1',
                     '1.00000',
                     '10000000000000000',
                     'invalid',
                 ] as $quantity) {
            $this->postJson('/api/v1/orders', [
                'customer_id'  => $customer->id,
                'warehouse_id' => $warehouse->id,
                'items'        => [
                    [
                        'product_id' => $product->id,
                        'quantity'   => $quantity,
                    ],
                ],
            ])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('items.0.quantity');
        }

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('stock_movements', 0);

        $this->assertDatabaseHas('stocks', [
            'warehouse_id' => $warehouse->id,
            'product_id'   => $product->id,
            'quantity'     => '10.0000',
        ]);
    }

    public function test_creates_order_with_minimum_quantity_precision(): void
    {
        $customer = Customer::factory()->create();
        $warehouse = Warehouse::factory()->create();
        $product = Product::factory()
            ->withUnitDecimalPlaces(4)
            ->create([
                'price' => '100.0000',
            ]);

        Stock::factory()->create([
            'warehouse_id' => $warehouse->id,
            'product_id'   => $product->id,
            'quantity'     => '1.0000',
        ]);

        $this->postJson('/api/v1/orders', [
            'customer_id'  => $customer->id,
            'warehouse_id' => $warehouse->id,
            'items'        => [
                [
                    'product_id' => $product->id,
                    'quantity'   => '0.0001',
                ],
            ],
        ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.items.0.quantity', '0.0001')
            ->assertJsonPath('data.items.0.total_price', '0.0100');

        $this->assertDatabaseHas('stocks', [
            'warehouse_id'      => $warehouse->id,
            'product_id'        => $product->id,
            'quantity'          => '1.0000',
            'reserved_quantity' => '0.0000',
        ]);

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_items', 1);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_validates_order_quantity_precision_against_product_unit(): void
    {
        $customer = Customer::factory()->create();
        $warehouse = Warehouse::factory()->create();

        $cases = [
            0 => ['valid' => '1.0000', 'invalid' => '1.1'],
            2 => ['valid' => '1.2500', 'invalid' => '1.251'],
            3 => ['valid' => '1.2340', 'invalid' => '1.2341'],
            4 => ['valid' => '1.2345', 'invalid' => '1.23456'],
        ];

        foreach ($cases as $decimalPlaces => $quantities) {
            $product = Product::factory()
                ->withUnitDecimalPlaces($decimalPlaces)
                ->create();

            Stock::factory()->create([
                'warehouse_id' => $warehouse->id,
                'product_id'   => $product->id,
                'quantity'     => '100.0000',
            ]);

            $payload = [
                'customer_id'  => $customer->id,
                'warehouse_id' => $warehouse->id,
                'items'        => [
                    [
                        'product_id' => $product->id,
                        'quantity'   => $quantities['valid'],
                    ],
                ],
            ];

            $this->postJson('/api/v1/orders', $payload)
                ->assertCreated();

            $payload['items'][0]['quantity'] = $quantities['invalid'];

            $this->postJson('/api/v1/orders', $payload)
                ->assertUnprocessable()
                ->assertJsonValidationErrors('items.0.quantity');
        }
    }

    public function test_confirms_order_and_reserves_stock(): void
    {
        $this->authenticate();

        $customer = Customer::factory()->create();
        $warehouse = Warehouse::factory()->create();
        $product = Product::factory()->create();

        $stock = Stock::factory()->create([
            'warehouse_id'      => $warehouse->id,
            'product_id'        => $product->id,
            'quantity'          => '10.0000',
            'reserved_quantity' => '3.0000',
        ]);

        $this->postJson('/api/v1/orders', [
            'customer_id'  => $customer->id,
            'warehouse_id' => $warehouse->id,
            'items'        => [
                [
                    'product_id' => $product->id,
                    'quantity'   => '4.0000',
                ],
            ],
        ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'draft');

        $order = Order::query()->firstOrFail();

        $this->postJson("/api/v1/orders/{$order->id}/confirm")
            ->assertOk()
            ->assertJsonPath('data.status', 'confirmed');

        $this->assertDatabaseHas('orders', [
            'id'     => $order->id,
            'status' => 'confirmed',
        ]);

        $this->assertDatabaseHas('stocks', [
            'id'                => $stock->id,
            'quantity'          => '10.0000',
            'reserved_quantity' => '7.0000',
        ]);

        $this->assertDatabaseCount('stock_movements', 0);
    }
}
