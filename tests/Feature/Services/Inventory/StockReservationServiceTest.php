<?php

namespace Tests\Feature\Services\Inventory;

use App\Models\Product;
use App\Models\Stock;
use App\Models\Warehouse;
use App\Services\Inventory\StockReservationService;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\UnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StockReservationServiceTest extends TestCase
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

    public function test_reserves_available_stock_without_changing_physical_quantity(): void
    {
        $stock = $this->createStock(
            quantity: '10.0000',
            reservedQuantity: '3.0000',
        );

        app(StockReservationService::class)->reserve(
            $stock->product_id,
            $stock->warehouse_id,
            '6.0000',
        );

        $this->assertDatabaseHas('stocks', [
            'id'                => $stock->id,
            'quantity'          => '10.0000',
            'reserved_quantity' => '9.0000',
        ]);

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_rejects_reservation_exceeding_available_stock(): void
    {
        $stock = $this->createStock(
            quantity: '10.0000',
            reservedQuantity: '3.0000',
        );

        try {
            app(StockReservationService::class)->reserve(
                $stock->product_id,
                $stock->warehouse_id,
                '8.0000',
            );

            $this->fail('Expected a validation exception.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('items', $exception->errors());
        }

        $this->assertDatabaseHas('stocks', [
            'id'                => $stock->id,
            'quantity'          => '10.0000',
            'reserved_quantity' => '3.0000',
        ]);

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_releases_reserved_stock_without_changing_physical_quantity(): void
    {
        $stock = $this->createStock(
            quantity: '10.0000',
            reservedQuantity: '6.0000',
        );

        app(StockReservationService::class)->release(
            $stock->product_id,
            $stock->warehouse_id,
            '4.0000',
        );

        $this->assertDatabaseHas('stocks', [
            'id'                => $stock->id,
            'quantity'          => '10.0000',
            'reserved_quantity' => '2.0000',
        ]);

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_rejects_releasing_more_than_reserved_quantity(): void
    {
        $stock = $this->createStock(
            quantity: '10.0000',
            reservedQuantity: '3.0000',
        );

        try {
            app(StockReservationService::class)->release(
                $stock->product_id,
                $stock->warehouse_id,
                '4.0000',
            );

            $this->fail('Expected a validation exception.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('status', $exception->errors());
        }

        $this->assertDatabaseHas('stocks', [
            'id'                => $stock->id,
            'quantity'          => '10.0000',
            'reserved_quantity' => '3.0000',
        ]);

        $this->assertDatabaseCount('stock_movements', 0);
    }


    public function test_rejects_zero_reservation_quantity(): void
    {
        $stock = $this->createStock('10.0000', '0.0000');

        try {
            app(StockReservationService::class)->reserve(
                $stock->product_id,
                $stock->warehouse_id,
                '0.0000',
            );

            $this->fail('Expected a validation exception.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('quantity', $exception->errors());
        }

        $this->assertDatabaseHas('stocks', [
            'id'                => $stock->id,
            'reserved_quantity' => '0.0000',
        ]);
    }

    public function test_rejects_negative_reservation_quantity(): void
    {
        $stock = $this->createStock('10.0000', '0.0000');

        try {
            app(StockReservationService::class)->reserve(
                $stock->product_id,
                $stock->warehouse_id,
                '-1.0000',
            );

            $this->fail('Expected a validation exception.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('quantity', $exception->errors());
        }

        $this->assertDatabaseHas('stocks', [
            'id'                => $stock->id,
            'reserved_quantity' => '0.0000',
        ]);
    }

    public function test_rejects_zero_release_quantity(): void
    {
        $stock = $this->createStock('10.0000', '5.0000');

        try {
            app(StockReservationService::class)->release(
                $stock->product_id,
                $stock->warehouse_id,
                '0.0000',
            );

            $this->fail('Expected a validation exception.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('quantity', $exception->errors());
        }

        $this->assertDatabaseHas('stocks', [
            'id'                => $stock->id,
            'reserved_quantity' => '5.0000',
        ]);
    }

    public function test_rejects_negative_release_quantity(): void
    {
        $stock = $this->createStock('10.0000', '5.0000');

        try {
            app(StockReservationService::class)->release(
                $stock->product_id,
                $stock->warehouse_id,
                '-1.0000',
            );

            $this->fail('Expected a validation exception.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('quantity', $exception->errors());
        }

        $this->assertDatabaseHas('stocks', [
            'id'                => $stock->id,
            'reserved_quantity' => '5.0000',
        ]);
    }

    private function createStock(
        string $quantity,
        string $reservedQuantity,
    ): Stock
    {
        return Stock::factory()->create([
            'product_id'        => Product::factory()->create()->id,
            'warehouse_id'      => Warehouse::factory()->create()->id,
            'quantity'          => $quantity,
            'reserved_quantity' => $reservedQuantity,
        ]);
    }
}
