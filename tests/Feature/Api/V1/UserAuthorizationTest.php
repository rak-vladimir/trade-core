<?php

namespace Tests\Feature\Api\V1;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_rejects_unauthenticated_user_management_access(): void
    {
        $this->getJson('/api/v1/users')->assertUnauthorized();

        $this->postJson('/api/v1/users', [])->assertUnauthorized();

        $this->patchJson('/api/v1/users/1/role', [
            'role' => UserRole::Manager->value,
        ])->assertUnauthorized();
    }

    public function test_rejects_manager_access_to_user_management(): void
    {
        $manager = User::factory()->create([
            'role' => UserRole::Manager,
        ]);

        $target = User::factory()->create([
            'role' => UserRole::Manager,
        ]);

        $this->actingAs($manager, 'sanctum');

        $this->getJson('/api/v1/users')->assertForbidden();

        $this->postJson('/api/v1/users', [
            'name'     => 'New User',
            'email'    => 'new@example.com',
            'password' => 'password123',
            'role'     => UserRole::Administrator->value,
        ])->assertForbidden();

        $this->patchJson("/api/v1/users/{$target->id}/role", [
            'role' => UserRole::Administrator->value,
        ])->assertForbidden();
    }

    public function test_allows_admin_to_list_users(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::Administrator,
        ]);

        User::factory()->create([
            'role' => UserRole::Manager,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/users')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonMissingPath('data.0.password');
    }

    public function test_allows_admin_to_create_user(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::Administrator,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/users', [
                'name'     => 'New Manager',
                'email'    => 'manager@example.com',
                'password' => 'password123',
                'role'     => UserRole::Manager->value,
            ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'New Manager')
            ->assertJsonPath('data.role', 'manager')
            ->assertJsonMissingPath('data.password');

        $this->assertDatabaseHas('users', [
            'email' => 'manager@example.com',
            'role'  => 'manager',
        ]);
    }

    public function test_normalizes_email_when_creating_user(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::Administrator,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/users', [
                'name'     => 'New Manager',
                'email'    => '  MANAGER@EXAMPLE.COM  ',
                'password' => 'password123',
                'role'     => UserRole::Manager->value,
            ])
            ->assertCreated()
            ->assertJsonPath('data.email', 'manager@example.com');

        $this->assertDatabaseHas('users', [
            'email' => 'manager@example.com',
            'role'  => 'manager',
        ]);
    }

    public function test_allows_admin_to_change_another_users_role(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::Administrator,
        ]);

        $manager = User::factory()->create([
            'role' => UserRole::Manager,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/users/{$manager->id}/role", [
                'role' => UserRole::Administrator->value,
            ])
            ->assertOk()
            ->assertJsonPath('data.role', 'admin');

        $this->assertDatabaseHas('users', [
            'id'   => $manager->id,
            'role' => 'admin',
        ]);
    }

    public function test_rejects_admin_role_change_for_own_account(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::Administrator,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/users/{$admin->id}/role", [
                'role' => UserRole::Manager->value,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('user');

        $this->assertDatabaseHas('users', [
            'id'   => $admin->id,
            'role' => 'admin',
        ]);
    }

    public function test_rejects_assigning_invalid_user_role(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::Administrator,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/users', [
                'name'     => 'Invalid User',
                'email'    => 'invalid@example.com',
                'password' => 'password123',
                'role'     => 'superadmin',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('role');
    }
}
