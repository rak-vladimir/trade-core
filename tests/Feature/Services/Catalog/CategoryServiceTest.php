<?php

namespace Tests\Feature\Services\Catalog;

use App\Models\Category;
use App\Models\Product;
use App\Services\Catalog\CategoryService;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\UnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CategoryServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_normalizes_string_parent_id_and_is_active(): void
    {
        $parent = Category::factory()->create();

        $category = app(CategoryService::class)->store([
            'name'      => 'Child category',
            'parent_id' => (string)$parent->id,
            'is_active' => '0',
        ]);

        $this->assertSame($parent->id, $category->parent_id);
        $this->assertFalse($category->is_active);
    }

    public function test_store_rejects_invalid_parent_id(): void
    {
        $this->expectException(ValidationException::class);

        app(CategoryService::class)->store([
            'name'      => 'Category',
            'parent_id' => 'invalid',
        ]);
    }

    public function test_store_rejects_invalid_is_active(): void
    {
        $this->expectException(ValidationException::class);

        app(CategoryService::class)->store([
            'name'      => 'Category',
            'is_active' => 'invalid',
        ]);
    }

    public function test_update_normalizes_string_parent_id_and_is_active(): void
    {
        $parent = Category::factory()->create();
        $category = Category::factory()->create();

        $updated = app(CategoryService::class)->update($category, [
            'parent_id' => (string)$parent->id,
            'is_active' => '0',
        ]);

        $this->assertSame($parent->id, $updated->parent_id);
        $this->assertFalse($updated->is_active);
    }

    public function test_update_rejects_invalid_parent_id(): void
    {
        $category = Category::factory()->create();

        $this->expectException(ValidationException::class);

        app(CategoryService::class)->update($category, [
            'parent_id' => 'invalid',
        ]);
    }

    public function test_update_rejects_invalid_is_active(): void
    {
        $category = Category::factory()->create();

        $this->expectException(ValidationException::class);

        app(CategoryService::class)->update($category, [
            'is_active' => 'invalid',
        ]);
    }

    public function test_update_rejects_moving_category_into_its_descendant(): void
    {
        $parent = Category::factory()->create();
        $child = Category::factory()->create([
            'parent_id' => $parent->id,
        ]);

        try {
            app(CategoryService::class)->update($parent, [
                'parent_id' => $child->id,
            ]);

            $this->fail('Expected validation exception was not thrown.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('parent_id', $exception->errors());
        }
    }

    public function test_store_rejects_active_category_under_inactive_parent(): void
    {
        $parent = Category::factory()->create([
            'is_active' => false,
        ]);

        try {
            app(CategoryService::class)->store([
                'name'      => 'Child category',
                'parent_id' => $parent->id,
                'is_active' => true,
            ]);

            $this->fail('Expected validation exception was not thrown.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('parent_id', $exception->errors());
        }
    }

    public function test_deactivating_category_deactivates_all_descendants(): void
    {
        $parent = Category::factory()->create();
        $child = Category::factory()->create([
            'parent_id' => $parent->id,
        ]);
        $grandchild = Category::factory()->create([
            'parent_id' => $child->id,
        ]);

        app(CategoryService::class)->update($parent, [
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

    public function test_reactivating_category_does_not_reactivate_descendants(): void
    {
        $parent = Category::factory()->create();
        $child = Category::factory()->create([
            'parent_id' => $parent->id,
        ]);

        $service = app(CategoryService::class);

        $service->update($parent, ['is_active' => false]);
        $service->update($parent, ['is_active' => true]);

        $this->assertDatabaseHas('categories', [
            'id'        => $parent->id,
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('categories', [
            'id'        => $child->id,
            'is_active' => false,
        ]);
    }

    public function test_delete_rejects_category_with_children(): void
    {
        $parent = Category::factory()->create();

        Category::factory()->create([
            'parent_id' => $parent->id,
        ]);

        $deleted = app(CategoryService::class)->delete($parent);

        $this->assertFalse($deleted);
        $this->assertDatabaseHas('categories', [
            'id'         => $parent->id,
            'deleted_at' => null,
        ]);
    }

    public function test_delete_rejects_category_with_products(): void
    {
        $this->seed([
            CurrencySeeder::class,
            UnitSeeder::class,
        ]);

        $category = Category::factory()->create();

        Product::factory()->create([
            'category_id' => $category->id,
        ]);

        $deleted = app(CategoryService::class)->delete($category);

        $this->assertFalse($deleted);

        $this->assertDatabaseHas('categories', [
            'id'         => $category->id,
            'deleted_at' => null,
        ]);
    }

    public function test_get_tree_includes_ancestors_of_matching_categories(): void
    {
        $root = Category::factory()->create([
            'name' => 'Root',
        ]);

        $child = Category::factory()->create([
            'name'      => 'Matching child',
            'parent_id' => $root->id,
        ]);

        $tree = app(CategoryService::class)->getTree([
            'search' => 'Matching child',
        ]);

        $this->assertCount(1, $tree);
        $this->assertSame($root->id, $tree->first()->id);
        $this->assertCount(1, $tree->first()->children);
        $this->assertSame($child->id, $tree->first()->children->first()->id);
    }

    public function test_get_tree_includes_ancestors_even_if_they_do_not_match_active_filter(): void
    {
        $parent = Category::factory()->create([
            'is_active' => true,
        ]);

        $child = Category::factory()->create([
            'parent_id' => $parent->id,
            'is_active' => false,
        ]);

        $tree = app(CategoryService::class)->getTree([
            'is_active' => false,
        ]);

        $this->assertCount(1, $tree);
        $this->assertSame($parent->id, $tree->first()->id);
        $this->assertTrue($tree->first()->is_active);
        $this->assertCount(1, $tree->first()->children);
        $this->assertSame($child->id, $tree->first()->children->first()->id);
    }

    public function test_get_tree_returns_empty_collection_when_no_categories_match(): void
    {
        Category::factory()->create();

        $tree = app(CategoryService::class)->getTree([
            'search' => 'Nonexistent category',
        ]);

        $this->assertCount(0, $tree);
    }

    public function test_get_active_descendant_ids_returns_root_and_all_active_descendants(): void
    {
        $root = Category::factory()->create();

        $child = Category::factory()->create([
            'parent_id' => $root->id,
        ]);

        $grandchild = Category::factory()->create([
            'parent_id' => $child->id,
        ]);

        $ids = app(CategoryService::class)->getActiveDescendantIds($root->id);

        $this->assertEqualsCanonicalizing(
            [$root->id, $child->id, $grandchild->id],
            $ids,
        );
    }

    public function test_get_active_descendant_ids_excludes_inactive_descendants(): void
    {
        $root = Category::factory()->create();

        $activeChild = Category::factory()->create([
            'parent_id' => $root->id,
        ]);

        $inactiveChild = Category::factory()->create([
            'parent_id' => $root->id,
            'is_active' => false,
        ]);

        $ids = app(CategoryService::class)->getActiveDescendantIds($root->id);

        $this->assertEqualsCanonicalizing(
            [$root->id, $activeChild->id],
            $ids,
        );

        $this->assertNotContains($inactiveChild->id, $ids);
    }

    public function test_store_rejects_nonexistent_parent(): void
    {
        try {
            app(CategoryService::class)->store([
                'name' => 'Child',
                'parent_id' => 999999,
                'is_active' => true,
            ]);

            $this->fail('Expected validation exception was not thrown.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('parent_id', $exception->errors());
        }

        $this->assertDatabaseMissing('categories', [
            'name' => 'Child',
        ]);
    }

    public function test_update_rejects_nonexistent_parent(): void
    {
        $category = Category::factory()->create();

        try {
            app(CategoryService::class)->update($category, [
                'parent_id' => 999999,
            ]);

            $this->fail('Expected validation exception was not thrown.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('parent_id', $exception->errors());
        }

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'parent_id' => null,
        ]);
    }

    public function test_update_rejects_activating_category_with_inactive_parent(): void
    {
        $parent = Category::factory()->create([
            'is_active' => false,
        ]);

        $category = Category::factory()->create([
            'parent_id' => $parent->id,
            'is_active' => false,
        ]);

        try {
            app(CategoryService::class)->update($category, [
                'is_active' => true,
            ]);

            $this->fail('Expected validation exception was not thrown.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('is_active', $exception->errors());
        }

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'is_active' => false,
        ]);
    }

    public function test_delete_succeeds_when_category_has_no_children_or_products(): void
    {
        $category = Category::factory()->create();

        $deleted = app(CategoryService::class)->delete($category);

        $this->assertTrue($deleted);

        $this->assertSoftDeleted('categories', [
            'id' => $category->id,
        ]);
    }
}
