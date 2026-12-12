<?php

namespace App\Http\Controllers\Api\V1\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Catalog\IndexProductRequest;
use App\Http\Requests\Api\V1\Catalog\StoreProductRequest;
use App\Http\Requests\Api\V1\Catalog\UpdateProductRequest;
use App\Http\Resources\Api\V1\Catalog\ProductResource;
use App\Models\Product;
use App\Services\Catalog\CategoryService;
use App\Services\IndexQueryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    public function __construct(
        private readonly CategoryService $categoryService,
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index(IndexProductRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();

        $query = Product::query()
            ->when(
                isset($filters['category_id']),
                fn ($query) => $query->whereIn(
                    'category_id',
                    $this->categoryService->getActiveDescendantIds(
                        (int) $filters['category_id'],
                    ),
                ),
            )
            ->when(
                isset($filters['unit_id']),
                fn ($query) => $query->where('unit_id', $filters['unit_id']),
            )
            ->when(
                isset($filters['currency_id']),
                fn ($query) => $query->where('currency_id', $filters['currency_id']),
            )
            ->when(
                array_key_exists('is_active', $filters),
                fn ($query) => $query->where('is_active', $filters['is_active']),
                fn ($query) => $query->where('is_active', true),
            );

        $products = IndexQueryService::for($query, $filters)
            ->search('name', 'sku')
            ->sort(['name', 'sku', 'price', 'created_at'], 'name', 'asc')
            ->paginate();

        return ProductResource::collection($products);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreProductRequest $request): JsonResponse
    {
        $product = Product::create($request->validated());

        return new ProductResource($product)
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Product $product): ProductResource
    {
        return new ProductResource($product);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateProductRequest $request, Product $product): ProductResource
    {
        $attributes = $request->validated();

        $product = DB::transaction(function () use ($product, $attributes): Product {
            $product = Product::query()
                ->lockForUpdate()
                ->findOrFail($product->id);

            $unitId = $attributes['unit_id'] ?? $product->unit_id;

            if ((int) $unitId !== $product->unit_id && $product->hasInventoryHistory()) {
                throw ValidationException::withMessages([
                    'unit_id' => [__('validation.product_unit_cannot_be_changed')],
                ]);
            }

            $product->update($attributes);

            return $product;
        });

        return new ProductResource($product);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Product $product): JsonResponse
    {
        return DB::transaction(function () use ($product): JsonResponse {
            $product = Product::query()
                ->lockForUpdate()
                ->findOrFail($product->id);

            if ($product->hasInventoryHistory()) {
                return response()->json([
                    'message' => 'Cannot delete a product that has inventory records, stock movements or order items.',
                ], 409);
            }

            $product->delete();

            return response()->json(null, 204);
        });
    }
}
