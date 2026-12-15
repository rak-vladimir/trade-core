<?php

namespace Tests\Feature\Api;

use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_returns_successful_health_response(): void
    {
        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertExactJson([
                'status' => 'ok',
            ]);
    }

    public function test_rejects_unauthenticated_access_to_current_user_endpoint(): void
    {
        $this->getJson('/api/v1/user')
            ->assertUnauthorized();
    }
}
