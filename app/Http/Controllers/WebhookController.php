<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\FinancialService;
use Laravel\Cashier\Http\Controllers\WebhookController as CashierWebhookController;

class WebhookController extends CashierWebhookController
{
    public function __construct(
        private FinancialService $financialService
    ) {}

    /**
     * Handle payment intent succeeded.
     */
    public function handlePaymentIntentSucceeded(array $payload): \Illuminate\Http\Response
    {
        $paymentIntent = $payload['data']['object'];

        // Find the order by payment intent ID
        $order = Order::where('stripe_payment_intent_id', $paymentIntent['id'])->first();

        if ($order && $order->payment_status !== 'paid') {
            // Update order status
            $order->update([
                'payment_status' => 'paid',
                'status' => 'processing',
                'payment_details' => [
                    'payment_intent_id' => $paymentIntent['id'],
                    'webhook_confirmed_at' => now(),
                    'amount_received' => $paymentIntent['amount_received'] ?? $paymentIntent['amount'],
                ],
            ]);

            // Create financial records
            try {
                $this->financialService->processOrderCompletion(
                    $order,
                    $paymentIntent['id'],
                    [
                        'payment_method' => $paymentIntent['payment_method_types'][0] ?? 'card',
                        'payment_intent_id' => $paymentIntent['id'],
                        'amount_received' => $paymentIntent['amount_received'] ?? $paymentIntent['amount'],
                        'webhook_confirmed_at' => now()->toISOString(),
                        'gateway_response' => $paymentIntent,
                    ]
                );

                logger()->info("Webhook: Order #{$order->order_number} completed successfully with financial records");
            } catch (\Exception $e) {
                logger()->error("Webhook: Failed to create financial records for order #{$order->order_number}", [
                    'error' => $e->getMessage(),
                    'order_id' => $order->id,
                    'payment_intent_id' => $paymentIntent['id'],
                ]);
            }
        }

        return new \Illuminate\Http\Response('Webhook handled', 200);
    }

    /**
     * Handle payment failed.
     */
    public function handlePaymentIntentPaymentFailed(array $payload): \Illuminate\Http\Response
    {
        $paymentIntent = $payload['data']['object'];

        // Find the order by payment intent ID
        $order = Order::where('stripe_payment_intent_id', $paymentIntent['id'])->first();

        if ($order) {
            $order->update([
                'payment_status' => 'failed',
                'status' => 'cancelled',
                'payment_details' => [
                    'payment_intent_id' => $paymentIntent['id'],
                    'failure_reason' => $paymentIntent['last_payment_error']['message'] ?? 'Payment failed',
                    'webhook_failed_at' => now(),
                ],
            ]);

            logger()->info("Webhook: Payment failed for order #{$order->order_number}", [
                'order_id' => $order->id,
                'payment_intent_id' => $paymentIntent['id'],
                'failure_reason' => $paymentIntent['last_payment_error']['message'] ?? 'Payment failed',
            ]);
        }

        return new \Illuminate\Http\Response('Webhook handled', 200);
    }
}
