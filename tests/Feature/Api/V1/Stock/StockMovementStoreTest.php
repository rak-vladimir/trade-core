<?php

namespace Tests\Feature\Api\V1\Stock;

use App\Models\Product;
use App\Models\Stock;
use App\Models\Warehouse;
use App\Services\Inventory\StockMovementService;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\UnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\ApiTestCase;

class StockMovementStoreTest extends ApiTestCase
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

    public function test_receipt_increases_stock_and_creates_movement(): void
    {
        $user = $this->authenticate();
        $product = Product::factory()->create();
        $warehouse = Warehouse::factory()->create();

        Stock::factory()->create([
            'product_id'   => $product->id,
            'warehouse_id' => $warehouse->id,
            'quantity'     => '10.0000',
        ]);

        $this->postJson('/api/v1/stock-movements/receipts', [
            'product_id'      => $product->id,
            'to_warehouse_id' => $warehouse->id,
            'quantity'        => '5.2500',
        ])
            ->assertCreated()
            ->assertJsonPath('data.type', 'receipt')
            ->assertJsonPath('data.quantity', '5.2500');

        $this->assertDatabaseHas('stocks', [
            'product_id'   => $product->id,
            'warehouse_id' => $warehouse->id,
            'quantity'     => '15.2500',
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'product_id'        => $product->id,
            'from_warehouse_id' => null,
            'to_warehouse_id'   => $warehouse->id,
            'type'              => 'receipt',
            'quantity'          => '5.2500',
            'user_id'           => $user->id,
        ]);
    }

    public function test_receipt_creates_stock_if_it_does_not_exist(): void
    {
        $product = Product::factory()->create();
        $warehouse = Warehouse::factory()->create();

        $this->postJson('/api/v1/stock-movements/receipts', [
            'product_id'      => $product->id,
            'to_warehouse_id' => $warehouse->id,
            'quantity'        => '7.0000',
        ])
            ->assertCreated();

        $this->assertDatabaseHas('stocks', [
            'product_id'   => $product->id,
            'warehouse_id' => $warehouse->id,
            'quantity'     => '7.0000',
        ]);
    }

    public function test_write_off_decreases_stock_and_creates_movement(): void
    {
        $user = $this->authenticate();
        $product = Product::factory()->create();
        $warehouse = Warehouse::factory()->create();

        Stock::factory()->create([
            'product_id'   => $product->id,
            'warehouse_id' => $warehouse->id,
            'quantity'     => '10.0000',
        ]);

        $this->postJson('/api/v1/stock-movements/write-offs', [
            'product_id'        => $product->id,
            'from_warehouse_id' => $warehouse->id,
            'quantity'          => '3.5000',
        ])
            ->assertCreated()
            ->assertJsonPath('data.type', 'write_off');

        $this->assertDatabaseHas('stocks', [
            'product_id'   => $product->id,
            'warehouse_id' => $warehouse->id,
            'quantity'     => '6.5000',
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'product_id'        => $product->id,
            'from_warehouse_id' => $warehouse->id,
            'to_warehouse_id'   => null,
            'type'              => 'write_off',
            'quantity'          => '3.5000',
            'user_id'           => $user->id,
        ]);
    }

    public function test_write_off_is_rejected_when_stock_is_insufficient(): void
    {
        $product = Product::factory()->create();
        $warehouse = Warehouse::factory()->create();

        Stock::factory()->create([
            'product_id'   => $product->id,
            'warehouse_id' => $warehouse->id,
            'quantity'     => '2.0000',
        ]);

        $this->postJson('/api/v1/stock-movements/write-offs', [
            'product_id'        => $product->id,
            'from_warehouse_id' => $warehouse->id,
            'quantity'          => '5.0000',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('quantity');

        $this->assertDatabaseHas('stocks', [
            'product_id'   => $product->id,
            'warehouse_id' => $warehouse->id,
            'quantity'     => '2.0000',
        ]);

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_write_off_is_rejected_when_stock_does_not_exist(): void
    {
        $product = Product::factory()->create();
        $warehouse = Warehouse::factory()->create();

        $this->postJson('/api/v1/stock-movements/write-offs', [
            'product_id'        => $product->id,
            'from_warehouse_id' => $warehouse->id,
            'quantity'          => '1.0000',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('quantity');

        $this->assertDatabaseCount('stocks', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_transfer_moves_stock_between_warehouses(): void
    {
        $user = $this->authenticate();
        $product = Product::factory()->create();

        $source = Warehouse::factory()->create();
        $destination = Warehouse::factory()->create();

        Stock::factory()->create([
            'product_id'   => $product->id,
            'warehouse_id' => $source->id,
            'quantity'     => '10.0000',
        ]);

        $this->postJson('/api/v1/stock-movements/transfers', [
            'product_id'        => $product->id,
            'from_warehouse_id' => $source->id,
            'to_warehouse_id'   => $destination->id,
            'quantity'          => '4.0000',
        ])
            ->assertCreated()
            ->assertJsonPath('data.type', 'transfer');

        $this->assertDatabaseHas('stocks', [
            'product_id'   => $product->id,
            'warehouse_id' => $source->id,
            'quantity'     => '6.0000',
        ]);

        $this->assertDatabaseHas('stocks', [
            'product_id'   => $product->id,
            'warehouse_id' => $destination->id,
            'quantity'     => '4.0000',
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'product_id'        => $product->id,
            'from_warehouse_id' => $source->id,
            'to_warehouse_id'   => $destination->id,
            'type'              => 'transfer',
            'quantity'          => '4.0000',
            'user_id'           => $user->id,
        ]);
    }

    public function test_transfer_is_rejected_when_stock_is_insufficient(): void
    {
        $product = Product::factory()->create();

        $source = Warehouse::factory()->create();
        $destination = Warehouse::factory()->create();

        Stock::factory()->create([
            'product_id'   => $product->id,
            'warehouse_id' => $source->id,
            'quantity'     => '2.0000',
        ]);

        $this->postJson('/api/v1/stock-movements/transfers', [
            'product_id'        => $product->id,
            'from_warehouse_id' => $source->id,
            'to_warehouse_id'   => $destination->id,
            'quantity'          => '5.0000',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('quantity');

        $this->assertDatabaseHas('stocks', [
            'product_id'   => $product->id,
            'warehouse_id' => $source->id,
            'quantity'     => '2.0000',
        ]);

        $this->assertDatabaseMissing('stocks', [
            'product_id'   => $product->id,
            'warehouse_id' => $destination->id,
        ]);

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_transfer_between_same_warehouses_is_rejected(): void
    {
        $product = Product::factory()->create();
        $warehouse = Warehouse::factory()->create();

        $this->postJson('/api/v1/stock-movements/transfers', [
            'product_id'        => $product->id,
            'from_warehouse_id' => $warehouse->id,
            'to_warehouse_id'   => $warehouse->id,
            'quantity'          => '1.0000',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('to_warehouse_id');

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_guests_cannot_create_stock_movements(): void
    {
        $this->unauthenticate();

        $product = Product::factory()->create();
        $warehouse = Warehouse::factory()->create();

        $payload = [
            'product_id'      => $product->id,
            'to_warehouse_id' => $warehouse->id,
            'quantity'        => '1.0000',
        ];

        $this->postJson('/api/v1/stock-movements/receipts', $payload)
            ->assertUnauthorized();

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_receipt_is_rejected_when_product_becomes_inactive(): void
    {
        $product = Product::factory()->create([
            'is_active' => false,
        ]);

        $warehouse = Warehouse::factory()->create();
        $user = $this->authenticate();

        try {
            app(StockMovementService::class)->receipt(
                $product->id,
                $warehouse->id,
                '5.0000',
                $user->id,
            );

            $this->fail('Expected a validation exception.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('product_id', $exception->errors());
        }

        $this->assertDatabaseCount('stocks', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_receipt_is_rejected_when_warehouse_becomes_inactive(): void
    {
        $product = Product::factory()->create();

        $warehouse = Warehouse::factory()->create([
            'is_active' => false,
        ]);

        $user = $this->authenticate();

        try {
            app(StockMovementService::class)->receipt(
                $product->id,
                $warehouse->id,
                '5.0000',
                $user->id,
            );

            $this->fail('Expected a validation exception.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('to_warehouse_id', $exception->errors());
        }

        $this->assertDatabaseCount('stocks', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_transfer_is_rejected_when_destination_warehouse_is_inactive(): void
    {
        $product = Product::factory()->create();

        $source = Warehouse::factory()->create();
        $destination = Warehouse::factory()->create([
            'is_active' => false,
        ]);

        $user = $this->authenticate();

        Stock::factory()->create([
            'product_id'   => $product->id,
            'warehouse_id' => $source->id,
            'quantity'     => '10.0000',
        ]);

        try {
            app(StockMovementService::class)->transfer(
                $product->id,
                $source->id,
                $destination->id,
                '5.0000',
                $user->id,
            );

            $this->fail('Expected a validation exception.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('to_warehouse_id', $exception->errors());
        }

        $this->assertDatabaseHas('stocks', [
            'product_id'   => $product->id,
            'warehouse_id' => $source->id,
            'quantity'     => '10.0000',
        ]);

        $this->assertDatabaseMissing('stocks', [
            'product_id'   => $product->id,
            'warehouse_id' => $destination->id,
        ]);

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_transfer_between_same_warehouses_is_rejected_by_service(): void
    {
        $product = Product::factory()->create();

        $warehouse = Warehouse::factory()->create();

        $user = $this->authenticate();

        Stock::factory()->create([
            'product_id'   => $product->id,
            'warehouse_id' => $warehouse->id,
            'quantity'     => '10.0000',
        ]);

        try {
            app(StockMovementService::class)->transfer(
                $product->id,
                $warehouse->id,
                $warehouse->id,
                '5.0000',
                $user->id,
            );

            $this->fail('Expected a validation exception.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('to_warehouse_id', $exception->errors());
        }

        $this->assertDatabaseHas('stocks', [
            'product_id'   => $product->id,
            'warehouse_id' => $warehouse->id,
            'quantity'     => '10.0000',
        ]);

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_invalid_quantities_are_rejected(): void
    {
        $product = Product::factory()->create();
        $warehouse = Warehouse::factory()->create();

        $invalidQuantities = [
            '0',
            '0.0000',
            '-1.0000',
            '1.12345',
            '12345678901234567',
            'invalid',
        ];

        foreach ($invalidQuantities as $quantity) {
            $this->postJson('/api/v1/stock-movements/receipts', [
                'product_id'      => $product->id,
                'to_warehouse_id' => $warehouse->id,
                'quantity'        => $quantity,
            ])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('quantity');
        }

        $this->assertDatabaseCount('stocks', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_reference_and_comment_length_limits_are_enforced(): void
    {
        $product = Product::factory()->create();
        $warehouse = Warehouse::factory()->create();

        $this->postJson('/api/v1/stock-movements/receipts', [
            'product_id'      => $product->id,
            'to_warehouse_id' => $warehouse->id,
            'quantity'        => '1.0000',
            'reference'       => str_repeat('R', 256),
            'comment'         => str_repeat('C', 2001),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'reference',
                'comment',
            ]);

        $this->assertDatabaseCount('stocks', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_receipt_rejects_inactive_products_and_warehouses(): void
    {
        $inactiveProduct = Product::factory()->create([
            'is_active' => false,
        ]);

        $activeProduct = Product::factory()->create();

        $inactiveWarehouse = Warehouse::factory()->create([
            'is_active' => false,
        ]);

        $this->postJson('/api/v1/stock-movements/receipts', [
            'product_id'      => $inactiveProduct->id,
            'to_warehouse_id' => $inactiveWarehouse->id,
            'quantity'        => '1.0000',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'product_id',
                'to_warehouse_id',
            ]);

        $this->postJson('/api/v1/stock-movements/receipts', [
            'product_id'      => $activeProduct->id,
            'to_warehouse_id' => $inactiveWarehouse->id,
            'quantity'        => '1.0000',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('to_warehouse_id');

        $this->assertDatabaseCount('stocks', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_restore_for_cancelled_order_works_with_inactive_product_and_warehouse(): void
    {
        $user = $this->authenticate();

        $product = Product::factory()->create([
            'is_active' => false,
        ]);

        $warehouse = Warehouse::factory()->create([
            'is_active' => false,
        ]);

        Stock::factory()->create([
            'product_id'   => $product->id,
            'warehouse_id' => $warehouse->id,
            'quantity'     => '3.0000',
        ]);

        $movement = app(StockMovementService::class)->restoreForCancelledOrder(
            productId: $product->id,
            warehouseId: $warehouse->id,
            quantity: '2.0000',
            userId: $user->id,
            reference: 'ORD-TEST',
        );

        $this->assertSame('receipt', $movement->type);
        $this->assertSame('2.0000', $movement->quantity);

        $this->assertDatabaseHas('stocks', [
            'product_id'   => $product->id,
            'warehouse_id' => $warehouse->id,
            'quantity'     => '5.0000',
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'product_id'        => $product->id,
            'from_warehouse_id' => null,
            'to_warehouse_id'   => $warehouse->id,
            'type'              => 'receipt',
            'quantity'          => '2.0000',
            'reference'         => 'ORD-TEST',
            'user_id'           => $user->id,
        ]);
    }

    public function test_stock_movement_quantity_precision_depends_on_product_unit(): void
    {
        $cases = [
            0 => ['valid' => '1.0000', 'invalid' => '1.1'],
            2 => ['valid' => '1.2500', 'invalid' => '1.251'],
            3 => ['valid' => '1.2340', 'invalid' => '1.2341'],
            4 => ['valid' => '1.2345', 'invalid' => '1.23456'],
        ];

        foreach ($cases as $decimalPlaces => $quantities) {
            foreach (['receipt', 'write_off', 'transfer'] as $operation) {
                $product = Product::factory()
                    ->withUnitDecimalPlaces($decimalPlaces)
                    ->create();

                $source = Warehouse::factory()->create();
                $destination = Warehouse::factory()->create();

                Stock::factory()->create([
                    'product_id'   => $product->id,
                    'warehouse_id' => $source->id,
                    'quantity'     => '100.0000',
                ]);

                $payload = [
                    'product_id' => $product->id,
                    'quantity'   => $quantities['valid'],
                ];

                $url = match ($operation) {
                    'receipt' => '/api/v1/stock-movements/receipts',
                    'write_off' => '/api/v1/stock-movements/write-offs',
                    'transfer' => '/api/v1/stock-movements/transfers',
                };

                if ($operation === 'receipt') {
                    $payload['to_warehouse_id'] = $destination->id;
                } else {
                    $payload['from_warehouse_id'] = $source->id;
                }

                if ($operation === 'transfer') {
                    $payload['to_warehouse_id'] = $destination->id;
                }

                $this->postJson($url, $payload)
                    ->assertCreated();

                $payload['quantity'] = $quantities['invalid'];

                $this->postJson($url, $payload)
                    ->assertUnprocessable()
                    ->assertJsonValidationErrors('quantity');
            }
        }
    }
}
