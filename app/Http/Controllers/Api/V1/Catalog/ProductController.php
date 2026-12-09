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

class ProductController extends Controller
{
    public function __construct(
        private readonly CategoryService $categoryService,
    )
    {
    }

    /**
     * Display a listing of the resource.
     */
    public function index(IndexProductRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();

        $query = Product::query()
            ->with(['category', 'unit', 'currency'])
            ->when(
                isset($filters['category_id']),
                fn($query) => $query->whereIn(
                    'category_id',
                    $this->categoryService->getActiveDescendantIds(
                        (int)$filters['category_id'],
                    ),
                ),
            )
            ->when(
                isset($filters['unit_id']),
                fn($query) => $query->where('unit_id', $filters['unit_id']),
            )
            ->when(
                isset($filters['currency_id']),
                fn($query) => $query->where('currency_id', $filters['currency_id']),
            )
            ->when(
                array_key_exists('is_active', $filters),
                fn($query) => $query->where('is_active', $filters['is_active']),
                fn($query) => $query->where('is_active', true),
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

        $product->load(['category', 'unit', 'currency']);

        return new ProductResource($product)
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Product $product): ProductResource
    {
        $product->load(['category', 'unit', 'currency']);

        return new ProductResource($product);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateProductRequest $request, Product $product): ProductResource
    {
        $product->update($request->validated());

        $product->load(['category', 'unit', 'currency']);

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

            $hasDependencies = $product->stocks()->exists()
                || $product->stockMovements()->exists()
                || DB::table('order_items')
                    ->where('product_id', $product->id)
                    ->exists();

            if ($hasDependencies) {
                return response()->json([
                    'message' => 'Cannot delete a product that has inventory records, stock movements or order items.',
                ], 409);
            }

            $product->delete();

            return response()->json(null, 204);
        });
    }
}
