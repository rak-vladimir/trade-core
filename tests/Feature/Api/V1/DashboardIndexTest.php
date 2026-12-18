<?php

namespace Tests\Feature\Api\V1;

use App\Models\Currency;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\UnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\ApiTestCase;

class DashboardIndexTest extends ApiTestCase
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

    public function test_returns_dashboard_data(): void
    {
        $this->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'counts'           => [
                        'products',
                        'customers',
                        'warehouses',
                        'orders',
                    ],
                    'orders_by_status' => [
                        'draft',
                        'confirmed',
                        'shipped',
                        'cancelled',
                    ],
                    'sales',
                    'latest_orders',
                    'latest_stock_movements',
                ],
            ]);
    }

    public function test_rejects_unauthenticated_dashboard_request(): void
    {
        $this->unauthenticate();

        $this->getJson('/api/v1/dashboard')
            ->assertUnauthorized();
    }

    public function test_returns_entity_counts(): void
    {
        $customer = Customer::factory()->create();
        $warehouse = Warehouse::factory()->create();

        Product::factory()->create();

        Order::factory()->create([
            'customer_id'  => $customer->id,
            'warehouse_id' => $warehouse->id,
        ]);

        $this->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('data.counts.products', 1)
            ->assertJsonPath('data.counts.customers', 1)
            ->assertJsonPath('data.counts.warehouses', 1)
            ->assertJsonPath('data.counts.orders', 1);
    }

    public function test_returns_order_counts_for_all_statuses(): void
    {
        Order::factory()->create([
            'status' => 'draft',
        ]);

        Order::factory()->confirmed()->create();
        Order::factory()->confirmed()->create();
        Order::factory()->shipped()->create();
        Order::factory()->cancelled()->create();

        $this->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('data.orders_by_status.draft', 1)
            ->assertJsonPath('data.orders_by_status.confirmed', 2)
            ->assertJsonPath('data.orders_by_status.shipped', 1)
            ->assertJsonPath('data.orders_by_status.cancelled', 1);
    }

    public function test_returns_monthly_sales_only_for_confirmed_and_shipped_orders(): void
    {
        $currency = Currency::query()
            ->where('code', 'KZT')
            ->firstOrFail();

        foreach ([
                     ['status' => 'confirmed', 'total_amount' => '100.0000'],
                     ['status' => 'shipped', 'total_amount' => '200.0000'],
                     ['status' => 'draft', 'total_amount' => '300.0000'],
                     ['status' => 'cancelled', 'total_amount' => '400.0000'],
                 ] as $attributes) {
            Order::factory()->create([
                ...$attributes,
                'currency_id' => $currency->id,
                'created_at'  => now(),
            ]);
        }

        $response = $this->getJson('/api/v1/dashboard');

        $response->assertOk()
            ->assertJsonCount(1, 'data.sales');

        $sales = $response->json('data.sales.0');

        $this->assertSame('KZT', $sales['currency_code']);
        $this->assertEquals(300, $sales['total_amount']);
    }

    public function test_groups_monthly_sales_by_currency(): void
    {
        $kzt = Currency::query()
            ->where('code', 'KZT')
            ->firstOrFail();

        $usd = Currency::query()
            ->where('code', 'USD')
            ->firstOrFail();

        Order::factory()->confirmed()->create([
            'currency_id'  => $kzt->id,
            'total_amount' => '1000.0000',
            'created_at'   => now(),
        ]);

        Order::factory()->shipped()->create([
            'currency_id'  => $usd->id,
            'total_amount' => '50.0000',
            'created_at'   => now(),
        ]);

        $response = $this->getJson('/api/v1/dashboard');

        $response->assertOk()
            ->assertJsonCount(2, 'data.sales');

        $sales = collect($response->json('data.sales'))
            ->keyBy('currency_code');

        $this->assertEquals(1000, $sales['KZT']['total_amount']);
        $this->assertEquals(50, $sales['USD']['total_amount']);
    }

    public function test_returns_only_five_latest_orders(): void
    {
        foreach (range(1, 6) as $number) {
            Order::factory()->create([
                'number'     => sprintf('ORD-%03d', $number),
                'created_at' => now()->addSeconds($number),
            ]);
        }

        $response = $this->getJson('/api/v1/dashboard');

        $response->assertOk()
            ->assertJsonCount(5, 'data.latest_orders')
            ->assertJsonPath('data.latest_orders.0.number', 'ORD-006')
            ->assertJsonPath('data.latest_orders.4.number', 'ORD-002');
    }

    public function test_returns_only_five_latest_stock_movements(): void
    {
        foreach (range(1, 6) as $number) {
            StockMovement::factory()->create([
                'reference'  => sprintf('REF-%03d', $number),
                'created_at' => now()->addSeconds($number),
            ]);
        }

        $response = $this->getJson('/api/v1/dashboard');

        $response->assertOk()
            ->assertJsonCount(5, 'data.latest_stock_movements')
            ->assertJsonPath('data.latest_stock_movements.0.reference', 'REF-006')
            ->assertJsonPath('data.latest_stock_movements.4.reference', 'REF-002');
    }
}
