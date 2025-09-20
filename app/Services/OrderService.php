<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class OrderService
{
    // No need f    }

    /**
     * Create order with shipping data (for testing).
     */
    public function createOrder(User $user, array $shippingData): Order
    {
        return DB::transaction(function () use ($user, $shippingData) {
            $cart = $user->cart()->firstOrCreate();

            if ($cart->items->isEmpty()) {
                throw new \Exception('Cart is empty');
            }

            $subtotal = $cart->subtotal;
            $tax = $this->calculateTax($subtotal);
            $shipping = $this->calculateShipping($subtotal);
            $total = $subtotal + $tax + $shipping;

            $order = Order::create([
                'user_id' => $user->id,
                'order_number' => Order::generateOrderNumber(),
                'status' => 'pending',
                'payment_status' => 'pending',
                'subtotal' => $subtotal,
                'tax' => $tax,
                'shipping' => $shipping,
                'total' => $total,
                'shipping_name' => $shippingData['name'],
                'shipping_email' => $shippingData['email'],
                'shipping_phone' => $shippingData['phone'] ?? null,
                'shipping_address' => $shippingData['address'],
                'shipping_city' => $shippingData['city'] ?? 'Unknown',
                'shipping_state' => $shippingData['state'] ?? 'Unknown',
                'shipping_zip' => $shippingData['zip'] ?? '00000',
                'shipping_country' => $shippingData['country'] ?? 'US',
            ]);

            // Create order items
            foreach ($cart->items as $cartItem) {
                $product = $cartItem->product;

                if (! $product) {
                    throw new \Exception("Product not found for cart item {$cartItem->id}");
                }

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $cartItem->product_id,
                    'product_name' => $product->name,
                    'product_price' => $product->price,
                    'quantity' => $cartItem->quantity,
                    'total' => $product->price * $cartItem->quantity,
                ]);

                // Decrease product stock
                $product->decreaseStock($cartItem->quantity);
            }

            // Clear cart
            $cart->items()->delete();

            return $order;
        });
    }

    /**
     * Handle failed payment and cleanup.
     */
    public function handleFailedPayment(Order $order, string $reason = ''): void
    {
        $order->update([
            'status' => 'failed',
            'notes' => $reason,
        ]);
    }

    /**
     * Create order from cart.
     */
    public function createOrderFromCart(
        Cart $cart,
        array $shippingData,
        User $user
    ): Order {
        return DB::transaction(function () use ($cart, $shippingData, $user) {
            $subtotal = $cart->subtotal;
            $tax = $this->calculateTax($subtotal);
            $shipping = $this->calculateShipping($subtotal);
            $total = $subtotal + $tax + $shipping;

            $order = Order::create([
                'user_id' => $user->id,
                'order_number' => Order::generateOrderNumber(),
                'status' => 'pending',
                'subtotal' => $subtotal,
                'tax' => $tax,
                'shipping' => $shipping,
                'total' => $total,
                'shipping_name' => $shippingData['name'],
                'shipping_email' => $shippingData['email'],
                'shipping_phone' => $shippingData['phone'] ?? null,
                'shipping_address' => $shippingData['address'],
                'shipping_city' => $shippingData['city'],
                'shipping_state' => $shippingData['state'],
                'shipping_zip' => $shippingData['zip'],
                'shipping_country' => $shippingData['country'] ?? 'US',
                'payment_method' => 'stripe',
                'payment_status' => 'pending',
            ]);

            // Create order items
            foreach ($cart->items as $item) {
                if (! $item->product) {
                    continue;
                }

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item->product_id,
                    'product_name' => $item->product->name,
                    'product_price' => $item->price,
                    'quantity' => $item->quantity,
                    'total' => $item->quantity * $item->price,
                ]);

                // Decrease product stock
                $item->product->decreaseStock($item->quantity);
            }

            return $order;
        });
    }

    /**
     * Create payment using Cashier.
     */
    public function createPayment(Order $order, string $paymentMethodId): bool
    {
        try {
            $user = $order->user;

            if (! $user) {
                throw new \Exception('Order must have an associated user for payment processing');
            }

            // Create or get Stripe customer
            if (! $user->hasStripeId()) {
                $user->createAsStripeCustomer([
                    'name' => $order->shipping_name,
                    'email' => $order->shipping_email,
                ]);
            }

            // Charge the customer using Cashier
            $payment = $user->charge(
                (int) ($order->total * 100), // Convert to cents
                $paymentMethodId,
                [
                    'metadata' => [
                        'order_id' => $order->id,
                        'order_number' => $order->order_number,
                    ],
                    'description' => "Order {$order->order_number}",
                ]
            );

            if ($payment->isSucceeded()) {
                $paymentId = $payment->asStripePaymentIntent()->id ?? 'unknown';
                $paymentAmount = $payment->asStripePaymentIntent()->amount ?? 0;

                $order->update([
                    'stripe_payment_intent_id' => $paymentId,
                    'payment_status' => 'paid',
                    'status' => 'processing',
                    'payment_details' => [
                        'payment_id' => $paymentId,
                        'payment_method' => $paymentMethodId,
                        'amount_paid' => $paymentAmount,
                    ],
                ]);

                return true;
            }

            return false;
        } catch (\Exception $e) {
            logger()->error('Cashier payment failed: '.$e->getMessage());

            return false;
        }
    }

    /**
     * Create Payment Intent for payment form.
     */
    public function createPaymentIntent(Order $order): ?array
    {
        try {
            $user = $order->user;

            if (! $user) {
                throw new \Exception('Order must have an associated user for payment intent creation');
            }

            // Create or get Stripe customer
            if (! $user->hasStripeId()) {
                $user->createAsStripeCustomer([
                    'name' => $order->shipping_name,
                    'email' => $order->shipping_email,
                ]);
            }

            // Create payment intent for the order amount using Cashier
            $payment = $user->createPayment(
                (int) ($order->total * 100), // Convert to cents
                [
                    'currency' => 'usd',
                    'payment_method_types' => ['card'],
                    'metadata' => [
                        'order_id' => $order->id,
                        'order_number' => $order->order_number,
                    ],
                    'description' => "Order {$order->order_number}",
                ]
            );

            $paymentIntent = $payment->asStripePaymentIntent();

            $order->update([
                'stripe_payment_intent_id' => $paymentIntent->id,
            ]);

            return [
                'client_secret' => $paymentIntent->client_secret,
                'intent_id' => $paymentIntent->id,
            ];
        } catch (\Exception $e) {
            logger()->error('Payment Intent creation failed: '.$e->getMessage());

            return null;
        }
    }

    /**
     * Calculate tax (simplified - 8.5%).
     */
    private function calculateTax(float $subtotal): float
    {
        return round($subtotal * 0.085, 2);
    }

    /**
     * Calculate shipping cost.
     */
    private function calculateShipping(float $subtotal): float
    {
        return $subtotal >= 100 ? 0 : 10;
    }
}
