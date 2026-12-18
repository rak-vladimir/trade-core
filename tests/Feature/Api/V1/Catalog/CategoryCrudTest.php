<?php

namespace Tests\Feature\Api\V1\Catalog;

use App\Models\Category;
use App\Models\Product;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\UnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\ApiTestCase;

class CategoryCrudTest extends ApiTestCase
{
    use RefreshDatabase;

    public function test_creates_category(): void
    {
        $response = $this->postJson('/api/v1/categories', [
            'name'        => 'Electronics',
            'description' => 'Electronic devices',
            'is_active'   => true,
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.name', 'Electronics')
            ->assertJsonPath('data.description', 'Electronic devices');

        $this->assertDatabaseHas('categories', [
            'name' => 'Electronics',
        ]);
    }

    public function test_creates_category_with_parent(): void
    {
        $parent = Category::factory()->create();

        $response = $this->postJson('/api/v1/categories', [
            'parent_id' => $parent->id,
            'name'      => 'Smartphones',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.parent_id', $parent->id);
    }

    public function test_requires_category_name(): void
    {
        $this->postJson('/api/v1/categories', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_rejects_deleted_parent_when_creating_category(): void
    {
        $parent = Category::factory()->create();
        $parent->delete();

        $this->postJson('/api/v1/categories', [
            'parent_id' => $parent->id,
            'name'      => 'Child',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('parent_id');
    }

    public function test_returns_category_details(): void
    {
        $category = Category::factory()->create([
            'name' => 'Electronics',
        ]);

        $this->getJson("/api/v1/categories/{$category->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $category->id)
            ->assertJsonPath('data.name', 'Electronics');
    }

    public function test_updates_category(): void
    {
        $category = Category::factory()->create([
            'name' => 'Old name',
        ]);

        $this->patchJson("/api/v1/categories/{$category->id}", [
            'name'        => 'New name',
            'description' => 'Updated description',
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'New name')
            ->assertJsonPath('data.description', 'Updated description');

        $this->assertDatabaseHas('categories', [
            'id'   => $category->id,
            'name' => 'New name',
        ]);
    }

    public function test_rejects_category_as_its_own_parent(): void
    {
        $category = Category::factory()->create();

        $this->patchJson("/api/v1/categories/{$category->id}", [
            'parent_id' => $category->id,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('parent_id');
    }

    public function test_rejects_moving_category_into_its_descendant(): void
    {
        $parent = Category::factory()->create();
        $child = Category::factory()->create([
            'parent_id' => $parent->id,
        ]);

        $this->patchJson("/api/v1/categories/{$parent->id}", [
            'parent_id' => $child->id,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('parent_id');
    }

    public function test_soft_deletes_category(): void
    {
        $category = Category::factory()->create();

        $this->deleteJson("/api/v1/categories/{$category->id}")
            ->assertNoContent();

        $this->assertSoftDeleted('categories', [
            'id' => $category->id,
        ]);
    }

    public function test_rejects_deleting_category_with_children(): void
    {
        $parent = Category::factory()->create();

        Category::factory()->create([
            'parent_id' => $parent->id,
        ]);

        $this->deleteJson("/api/v1/categories/{$parent->id}")
            ->assertConflict();

        $this->assertDatabaseHas('categories', [
            'id'         => $parent->id,
            'deleted_at' => null,
        ]);
    }

    public function test_rejects_deleting_category_with_products(): void
    {
        $this->seed([
            UnitSeeder::class,
            CurrencySeeder::class,
        ]);

        $category = Category::factory()->create();

        Product::factory()->create([
            'category_id' => $category->id,
        ]);

        $this->deleteJson("/api/v1/categories/{$category->id}")
            ->assertConflict();

        $this->assertDatabaseHas('categories', [
            'id'         => $category->id,
            'deleted_at' => null,
        ]);
    }

    public function test_rejects_active_category_under_inactive_parent(): void
    {
        $parent = Category::factory()->create([
            'is_active' => false,
        ]);

        $this->postJson('/api/v1/categories', [
            'parent_id' => $parent->id,
            'name'      => 'Child',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('parent_id');
    }

    public function test_allows_inactive_category_under_inactive_parent(): void
    {
        $parent = Category::factory()->create([
            'is_active' => false,
        ]);

        $this->postJson('/api/v1/categories', [
            'parent_id' => $parent->id,
            'name'      => 'Inactive child',
            'is_active' => false,
        ])
            ->assertCreated()
            ->assertJsonPath('data.is_active', false);
    }

    public function test_rejects_moving_active_category_under_inactive_parent(): void
    {
        $category = Category::factory()->create();
        $inactiveParent = Category::factory()->create([
            'is_active' => false,
        ]);

        $this->patchJson("/api/v1/categories/{$category->id}", [
            'parent_id' => $inactiveParent->id,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('parent_id');
    }

    public function test_rejects_activating_category_under_inactive_parent(): void
    {
        $parent = Category::factory()->create([
            'is_active' => false,
        ]);

        $category = Category::factory()->create([
            'parent_id' => $parent->id,
            'is_active' => false,
        ]);

        $this->patchJson("/api/v1/categories/{$category->id}", [
            'is_active' => true,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('is_active');
    }

    public function test_deactivates_all_category_descendants(): void
    {
        $root = Category::factory()->create();
        $child = Category::factory()->create([
            'parent_id' => $root->id,
        ]);
        $grandchild = Category::factory()->create([
            'parent_id' => $child->id,
        ]);

        $this->patchJson("/api/v1/categories/{$root->id}", [
            'is_active' => false,
        ])->assertOk();

        $this->assertDatabaseHas('categories', [
            'id'        => $root->id,
            'is_active' => false,
        ]);

        $this->assertDatabaseHas('categories', [
            'id'        => $child->id,
            'is_active' => false,
        ]);

        $this->assertDatabaseHas('categories', [
            'id'        => $grandchild->id,
            'is_active' => false,
        ]);
    }

    public function test_does_not_reactivate_category_descendants_with_parent(): void
    {
        $root = Category::factory()->create();
        $child = Category::factory()->create([
            'parent_id' => $root->id,
        ]);

        $this->patchJson("/api/v1/categories/{$root->id}", [
            'is_active' => false,
        ])->assertOk();

        $this->patchJson("/api/v1/categories/{$root->id}", [
            'is_active' => true,
        ])->assertOk();

        $this->assertDatabaseHas('categories', [
            'id'        => $root->id,
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('categories', [
            'id'        => $child->id,
            'is_active' => false,
        ]);
    }

    public function test_rejects_unauthenticated_category_creation(): void
    {
        $this->unauthenticate();

        $this->postJson('/api/v1/categories', [
            'name' => 'Electronics',
        ])->assertUnauthorized();
    }

    public function test_category_cannot_be_moved_under_a_cyclic_parent_hierarchy(): void
    {
        $parent = Category::factory()->create();
        $child = Category::factory()->create([
            'parent_id' => $parent->id,
        ]);

        DB::table('categories')
            ->where('id', $parent->id)
            ->update(['parent_id' => $child->id]);

        $category = Category::factory()->create();

        $this->patchJson("/api/v1/categories/{$category->id}", [
            'parent_id' => $parent->id,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('parent_id');
    }
}
