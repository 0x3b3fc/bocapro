<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\BaseTestCase;

/**
 * Comprehensive Product Model Tests
 *
 * Tests all Product model functionality including:
 * - Attributes and casting
 * - Relationships
 * - Business logic methods
 * - Scopes
 * - Validation
 * - Edge cases
 */
final class ProductTest extends BaseTestCase
{
    use RefreshDatabase;

    public function test_product_creation_with_all_attributes(): void
    {
        $product = Product::factory()->create([
            'name' => 'Test Product',
            'description' => 'A comprehensive test product',
            'price' => 99.99,
            'stock' => 50,
            'category' => 'Electronics',
            'image' => 'test.jpg',
            'is_active' => true,
            'is_featured' => true,
        ]);

        $this->assertDatabaseHas('products', [
            'name' => 'Test Product',
            'price' => 99.99,
            'stock' => 50,
            'category' => 'Electronics',
            'is_active' => true,
            'is_featured' => true,
        ]);

        $this->assertInstanceOf(Product::class, $product);
        $this->assertEquals('Test Product', $product->name);
        $this->assertEquals(99.99, $product->price);
        $this->assertTrue($product->is_active);
        $this->assertTrue($product->is_featured);
    }

    public function test_product_price_is_cast_to_decimal(): void
    {
        $product = Product::factory()->create(['price' => '123.456']);

        $this->assertIsFloat($product->price);
        $this->assertEquals(123.456, $product->price);
    }

    public function test_product_boolean_attributes_are_cast_correctly(): void
    {
        $product = Product::factory()->create([
            'is_active' => 1,
            'is_featured' => 0,
        ]);

        $this->assertIsBool($product->is_active);
        $this->assertIsBool($product->is_featured);
        $this->assertTrue($product->is_active);
        $this->assertFalse($product->is_featured);
    }

    public function test_product_in_stock_method(): void
    {
        $inStockProduct = Product::factory()->create(['stock' => 10]);
        $outOfStockProduct = Product::factory()->create(['stock' => 0]);
        $negativeStockProduct = Product::factory()->create(['stock' => -1]);

        $this->assertTrue($inStockProduct->inStock());
        $this->assertFalse($outOfStockProduct->inStock());
        $this->assertFalse($negativeStockProduct->inStock());
    }

    public function test_product_decrease_stock_method(): void
    {
        $product = Product::factory()->create(['stock' => 10]);

        $product->decreaseStock(3);

        $this->assertEquals(7, $product->fresh()->stock);
    }

    public function test_product_decrease_stock_to_zero(): void
    {
        $product = Product::factory()->create(['stock' => 5]);

        $product->decreaseStock(5);

        $this->assertEquals(0, $product->fresh()->stock);
        $this->assertFalse($product->fresh()->inStock());
    }

    public function test_product_decrease_stock_below_zero(): void
    {
        $product = Product::factory()->create(['stock' => 2]);

        $product->decreaseStock(5);

        $this->assertEquals(-3, $product->fresh()->stock);
        $this->assertFalse($product->fresh()->inStock());
    }

    public function test_product_increase_stock_method(): void
    {
        $product = Product::factory()->create(['stock' => 5]);

        $product->increaseStock(10);

        $this->assertEquals(15, $product->fresh()->stock);
    }

    public function test_product_increase_stock_from_zero(): void
    {
        $product = Product::factory()->create(['stock' => 0]);

        $this->assertFalse($product->inStock());

        $product->increaseStock(5);

        $this->assertEquals(5, $product->fresh()->stock);
        $this->assertTrue($product->fresh()->inStock());
    }

    public function test_product_has_cart_items_relationship(): void
    {
        $product = Product::factory()->create();
        $user = User::factory()->create();
        $cart = Cart::factory()->create(['user_id' => $user->id]);

        CartItem::factory()->create([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class, $product->cartItems());
        $this->assertCount(1, $product->cartItems);
        $this->assertEquals(2, $product->cartItems->first()->quantity);
    }

    public function test_product_has_order_items_relationship(): void
    {
        $product = Product::factory()->create();

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class, $product->orderItems());
    }

