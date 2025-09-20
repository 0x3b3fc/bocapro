<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\FinancialService;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class OrderController extends Controller
{
    public function __construct(
        private OrderService $orderService,
        private FinancialService $financialService
    ) {}

    /**
     * Display a listing of the user's orders.
     */
    public function index(): \Illuminate\View\View
    {
        $user = auth()->user();

        if (! $user) {
            abort(401, 'Unauthorized');
        }

        $orders = Order::with(['items.product'])
            ->where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('orders.index', compact('orders'));
    }

    /**
     * Display the specified order.
     */
    public function show(Order $order): \Illuminate\View\View
    {
        // Check if the order belongs to the authenticated user
        $user = auth()->user();

        if (! $user || $order->user_id !== $user->id) {
            abort(403, 'Unauthorized access to order');
        }

        $order->load(['items.product']);

        return view('orders.show', compact('order'));
    }

    /**
     * Show payment page for existing order.
     */
    public function pay(Order $order): \Illuminate\Http\RedirectResponse|\Illuminate\View\View
    {
        // Check if the order belongs to the authenticated user
        $user = auth()->user();

        if (! $user || $order->user_id !== $user->id) {
            abort(403, 'Unauthorized access to order');
        }

        // Check if order is still pending payment
        if ($order->payment_status !== 'pending') {
            return redirect()->route('orders.show', $order)
                ->with('error', 'This order has already been paid or cannot be paid.');
        }

        // Create or retrieve existing Payment Intent
        $paymentIntent = $this->orderService->createPaymentIntent($order);

        if (! $paymentIntent) {
            return redirect()->route('orders.show', $order)
                ->with('error', 'Failed to initialize payment. Please try again.');
        }

        return view('checkout.payment', compact('order', 'paymentIntent'));
    }

    /**
     * Process payment for existing order.
     */
    public function processPayment(Request $request, Order $order): \Illuminate\Http\RedirectResponse|\Illuminate\View\View
    {
        $request->validate([
            'payment_intent_id' => 'required|string',
        ]);

        // Check if the order belongs to the authenticated user
        $user = auth()->user();

        if (! $user || $order->user_id !== $user->id) {
            abort(403, 'Unauthorized access to order');
        }

        // Check if order is still pending payment
        if ($order->payment_status !== 'pending') {
            return redirect()->route('orders.show', $order)
                ->with('error', 'This order has already been paid or cannot be paid.');
        }

        // Verify the payment was successful
        $paymentIntentId = $request->input('payment_intent_id');
        if (! is_string($paymentIntentId)) {
            return redirect()->route('orders.show', $order)->with('error', 'Invalid payment information.');
        }

        if ($order->stripe_payment_intent_id === $paymentIntentId) {
            // Update order status
            $order->update([
                'payment_status' => 'paid',
                'status' => 'processing',
                'payment_details' => [
                    'payment_intent_id' => $paymentIntentId,
                    'confirmed_at' => now(),
                ],
            ]);

            // Create financial records (transaction and invoice)
            try {
                $this->financialService->processOrderCompletion(
                    $order,
                    $paymentIntentId,
                    [
                        'payment_method' => 'card',
                        'payment_intent_id' => $paymentIntentId,
                        'confirmed_at' => now()->toISOString(),
                    ]
                );
            } catch (\Exception $e) {
                // Log the error but don't fail the order
                Log::error('Failed to create financial records for order '.$order->id.': '.$e->getMessage());
            }

            return view('checkout.success', compact('order'));
        }

        return redirect()->route('orders.show', $order)
            ->with('error', 'Payment verification failed. Please try again.');
    }
}
