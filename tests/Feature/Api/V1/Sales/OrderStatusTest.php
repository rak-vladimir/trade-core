<?php

namespace Tests\Feature\Api\V1\Sales;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Stock;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\UnitSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_ships_confirmed_order_without_deducting_stock_again(): void
    {
        [$order, $stock] = $this->createOrderWithItem();

        $this->postJson("/api/v1/orders/{$order->id}/ship")
            ->assertOk()
            ->assertJsonPath('data.status', OrderStatus::Shipped->value);

        $this->assertDatabaseHas('orders', [
            'id'     => $order->id,
            'status' => OrderStatus::Shipped->value,
        ]);

        $this->assertDatabaseHas('stocks', [
            'id'       => $stock->id,
            'quantity' => '3.0000',
        ]);

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_cancels_confirmed_order_and_restores_stock(): void
    {
        [$order, $stock, $product] = $this->createOrderWithItem();

        $user = $this->authenticate();

        $this->postJson("/api/v1/orders/{$order->id}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', OrderStatus::Cancelled->value);

        $this->assertDatabaseHas('orders', [
            'id'     => $order->id,
            'status' => OrderStatus::Cancelled->value,
        ]);

        $this->assertDatabaseHas('stocks', [
            'id'       => $stock->id,
            'quantity' => '5.0000',
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'product_id'        => $product->id,
            'from_warehouse_id' => null,
            'to_warehouse_id'   => $order->warehouse_id,
            'type'              => 'receipt',
            'quantity'          => '2.0000',
            'reference'         => $order->number,
            'user_id'           => $user->id,
        ]);

        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_cancels_draft_order_without_restoring_stock(): void
    {
        [$order, $stock] = $this->createOrderWithItem(OrderStatus::Draft);

        $this->postJson("/api/v1/orders/{$order->id}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', OrderStatus::Cancelled->value);

        $this->assertDatabaseHas('stocks', [
            'id'       => $stock->id,
            'quantity' => '3.0000',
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
            'id'       => $stock->id,
            'quantity' => '3.0000',
        ]);

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_rejects_shipping_draft_order(): void
    {
        [$order] = $this->createOrderWithItem(OrderStatus::Draft);

        $this->postJson("/api/v1/orders/{$order->id}/ship")
            ->assertUnprocessable();

        $this->assertDatabaseHas('orders', [
            'id'     => $order->id,
            'status' => OrderStatus::Draft->value,
        ]);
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

    private function createOrderWithItem(OrderStatus $status = OrderStatus::Confirmed): array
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
            'warehouse_id' => $order->warehouse_id,
            'product_id'   => $product->id,
            'quantity'     => '3.0000',
        ]);

        return [$order, $stock, $product];
    }

    public function test_restores_stock_for_all_order_items_when_cancelled(): void
    {
        [$order, $firstStock, $firstProduct] = $this->createOrderWithItem();

        $secondProduct = Product::factory()->create();

        $secondStock = Stock::factory()->create([
            'warehouse_id' => $order->warehouse_id,
            'product_id'   => $secondProduct->id,
            'quantity'     => '7.0000',
        ]);

        OrderItem::factory()->create([
            'order_id'    => $order->id,
            'product_id'  => $secondProduct->id,
            'quantity'    => '3.0000',
            'unit_price'  => '50.0000',
            'total_price' => '150.0000',
        ]);

        $user = $this->authenticate();

        $this->postJson("/api/v1/orders/{$order->id}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', OrderStatus::Cancelled->value);

        $this->assertDatabaseHas('stocks', [
            'id'       => $firstStock->id,
            'quantity' => '5.0000',
        ]);

        $this->assertDatabaseHas('stocks', [
            'id'       => $secondStock->id,
            'quantity' => '10.0000',
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $firstProduct->id,
            'type'       => 'receipt',
            'quantity'   => '2.0000',
            'reference'  => $order->number,
            'user_id'    => $user->id,
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $secondProduct->id,
            'type'       => 'receipt',
            'quantity'   => '3.0000',
            'reference'  => $order->number,
            'user_id'    => $user->id,
        ]);

        $this->assertDatabaseCount('stock_movements', 2);
    }

    public function test_restores_stock_for_inactive_product_and_warehouse_when_order_is_cancelled(): void
    {
        [$order, $stock, $product] = $this->createOrderWithItem();

        $product->update(['is_active' => false]);
        $order->warehouse()->update(['is_active' => false]);

        $user = $this->authenticate();

        $this->postJson("/api/v1/orders/{$order->id}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', OrderStatus::Cancelled->value);

        $this->assertDatabaseHas('stocks', [
            'id'       => $stock->id,
            'quantity' => '5.0000',
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type'       => 'receipt',
            'quantity'   => '2.0000',
            'reference'  => $order->number,
            'user_id'    => $user->id,
        ]);
    }

    public function test_cancellation_rolls_back_all_stock_restorations_when_one_item_fails(): void
    {
        [$order, $firstStock, $firstProduct] = $this->createOrderWithItem();

        $secondProduct = Product::factory()->create();

        $secondStock = Stock::factory()->create([
            'warehouse_id' => $order->warehouse_id,
            'product_id'   => $secondProduct->id,
            'quantity'     => '9999999999999999.9999',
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

            $this->fail('Expected a database exception.');
        } catch (QueryException) {
            // Expected.
        }

        $this->assertDatabaseHas('orders', [
            'id'     => $order->id,
            'status' => OrderStatus::Confirmed->value,
        ]);

        $this->assertDatabaseHas('stocks', [
            'id'       => $firstStock->id,
            'quantity' => '3.0000',
        ]);

        $this->assertDatabaseHas('stocks', [
            'id'       => $secondStock->id,
            'quantity' => '9999999999999999.9999',
        ]);

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_restores_stock_for_soft_deleted_product_when_order_is_cancelled(): void
    {
        [$order, $stock, $product] = $this->createOrderWithItem();

        $product->delete();

        $user = $this->authenticate();

        $this->postJson("/api/v1/orders/{$order->id}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', OrderStatus::Cancelled->value);

        $this->assertDatabaseHas('stocks', [
            'id'       => $stock->id,
            'quantity' => '5.0000',
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type'       => 'receipt',
            'quantity'   => '2.0000',
            'reference'  => $order->number,
            'user_id'    => $user->id,
        ]);
    }
}
