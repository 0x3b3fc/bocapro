<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Product;
use App\Models\User;
use App\Models\UserInteraction;
use Illuminate\Support\Facades\Session;

class CartService
{
    /**
     * Get or create cart for user or session.
     */
    public function getOrCreateCart(?User $user = null, ?string $sessionId = null): Cart
    {
        $sessionId = $sessionId ?? Session::getId();

        if ($user) {
            $cart = Cart::firstOrCreate(['user_id' => $user->id]);

            // Merge session cart if exists
            $sessionCart = Cart::where('session_id', $sessionId)->first();
            if ($sessionCart && $sessionCart->items()->count() > 0) {
                $this->mergeCarts($sessionCart, $cart);
                $sessionCart->delete();
            }
        } else {
            $cart = Cart::firstOrCreate(['session_id' => $sessionId]);
        }

        return $cart;
    }

    /**
     * Add product to cart.
     */
    public function addToCart(Product $product, int $quantity = 1, ?User $user = null): Cart
    {
        $cart = $this->getOrCreateCart($user);
        $cart->addItem($product, $quantity);

        // Log interaction
        UserInteraction::log(
            $user,
            Session::getId(),
            $product,
            'add_to_cart',
            ['quantity' => $quantity, 'price' => $product->price]
        );

        return $cart;
    }

    /**
     * Update cart item quantity.
     */
    public function updateCartItem(int $itemId, int $quantity, ?User $user = null): bool
    {
        $cart = $this->getOrCreateCart($user);

        return $cart->updateItemQuantity($itemId, $quantity);
    }

    /**
     * Remove item from cart.
     */
    public function removeFromCart(int $itemId, ?User $user = null): bool
    {
        $cart = $this->getOrCreateCart($user);

        // Log interaction before removing
        $item = $cart->items()->find($itemId);
        if ($item && $item->product) {
            UserInteraction::log(
                $user,
                Session::getId(),
                $item->product,
                'remove_from_cart',
                ['quantity' => $item->quantity]
            );
        }

        return $cart->removeItem($itemId);
    }

    /**
     * Get cart with items.
     */
    public function getCartWithItems(?User $user = null): Cart
    {
        $cart = $this->getOrCreateCart($user);
        $cart->load(['items.product']);

        return $cart;
    }

    /**
     * Clear cart.
     */
    public function clearCart(?User $user = null): void
    {
        $cart = $this->getOrCreateCart($user);
        $cart->clear();
    }

    /**
     * Merge two carts.
     */
    private function mergeCarts(Cart $fromCart, Cart $toCart): void
    {
        foreach ($fromCart->items as $item) {
            if ($item->product) {
                $toCart->addItem($item->product, $item->quantity);
            }
        }
    }
}
