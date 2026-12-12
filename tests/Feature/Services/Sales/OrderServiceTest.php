<?php

namespace Tests\Feature\Services\Sales;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Stock;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Sales\OrderService;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\UnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OrderServiceTest extends TestCase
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

    public function test_rejects_quantity_exceeding_product_unit_precision(): void
    {
        $user = User::factory()->create();
        $customer = Customer::factory()->create();
        $warehouse = Warehouse::factory()->create();

        $product = Product::factory()
            ->withUnitDecimalPlaces(2)
            ->create();

        Stock::factory()->create([
            'warehouse_id' => $warehouse->id,
            'product_id'   => $product->id,
            'quantity'     => '10.0000',
        ]);

        try {
            app(OrderService::class)->create([
                'customer_id'  => $customer->id,
                'warehouse_id' => $warehouse->id,
                'items'        => [
                    [
                        'product_id' => $product->id,
                        'quantity'   => '1.251',
                    ],
                ],
            ], $user->id);

            $this->fail('Expected a validation exception.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'items.0.quantity',
                $exception->errors(),
            );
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

    public function test_rejects_invalid_quantity_format(): void
    {
        $user = User::factory()->create();
        $customer = Customer::factory()->create();
        $warehouse = Warehouse::factory()->create();

        $product = Product::factory()->create();

        Stock::factory()->create([
            'warehouse_id' => $warehouse->id,
            'product_id'   => $product->id,
            'quantity'     => '10.0000',
        ]);

        foreach (['abc', '1e3', '12345678901234567', '1.12345'] as $quantity) {
            try {
                app(OrderService::class)->create([
                    'customer_id'  => $customer->id,
                    'warehouse_id' => $warehouse->id,
                    'items'        => [
                        [
                            'product_id' => $product->id,
                            'quantity'   => $quantity,
                        ],
                    ],
                ], $user->id);

                $this->fail("Order accepted invalid quantity [{$quantity}].");
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey(
                    'items.0.quantity',
                    $exception->errors(),
                );
            }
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

    public function test_calculates_order_item_total_with_half_away_from_zero_rounding(): void
    {
        $user = User::factory()->create();
        $customer = Customer::factory()->create();
        $warehouse = Warehouse::factory()->create();

        $product = Product::factory()
            ->withUnitDecimalPlaces(4)
            ->create([
                'price' => '0.0001',
            ]);

        Stock::factory()->create([
            'warehouse_id' => $warehouse->id,
            'product_id'   => $product->id,
            'quantity'     => '1.0000',
        ]);

        $order = app(OrderService::class)->create([
            'customer_id'  => $customer->id,
            'warehouse_id' => $warehouse->id,
            'items'        => [
                [
                    'product_id' => $product->id,
                    'quantity'   => '0.5000',
                ],
            ],
        ], $user->id);

        $this->assertSame('0.0001', $order->items->first()->total_price);
        $this->assertSame('0.0001', $order->total_amount);
    }
}
