<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Cart API Controller
 *
 * Handles shopping cart operations via API endpoints.
 * Supports both authenticated users and guest sessions.
 */
class CartApiController extends Controller
{
    public function __construct(
        private CartService $cartService
    ) {}

    /**
     * Get cart data.
     */
    public function index(): JsonResponse
    {
        $cart = $this->cartService->getCartWithItems(auth()->user());

        return response()->json([
            'success' => true,
            'items' => $cart->items->map(function ($item) {
                $product = $item->product;
                if (! $product) {
                    return null;
                }

                return [
                    'id' => $item->id,
                    'product_id' => $item->product_id,
                    'quantity' => $item->quantity,
                    'product' => [
                        'id' => $product->id,
                        'name' => $product->name,
                        'price' => $product->price,
                        'image_url' => $product->image_url,
                        'category' => $product->category,
                        'stock' => $product->stock,
                    ],
                ];
            })->filter(),
            'subtotal' => $cart->subtotal,
            'total_items' => $cart->total_items,
            'tax' => $cart->subtotal * 0.08,
            'total' => $cart->subtotal * 1.08,
        ]);
    }

    /**
     * Add product to cart.
     */
    public function add(Request $request): JsonResponse
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1|max:10',
        ]);

        $product = \App\Models\Product::findOrFail($request->product_id);

        // Ensure we have a single Product instance
        if (! ($product instanceof \App\Models\Product)) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found.',
            ], 404);
        }

        if (! $product->is_active || ! $product->inStock()) {
            return response()->json([
                'success' => false,
                'message' => 'Product is not available.',
            ], 400);
        }

        if ($product->stock < $request->quantity) {
            return response()->json([
                'success' => false,
                'message' => 'Not enough stock available.',
            ], 400);
        }

        $quantity = is_numeric($request->quantity) ? (int) $request->quantity : 1;
        $this->cartService->addToCart($product, $quantity, auth()->user());

        $cart = $this->cartService->getCartWithItems(auth()->user());

        return response()->json([
            'success' => true,
            'message' => 'Product added to cart!',
            'cart_count' => $cart->total_items,
            'cart' => [
                'items' => $cart->items->map(function ($item) {
                    $product = $item->product;
                    if (! $product) {
                        return null;
                    }

                    return [
                        'id' => $item->id,
                        'product_id' => $item->product_id,
                        'quantity' => $item->quantity,
                        'product' => [
                            'id' => $product->id,
                            'name' => $product->name,
                            'price' => $product->price,
                            'image_url' => $product->image_url,
                            'category' => $product->category,
                            'stock' => $product->stock,
                        ],
                    ];
                })->filter(),
                'subtotal' => $cart->subtotal,
                'total_items' => $cart->total_items,
                'tax' => $cart->subtotal * 0.08,
                'total' => $cart->subtotal * 1.08,
            ],
        ]);
    }

    /**
     * Update cart item quantity.
     */
    public function update(Request $request): JsonResponse
    {
        $request->validate([
            'item_id' => 'required|integer',
            'quantity' => 'required|integer|min:0|max:10',
        ]);

        $itemId = is_numeric($request->item_id) ? (int) $request->item_id : 0;
        $quantity = is_numeric($request->quantity) ? (int) $request->quantity : 0;

        $updated = $this->cartService->updateCartItem(
            $itemId,
            $quantity,
            auth()->user()
        );

        if ($updated) {
            $cart = $this->cartService->getCartWithItems(auth()->user());

            return response()->json([
                'success' => true,
                'message' => 'Cart updated successfully.',
                'cart' => [
                    'items' => $cart->items->map(function ($item) {
                        $product = $item->product;
                        if (! $product) {
                            return null;
                        }

                        return [
                            'id' => $item->id,
                            'product_id' => $item->product_id,
                            'quantity' => $item->quantity,
                            'product' => [
                                'id' => $product->id,
                                'name' => $product->name,
                                'price' => $product->price,
                                'image_url' => $product->image_url,
                                'category' => $product->category,
                                'stock' => $product->stock,
                            ],
                        ];
                    })->filter(),
                    'subtotal' => $cart->subtotal,
                    'total_items' => $cart->total_items,
                    'tax' => $cart->subtotal * 0.08,
                    'total' => $cart->subtotal * 1.08,
                ],
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Failed to update cart.',
        ], 400);
    }

    /**
     * Remove item from cart.
     */
    public function remove(Request $request, int $itemId): JsonResponse
    {
        $removed = $this->cartService->removeFromCart($itemId, auth()->user());

        if ($removed) {
            $cart = $this->cartService->getCartWithItems(auth()->user());

            return response()->json([
                'success' => true,
                'message' => 'Item removed from cart.',
                'cart' => [
                    'items' => $cart->items->map(function ($item) {
                        $product = $item->product;
                        if (! $product) {
                            return null;
                        }

                        return [
                            'id' => $item->id,
                            'product_id' => $item->product_id,
                            'quantity' => $item->quantity,
                            'product' => [
                                'id' => $product->id,
                                'name' => $product->name,
                                'price' => $product->price,
                                'image_url' => $product->image_url,
                                'category' => $product->category,
                                'stock' => $product->stock,
                            ],
                        ];
                    })->filter(),
                    'subtotal' => $cart->subtotal,
                    'total_items' => $cart->total_items,
                    'tax' => $cart->subtotal * 0.08,
                    'total' => $cart->subtotal * 1.08,
                ],
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Failed to remove item.',
        ], 400);
    }
}
