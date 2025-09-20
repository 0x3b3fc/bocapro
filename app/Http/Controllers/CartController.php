<?php

namespace App\Http\Controllers;

use App\Models\UserInteraction;
use App\Services\CartService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(
        private CartService $cartService
    ) {}

    /**
     * Display the shopping cart.
     */
    public function index(): View
    {
        $cart = $this->cartService->getCartWithItems(auth()->user());

        return view('cart.index', compact('cart'));
    }

    /**
     * Add product to cart.
     */
    public function add(Request $request): \Illuminate\Http\RedirectResponse
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1|max:10',
        ]);

        $product = \App\Models\Product::findOrFail($request->product_id);

        // Ensure we have a single Product instance
        if (! ($product instanceof \App\Models\Product)) {
            return back()->with('error', 'Product not found.');
        }

        if (! $product->is_active || ! $product->inStock()) {
            return back()->with('error', 'Product is not available.');
        }

        $quantity = is_numeric($request->quantity) ? (int) $request->quantity : 1;

        if ($product->stock < $quantity) {
            return back()->with('error', 'Not enough stock available.');
        }

        $this->cartService->addToCart($product, $quantity, auth()->user());

        // Log user interaction
        UserInteraction::log(
            auth()->user(),
            Session::getId(),
            $product,
            'add_to_cart'
        );

        return back()->with('success', 'Product added to cart!');
    }

    /**
     * Update cart item quantity.
     */
    public function update(Request $request): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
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

        if ($request->wantsJson() || $request->ajax()) {
            if ($updated) {
                $cart = $this->cartService->getCartWithItems(auth()->user());

                return response()->json([
                    'success' => true,
                    'message' => 'Cart updated successfully.',
                    'cart' => [
                        'items' => $cart->items,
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

        if ($updated) {
            return back()->with('success', 'Cart updated successfully.');
        }

        return back()->with('error', 'Failed to update cart.');
    }

    /**
     * Remove item from cart.
     */
    public function remove(Request $request): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $request->validate([
            'item_id' => 'required|integer',
        ]);

        $itemId = is_numeric($request->item_id) ? (int) $request->item_id : 0;
        $removed = $this->cartService->removeFromCart($itemId, auth()->user());

        if ($request->wantsJson() || $request->ajax()) {
            if ($removed) {
                $cart = $this->cartService->getCartWithItems(auth()->user());

                return response()->json([
                    'success' => true,
                    'message' => 'Item removed from cart.',
                    'cart' => [
                        'items' => $cart->items,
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

        if ($removed) {
            return back()->with('success', 'Item removed from cart.');
        }

        return back()->with('error', 'Failed to remove item.');
    }
}
