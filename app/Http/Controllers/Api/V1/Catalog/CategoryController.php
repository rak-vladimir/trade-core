<?php

namespace App\Http\Controllers\Api\V1\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Catalog\StoreCategoryRequest;
use App\Http\Requests\Api\V1\Catalog\UpdateCategoryRequest;
use App\Http\Resources\Api\V1\Catalog\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CategoryController extends Controller
{
    private const int CATEGORY_HIERARCHY_LOCK_ID = 741852963;

    /**
     * Display a listing of the resource.
     */
    public function index(): AnonymousResourceCollection
    {
        $categoriesByParent = Category::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->groupBy(fn(Category $category) => $category->parent_id ?? 0);

        $buildTree = function (?int $parentId = null) use (
            &$buildTree,
            $categoriesByParent,
        ): Collection {
            return $categoriesByParent
                ->get($parentId ?? 0, collect())
                ->map(function (Category $category) use (&$buildTree): Category {
                    $category->setRelation(
                        'children',
                        $buildTree($category->id),
                    );

                    return $category;
                });
        };

        return CategoryResource::collection($buildTree());
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $attributes = $request->validated();

        $category = DB::transaction(function () use ($attributes): Category {
            $this->lockCategoryHierarchy();

            $parentId = $attributes['parent_id'] ?? null;
            $isActive = $attributes['is_active'] ?? true;

            if ($parentId !== null) {
                $parent = Category::query()
                    ->whereKey($parentId)
                    ->lockForUpdate()
                    ->first();

                if (!$parent || ($isActive && !$parent->is_active)) {
                    throw ValidationException::withMessages([
                        'parent_id' => 'An active category must have an active parent.',
                    ]);
                }
            }

            return Category::create($attributes);
        });

        return new CategoryResource($category)
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Category $category): CategoryResource
    {
        $category->load([
            'children' => fn($query) => $query->orderBy('name'),
        ]);

        return new CategoryResource($category);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateCategoryRequest $request, Category $category): CategoryResource
    {
        $attributes = $request->validated();

        DB::transaction(function () use ($category, $attributes): void {
            $this->lockCategoryHierarchy();

            $category = Category::query()
                ->lockForUpdate()
                ->findOrFail($category->id);

            $wasActive = (bool)$category->is_active;
            $willBeActive = array_key_exists('is_active', $attributes)
                ? (bool)$attributes['is_active']
                : $wasActive;

            $parentId = array_key_exists('parent_id', $attributes)
                ? $attributes['parent_id']
                : $category->parent_id;

            $this->validateParent($category, $parentId, $willBeActive);

            $category->update($attributes);

            if ($wasActive && !$willBeActive) {
                $this->deactivateDescendants($category);
            }
        });

        return new CategoryResource($category->refresh());
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Category $category): JsonResponse
    {
        $deleted = DB::transaction(function () use ($category): bool {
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

        if (!$deleted) {
            return response()->json([
                'message' => 'Cannot delete a category that has child categories or products.',
            ], 409);
        }

        return response()->json(null, 204);
    }

    private function validateParent(
        Category $category,
        ?int     $parentId,
        bool     $isActive,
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
                'parent_id' => 'An active category must have an active parent.',
            ]);
        }

        $visited = [];

        while ($parent !== null) {
            if ($parent->id === $category->id) {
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

            $frontier = array_values(array_diff($children, $descendantIds));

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
}