    public function test_product_has_user_interactions_relationship(): void
    {
        $product = Product::factory()->create();

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class, $product->interactions());
    }

    public function test_product_active_scope(): void
    {
        // Clear existing products for this test
        Product::query()->delete();

        Product::factory()->count(3)->create(['is_active' => true]);
        Product::factory()->count(2)->create(['is_active' => false]);

        $activeProducts = Product::active()->get();

        $this->assertCount(3, $activeProducts);
        foreach ($activeProducts as $product) {
            $this->assertTrue($product->is_active);
        }
    }

    public function test_product_featured_scope(): void
    {
        // Clear existing products for this test
        Product::query()->delete();

        Product::factory()->count(2)->create(['is_featured' => true]);
        Product::factory()->count(3)->create(['is_featured' => false]);

        $featuredProducts = Product::featured()->get();

        $this->assertCount(2, $featuredProducts);
        foreach ($featuredProducts as $product) {
            $this->assertTrue($product->is_featured);
        }
    }

    public function test_product_in_category_scope(): void
    {
        // Clear existing products for this test
        Product::query()->delete();

        Product::factory()->count(2)->create(['category' => 'Electronics']);
        Product::factory()->count(3)->create(['category' => 'Books']);
        Product::factory()->count(1)->create(['category' => 'Clothing']);

        $electronicsProducts = Product::inCategory('Electronics')->get();
        $booksProducts = Product::inCategory('Books')->get();

        $this->assertCount(2, $electronicsProducts);
        $this->assertCount(3, $booksProducts);

        foreach ($electronicsProducts as $product) {
            $this->assertEquals('Electronics', $product->category);
        }
    }

    public function test_product_search_scope(): void
    {
        Product::factory()->create(['name' => 'iPhone 15 Pro Max']);
        Product::factory()->create(['name' => 'Samsung Galaxy S24']);
        Product::factory()->create(['description' => 'Latest iPhone model']);
        Product::factory()->create(['name' => 'MacBook Pro', 'description' => 'Apple laptop']);

        $iPhoneResults = Product::search('iPhone')->get();
        $appleResults = Product::search('Apple')->get();

        $this->assertCount(2, $iPhoneResults); // Name and description matches
        $this->assertCount(1, $appleResults); // Description match
    }

    public function test_product_price_range_scope(): void
    {
        // Clear any existing products first
        Product::query()->delete();

        Product::factory()->create(['price' => 50.00]);
        Product::factory()->create(['price' => 100.00]);
        Product::factory()->create(['price' => 150.00]);
        Product::factory()->create(['price' => 200.00]);

        $midRangeProducts = Product::priceRange(75.00, 175.00)->get();

        $this->assertCount(2, $midRangeProducts);
        foreach ($midRangeProducts as $product) {
            $this->assertGreaterThanOrEqual(75.00, $product->price);
            $this->assertLessThanOrEqual(175.00, $product->price);
        }
    }

    public function test_product_fillable_attributes(): void
    {
        $attributes = [
            'name' => 'Test Product',
            'description' => 'Test Description',
            'price' => 99.99,
            'stock' => 10,
            'category' => 'Test Category',
            'image' => 'test.jpg',
            'is_active' => true,
            'is_featured' => false,
        ];

        $product = Product::create($attributes);

        foreach ($attributes as $key => $value) {
            $this->assertEquals($value, $product->{$key});
        }
    }

    public function test_product_timestamps_are_set(): void
    {
        $product = Product::factory()->create();

        $this->assertNotNull($product->created_at);
        $this->assertNotNull($product->updated_at);
        $this->assertInstanceOf(\Carbon\Carbon::class, $product->created_at);
        $this->assertInstanceOf(\Carbon\Carbon::class, $product->updated_at);
    }

    public function test_product_can_be_soft_deleted(): void
    {
        $product = Product::factory()->create();
        $productId = $product->id;

        $product->delete();

        $this->assertSoftDeleted('products', ['id' => $productId]);
        $this->assertNull(Product::find($productId));
        $this->assertNotNull(Product::withTrashed()->find($productId));
    }

    public function test_product_image_url_accessor(): void
    {
        $productWithImage = Product::factory()->create(['image' => 'test-image.jpg']);
        $productWithoutImage = Product::factory()->create(['image' => null]);

        // Since the file doesn't exist, it should fall back to placeholder
        $this->assertStringContainsString('placehold.co', $productWithImage->image_url);
        $this->assertStringContainsString('placehold.co', $productWithoutImage->image_url);
    }

    public function test_product_validation_rules(): void
    {
        $this->expectException(\Illuminate\Database\QueryException::class);

        // Test that required fields cause database constraint errors
        Product::create([]);
    }

    public function test_product_stock_cannot_be_decreased_with_negative_amount(): void
    {
        $product = Product::factory()->create(['stock' => 10]);

        $this->expectException(\InvalidArgumentException::class);

        $product->decreaseStock(-5);
    }

    public function test_product_stock_cannot_be_increased_with_negative_amount(): void
    {
        $product = Product::factory()->create(['stock' => 10]);

        $this->expectException(\InvalidArgumentException::class);

        $product->increaseStock(-3);
    }

    public function test_product_price_precision(): void
    {
        $product = Product::factory()->create(['price' => 123.456789]);

        $this->assertEquals(123.456789, $product->price);
        $this->assertEquals('123.46', number_format((float) $product->price, 2));
    }

    public function test_product_category_normalization(): void
    {
        $product = Product::factory()->create(['category' => '  Electronics  ']);

        $this->assertEquals('Electronics', $product->category);
    }

    public function test_product_performance_with_large_dataset(): void
    {
        $startTime = microtime(true);

        // Get initial count
        $initialCount = Product::active()->count();

        // Create 1000 products
        Product::factory()->count(1000)->create();

        $endTime = microtime(true);
        $duration = $endTime - $startTime;

        // Should complete within reasonable time
        $this->assertLessThan(5, $duration, 'Creating 1000 products should take less than 5 seconds');

        // Test querying performance
        $queryStart = microtime(true);
        $activeProducts = Product::active()->count();
        $queryEnd = microtime(true);
        $queryDuration = $queryEnd - $queryStart;

        $this->assertLessThan(1, $queryDuration, 'Querying active products should be fast');
        $this->assertGreaterThanOrEqual($initialCount + 900, $activeProducts); // Most should be active (allow for some variance)
    }
}
