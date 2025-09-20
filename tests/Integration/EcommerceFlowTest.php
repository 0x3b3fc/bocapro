<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\AiRecommendationService;
use App\Services\FinancialService;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\BaseTestCase;

/**
 * Comprehensive E-commerce Flow Integration Tests
 *
 * Tests complete user journeys through the e-commerce system:
 * - User registration and authentication
 * - Product browsing and search
 * - Cart management
 * - Checkout and order processing
 * - AI recommendations
 * - Payment processing
 * - Order fulfillment
 */
final class EcommerceFlowTest extends BaseTestCase
{
    use RefreshDatabase;

    public function test_complete_user_shopping_journey(): void
    {
        // 1. User Registration
        $userData = [
            'name' => 'John Shopper',
            'email' => 'john.shopper@example.com',
            'password' => 'SecurePassword123!',
            'password_confirmation' => 'SecurePassword123!',
        ];

        $response = $this->post('/register', $userData);
        $response->assertRedirect('/dashboard');

        $user = User::where('email', 'john.shopper@example.com')->first();
        $this->assertNotNull($user);

        // 2. Product Discovery
        $products = Product::factory()->count(5)->create([
            'is_active' => true,
            'stock' => 10,
        ]);

        $response = $this->actingAs($user)->get('/products');
        $response->assertStatus(200);
        $response->assertViewIs('products.index');

        // 3. Product Search
        $searchProduct = $products->first();
        $searchTerm = substr($searchProduct->name, 0, 5);

        $response = $this->actingAs($user)
            ->get('/products?search='.urlencode($searchTerm));
        $response->assertStatus(200);
        $response->assertSee($searchProduct->name);

        // 4. Add Products to Cart
        foreach ($products->take(3) as $product) {
            $response = $this->actingAs($user)
                ->post('/cart/add', [
                    'product_id' => $product->id,
                    'quantity' => 2,
                ]);
            $response->assertRedirect();
            $response->assertSessionHas('success');
        }

        // 5. View Cart
        $response = $this->actingAs($user)->get('/cart');
        $response->assertStatus(200);
        $response->assertViewIs('cart.index');

        $cart = $user->cart;
        $this->assertCount(3, $cart->items);
        $this->assertEquals(6, $cart->total_items); // 3 products × 2 quantity

        // 6. Update Cart Items
        $cartItem = $cart->items->first();
        $response = $this->actingAs($user)
            ->put('/cart/update', [
                'item_id' => $cartItem->id,
                'quantity' => 5,
            ]);
        $response->assertRedirect();

        $this->assertEquals(5, $cartItem->fresh()->quantity);

        // 7. Checkout Process
        $response = $this->actingAs($user)->get('/checkout');
        $response->assertStatus(200);
        $response->assertViewIs('checkout.index');

        $shippingData = [
            'name' => 'John Shopper',
            'email' => 'john.shopper@example.com',
            'phone' => '+1-555-123-4567',
            'address' => '123 Shopping Street',
            'city' => 'Commerce City',
            'state' => 'CA',
            'zip' => '90210',
            'country' => 'US',
        ];

        $response = $this->actingAs($user)
            ->post('/checkout/process', $shippingData);
        $response->assertStatus(200);
        $response->assertViewIs('checkout.payment');

        // 8. Order Creation
        $order = Order::where('user_id', $user->id)->latest()->first();
        $this->assertNotNull($order);
        $this->assertEquals('pending', $order->status);
        $this->assertEquals('pending', $order->payment_status);
        $this->assertGreaterThan(0, $order->total);

        // 9. Payment Processing (Simulated)
        $order->markAsPaid();
        $this->assertEquals('paid', $order->fresh()->payment_status);
        $this->assertEquals('processing', $order->fresh()->status);

        // 10. Order Fulfillment
        $order->markAsShipped();
        $this->assertEquals('shipped', $order->fresh()->status);
        $this->assertNotNull($order->fresh()->shipped_at);

        // 11. Stock Management
        foreach ($order->items as $orderItem) {
            $product = Product::find($orderItem->product_id);
            $this->assertLessThan(10, $product->stock); // Stock was reduced
        }

        // 12. User Order History
        $response = $this->actingAs($user)->get('/orders');
        $response->assertStatus(200);
        $response->assertViewIs('orders.index');
        $response->assertSee($order->order_number);

        // 13. Order Details View
        $response = $this->actingAs($user)->get("/orders/{$order->id}");
        $response->assertStatus(200);
        $response->assertViewIs('orders.show');
    }

