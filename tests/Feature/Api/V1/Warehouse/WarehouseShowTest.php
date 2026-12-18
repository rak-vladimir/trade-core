<?php

namespace Tests\Feature\Api\V1\Warehouse;

use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\ApiTestCase;

class WarehouseShowTest extends ApiTestCase
{
    use RefreshDatabase;

    public function test_rejects_unauthenticated_warehouse_view(): void
    {
        $this->unauthenticate();

        $warehouse = Warehouse::factory()->create();

        $this->getJson("/api/v1/warehouses/{$warehouse->id}")
            ->assertUnauthorized();
    }

    public function test_returns_warehouse_details_to_authenticated_user(): void
    {
        $warehouse = Warehouse::factory()->create([
            'code'      => 'WH-100',
            'name'      => 'Main Warehouse',
            'address'   => 'Almaty, Kazakhstan',
            'is_active' => true,
        ]);

        $this->getJson("/api/v1/warehouses/{$warehouse->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $warehouse->id)
            ->assertJsonPath('data.code', 'WH-100')
            ->assertJsonPath('data.name', 'Main Warehouse')
            ->assertJsonPath('data.address', 'Almaty, Kazakhstan')
            ->assertJsonPath('data.is_active', true);
    }

    public function test_returns_inactive_warehouse(): void
    {
        $warehouse = Warehouse::factory()->create([
            'is_active' => false,
        ]);

        $this->getJson("/api/v1/warehouses/{$warehouse->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $warehouse->id)
            ->assertJsonPath('data.is_active', false);
    }

    public function test_returns_not_found_for_nonexistent_warehouse(): void
    {
        $this->getJson('/api/v1/warehouses/999999')
            ->assertNotFound();
    }
}
