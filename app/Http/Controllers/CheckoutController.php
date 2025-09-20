<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\CartService;
use App\Services\FinancialService;
use App\Services\OrderService;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function __construct(
        private CartService $cartService,
        private OrderService $orderService,
        private FinancialService $financialService
    ) {}

    /**
     * Show checkout form.
     */
    public function index(): \Illuminate\Http\RedirectResponse|\Illuminate\View\View
    {
        $user = auth()->user();
        $cart = $this->cartService->getCartWithItems($user);

        if ($cart->items->isEmpty()) {
            return redirect()->route('cart.index')
                ->with('error', 'Your cart is empty.');
        }

        return view('checkout.index', compact('cart', 'user'));
    }

    /**
     * Process checkout.
     */
    public function process(Request $request): \Illuminate\Http\RedirectResponse|\Illuminate\View\View
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:20',
            'address' => 'required|string|max:500',
            'city' => 'required|string|max:100',
            'state' => 'required|string|max:100',
            'zip' => 'required|string|max:10',
            'country' => 'nullable|string|max:50',
        ]);

        $user = auth()->user();

        if (! $user) {
            return redirect()->route('login');
        }

        $cart = $this->cartService->getCartWithItems($user);

        if ($cart->items->isEmpty()) {
            return redirect()->route('cart.index')
                ->with('error', 'Your cart is empty.');
        }

        // Create order
        $order = $this->orderService->createOrderFromCart(
            $cart,
            $request->only(['name', 'email', 'phone', 'address', 'city', 'state', 'zip', 'country']),
            $user
        );

        // Create Payment Intent for payment
        $paymentIntent = $this->orderService->createPaymentIntent($order);

        if (! $paymentIntent) {
            // Clear the order if payment intent creation failed
            $order->delete();

            return back()->with('error', 'Failed to initialize payment. Please try again.');
        }

        // Clear cart after successful order and payment intent creation
        $this->cartService->clearCart($user);

        return view('checkout.payment', compact('order', 'paymentIntent'));
    }

    /**
     * Handle successful payment.
     */
    public function success(Request $request): \Illuminate\Http\RedirectResponse|\Illuminate\View\View
    {
        $request->validate([
            'order_id' => 'required|exists:orders,id',
            'payment_intent_id' => 'required|string',
        ]);

        $order = Order::with('items.product')->findOrFail($request->order_id);

        // Ensure we have a single Order instance
        if (! ($order instanceof Order)) {
            return redirect()->route('home')->with('error', 'Order not found.');
        }

        if ($order->user_id !== auth()->id()) {
            return redirect()->route('home')->with('error', 'Order not found.');
        }

        // Verify the payment was successful
        $paymentIntentId = $request->input('payment_intent_id');
        if (! is_string($paymentIntentId)) {
            return redirect()->route('home')->with('error', 'Invalid payment information.');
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

                logger()->info("Order #{$order->order_number} completed successfully with financial records");
            } catch (\Exception $e) {
                // Log the error but don't fail the order completion
                logger()->error("Failed to create financial records for order #{$order->order_number}", [
                    'error' => $e->getMessage(),
                    'order_id' => $order->id,
                ]);
            }

            return view('checkout.success', compact('order'));
        }

        return redirect()->route('checkout.failed')->with('error', 'Payment verification failed.');
    }

    /**
     * Handle failed payment.
     */
    public function failed(Request $request): \Illuminate\View\View
    {
        return view('checkout.failed');
    }
}
