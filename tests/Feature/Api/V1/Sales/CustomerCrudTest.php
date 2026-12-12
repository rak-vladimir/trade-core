<?php

namespace Tests\Feature\Api\V1\Sales;

use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\ApiTestCase;

class CustomerCrudTest extends ApiTestCase
{
    use RefreshDatabase;

    public function test_creates_customer(): void
    {
        $payload = [
            'name'      => 'Acme Corporation',
            'email'     => 'sales@acme.com',
            'phone'     => '+77001234567',
            'address'   => 'Almaty, Kazakhstan',
            'notes'     => 'Important customer',
            'is_active' => true,
        ];

        $this->postJson('/api/v1/customers', $payload)
            ->assertCreated()
            ->assertJsonPath('data.name', 'Acme Corporation')
            ->assertJsonPath('data.email', 'sales@acme.com')
            ->assertJsonPath('data.is_active', true);

        $this->assertDatabaseHas('customers', $payload);
    }

    public function test_creates_customer_as_active_by_default(): void
    {
        $this->postJson('/api/v1/customers', [
            'name' => 'Acme Corporation',
        ])
            ->assertCreated()
            ->assertJsonPath('data.is_active', true);

        $this->assertDatabaseHas('customers', [
            'name'      => 'Acme Corporation',
            'is_active' => true,
        ]);
    }

    public function test_validates_customer_creation_input(): void
    {
        $this->postJson('/api/v1/customers', [
            'name'      => '',
            'email'     => 'invalid-email',
            'phone'     => str_repeat('1', 31),
            'is_active' => 'invalid',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'name',
                'email',
                'phone',
                'is_active',
            ]);
    }

    public function test_updates_customer(): void
    {
        $customer = Customer::factory()->create([
            'name'  => 'Old Company',
            'email' => 'old@example.com',
            'notes' => 'Old notes',
        ]);

        $this->patchJson("/api/v1/customers/{$customer->id}", [
            'name'  => 'New Company',
            'email' => 'new@example.com',
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'New Company')
            ->assertJsonPath('data.email', 'new@example.com')
            ->assertJsonPath('data.notes', 'Old notes');

        $this->assertDatabaseHas('customers', [
            'id'    => $customer->id,
            'name'  => 'New Company',
            'email' => 'new@example.com',
            'notes' => 'Old notes',
        ]);
    }

    public function test_allows_deactivating_and_reactivating_customer(): void
    {
        $customer = Customer::factory()->create([
            'is_active' => true,
        ]);

        $this->patchJson("/api/v1/customers/{$customer->id}", [
            'is_active' => false,
        ])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->assertDatabaseHas('customers', [
            'id'        => $customer->id,
            'is_active' => false,
        ]);

        $this->patchJson("/api/v1/customers/{$customer->id}", [
            'is_active' => true,
        ])
            ->assertOk()
            ->assertJsonPath('data.is_active', true);
    }

    public function test_validates_customer_update_input(): void
    {
        $customer = Customer::factory()->create();

        $this->patchJson("/api/v1/customers/{$customer->id}", [
            'name'  => '',
            'email' => 'invalid-email',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email']);
    }

    public function test_rejects_unauthenticated_customer_creation_and_update(): void
    {
        $this->unauthenticate();

        $customer = Customer::factory()->create();

        $this->postJson('/api/v1/customers', [
            'name' => 'Acme Corporation',
        ])->assertUnauthorized();

        $this->patchJson("/api/v1/customers/{$customer->id}", [
            'name' => 'Updated Company',
        ])->assertUnauthorized();
    }

    public function test_rejects_customer_deletion(): void
    {
        $customer = Customer::factory()->create();

        $this->deleteJson("/api/v1/customers/{$customer->id}")
            ->assertMethodNotAllowed();

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
        ]);
    }
}
