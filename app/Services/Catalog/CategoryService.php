<?php

namespace App\Services\Catalog;

use App\Models\Category;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CategoryService
{
    private const int CATEGORY_HIERARCHY_LOCK_ID = 741852963;

    /**
     * Get the category tree with optional filters.
     *
     * Matching categories are returned together with their ancestors
     * to preserve the hierarchy.
     *
     * @param array{
     *     search?: string|null,
     *     is_active?: bool
     * } $filters
     */
    public function getTree(array $filters = []): Collection
    {
        $query = Category::query();

        if (isset($filters['search']) && trim($filters['search']) !== '') {
            $search = '%' . mb_strtolower(trim($filters['search'])) . '%';

            $query->whereRaw('LOWER(name) LIKE ?', [$search]);
        }

        if (array_key_exists('is_active', $filters)) {
            $query->where('is_active', $filters['is_active']);
        }

        $categories = $query->get();

        if ($categories->isEmpty()) {
            return collect();
        }

        $categoryIds = $categories->modelKeys();

        $parentIds = $categories
            ->pluck('parent_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        while ($parentIds !== []) {
            $parents = Category::query()
                ->whereIn('id', $parentIds)
                ->whereNotIn('id', $categoryIds)
                ->get();

            if ($parents->isEmpty()) {
                break;
            }

            $categories = $categories->concat($parents);
            $categoryIds = array_merge($categoryIds, $parents->modelKeys());

            $parentIds = $parents
                ->pluck('parent_id')
                ->filter()
                ->unique()
                ->values()
                ->all();
        }

        $categoriesByParent = $categories
            ->sortBy('name')
            ->groupBy(fn(Category $category) => $category->parent_id ?? 0);

        $buildTree = function (?int $parentId = null) use (
            &$buildTree,
            $categoriesByParent,
        ): Collection {
            return $categoriesByParent
                ->get($parentId ?? 0, collect())
                ->map(function (Category $category) use (&$buildTree): Category {
                    $category->setRelation('children', $buildTree($category->id));

                    return $category;
                });
        };

        return $buildTree();
    }

    /**
     * Get a category ID and IDs of its active descendants.
     *
     * @return list<int>
     */
    public function getActiveDescendantIds(int $categoryId): array
    {
        $childrenByParent = Category::query()
            ->where('is_active', true)
            ->get(['id', 'parent_id'])
            ->groupBy('parent_id');

        $categoryIds = [$categoryId];
        $queue = [$categoryId];

        while ($queue !== []) {
            $parentId = array_shift($queue);

            foreach ($childrenByParent->get($parentId, []) as $child) {
                $categoryIds[] = $child->id;
                $queue[] = $child->id;
            }
        }

        return $categoryIds;
    }

    public function store(array $attributes): Category
    {
        return DB::transaction(function () use ($attributes): Category {
            $this->lockCategoryHierarchy();

            $attributes['parent_id'] = $parentId = $this->normalizeParentId($attributes['parent_id'] ?? null);

            $attributes['is_active'] = $isActive = $this->normalizeIsActive($attributes['is_active'] ?? true);

            $this->validateParent(null, $parentId, $isActive);

            return Category::create($attributes);
        });
    }

    public function update(Category $category, array $attributes): Category
    {
        $categoryId = $category->id;

        DB::transaction(function () use ($categoryId, $attributes): void {
            $this->lockCategoryHierarchy();

            $category = Category::query()
                ->lockForUpdate()
                ->findOrFail($categoryId);

            $wasActive = (bool)$category->is_active;

            $willBeActive = array_key_exists('is_active', $attributes)
                ? $this->normalizeIsActive($attributes['is_active'])
                : $wasActive;

            $parentId = array_key_exists('parent_id', $attributes)
                ? $this->normalizeParentId($attributes['parent_id'])
                : $category->parent_id;

            if (array_key_exists('parent_id', $attributes)) {
                $attributes['parent_id'] = $parentId;
            }

            if (array_key_exists('is_active', $attributes)) {
                $attributes['is_active'] = $willBeActive;
            }

            $errorField = array_key_exists('parent_id', $attributes)
                ? 'parent_id'
                : (array_key_exists('is_active', $attributes) ? 'is_active' : 'parent_id');

            $this->validateParent($category, $parentId, $willBeActive, $errorField);

            $category->update($attributes);

            if ($wasActive && !$willBeActive) {
                $this->deactivateDescendants($category);
            }
        });

        return Category::query()->findOrFail($categoryId);
    }

    public function delete(Category $category): bool
    {
        return DB::transaction(function () use ($category): bool {
            $this->lockCategoryHierarchy();

            $category = Category::query()
                ->lockForUpdate()
                ->findOrFail($category->id);

            if ($category->children()->exists()) {
                return false;
            }

            if ($category->products()->exists()) {
                return false;
            }

            $category->delete();

            return true;
        });
    }

    private function validateParent(
        ?Category $category,
        ?int      $parentId,
        bool      $isActive,
        string    $errorField = 'parent_id',
    ): void
    {
        if ($parentId === null) {
            return;
        }

        $parent = Category::query()
            ->whereKey($parentId)
            ->lockForUpdate()
            ->first();

        if (!$parent) {
            throw ValidationException::withMessages([
                'parent_id' => 'The selected parent category does not exist.',
            ]);
        }

        if ($isActive && !$parent->is_active) {
            throw ValidationException::withMessages([
                $errorField => 'An active category must have an active parent.',
            ]);
        }

        $visited = [];

        while ($parent !== null) {
            if ($category !== null && $parent->id === $category->id) {
                throw ValidationException::withMessages([
                    'parent_id' => 'A category cannot be moved into its own descendant.',
                ]);
            }

            if (isset($visited[$parent->id])) {
                throw ValidationException::withMessages([
                    'parent_id' => 'The category hierarchy contains a cycle.',
                ]);
            }

            $visited[$parent->id] = true;

            $parent = $parent->parent_id !== null
                ? Category::query()->find($parent->parent_id)
                : null;
        }
    }

    private function deactivateDescendants(Category $category): void
    {
        $frontier = [$category->id];
        $descendantIds = [];

        while ($frontier !== []) {
            $children = Category::query()
                ->whereIn('parent_id', $frontier)
                ->orderBy('id')
                ->lockForUpdate()
                ->pluck('id')
                ->all();

            $frontier = array_values(
                array_diff($children, $descendantIds),
            );

            $descendantIds = array_merge($descendantIds, $frontier);
        }

        if ($descendantIds !== []) {
            Category::query()
                ->whereIn('id', $descendantIds)
                ->update([
                    'is_active'  => false,
                    'updated_at' => now(),
                ]);
        }
    }

    private function lockCategoryHierarchy(): void
    {
        DB::select(
            'SELECT pg_advisory_xact_lock(?::bigint)',
            [self::CATEGORY_HIERARCHY_LOCK_ID],
        );
    }

    private function normalizeParentId(mixed $parentId): ?int
    {
        $validated = Validator::make(
            ['parent_id' => $parentId],
            ['parent_id' => ['nullable', 'integer', 'min:1']],
        )->validate();

        return $validated['parent_id'] !== null
            ? (int)$validated['parent_id']
            : null;
    }

    private function normalizeIsActive(mixed $isActive): bool
    {
        $validated = Validator::make(
            ['is_active' => $isActive],
            ['is_active' => ['required', 'boolean']],
        )->validate();

        return (bool)$validated['is_active'];
    }
}
