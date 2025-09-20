<?php

namespace Tests;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

abstract class BaseTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $testUser;

    protected User $adminUser;

    protected Product $testProduct;

    protected function setUp(): void
    {
        parent::setUp();

        // Fake HTTP requests to prevent real API calls
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                [
                                    'text' => json_encode([
                                        'recommendations' => [
                                            ['product_id' => 1, 'score' => 0.95, 'reason' => 'Test recommendation'],
                                            ['product_id' => 2, 'score' => 0.85, 'reason' => 'Another test recommendation'],
                                        ],
                                    ]),
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        // Create test users efficiently
        $this->testUser = User::factory()->create(['is_admin' => false]);
        $this->adminUser = User::factory()->create(['is_admin' => true]);

        // Create test products
        $this->testProduct = Product::factory()->create([
            'is_active' => true,
            'stock' => 10,
            'category' => 'Electronics',
        ]);
    }

    protected function getTestUser(): User
    {
        return $this->testUser;
    }

    protected function getAdminUser(): User
    {
        return $this->adminUser;
    }

    protected function getTestProduct(): Product
    {
        return $this->testProduct;
    }
}
