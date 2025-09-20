<?php

namespace Tests\Feature;

use App\Models\Product;
use Tests\BaseTestCase;

class CartTest extends BaseTestCase
{
    public function test_guest_can_add_product_to_cart(): void
    {
        $product = $this->getTestProduct();

        $response = $this->post('/cart/add', [
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
    }

    public function test_authenticated_user_can_add_product_to_cart(): void
    {
        $user = $this->getTestUser();
        $product = $this->getTestProduct();

        $response = $this->actingAs($user)
            ->post('/cart/add', [
                'product_id' => $product->id,
                'quantity' => 1,
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Verify cart item was created
        $this->assertDatabaseHas('cart_items', [
            'product_id' => $product->id,
            'quantity' => 1,
        ]);
    }

    public function test_user_can_view_cart(): void
    {
        $user = $this->getTestUser();

        $response = $this->actingAs($user)->get('/cart');

        $response->assertStatus(200);
        $response->assertViewIs('cart.index');
    }

    public function test_cart_api_returns_items(): void
    {
        $user = $this->getTestUser();
        $product = $this->getTestProduct();

        // Add item to cart first
        $this->actingAs($user)
            ->post('/cart/add', [
                'product_id' => $product->id,
                'quantity' => 1,
            ]);

        $response = $this->actingAs($user)->get('/api/cart');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'items' => [
                '*' => [
                    'id',
                    'product_id',
                    'quantity',
                    'product' => [
                        'id',
                        'name',
                        'price',
                        'image_url',
                    ],
                ],
            ],
        ]);
    }

    public function test_user_can_update_cart_item_quantity(): void
    {
        $user = $this->getTestUser();
        $product = $this->getTestProduct();

        // Add item to cart
        $this->actingAs($user)
            ->post('/cart/add', [
                'product_id' => $product->id,
                'quantity' => 1,
            ]);

        // Get cart item ID
        $cartItem = $user->cart->items->first();

        $response = $this->actingAs($user)
            ->put('/cart/update', [
                'item_id' => $cartItem->id,
                'quantity' => 3,
            ]);

        $response->assertRedirect();

        // Verify quantity was updated
        $this->assertDatabaseHas('cart_items', [
            'id' => $cartItem->id,
            'quantity' => 3,
        ]);
    }

    public function test_user_can_remove_cart_item(): void
    {
        $user = $this->getTestUser();
        $product = $this->getTestProduct();

        // Add item to cart
        $this->actingAs($user)
            ->post('/cart/add', [
                'product_id' => $product->id,
                'quantity' => 1,
            ]);

        // Get cart item ID
        $cartItem = $user->cart->items->first();

        $response = $this->actingAs($user)
            ->delete('/cart/remove', [
                'item_id' => $cartItem->id,
            ]);

        $response->assertRedirect();

        // Verify item was removed
        $this->assertDatabaseMissing('cart_items', [
            'id' => $cartItem->id,
        ]);
    }

    public function test_cannot_add_inactive_product_to_cart(): void
    {
        $user = $this->getTestUser();
        $product = Product::factory()->create(['is_active' => false]);

        $response = $this->actingAs($user)
            ->post('/cart/add', [
                'product_id' => $product->id,
                'quantity' => 1,
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
    }

    public function test_cannot_add_out_of_stock_product_to_cart(): void
    {
        $user = $this->getTestUser();
        $product = Product::factory()->create([
            'is_active' => true,
            'stock' => 0,
        ]);

        $response = $this->actingAs($user)
            ->post('/cart/add', [
                'product_id' => $product->id,
                'quantity' => 1,
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
    }
}
