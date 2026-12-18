<?php

namespace Tests\Feature\Api\V1\Sales;

use App\Models\OrderItem;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\UnitSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderItemConstraintsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            UnitSeeder::class,
            CurrencySeeder::class,
        ]);
    }

    public function test_rejects_zero_order_item_quantity(): void
    {
        $this->expectException(QueryException::class);

        OrderItem::factory()->create([
            'quantity' => '0.0000',
        ]);
    }

    public function test_rejects_negative_order_item_unit_price(): void
    {
        $this->expectException(QueryException::class);

        OrderItem::factory()->create([
            'unit_price' => '-0.0001',
        ]);
    }

    public function test_rejects_negative_order_item_total_price(): void
    {
        $this->expectException(QueryException::class);

        OrderItem::factory()->create([
            'total_price' => '-0.0001',
        ]);
    }
}
