<?php

namespace Tests\Feature\Api;

use Tests\TestCase;

class ApiExceptionTest extends TestCase
{
    public function test_returns_json_404_for_unknown_api_endpoint(): void
    {
        $this->get('/api/v1/unknown-endpoint')
            ->assertNotFound()
            ->assertJsonStructure([
                'message',
            ]);
    }
}
