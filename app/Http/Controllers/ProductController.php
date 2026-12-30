<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductIndexRequest;
use App\Http\Requests\ProductStoreRequest;
use App\Http\Requests\ProductUpdateRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(ProductIndexRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated('filter', []);
        $query = Product::query()->with('category');

        if (isset($filters['name'])) {
            $query->where('name', 'like', '%'.$filters['name'].'%');
        }

        if (isset($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        foreach (['price' => 'price', 'stock' => 'stock'] as $filter => $column) {
            if (isset($filters["min_{$filter}"])) {
                $query->where($column, '>=', $filters["min_{$filter}"]);
            }

            if (isset($filters["max_{$filter}"])) {
                $query->where($column, '<=', $filters["max_{$filter}"]);
            }
        }

        $sort = $request->validated('sort');
        $sortColumns = $sort === null ? ['-created_at'] : explode(',', $sort);

        foreach ($sortColumns as $sortColumn) {
            $descending = str_starts_with($sortColumn, '-');
            $column = $descending ? substr($sortColumn, 1) : $sortColumn;

            $query->orderBy($column, $descending ? 'desc' : 'asc');
        }

        return ProductResource::collection(
            $query->paginate($request->integer('per_page', 15))->withQueryString()
        );
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(ProductStoreRequest $request): JsonResponse
    {
        $product = Product::create($request->validated());
        $product->load('category');

        return ProductResource::make($product)->response()->setStatusCode(201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Product $product): ProductResource
    {
        return ProductResource::make($product->load('category'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(ProductUpdateRequest $request, Product $product): ProductResource
    {
        $product->update($request->validated());
        $product->load('category');

        return ProductResource::make($product);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Product $product): JsonResponse
    {
        $product->delete();

        return response()->json(null, 204);
    }
}
