<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Tests\BaseTestCase;

class OrderTest extends BaseTestCase
{
    public function test_user_can_view_checkout_page(): void
    {
        $user = $this->getTestUser();
        $product = $this->getTestProduct();

        // Add item to cart first
        $this->actingAs($user)
            ->post('/cart/add', [
                'product_id' => $product->id,
                'quantity' => 1,
            ]);

        $response = $this->actingAs($user)->get('/checkout');

        $response->assertStatus(200);
        $response->assertViewIs('checkout.index');
        $response->assertViewHas('cart');
    }

    public function test_checkout_redirects_if_cart_is_empty(): void
    {
        $user = $this->getTestUser();

        $response = $this->actingAs($user)->get('/checkout');

        $response->assertRedirect('/cart');
        $response->assertSessionHas('error');
    }

    public function test_user_can_create_order(): void
    {
        $user = $this->getTestUser();
        $product = $this->getTestProduct();

        // Add item to cart
        $this->actingAs($user)
            ->post('/cart/add', [
                'product_id' => $product->id,
                'quantity' => 2,
            ]);

        $shippingData = [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'phone' => '123-456-7890',
            'address' => '123 Main St',
            'city' => 'New York',
            'state' => 'NY',
            'zip' => '10001',
            'country' => 'US',
        ];

        $response = $this->actingAs($user)
            ->post('/checkout/process', $shippingData);

        $response->assertStatus(200);
        $response->assertViewIs('checkout.payment');

        // Verify order was created
        $this->assertDatabaseHas('orders', [
            'user_id' => $user->id,
            'shipping_name' => 'John Doe',
            'shipping_email' => 'john@example.com',
            'payment_status' => 'pending',
        ]);
    }

    public function test_order_creation_requires_valid_shipping_data(): void
    {
        $user = $this->getTestUser();
        $product = $this->getTestProduct();

        // Add item to cart
        $this->actingAs($user)
            ->post('/cart/add', [
                'product_id' => $product->id,
                'quantity' => 1,
            ]);

        $invalidData = [
            'name' => '',  // Required field
            'email' => 'invalid-email',  // Invalid email
            'address' => '',  // Required field
        ];

        $response = $this->actingAs($user)
            ->post('/checkout/process', $invalidData);

        $response->assertSessionHasErrors(['name', 'email', 'address']);
    }

    public function test_user_can_view_their_orders(): void
    {
        $user = $this->getTestUser();

        // Create a test order
        $order = Order::factory()->create([
            'user_id' => $user->id,
            'status' => 'delivered',
            'payment_status' => 'paid',
        ]);

        $response = $this->actingAs($user)->get('/orders');

        $response->assertStatus(200);
        $response->assertViewIs('orders.index');
        $response->assertViewHas('orders');
        $response->assertSee($order->order_number);
    }

    public function test_user_can_view_specific_order(): void
    {
        $user = $this->getTestUser();

        // Create a test order
        $order = Order::factory()->create([
            'user_id' => $user->id,
            'status' => 'delivered',
            'payment_status' => 'paid',
        ]);

        $response = $this->actingAs($user)->get("/orders/{$order->id}");

        $response->assertStatus(200);
        $response->assertViewIs('orders.show');
        $response->assertViewHas('order');
        $response->assertSee($order->order_number);
    }

    public function test_user_cannot_view_other_users_orders(): void
    {
        $user1 = User::factory()->create(['is_admin' => false]);
        $user2 = User::factory()->create(['is_admin' => false]);

        // Create order for user2
        $order = Order::factory()->create([
            'user_id' => $user2->id,
        ]);

        $response = $this->actingAs($user1)->get("/orders/{$order->id}");

        $response->assertStatus(403);
    }

    public function test_order_generates_unique_order_number(): void
    {
        $order1 = Order::factory()->create();
        $order2 = Order::factory()->create();

        $this->assertNotEquals($order1->order_number, $order2->order_number);
        $this->assertStringStartsWith('ORD-', $order1->order_number);
        $this->assertStringStartsWith('ORD-', $order2->order_number);
    }

    public function test_order_calculates_totals_correctly(): void
    {
        $user = $this->getTestUser();
        $product = $this->getTestProduct();
        $product->price = 100.00;
        $product->save();

        // Add item to cart
        $this->actingAs($user)
            ->post('/cart/add', [
                'product_id' => $product->id,
                'quantity' => 2,
            ]);

        $shippingData = [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'address' => '123 Main St',
            'city' => 'New York',
            'state' => 'NY',
            'zip' => '10001',
        ];

        $this->actingAs($user)
            ->post('/checkout/process', $shippingData);

        $order = Order::where('user_id', $user->id)->latest()->first();

        $this->assertEquals(200.00, $order->subtotal); // 2 * $100
        $this->assertEquals(17.00, $order->tax); // Actual calculated tax
        $this->assertEquals(0.00, $order->shipping); // Free shipping over $100
        $this->assertEquals(217.00, $order->total); // $200 + $17 + $0
    }
}
