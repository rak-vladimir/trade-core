<?php

namespace Tests\Feature\Services\Sales;

use App\Enums\OrderStatus;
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
    }

    public function test_rejects_invalid_quantity_format(): void
    {
        $user = User::factory()->create();
        $customer = Customer::factory()->create();
        $warehouse = Warehouse::factory()->create();
        $product = Product::factory()->create();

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

        $stock = Stock::factory()->create([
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

        $this->assertSame(OrderStatus::Draft, $order->status);
        $this->assertSame('0.0001', $order->items->first()->total_price);
        $this->assertSame('0.0001', $order->total_amount);

        $this->assertDatabaseHas('stocks', [
            'id'                => $stock->id,
            'quantity'          => '1.0000',
            'reserved_quantity' => '0.0000',
        ]);

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_confirm_reserves_stock_without_changing_physical_quantity(): void
    {
        [$user, $customer, $warehouse, $product, $stock] = $this->createOrderDependencies(
            quantity: '10.0000',
        );

        $service = app(OrderService::class);

        $order = $service->create(
            $this->orderData($customer, $warehouse, $product, '4.0000'),
            $user->id,
        );

        $confirmed = $service->confirm($order);

        $this->assertSame(OrderStatus::Confirmed, $confirmed->status);

        $this->assertDatabaseHas('stocks', [
            'id'                => $stock->id,
            'quantity'          => '10.0000',
            'reserved_quantity' => '4.0000',
        ]);

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_confirm_rejects_insufficient_available_stock(): void
    {
        [$user, $customer, $warehouse, $product, $stock] = $this->createOrderDependencies(
            quantity: '10.0000',
            reservedQuantity: '7.0000',
        );

        $service = app(OrderService::class);

        $order = $service->create(
            $this->orderData($customer, $warehouse, $product, '4.0000'),
            $user->id,
        );

        try {
            $service->confirm($order);

            $this->fail('Expected a validation exception.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('items', $exception->errors());
        }

        $this->assertDatabaseHas('orders', [
            'id'     => $order->id,
            'status' => OrderStatus::Draft->value,
        ]);

        $this->assertDatabaseHas('stocks', [
            'id'                => $stock->id,
            'quantity'          => '10.0000',
            'reserved_quantity' => '7.0000',
        ]);

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_ship_decreases_physical_and_reserved_quantities(): void
    {
        [$user, $customer, $warehouse, $product, $stock] = $this->createOrderDependencies(
            quantity: '10.0000',
        );

        $service = app(OrderService::class);

        $order = $service->create(
            $this->orderData($customer, $warehouse, $product, '4.0000'),
            $user->id,
        );

        $service->confirm($order);

        $shipped = $service->ship($order, User::factory()->create()->id);

        $this->assertSame(OrderStatus::Shipped, $shipped->status);

        $this->assertDatabaseHas('stocks', [
            'id'                => $stock->id,
            'quantity'          => '6.0000',
            'reserved_quantity' => '0.0000',
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'product_id'        => $product->id,
            'from_warehouse_id' => $warehouse->id,
            'to_warehouse_id'   => null,
            'type'              => 'write_off',
            'quantity'          => '4.0000',
            'reference'         => $order->number,
        ]);

        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_cancel_draft_does_not_change_stock(): void
    {
        [$user, $customer, $warehouse, $product, $stock] = $this->createOrderDependencies(
            quantity: '10.0000',
        );

        $service = app(OrderService::class);

        $order = $service->create(
            $this->orderData($customer, $warehouse, $product, '4.0000'),
            $user->id,
        );

        $cancelled = $service->cancel($order);

        $this->assertSame(OrderStatus::Cancelled, $cancelled->status);

        $this->assertDatabaseHas('stocks', [
            'id'                => $stock->id,
            'quantity'          => '10.0000',
            'reserved_quantity' => '0.0000',
        ]);

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_cancel_confirmed_releases_reservation_without_stock_movement(): void
    {
        [$user, $customer, $warehouse, $product, $stock] = $this->createOrderDependencies(
            quantity: '10.0000',
        );

        $service = app(OrderService::class);

        $order = $service->create(
            $this->orderData($customer, $warehouse, $product, '4.0000'),
            $user->id,
        );

        $service->confirm($order);

        $cancelled = $service->cancel($order);

        $this->assertSame(OrderStatus::Cancelled, $cancelled->status);

        $this->assertDatabaseHas('stocks', [
            'id'                => $stock->id,
            'quantity'          => '10.0000',
            'reserved_quantity' => '0.0000',
        ]);

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_cannot_confirm_order_twice(): void
    {
        [$user, $customer, $warehouse, $product] = $this->createOrderDependencies();

        $service = app(OrderService::class);

        $order = $service->create(
            $this->orderData($customer, $warehouse, $product, '2.0000'),
            $user->id,
        );

        $service->confirm($order);

        $this->expectException(ValidationException::class);

        $service->confirm($order);
    }

    public function test_cannot_ship_draft_order(): void
    {
        [$user, $customer, $warehouse, $product] = $this->createOrderDependencies();

        $service = app(OrderService::class);

        $order = $service->create(
            $this->orderData($customer, $warehouse, $product, '2.0000'),
            $user->id,
        );

        $this->expectException(ValidationException::class);

        $service->ship($order, $user->id);
    }

    private function createOrderDependencies(
        string $quantity = '10.0000',
        string $reservedQuantity = '0.0000',
    ): array
    {
        $user = User::factory()->create();
        $customer = Customer::factory()->create();
        $warehouse = Warehouse::factory()->create();
        $product = Product::factory()
            ->withUnitDecimalPlaces(4)
            ->create();

        $stock = Stock::factory()->create([
            'warehouse_id'      => $warehouse->id,
            'product_id'        => $product->id,
            'quantity'          => $quantity,
            'reserved_quantity' => $reservedQuantity,
        ]);

        return [$user, $customer, $warehouse, $product, $stock];
    }

    private function orderData(
        Customer  $customer,
        Warehouse $warehouse,
        Product   $product,
        string    $quantity,
    ): array
    {
        return [
            'customer_id'  => $customer->id,
            'warehouse_id' => $warehouse->id,
            'items'        => [
                [
                    'product_id' => $product->id,
                    'quantity'   => $quantity,
                ],
            ],
        ];
    }
}
