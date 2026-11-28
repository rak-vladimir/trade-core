<?php

namespace Tests\Feature\Api\V1\Catalog;

use App\Models\Currency;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LookupIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_get_units(): void
    {
        $this->getJson('/api/v1/units')
            ->assertUnauthorized();
    }

    public function test_authenticated_user_can_get_active_units(): void
    {
        $user = User::factory()->create();

        Unit::create([
            'code'           => 'piece',
            'decimal_places' => 0,
            'is_active'      => true,
        ]);

        Unit::create([
            'code'           => 'kilogram',
            'decimal_places' => 3,
            'is_active'      => true,
        ]);

        Unit::create([
            'code'           => 'inactive',
            'decimal_places' => 2,
            'is_active'      => false,
        ]);

        $this->actingAs($user)
            ->getJson('/api/v1/units')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.code', 'kilogram')
            ->assertJsonPath('data.1.code', 'piece')
            ->assertJsonMissingPath('data.0.is_active');
    }

    public function test_guest_cannot_get_currencies(): void
    {
        $this->getJson('/api/v1/currencies')
            ->assertUnauthorized();
    }

    public function test_authenticated_user_can_get_active_currencies(): void
    {
        $user = User::factory()->create();

        Currency::create([
            'code'           => 'USD',
            'name'           => 'US Dollar',
            'symbol'         => '$',
            'decimal_places' => 2,
            'is_active'      => true,
        ]);

        Currency::create([
            'code'           => 'KZT',
            'name'           => 'Kazakhstani Tenge',
            'symbol'         => '₸',
            'decimal_places' => 2,
            'is_active'      => true,
        ]);

        Currency::create([
            'code'           => 'XXX',
            'name'           => 'Inactive Currency',
            'symbol'         => 'X',
            'decimal_places' => 2,
            'is_active'      => false,
        ]);

        $this->actingAs($user)
            ->getJson('/api/v1/currencies')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.code', 'KZT')
            ->assertJsonPath('data.1.code', 'USD')
            ->assertJsonPath('data.0.symbol', '₸')
            ->assertJsonMissingPath('data.0.is_active');
    }
}
