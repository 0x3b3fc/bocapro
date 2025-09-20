<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Product API Controller
 *
 * Handles product-related API endpoints for search, display, and listing.
 */
class ProductApiController extends Controller
{
    /**
     * Get all products with pagination.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min($request->integer('per_page', 12), 50);

        $products = Product::query()
            ->where('is_active', true)
            ->where('stock', '>', 0)
            ->with(['cartItems', 'orderItems'])
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $products->items(),
            'meta' => [
                'current_page' => $products->currentPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
                'last_page' => $products->lastPage(),
            ],
        ]);
    }

    /**
     * Search products.
     */
    public function search(Request $request): JsonResponse
    {
        $query = $request->string('q', '')->toString();

        if (strlen($query) < 2) {
            return response()->json([
                'success' => false,
                'message' => 'Query too short. Minimum 2 characters required.',
                'data' => [],
            ]);
        }

        $products = Product::query()
            ->where('is_active', true)
            ->where('stock', '>', 0)
            ->where(function ($q) use ($query) {
                $q->where('name', 'LIKE', "%{$query}%")
                    ->orWhere('description', 'LIKE', "%{$query}%")
                    ->orWhere('category', 'LIKE', "%{$query}%");
            })
            ->limit(10)
            ->get()
            ->map(function ($product) {
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'price' => $product->price,
                    'image' => $product->image_url,
                    'category' => $product->category,
                    'url' => route('products.show', $product),
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $products,
            'count' => $products->count(),
        ]);
    }

    /**
     * Get product details.
     */
    public function show(Product $product): JsonResponse
    {
        if (! $product->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $product->id,
                'name' => $product->name,
                'description' => $product->description,
                'price' => $product->price,
                'stock' => $product->stock,
                'image' => $product->image_url,
                'category' => $product->category,
                'features' => $product->features,
                'is_featured' => $product->is_featured,
                'is_active' => $product->is_active,
                'in_stock' => $product->inStock(),
            ],
        ]);
    }
}
