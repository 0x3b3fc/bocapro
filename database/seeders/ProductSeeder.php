<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create 60 random products
        Product::factory(60)->create();

        // Create some featured products
        Product::factory(10)->featured()->create();

        // Create some out of stock products
        Product::factory(5)->outOfStock()->create();

        $this->command->info('Products seeded successfully!');
    }
}
