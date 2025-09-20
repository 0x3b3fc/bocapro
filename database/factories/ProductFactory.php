<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $categories = [
            'Electronics',
            'Clothing',
            'Home & Garden',
            'Sports & Outdoors',
            'Books',
            'Health & Beauty',
            'Toys & Games',
            'Automotive',
            'Jewelry',
            'Tools & Home Improvement',
        ];

        $productNames = [
            'Wireless Bluetooth Headphones',
            'Smart Fitness Tracker',
            'Portable Wireless Speaker',
            'Premium Coffee Maker',
            'LED Desk Lamp',
            'Ergonomic Office Chair',
            'Stainless Steel Water Bottle',
            'Memory Foam Pillow',
            'Essential Oil Diffuser',
            'Yoga Exercise Mat',
            'Digital Camera',
            'Gaming Mouse',
            'Phone Case',
            'Laptop Stand',
            'Power Bank',
            'Bluetooth Keyboard',
            'Wireless Charger',
            'Smart Watch',
            'Air Purifier',
            'Electric Kettle',
        ];

        $features = [
            ['Battery Life' => '10 hours', 'Warranty' => '2 years'],
            ['Material' => 'Premium Quality', 'Size' => 'Universal'],
            ['Connectivity' => 'Bluetooth 5.0', 'Range' => '30 feet'],
            ['Capacity' => '1.5L', 'Power' => '1200W'],
            ['Brightness' => 'Adjustable', 'Color Temperature' => '3000K-6500K'],
        ];

        return [
            'name' => fake()->randomElement($productNames).' - '.fake()->company(),
            'description' => fake()->paragraph(3),
            'price' => fake()->randomFloat(2, 9.99, 999.99),
            'stock' => fake()->numberBetween(0, 100),
            'image' => null, // Will be handled separately
            'category' => fake()->randomElement($categories),
            'features' => fake()->randomElement($features),
            'is_featured' => fake()->boolean(20), // 20% chance of being featured
            'is_active' => fake()->boolean(95), // 95% chance of being active
        ];
    }

    /**
     * Mark the product as featured.
     */
    public function featured(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_featured' => true,
        ]);
    }

    /**
     * Mark the product as inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    /**
     * Set the product as out of stock.
     */
    public function outOfStock(): static
    {
        return $this->state(fn (array $attributes) => [
            'stock' => 0,
        ]);
    }
}
