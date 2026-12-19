<?php

namespace Tests\Feature\Api\V1;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\ApiTestCase;

class ProfileTest extends ApiTestCase
{
    use RefreshDatabase;

    public function test_returns_authenticated_user_profile(): void
    {
        $user = $this->authenticate();

        $this->getJson('/api/v1/profile')
            ->assertOk()
            ->assertJsonPath('id', $user->id)
            ->assertJsonPath('name', $user->name)
            ->assertJsonPath('email', $user->email)
            ->assertJsonPath('role', $user->role->value);
    }

    public function test_rejects_unauthenticated_profile_request(): void
    {
        $this->unauthenticate();

        $this->getJson('/api/v1/profile')
            ->assertUnauthorized();
    }

    public function test_updates_authenticated_user_profile(): void
    {
        $user = $this->authenticate();

        $this->patchJson('/api/v1/profile', [
            'name'  => 'Updated Name',
            'email' => 'updated@example.com',
        ])
            ->assertOk()
            ->assertJsonPath('id', $user->id)
            ->assertJsonPath('name', 'Updated Name')
            ->assertJsonPath('email', 'updated@example.com')
            ->assertJsonPath('role', $user->role->value);

        $this->assertDatabaseHas('users', [
            'id'    => $user->id,
            'name'  => 'Updated Name',
            'email' => 'updated@example.com',
        ]);
    }

    public function test_accepts_current_email_address(): void
    {
        $user = $this->authenticate();

        $this->patchJson('/api/v1/profile', [
            'name'  => 'Updated Name',
            'email' => $user->email,
        ])->assertOk();
    }

    public function test_normalizes_email_address(): void
    {
        $user = $this->authenticate();

        $this->patchJson('/api/v1/profile', [
            'name'  => $user->name,
            'email' => '  UPDATED@EXAMPLE.COM  ',
        ])
            ->assertOk()
            ->assertJsonPath('email', 'updated@example.com');

        $this->assertDatabaseHas('users', [
            'id'    => $user->id,
            'email' => 'updated@example.com',
        ]);
    }

    public function test_rejects_email_already_used_by_another_user(): void
    {
        $anotherUser = User::factory()->create();

        $this->patchJson('/api/v1/profile', [
            'name'  => 'Updated Name',
            'email' => $anotherUser->email,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_requires_valid_name_and_email(): void
    {
        $this->patchJson('/api/v1/profile', [
            'name'  => '',
            'email' => 'invalid-email',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email']);
    }

    public function test_does_not_allow_changing_own_role(): void
    {
        $user = $this->authenticate();

        $this->patchJson('/api/v1/profile', [
            'name'  => $user->name,
            'email' => $user->email,
            'role'  => UserRole::Administrator->value,
        ])->assertOk();

        $this->assertDatabaseHas('users', [
            'id'   => $user->id,
            'role' => $user->role->value,
        ]);
    }

    public function test_rejects_unauthenticated_profile_update(): void
    {
        $this->unauthenticate();

        $this->patchJson('/api/v1/profile', [
            'name'  => 'Updated Name',
            'email' => 'updated@example.com',
        ])->assertUnauthorized();
    }
}
