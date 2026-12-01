<?php

namespace Tests\Feature\Api\V1\Catalog;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_get_categories(): void
    {
        $response = $this->getJson('/api/v1/categories');

        $response->assertUnauthorized();
    }

    public function test_authenticated_user_can_get_categories_as_tree(): void
    {
        $user = User::factory()->create();

        $parent = Category::factory()->create([
            'name'      => 'Electronics',
            'parent_id' => null,
            'is_active' => true,
        ]);

        $child = Category::factory()->create([
            'name'      => 'Computers',
            'parent_id' => $parent->id,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)
            ->getJson('/api/v1/categories');

        $response
            ->assertOk()
            ->assertJsonPath('data.0.id', $parent->id)
            ->assertJsonPath('data.0.name', 'Electronics')
            ->assertJsonPath('data.0.children.0.id', $child->id)
            ->assertJsonPath('data.0.children.0.name', 'Computers');
    }

    public function test_it_returns_categories_with_multiple_nesting_levels(): void
    {
        $user = User::factory()->create();

        $root = Category::factory()->create([
            'name'      => 'Electronics',
            'parent_id' => null,
        ]);

        $child = Category::factory()->create([
            'name'      => 'Computers',
            'parent_id' => $root->id,
        ]);

        $grandchild = Category::factory()->create([
            'name'      => 'Laptops',
            'parent_id' => $child->id,
        ]);

        $response = $this->actingAs($user)
            ->getJson('/api/v1/categories');

        $response
            ->assertOk()
            ->assertJsonPath('data.0.id', $root->id)
            ->assertJsonPath('data.0.children.0.id', $child->id)
            ->assertJsonPath('data.0.children.0.children.0.id', $grandchild->id);
    }

    public function test_it_returns_categories_sorted_by_name_at_each_level(): void
    {
        $user = User::factory()->create();

        $rootB = Category::factory()->create([
            'name' => 'B Electronics',
        ]);

        $rootA = Category::factory()->create([
            'name' => 'A Office',
        ]);

        Category::factory()->create([
            'name'      => 'Z Computers',
            'parent_id' => $rootA->id,
        ]);

        Category::factory()->create([
            'name'      => 'C Supplies',
            'parent_id' => $rootA->id,
        ]);

        $response = $this->actingAs($user)
            ->getJson('/api/v1/categories');

        $response
            ->assertOk()
            ->assertJsonPath('data.0.id', $rootA->id)
            ->assertJsonPath('data.1.id', $rootB->id)
            ->assertJsonPath('data.0.children.0.name', 'C Supplies')
            ->assertJsonPath('data.0.children.1.name', 'Z Computers');
    }

    public function test_it_returns_all_categories_without_activity_filter(): void
    {
        $user = User::factory()->create();

        Category::factory()->create([
            'name' => 'Active',
            'is_active' => true,
        ]);

        Category::factory()->create([
            'name' => 'Inactive',
            'is_active' => false,
        ]);

        $this->actingAs($user)
            ->getJson('/api/v1/categories')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }


    public function test_it_filters_categories_by_activity(): void
    {
        $user = User::factory()->create();

        $active = Category::factory()->create([
            'name' => 'Active',
            'is_active' => true,
        ]);

        $inactive = Category::factory()->create([
            'name' => 'Inactive',
            'is_active' => false,
        ]);

        $this->actingAs($user)
            ->getJson('/api/v1/categories?is_active=true')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $active->id);

        $this->getJson('/api/v1/categories?is_active=false')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $inactive->id);
    }

    public function test_it_searches_categories_by_name(): void
    {
        $user = User::factory()->create();

        $matched = Category::factory()->create([
            'name' => 'Smartphones',
        ]);

        Category::factory()->create([
            'name' => 'Laptops',
        ]);

        $this->actingAs($user)
            ->getJson('/api/v1/categories?search=phone')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $matched->id);
    }

    public function test_search_preserves_parent_categories_in_tree(): void
    {
        $user = User::factory()->create();

        $parent = Category::factory()->create([
            'name' => 'Electronics',
        ]);

        $child = Category::factory()->create([
            'name' => 'Smartphones',
            'parent_id' => $parent->id,
        ]);

        $this->actingAs($user)
            ->getJson('/api/v1/categories?search=phone')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $parent->id)
            ->assertJsonPath('data.0.children.0.id', $child->id);
    }
}
