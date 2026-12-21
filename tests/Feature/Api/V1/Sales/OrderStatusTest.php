<?php

namespace Tests\Feature\Api\V1\Sales;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Stock;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\UnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\ApiTestCase;

class OrderStatusTest extends ApiTestCase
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

    public function test_ships_confirmed_order_and_deducts_reserved_stock(): void
    {
        [$order, $stock, $product] = $this->createOrderWithItem();

        $user = $this->authenticate();

        $this->postJson("/api/v1/orders/{$order->id}/ship")
            ->assertOk()
            ->assertJsonPath('data.status', OrderStatus::Shipped->value);

        $this->assertDatabaseHas('orders', [
            'id'     => $order->id,
            'status' => OrderStatus::Shipped->value,
        ]);

        $this->assertDatabaseHas('stocks', [
            'id'                => $stock->id,
            'quantity'          => '1.0000',
            'reserved_quantity' => '0.0000',
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'product_id'        => $product->id,
            'from_warehouse_id' => $order->warehouse_id,
            'to_warehouse_id'   => null,
            'type'              => 'write_off',
            'quantity'          => '2.0000',
            'reference'         => $order->number,
            'user_id'           => $user->id,
        ]);

        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_cancels_confirmed_order_and_releases_reservation_without_stock_movement(): void
    {
        [$order, $stock] = $this->createOrderWithItem();

        $this->postJson("/api/v1/orders/{$order->id}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', OrderStatus::Cancelled->value);

        $this->assertDatabaseHas('orders', [
            'id'     => $order->id,
            'status' => OrderStatus::Cancelled->value,
        ]);

        $this->assertDatabaseHas('stocks', [
            'id'                => $stock->id,
            'quantity'          => '3.0000',
            'reserved_quantity' => '0.0000',
        ]);

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_cancels_draft_order_without_changing_stock(): void
    {
        [$order, $stock] = $this->createOrderWithItem(OrderStatus::Draft);

        $this->postJson("/api/v1/orders/{$order->id}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', OrderStatus::Cancelled->value);

        $this->assertDatabaseHas('stocks', [
            'id'                => $stock->id,
            'quantity'          => '3.0000',
            'reserved_quantity' => '0.0000',
        ]);

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_rejects_repeated_order_shipment_and_cancellation(): void
    {
        [$order, $stock] = $this->createOrderWithItem();

        $this->postJson("/api/v1/orders/{$order->id}/ship")
            ->assertOk();

        $this->postJson("/api/v1/orders/{$order->id}/ship")
            ->assertUnprocessable();

        $this->postJson("/api/v1/orders/{$order->id}/cancel")
            ->assertUnprocessable();

        $this->assertDatabaseHas('stocks', [
            'id'                => $stock->id,
            'quantity'          => '1.0000',
            'reserved_quantity' => '0.0000',
        ]);

        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_rejects_shipping_draft_order(): void
    {
        [$order, $stock] = $this->createOrderWithItem(OrderStatus::Draft);

        $this->postJson("/api/v1/orders/{$order->id}/ship")
            ->assertUnprocessable();

        $this->assertDatabaseHas('orders', [
            'id'     => $order->id,
            'status' => OrderStatus::Draft->value,
        ]);

        $this->assertDatabaseHas('stocks', [
            'id'                => $stock->id,
            'quantity'          => '3.0000',
            'reserved_quantity' => '0.0000',
        ]);

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_rejects_status_changes_for_shipped_and_cancelled_orders(): void
    {
        $shippedOrder = Order::factory()->shipped()->create();

        $this->postJson("/api/v1/orders/{$shippedOrder->id}/ship")
            ->assertUnprocessable();

        $this->postJson("/api/v1/orders/{$shippedOrder->id}/cancel")
            ->assertUnprocessable();

        $cancelledOrder = Order::factory()->cancelled()->create();

        $this->postJson("/api/v1/orders/{$cancelledOrder->id}/ship")
            ->assertUnprocessable();

        $this->postJson("/api/v1/orders/{$cancelledOrder->id}/cancel")
            ->assertUnprocessable();
    }

    public function test_rejects_unauthenticated_order_status_changes(): void
    {
        $this->unauthenticate();

        $order = Order::factory()->confirmed()->create();

        $this->postJson("/api/v1/orders/{$order->id}/ship")
            ->assertUnauthorized();

        $this->postJson("/api/v1/orders/{$order->id}/cancel")
            ->assertUnauthorized();
    }

    public function test_releases_reservations_for_all_order_items_when_cancelled(): void
    {
        [$order, $firstStock, $firstProduct] = $this->createOrderWithItem();

        $secondProduct = Product::factory()->create();

        $secondStock = Stock::factory()->create([
            'warehouse_id'      => $order->warehouse_id,
            'product_id'        => $secondProduct->id,
            'quantity'          => '7.0000',
            'reserved_quantity' => '3.0000',
        ]);

        OrderItem::factory()->create([
            'order_id'    => $order->id,
            'product_id'  => $secondProduct->id,
            'quantity'    => '3.0000',
            'unit_price'  => '50.0000',
            'total_price' => '150.0000',
        ]);

        $this->postJson("/api/v1/orders/{$order->id}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', OrderStatus::Cancelled->value);

        $this->assertDatabaseHas('stocks', [
            'id'                => $firstStock->id,
            'quantity'          => '3.0000',
            'reserved_quantity' => '0.0000',
        ]);

        $this->assertDatabaseHas('stocks', [
            'id'                => $secondStock->id,
            'quantity'          => '7.0000',
            'reserved_quantity' => '0.0000',
        ]);

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_releases_reservation_for_inactive_product_and_warehouse(): void
    {
        [$order, $stock, $product] = $this->createOrderWithItem();

        $product->update(['is_active' => false]);
        $order->warehouse()->update(['is_active' => false]);

        $this->postJson("/api/v1/orders/{$order->id}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', OrderStatus::Cancelled->value);

        $this->assertDatabaseHas('stocks', [
            'id'                => $stock->id,
            'quantity'          => '3.0000',
            'reserved_quantity' => '0.0000',
        ]);

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_cancellation_rolls_back_all_reservation_releases_when_one_item_fails(): void
    {
        [$order, $firstStock] = $this->createOrderWithItem();

        $secondProduct = Product::factory()->create();

        $secondStock = Stock::factory()->create([
            'warehouse_id'      => $order->warehouse_id,
            'product_id'        => $secondProduct->id,
            'quantity'          => '5.0000',
            'reserved_quantity' => '0.0000',
        ]);

        OrderItem::factory()->create([
            'order_id'    => $order->id,
            'product_id'  => $secondProduct->id,
            'quantity'    => '1.0000',
            'unit_price'  => '50.0000',
            'total_price' => '50.0000',
        ]);

        $this->authenticate();
        $this->withoutExceptionHandling();

        try {
            $this->postJson("/api/v1/orders/{$order->id}/cancel");

            $this->fail('Expected a validation exception.');
        } catch (ValidationException) {
            // Expected.
        }

        $this->assertDatabaseHas('orders', [
            'id'     => $order->id,
            'status' => OrderStatus::Confirmed->value,
        ]);

        $this->assertDatabaseHas('stocks', [
            'id'                => $firstStock->id,
            'quantity'          => '3.0000',
            'reserved_quantity' => '2.0000',
        ]);

        $this->assertDatabaseHas('stocks', [
            'id'                => $secondStock->id,
            'quantity'          => '5.0000',
            'reserved_quantity' => '0.0000',
        ]);

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_releases_reservation_for_soft_deleted_product(): void
    {
        [$order, $stock, $product] = $this->createOrderWithItem();

        $product->delete();

        $this->postJson("/api/v1/orders/{$order->id}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', OrderStatus::Cancelled->value);

        $this->assertDatabaseHas('stocks', [
            'id'                => $stock->id,
            'quantity'          => '3.0000',
            'reserved_quantity' => '0.0000',
        ]);

        $this->assertDatabaseCount('stock_movements', 0);
    }

    private function createOrderWithItem(
        OrderStatus $status = OrderStatus::Confirmed,
    ): array
    {
        $order = Order::factory()
            ->state(['status' => $status])
            ->create();

        $product = Product::factory()->create();

        OrderItem::factory()->create([
            'order_id'    => $order->id,
            'product_id'  => $product->id,
            'quantity'    => '2.0000',
            'unit_price'  => '100.0000',
            'total_price' => '200.0000',
        ]);

        $stock = Stock::factory()->create([
            'warehouse_id'      => $order->warehouse_id,
            'product_id'        => $product->id,
            'quantity'          => '3.0000',
            'reserved_quantity' => $status === OrderStatus::Confirmed
                ? '2.0000'
                : '0.0000',
        ]);

        return [$order, $stock, $product];
    }
}
