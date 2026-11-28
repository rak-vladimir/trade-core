<?php

namespace Tests\Feature\Api\V1\Sales;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create(), 'sanctum');
    }

    public function test_authenticated_user_can_create_customer(): void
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

    public function test_customer_is_active_by_default(): void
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

    public function test_customer_creation_validates_input(): void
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

    public function test_authenticated_user_can_update_customer(): void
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

    public function test_customer_can_be_deactivated_and_reactivated(): void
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

    public function test_customer_update_validates_input(): void
    {
        $customer = Customer::factory()->create();

        $this->patchJson("/api/v1/customers/{$customer->id}", [
            'name'  => '',
            'email' => 'invalid-email',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email']);
    }

    public function test_guest_cannot_create_or_update_customers(): void
    {
        auth('sanctum')->forgetUser();

        $customer = Customer::factory()->create();

        $this->postJson('/api/v1/customers', [
            'name' => 'Acme Corporation',
        ])->assertUnauthorized();

        $this->patchJson("/api/v1/customers/{$customer->id}", [
            'name' => 'Updated Company',
        ])->assertUnauthorized();
    }

    public function test_customer_cannot_be_deleted(): void
    {
        $customer = Customer::factory()->create();

        $this->deleteJson("/api/v1/customers/{$customer->id}")
            ->assertMethodNotAllowed();

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
        ]);
    }
}
