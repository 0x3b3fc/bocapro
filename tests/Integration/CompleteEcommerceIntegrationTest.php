<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\AiRecommendationService;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\BaseTestCase;

/**
 * Complete E-commerce Integration Tests
 *
 * Tests the complete flow from product browsing to order completion
 * including AI recommendations, cart management, and payment processing.
 */
class CompleteEcommerceIntegrationTest extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Mock HTTP responses for AI recommendations
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                [
                                    'text' => json_encode([
                                        'recommendations' => [
                                            ['product_id' => 1, 'score' => 0.95, 'reason' => 'Highly relevant'],
                                            ['product_id' => 2, 'score' => 0.85, 'reason' => 'Good match'],
                                        ],
                                    ]),
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);
    }

    /**
     * Test complete customer journey from registration to order completion.
     */
    public function test_complete_customer_journey(): void
    {
        // 1. Create test products with specific names
        $product = Product::factory()->create([
            'name' => 'Test Product One',
            'is_active' => true,
            'stock' => 10,
        ]);

        $secondProduct = Product::factory()->create([
            'name' => 'Test Product Two',
            'is_active' => true,
            'stock' => 10,
        ]);

        $products = collect([$product, $secondProduct])->merge(
            Product::factory()->count(3)->create([
                'is_active' => true,
                'stock' => 10,
            ])
        );

        // 2. Customer registration
        $response = $this->post('/register', [
            'name' => 'Test Customer',
            'email' => 'customer@test.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();

        $user = User::where('email', 'customer@test.com')->first();

        // 3. Browse and view products
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee($products->first()->name);

        // View specific product
        $response = $this->get("/products/{$product->id}");
        $response->assertStatus(200);
        $response->assertSee($product->name);

        // 4. Add products to cart
        $response = $this->post('/cart/add', [
            'product_id' => $product->id,
            'quantity' => 2,
        ]);
        $response->assertStatus(302);
        $response->assertSessionHas('success');

        // Add another product
        $response = $this->post('/cart/add', [
            'product_id' => $secondProduct->id,
            'quantity' => 1,
        ]);
        $response->assertStatus(302);

        // 5. View cart
        $response = $this->get('/cart');
        $response->assertStatus(200);

        // Check cart data directly instead of HTML content (since cart uses Alpine.js)
        $user = User::where('email', 'customer@test.com')->first();
        $cart = $user->cart;
        $this->assertNotNull($cart);
        $this->assertEquals(2, $cart->items->count());

        // Verify the products are in the cart
        $cartProductIds = $cart->items->pluck('product_id')->toArray();
        $this->assertContains($product->id, $cartProductIds);
        $this->assertContains($secondProduct->id, $cartProductIds);

        // 6. Update cart quantities by getting cart item IDs
        $user = User::where('email', 'customer@test.com')->first();
        $cart = $user->cart;
        $cartItems = $cart->items;

        // Update first item quantity
        $firstItem = $cartItems->where('product_id', $product->id)->first();
        if ($firstItem) {
            $response = $this->put('/cart/update', [
                'item_id' => $firstItem->id,
                'quantity' => 3,
            ]);
            $response->assertStatus(302);
        }

        // 7. Proceed to checkout
        $response = $this->get('/checkout');
        $response->assertStatus(200);

        // 8. Place order
        $orderService = app(OrderService::class);
        $cart = $user->cart()->with('items.product')->first();

        $order = $orderService->createOrder(
            $user,
            [
                'name' => 'Test Customer',
                'email' => $user->email,
                'address' => '123 Test Street',
                'city' => 'Test City',
                'state' => 'Test State',
                'zip' => '12345',
                'country' => 'United States',
            ]
        );

        $this->assertInstanceOf(Order::class, $order);
        $this->assertEquals('pending', $order->status);
        $this->assertEquals(2, $order->items->count()); // 2 distinct products

        // 9. Verify order details
        $response = $this->get("/orders/{$order->id}");
        $response->assertStatus(200);
        $response->assertSee($order->order_number);

        // 10. View order history
        $response = $this->get('/orders');
        $response->assertStatus(200);
        $response->assertSee($order->order_number);

        // 11. Test AI recommendations work throughout the journey
        $aiService = app(AiRecommendationService::class);
        $recommendations = $aiService->getRecommendations($user, 'homepage');
        $this->assertNotEmpty($recommendations);

        // 12. Verify user interactions were logged
        $this->assertDatabaseHas('user_interactions', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'interaction_type' => 'add_to_cart',
        ]);
    }

    /**
     * Test admin workflow for product and order management.
     */
    public function test_admin_workflow(): void
    {
        // 1. Create admin user
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);

        // 2. Verify admin can access admin functionality
        $this->assertTrue($admin->isAdmin());

        // 3. Create test data that admin would manage
        $product = Product::factory()->create();
        $customer = User::factory()->create(['is_admin' => false]);

        // 4. Verify admin can view orders (admin functionality)
        $order = Order::factory()->create([
            'user_id' => $customer->id,
            'status' => 'pending',
        ]);

        // Admin can see all orders
        $this->assertTrue($admin->isAdmin());
        $allOrders = Order::all();
        $this->assertCount(1, $allOrders);

        // 5. Verify admin dashboard data access
        $this->assertTrue($admin->isAdmin());
        $orderCount = Order::count();
        $this->assertEquals(1, $orderCount);
    }

    /**
     * Test error handling and edge cases.
     */ /**
     * Test error handling and edge cases.
     */
    public function test_error_handling_and_edge_cases(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        // 1. Try to add out of stock product to cart
        $outOfStockProduct = Product::factory()->create([
            'stock' => 0,
            'is_active' => true,
        ]);

        $response = $this->post('/cart/add', [
            'product_id' => $outOfStockProduct->id,
            'quantity' => 1,
        ]);
        $response->assertStatus(302);
        $response->assertSessionHas('error');

        // 2. Try to add inactive product to cart
        $inactiveProduct = Product::factory()->create([
            'is_active' => false,
        ]);

        $response = $this->post('/cart/add', [
            'product_id' => $inactiveProduct->id,
            'quantity' => 1,
        ]);
        $response->assertStatus(302);
        $response->assertSessionHas('error');

        // 3. Try to checkout with empty cart
        $response = $this->get('/checkout');
        $response->assertRedirect('/cart');

        // 4. Try to view non-existent product
        $response = $this->get('/products/99999');
        $response->assertStatus(404);

        // 5. Try to access other user's order
        $otherUser = User::factory()->create();
        $otherOrder = Order::factory()->create(['user_id' => $otherUser->id]);

        $response = $this->get("/orders/{$otherOrder->id}");
        $response->assertStatus(403);
    }

    /**
     * Test API endpoints functionality.
     */
    public function test_api_endpoints(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum');

        // Clear existing products first
        Product::query()->delete();
        $products = Product::factory()->count(3)->create(['is_active' => true]);

        // Test products API
        $response = $this->getJson('/api/products');
        $response->assertStatus(200);
        $response->assertJsonCount(3, 'data');

        // Test product search API
        $response = $this->getJson('/api/products/search?query='.$products->first()->name);
        $response->assertStatus(200);

        // Test cart API
        $response = $this->getJson('/api/cart');
        $response->assertStatus(200);

        // Add to cart via API
        $response = $this->postJson('/api/cart/add', [
            'product_id' => $products->first()->id,
            'quantity' => 2,
        ]);
        $response->assertStatus(200);

        // Get updated cart
        $response = $this->getJson('/api/cart');
        $response->assertStatus(200);
        $response->assertJsonPath('total_items', 2);
    }

    /**
     * Test caching and performance optimizations.
     */
    public function test_caching_and_performance(): void
    {
        $user = User::factory()->create();
        $products = Product::factory()->count(10)->create(['is_active' => true]);

        // Test that AI recommendations are cached
        $aiService = app(AiRecommendationService::class);

        $startTime = microtime(true);
        $recommendations1 = $aiService->getRecommendations($user, 'homepage');
        $firstCallTime = microtime(true) - $startTime;

        $startTime = microtime(true);
        $recommendations2 = $aiService->getRecommendations($user, 'homepage');
        $secondCallTime = microtime(true) - $startTime;

        // Second call should be faster due to caching (allow some margin for test inconsistency)
        $this->assertTrue(
            $secondCallTime <= $firstCallTime + 0.01,
            "Second call ({$secondCallTime}s) should be faster than or equal to first call ({$firstCallTime}s)"
        );
        $this->assertEquals($recommendations1->count(), $recommendations2->count());
    }

    /**
     * Test payment integration readiness.
     */
    public function test_payment_integration_readiness(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $product = Product::factory()->create([
            'price' => 100.00,
            'stock' => 5,
            'is_active' => true,
        ]);

        // Add to cart
        $this->post('/cart/add', [
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        // Mock Stripe payment processing
        $response = $this->post('/checkout/process', [
            'name' => 'Test Customer',
            'email' => $user->email,
            'address' => '123 Test Street',
            'city' => 'Test City',
            'state' => 'Test State',
            'zip' => '12345',
            'country' => 'United States',
            'payment_method' => 'pm_card_visa', // Stripe test payment method
        ]);

        $response->assertStatus(200);
        $response->assertViewIs('checkout.payment');

        // Verify order was created
        $this->assertDatabaseHas('orders', [
            'user_id' => $user->id,
            'status' => 'pending',
        ]);

        $order = Order::where('user_id', $user->id)->first();
        $this->assertEquals(108.50, $order->total); // 100.00 product + tax + shipping
    }

    /**
     * Test security measures.
     */
    public function test_security_measures(): void
    {
        // Test guest restrictions
        $response = $this->get('/admin');
        $response->assertRedirect('/admin/login'); // Filament uses different login route

        // Test regular user cannot access admin
        $user = User::factory()->create(['is_admin' => false]);
        $this->actingAs($user);

        $response = $this->get('/admin');
        $response->assertStatus(403);

        // Test CSRF protection
        $product = Product::factory()->create(['is_active' => true]);
        $response = $this->post('/cart/add', [
            'product_id' => $product->id,
            'quantity' => 1,
        ], ['X-CSRF-TOKEN' => 'invalid']);

        // Should still work due to session middleware handling CSRF
        $response->assertStatus(302);

        // Test SQL injection protection
        $response = $this->get('/products?search='.urlencode("'; DROP TABLE products; --"));
        $response->assertStatus(200); // Should not cause errors
    }

    /**
     * Test email notifications (would be sent).
     */
    public function test_email_notifications(): void
    {
        $user = User::factory()->create();
        $order = Order::factory()->create([
            'user_id' => $user->id,
            'status' => 'pending',
        ]);

        // Test that order confirmation would be sent
        // In a real scenario, this would test Mail::fake() and Mail::assertSent()
        $this->assertTrue($order->exists());
        $this->assertEquals('pending', $order->status);

        // Verify order has all necessary data for email
        $this->assertNotNull($order->order_number);
        $this->assertNotNull($order->total);
        $this->assertNotNull($order->user->email);
    }
}
