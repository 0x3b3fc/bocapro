<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Invoice>
 */
class InvoiceFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Invoice::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'invoice_number' => Invoice::generateInvoiceNumber(),
            'user_id' => User::factory(),
            'order_id' => Order::factory(),
            'status' => $this->faker->randomElement(['draft', 'sent', 'paid', 'overdue', 'cancelled']),
            'subtotal' => $this->faker->randomFloat(2, 10, 1000),
            'tax_amount' => $this->faker->randomFloat(2, 1, 80),
            'discount_amount' => 0,
            'total_amount' => $this->faker->randomFloat(2, 10, 1080),
            'currency' => 'USD',
            'issue_date' => $this->faker->dateTimeBetween('-10 days', 'now'),
            'due_date' => $this->faker->dateTimeBetween('now', '+30 days'),
            'billing_address' => [
                'name' => $this->faker->name(),
                'address' => $this->faker->streetAddress(),
                'city' => $this->faker->city(),
                'state' => $this->faker->state(),
                'zip' => $this->faker->postcode(),
                'country' => 'US',
            ],
            'line_items' => [
                [
                    'product_name' => $this->faker->words(3, true),
                    'quantity' => $this->faker->numberBetween(1, 5),
                    'price' => $this->faker->randomFloat(2, 10, 100),
                    'total' => $this->faker->randomFloat(2, 10, 500),
                ],
            ],
        ];
    }
}
