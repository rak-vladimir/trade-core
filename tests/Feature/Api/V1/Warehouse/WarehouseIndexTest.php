<?php

namespace Tests\Feature\Api\V1\Warehouse;

use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\ApiTestCase;

class WarehouseIndexTest extends ApiTestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_list_warehouses(): void
    {
        $this->unauthenticate();

        $this->getJson('/api/v1/warehouses')
            ->assertUnauthorized();
    }

    public function test_all_warehouses_are_returned_by_default(): void
    {
        $activeWarehouse = Warehouse::factory()->create([
            'is_active' => true,
        ]);

        $inactiveWarehouse = Warehouse::factory()->create([
            'is_active' => false,
        ]);

        $this->getJson('/api/v1/warehouses')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment(['id' => $activeWarehouse->id])
            ->assertJsonFragment(['id' => $inactiveWarehouse->id]);
    }

    public function test_can_filter_active_warehouses(): void
    {
        $activeWarehouse = Warehouse::factory()->create([
            'is_active' => true,
        ]);

        Warehouse::factory()->create([
            'is_active' => false,
        ]);

        $this->getJson('/api/v1/warehouses?is_active=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $activeWarehouse->id);
    }

    public function test_can_filter_inactive_warehouses(): void
    {
        $inactiveWarehouse = Warehouse::factory()->create([
            'is_active' => false,
        ]);

        Warehouse::factory()->create([
            'is_active' => true,
        ]);

        $this->getJson('/api/v1/warehouses?is_active=0')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $inactiveWarehouse->id);
    }

    public function test_invalid_is_active_filter_returns_validation_error(): void
    {
        $this->getJson('/api/v1/warehouses?is_active=invalid')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('is_active');
    }

    public function test_warehouses_are_sorted_by_name(): void
    {
        $zeta = Warehouse::factory()->create([
            'name'      => 'Zeta',
            'is_active' => true,
        ]);

        $alpha = Warehouse::factory()->create([
            'name'      => 'Alpha',
            'is_active' => true,
        ]);

        $this->getJson('/api/v1/warehouses')
            ->assertOk()
            ->assertJsonPath('data.0.id', $alpha->id)
            ->assertJsonPath('data.1.id', $zeta->id);
    }

    public function test_can_search_warehouses_by_name(): void
    {
        $matchingWarehouse = Warehouse::factory()->create([
            'name' => 'Central Warehouse',
        ]);

        Warehouse::factory()->create([
            'name' => 'North Warehouse',
        ]);

        $this->getJson('/api/v1/warehouses?search=central')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $matchingWarehouse->id);
    }

    public function test_can_search_warehouses_by_code(): void
    {
        $matchingWarehouse = Warehouse::factory()->create([
            'code' => 'WH-CENTRAL-001',
        ]);

        Warehouse::factory()->create([
            'code' => 'WH-NORTH-002',
        ]);

        $this->getJson('/api/v1/warehouses?search=central')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $matchingWarehouse->id);
    }
}
