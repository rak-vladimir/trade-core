<?php

namespace Tests\Feature\Api\V1\Catalog;

use App\Models\Currency;
use App\Models\Unit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\ApiTestCase;

class LookupIndexTest extends ApiTestCase
{
    use RefreshDatabase;

    public function test_rejects_unauthenticated_unit_listing(): void
    {
        $this->unauthenticate();

        $this->getJson('/api/v1/units')
            ->assertUnauthorized();
    }

    public function test_returns_active_units_to_authenticated_user(): void
    {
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

        $this->getJson('/api/v1/units')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.code', 'kilogram')
            ->assertJsonPath('data.1.code', 'piece')
            ->assertJsonMissingPath('data.0.is_active');
    }

    public function test_rejects_unauthenticated_currency_listing(): void
    {
        $this->unauthenticate();

        $this->getJson('/api/v1/currencies')
            ->assertUnauthorized();
    }

    public function test_returns_active_currencies_to_authenticated_user(): void
    {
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

        $this->getJson('/api/v1/currencies')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.code', 'KZT')
            ->assertJsonPath('data.1.code', 'USD')
            ->assertJsonPath('data.0.symbol', '₸')
            ->assertJsonMissingPath('data.0.is_active');
    }
}
