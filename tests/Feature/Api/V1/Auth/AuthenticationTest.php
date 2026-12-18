<?php

namespace Tests\Feature\Api\V1\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ThrottleRequests::class);
    }

    protected function statefulRequest(): static
    {
        return $this->withHeader('Origin', 'http://localhost');
    }

    public function test_authenticates_user_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email'    => 'test@example.com',
            'password' => 'password',
        ]);

        $response = $this->statefulRequest()->postJson('/api/v1/login', [
            'email'    => 'test@example.com',
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonPath('id', $user->id)
            ->assertJsonPath('email', $user->email);

        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_rejects_invalid_login_credentials(): void
    {
        User::factory()->create([
            'email'    => 'test@example.com',
            'password' => 'password',
        ]);

        $response = $this->statefulRequest()->postJson('/api/v1/login', [
            'email'    => 'test@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertGuest('web');
    }

    public function test_allows_authenticated_user_to_switch_accounts(): void
    {
        $firstUser = User::factory()->create();

        $secondUser = User::factory()->create([
            'email'    => 'second@example.com',
            'password' => 'password',
        ]);

        $this->actingAs($firstUser, 'web');

        $this->assertAuthenticatedAs($firstUser, 'web');

        $response = $this->statefulRequest()->postJson('/api/v1/login', [
            'email'    => 'second@example.com',
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonPath('id', $secondUser->id)
            ->assertJsonPath('email', $secondUser->email);

        $this->assertAuthenticatedAs($secondUser, 'web');
    }

    public function test_logs_out_user_and_invalidates_session(): void
    {
        $user = User::factory()->create();

        $this->withSession([
            'session_marker' => 'test-value',
        ]);

        $this->actingAs($user, 'web');

        $this->assertAuthenticatedAs($user, 'web');

        $response = $this->statefulRequest()->postJson('/api/v1/logout');
        $response->assertNoContent();

        $this->assertGuest('web');
        $this->assertFalse(
            session()->has('session_marker'),
            'The session marker should be removed after logout.'
        );
    }

    public function test_rejects_unauthenticated_access_to_protected_routes(): void
    {
        $this->getJson('/api/v1/user')->assertUnauthorized();
        $this->getJson('/api/v1/categories')->assertUnauthorized();
    }

    public function test_allows_authenticated_access_to_protected_routes(): void
    {
        $user = $this->authenticate();

        $this->getJson('/api/v1/user')
            ->assertOk()
            ->assertJsonPath('id', $user->id);
    }
}
