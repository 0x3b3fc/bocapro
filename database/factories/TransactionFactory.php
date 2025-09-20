<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Transaction>
 */
class TransactionFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Transaction::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'transaction_id' => 'txn_'.Str::random(16),
            'user_id' => User::factory(),
            'order_id' => Order::factory(),
            'payment_method' => $this->faker->randomElement(['card', 'bank_transfer', 'paypal']),
            'gateway_transaction_id' => 'stripe_'.Str::random(20),
            'type' => $this->faker->randomElement(['payment', 'refund', 'partial_refund']),
            'status' => $this->faker->randomElement(['pending', 'completed', 'failed', 'cancelled']),
            'amount' => $this->faker->randomFloat(2, 10, 1000),
            'currency' => 'USD',
        ];
    }
}
