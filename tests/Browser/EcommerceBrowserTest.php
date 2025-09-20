<?php

declare(strict_types=1);

namespace Tests\Browser;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class EcommerceBrowserTest extends DuskTestCase
{
    use DatabaseMigrations;

    /**
     * Test that users can browse products on the homepage.
     */
    public function test_homepage_displays_products(): void
    {
        Product::factory()->count(5)->create(['is_active' => true]);

        $this->browse(function (Browser $browser) {
            $browser->visit('/')
                ->assertSee('Welcome to SmartShop')
                ->assertElementsCount('.product-card', 5)
                ->assertPresent('#search-bar')
                ->assertPresent('.recommendations-section');
        });
    }

    /**
     * Test product search functionality.
     */
    public function test_product_search_works(): void
    {
        Product::factory()->create([
            'name' => 'iPhone 15 Pro',
            'is_active' => true,
        ]);

        Product::factory()->create([
            'name' => 'Samsung Galaxy S24',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) {
            $browser->visit('/')
                ->type('#search-bar input', 'iPhone')
                ->keys('#search-bar input', ['{enter}'])
                ->waitForText('iPhone 15 Pro')
                ->assertDontSee('Samsung Galaxy S24');
        });
    }

    /**
     * Test adding products to cart.
     */
    public function test_guest_can_add_products_to_cart(): void
    {
        $product = Product::factory()->create([
            'name' => 'Test Product',
            'price' => 99.99,
            'stock' => 10,
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($product) {
            $browser->visit("/products/{$product->id}")
                ->assertSee($product->name)
                ->assertSee('$99.99')
                ->type('#quantity', '2')
                ->click('#add-to-cart')
                ->waitForText('Product added to cart')
                ->visit('/cart')
                ->assertSee($product->name)
                ->assertSee('Quantity: 2')
                ->assertSee('$199.98'); // 2 * 99.99
        });
    }

    /**
     * Test cart quantity updates.
     */
    public function test_cart_quantity_can_be_updated(): void
    {
        $product = Product::factory()->create([
            'name' => 'Test Product',
            'price' => 50.00,
            'stock' => 10,
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($product) {
            // Add product to cart
            $browser->visit("/products/{$product->id}")
                ->click('#add-to-cart')
                ->waitForText('Product added to cart')
                ->visit('/cart');

            // Update quantity
            $browser->type('.quantity-input', '3')
                ->click('.update-quantity')
                ->waitForText('Cart updated')
                ->assertSee('$150.00'); // 3 * 50.00
        });
    }

    /**
     * Test complete checkout process.
     */
    public function test_complete_checkout_process(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create([
            'name' => 'Test Product',
            'price' => 75.00,
            'stock' => 5,
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($user, $product) {
            $browser->loginAs($user)
                ->visit("/products/{$product->id}")
                ->click('#add-to-cart')
                ->waitForText('Product added to cart')
                ->visit('/cart')
                ->click('#checkout-button')
                ->assertPathIs('/checkout')
                ->type('#shipping_name', 'John Doe')
                ->type('#shipping_address', '123 Test Street')
                ->type('#shipping_city', 'Test City')
                ->type('#shipping_state', 'Test State')
                ->type('#shipping_zip', '12345')
                ->type('#shipping_country', 'United States')
                ->click('#place-order')
                ->waitForText('Order placed successfully')
                ->assertPathBeginsWith('/orders/');
        });
    }

    /**
     * Test user registration and login process.
     */
    public function test_user_registration_and_login(): void
    {
        $this->browse(function (Browser $browser) {
            // Test registration
            $browser->visit('/register')
                ->type('#name', 'Test User')
                ->type('#email', 'test@example.com')
                ->type('#password', 'password123')
                ->type('#password_confirmation', 'password123')
                ->click('button[type="submit"]')
                ->waitForLocation('/dashboard')
                ->assertSee('Test User');

            // Test logout
            $browser->click('#user-menu')
                ->click('#logout-link')
                ->waitForLocation('/')
                ->assertGuest();

            // Test login
            $browser->visit('/login')
                ->type('#email', 'test@example.com')
                ->type('#password', 'password123')
                ->click('button[type="submit"]')
                ->waitForLocation('/dashboard')
                ->assertAuthenticated()
                ->assertSee('Test User');
        });
    }

    /**
     * Test AI recommendations display.
     */
    public function test_ai_recommendations_display(): void
    {
        $user = User::factory()->create();
        Product::factory()->count(10)->create(['is_active' => true]);

        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)
                ->visit('/')
                ->waitFor('.recommendations-section')
                ->assertPresent('.recommendation-item')
                ->assertSee('Recommended for You');
        });
    }

    /**
     * Test product filtering by category.
     */
    public function test_product_category_filtering(): void
    {
        Product::factory()->create([
            'name' => 'Electronics Product',
            'category' => 'electronics',
            'is_active' => true,
        ]);

        Product::factory()->create([
            'name' => 'Clothing Product',
            'category' => 'clothing',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) {
            $browser->visit('/')
                ->click('.category-filter[data-category="electronics"]')
                ->waitForText('Electronics Product')
                ->assertDontSee('Clothing Product')
                ->click('.category-filter[data-category="clothing"]')
                ->waitForText('Clothing Product')
                ->assertDontSee('Electronics Product');
        });
    }

    /**
     * Test responsive design on mobile viewport.
     */
    public function test_responsive_design(): void
    {
        Product::factory()->count(3)->create(['is_active' => true]);

        $this->browse(function (Browser $browser) {
            $browser->resize(375, 667) // iPhone SE viewport
                ->visit('/')
                ->assertPresent('.mobile-menu-toggle')
                ->assertPresent('.product-grid')
                ->click('.mobile-menu-toggle')
                ->waitFor('.mobile-navigation')
                ->assertPresent('.mobile-nav-link');
        });
    }

    /**
     * Test product out of stock handling.
     */
    public function test_out_of_stock_product_handling(): void
    {
        $product = Product::factory()->create([
            'name' => 'Out of Stock Product',
            'stock' => 0,
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($product) {
            $browser->visit("/products/{$product->id}")
                ->assertSee('Out of Stock')
                ->assertMissing('#add-to-cart')
                ->assertPresent('.stock-notification-signup');
        });
    }

    /**
     * Test order history view.
     */
    public function test_user_can_view_order_history(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create([
            'price' => 100.00,
            'stock' => 10,
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($user, $product) {
            $browser->loginAs($user)
                ->visit("/products/{$product->id}")
                ->click('#add-to-cart')
                ->waitForText('Product added to cart')
                ->visit('/checkout')
                ->type('#shipping_name', 'John Doe')
                ->type('#shipping_address', '123 Test Street')
                ->type('#shipping_city', 'Test City')
                ->type('#shipping_state', 'Test State')
                ->type('#shipping_zip', '12345')
                ->type('#shipping_country', 'United States')
                ->click('#place-order')
                ->waitForText('Order placed successfully')
                ->visit('/orders')
                ->assertSee('Order History')
                ->assertPresent('.order-item')
                ->assertSee('$100.00');
        });
    }
}
