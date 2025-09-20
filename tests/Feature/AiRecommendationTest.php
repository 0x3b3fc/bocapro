<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Services\AiRecommendationService;
use Tests\BaseTestCase;

class AiRecommendationTest extends BaseTestCase
{
    public function test_ai_recommendation_service_returns_products(): void
    {
        $user = $this->getTestUser();
        $service = app(AiRecommendationService::class);

        $recommendations = $service->getRecommendations($user, 'homepage', null, 6);

        $this->assertInstanceOf(\Illuminate\Support\Collection::class, $recommendations);
        $this->assertLessThanOrEqual(6, $recommendations->count());
    }

    public function test_ai_recommendations_work_for_guest_users(): void
    {
        $service = app(AiRecommendationService::class);

        $recommendations = $service->getRecommendations(null, 'homepage', null, 4);

        $this->assertInstanceOf(\Illuminate\Support\Collection::class, $recommendations);
        $this->assertLessThanOrEqual(4, $recommendations->count());
    }

    public function test_product_page_logs_user_interaction(): void
    {
        $user = $this->getTestUser();
        $product = $this->getTestProduct();

        $response = $this->actingAs($user)->get("/products/{$product->id}");

        $response->assertStatus(200);

        // Verify interaction was logged
        $this->assertDatabaseHas('user_interactions', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'interaction_type' => 'view',
        ]);
    }

    public function test_adding_to_cart_logs_interaction(): void
    {
        $user = $this->getTestUser();
        $product = $this->getTestProduct();

        $this->actingAs($user)
            ->post('/cart/add', [
                'product_id' => $product->id,
                'quantity' => 2,
            ]);

        // Verify interaction was logged
        $this->assertDatabaseHas('user_interactions', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'interaction_type' => 'add_to_cart',
        ]);
    }

    public function test_homepage_shows_recommendations_for_authenticated_users(): void
    {
        $user = $this->getTestUser();

        $response = $this->actingAs($user)->get('/');

        $response->assertStatus(200);
        $response->assertViewIs('home');
        $response->assertViewHas('recommendedProducts');
    }

    public function test_homepage_shows_popular_products_for_guests(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertViewIs('home');
        $response->assertViewHas('recommendedProducts');
    }

    public function test_product_search_works(): void
    {
        $product = $this->getTestProduct();
        $searchTerm = trim(substr($product->name, 0, 5));

        $response = $this->get('/products?search='.urlencode($searchTerm));

        $response->assertStatus(200);
        $response->assertViewIs('products.index');
        $response->assertSee($product->name);
    }

    public function test_product_category_filtering_works(): void
    {
        // Create a test product with a specific category
        $product = Product::factory()->create([
            'is_active' => true,
            'stock' => 10,
            'category' => 'Electronics',
        ]);

        $response = $this->get("/products?category={$product->category}");

        $response->assertStatus(200);
        $response->assertViewIs('products.index');
        $response->assertSee($product->name);
    }

    public function test_product_sorting_works(): void
    {
        $response = $this->get('/products?sort=price_low');

        $response->assertStatus(200);
        $response->assertViewIs('products.index');

        $response = $this->get('/products?sort=price_high');

        $response->assertStatus(200);
        $response->assertViewIs('products.index');
    }

    public function test_api_product_search_works(): void
    {
        $product = $this->getTestProduct();
        $searchTerm = urlencode(substr($product->name, 0, 5));

        $response = $this->get("/api/products/search?q={$searchTerm}");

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
    }

    public function test_api_product_show_works(): void
    {
        $product = $this->getTestProduct();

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
    }
}