    public function test_ai_recommendation_integration_flow(): void
    {
        $user = $this->getTestUser();
        $products = Product::factory()->count(10)->create([
            'is_active' => true,
            'stock' => 5,
        ]);

        // 1. Homepage AI Recommendations
        $response = $this->actingAs($user)->get('/');
        $response->assertStatus(200);
        $response->assertViewIs('home');
        $response->assertViewHas('recommendedProducts');

        // 2. Product View Interaction Logging
        $product = $products->first();
        $response = $this->actingAs($user)->get("/products/{$product->id}");
        $response->assertStatus(200);

        $this->assertDatabaseHas('user_interactions', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'interaction_type' => 'view',
        ]);

        // 3. Add to Cart Interaction Logging
        $response = $this->actingAs($user)
            ->post('/cart/add', [
                'product_id' => $product->id,
                'quantity' => 1,
            ]);

        $this->assertDatabaseHas('user_interactions', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'interaction_type' => 'add_to_cart',
        ]);

        // 4. AI Service Integration
        $service = app(AiRecommendationService::class);
        $recommendations = $service->getRecommendations($user, 'product_page', $product, 5);

        $this->assertInstanceOf(\Illuminate\Support\Collection::class, $recommendations);
        $this->assertLessThanOrEqual(5, $recommendations->count());
    }

    public function test_guest_user_shopping_flow(): void
    {
        $products = Product::factory()->count(3)->create([
            'is_active' => true,
            'stock' => 10,
        ]);

        // 1. Guest Browse Products
        $response = $this->get('/products');
        $response->assertStatus(200);

        // 2. Guest Add to Cart (Session-based)
        $product = $products->first();
        $response = $this->post('/cart/add', [
            'product_id' => $product->id,
            'quantity' => 2,
        ]);
        $response->assertRedirect();

        // 3. Guest View Cart
        $response = $this->get('/cart');
        $response->assertStatus(200);

        // 4. Guest AI Recommendations (No user data)
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertViewHas('recommendedProducts');

        // 5. Guest Checkout Redirect to Login
        $response = $this->get('/checkout');
        $response->assertRedirect('/login');
    }

    public function test_admin_workflow_integration(): void
    {
        $admin = User::factory()->admin()->create();

        // 1. Verify admin privileges
        $this->assertTrue($admin->isAdmin());

        // 2. Product Management (admin functionality)
        $product = Product::factory()->create();

        // Admin can update products
        $this->actingAs($admin);
        $product->update([
            'name' => 'Updated Product Name',
            'price' => 199.99,
            'stock' => 50,
            'is_active' => true,
        ]);

        $this->assertEquals('Updated Product Name', $product->fresh()->name);
        $this->assertEquals(199.99, $product->fresh()->price);

        // 3. Order Management (admin functionality)
        $order = Order::factory()->create(['status' => 'pending']);

        // Admin can update order status
        $order->update(['status' => 'processing']);
        $this->assertEquals('processing', $order->fresh()->status);

        // 4. Admin can access all orders
        $allOrders = Order::all();
        $this->assertTrue($admin->isAdmin());
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $allOrders);
    }

    public function test_api_integration_flow(): void
    {
        $user = $this->getTestUser();
        $products = Product::factory()->count(5)->create([
            'is_active' => true,
            'stock' => 10,
        ]);

        // 1. API Product Search
        $searchTerm = substr($products->first()->name, 0, 5);
        $response = $this->get('/api/products/search?q='.urlencode($searchTerm));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data' => [
                '*' => [
                    'id',
                    'name',
                    'price',
                    'category',
                ],
            ],
        ]);

        // 2. API Product Details
        $product = $products->first();
        $response = $this->get("/api/products/{$product->id}");

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data' => [
                'id',
                'name',
                'description',
                'price',
                'category',
                'stock',
                'is_active',
            ],
        ]);

        // 3. API Cart Management
        $response = $this->actingAs($user)->get('/api/cart');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'items',
        ]);

        // 4. API Add to Cart
        $response = $this->actingAs($user)
            ->post('/api/cart/add', [
                'product_id' => $product->id,
                'quantity' => 3,
            ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'message',
            'cart_count',
        ]);
    }

    public function test_error_handling_integration(): void
    {
        $user = $this->getTestUser();

        // 1. Invalid Product ID - Laravel validation will catch this
        $response = $this->actingAs($user)
            ->post('/cart/add', [
                'product_id' => 99999,
                'quantity' => 1,
            ]);
        $response->assertRedirect();
        $response->assertSessionHasErrors('product_id');

        // 2. Out of Stock Product
        $outOfStockProduct = Product::factory()->create([
            'stock' => 0,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)
            ->post('/cart/add', [
                'product_id' => $outOfStockProduct->id,
                'quantity' => 1,
            ]);
        $response->assertRedirect();
        $response->assertSessionHas('error');

        // 3. Inactive Product
        $inactiveProduct = Product::factory()->create([
            'is_active' => false,
            'stock' => 10,
        ]);

        $response = $this->actingAs($user)
            ->post('/cart/add', [
                'product_id' => $inactiveProduct->id,
                'quantity' => 1,
            ]);
        $response->assertRedirect();
        $response->assertSessionHas('error');

        // 4. Empty Cart Checkout
        $response = $this->actingAs($user)->get('/checkout');
        $response->assertRedirect('/cart');
        $response->assertSessionHas('error');

        // 5. Invalid Shipping Data
        $product = Product::factory()->create(['is_active' => true, 'stock' => 5]);
        $this->actingAs($user)->post('/cart/add', [
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $response = $this->actingAs($user)
            ->post('/checkout/process', [
                'name' => '',
                'email' => 'invalid-email',
                'address' => '',
            ]);
        $response->assertSessionHasErrors(['name', 'email', 'address']);
    }

    public function test_performance_under_load(): void
    {
        $startTime = microtime(true);

        // Create test data
        $users = User::factory()->count(10)->create();
        $products = Product::factory()->count(20)->create([
            'is_active' => true,
            'stock' => 100,
        ]);

        // Simulate concurrent user actions
        foreach ($users as $user) {
            // Each user adds 3 products to cart
            foreach ($products->take(3) as $product) {
                $user->cart->addItem($product, rand(1, 3));
            }

            // Create an order for each user
            $orderService = app(OrderService::class);
            $orderService->createOrder($user, [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => '555-0123',
                'address' => '123 Test St',
                'city' => 'Test City',
                'state' => 'CA',
                'zip' => '12345',
                'country' => 'US',
            ]);
        }

        $endTime = microtime(true);
        $duration = $endTime - $startTime;

        // Should handle 10 users with orders within reasonable time
        $this->assertLessThan(10, $duration, 'System should handle multiple concurrent users efficiently');

        // Verify data integrity
        $this->assertCount(10, Order::all());
        $this->assertEquals(0, \App\Models\CartItem::count()); // Carts should be empty after orders are created
    }

    public function test_financial_integration_flow(): void
    {
        $user = $this->getTestUser();
        $product = Product::factory()->create([
            'price' => 100.00,
            'is_active' => true,
            'stock' => 10,
        ]);

        // 1. Create Order
        $user->cart->addItem($product, 2); // $200 subtotal

        $orderService = app(OrderService::class);
        $order = $orderService->createOrder($user, [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => '555-0123',
            'address' => '123 Financial St',
            'city' => 'Money City',
            'state' => 'CA',
            'zip' => '12345',
            'country' => 'US',
        ]);

        // 2. Financial Calculations
        $financialService = app(FinancialService::class);

        $this->assertEquals(200.00, $order->subtotal);
        $this->assertGreaterThan(0, $order->tax); // Tax calculated
        $this->assertGreaterThanOrEqual(200.00, $order->total); // Total >= subtotal

        // 3. Payment Processing
        $order->markAsPaid();

        // 4. Invoice Generation
        $invoice = $financialService->createInvoiceForOrder($order);
        $this->assertNotNull($invoice);
        $this->assertEquals($order->total, $invoice->total_amount);
        $this->assertEquals('paid', $invoice->status);

        // 5. Transaction Recording
        $transaction = $financialService->createTransactionForOrder($order, 'pi_test_123', ['payment_method' => 'card']);
        $this->assertNotNull($transaction);
        $this->assertEquals($order->total, $transaction->amount);
        $this->assertEquals('completed', $transaction->status);
    }
}
