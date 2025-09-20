<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Payment
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <!-- Error Alert -->
            <div id="error-alert" class="hidden mb-6 bg-red-50 border border-red-200 rounded-md p-4">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <svg class="h-5 w-5 text-red-400" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd"
                                d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z"
                                clip-rule="evenodd"></path>
                        </svg>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-medium text-red-800">Payment System Error</h3>
                        <div class="mt-2 text-sm text-red-700">
                            <p id="error-message">The payment system is currently unavailable. Please try again later.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <!-- Order Summary -->
                    <div class="mb-8">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Order Summary</h3>
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <div class="flex justify-between items-center mb-2">
                                <span class="text-sm text-gray-600">Order #{{ $order->order_number }}</span>
                                <span class="text-sm font-medium">${{ number_format($order->total, 2) }}</span>
                            </div>
                            <div class="text-xs text-gray-500">
                                Shipping to: {{ $order->shipping_name }}, {{ $order->shipping_address }}
                            </div>
                        </div>
                    </div>

                    <!-- Payment Form -->
                    <div id="payment-section">
                        <form id="payment-form" action="{{ request()->routeIs('orders.pay') ? route('orders.process-payment', $order) : route('checkout.success') }}" method="POST">
                            @csrf
                            <input type="hidden" name="order_id" value="{{ $order->id }}">
                            <input type="hidden" name="payment_intent_id" id="payment-intent-id">

                            <div class="mb-6">
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Card Information
                                </label>
                                <div id="card-element" class="p-3 border border-gray-300 rounded-md bg-white">
                                    <!-- Stripe Elements will create form elements here -->
                                </div>
                                <div id="card-errors" role="alert" class="mt-2 text-sm text-red-600"></div>
                            </div>

                            <div class="flex justify-between items-center">
                                @if(request()->routeIs('orders.pay'))
                                    <a href="{{ route('orders.show', $order) }}"
                                        class="text-gray-600 hover:text-gray-800 underline">
                                        ← Back to order
                                    </a>
                                @else
                                    <a href="{{ route('checkout.index') }}"
                                        class="text-gray-600 hover:text-gray-800 underline">
                                        ← Back to checkout
                                    </a>
                                @endif

                                <button type="submit" id="submit-button"
                                    class="bg-blue-600 text-white py-3 px-6 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 font-medium transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                                    <span id="button-text">Pay ${{ number_format($order->total, 2) }}</span>
                                    <span id="spinner" class="hidden">
                                        <svg class="animate-spin -ml-1 mr-3 h-4 w-4 text-white inline"
                                            xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10"
                                                stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor"
                                                d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                                            </path>
                                        </svg>
                                        Processing...
                                    </span>
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Fallback Manual Payment Option -->
                    <div id="manual-payment" class="hidden mt-8 p-4 bg-yellow-50 border border-yellow-200 rounded-md">
                        <h4 class="text-lg font-medium text-yellow-800 mb-2">Alternative Payment Method</h4>
                        <p class="text-sm text-yellow-700 mb-4">
                            If you're experiencing issues with the payment form, please contact our support team to
                            complete your order manually.
                        </p>
                        <div class="flex space-x-4">
                            <a href="mailto:support@bocapro.test?subject=Order {{ $order->order_number }} Payment Issue"
                                class="bg-yellow-600 text-white py-2 px-4 rounded-md hover:bg-yellow-700 text-sm">
                                Contact Support
                            </a>
                            <a href="{{ route('cart.index') }}"
                                class="bg-gray-600 text-white py-2 px-4 rounded-md hover:bg-gray-700 text-sm">
                                Return to Cart
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                // Validate required data
                const paymentIntentSecret = @json($paymentIntent['client_secret'] ?? null);
                const stripeKey = @json(config('services.stripe.key'));

                console.log('Payment Intent Secret:', paymentIntentSecret);
                console.log('Stripe Key:', stripeKey ? 'Present' : 'Missing');

                if (!paymentIntentSecret) {
                    console.error('Payment Intent client secret is missing');
                    document.getElementById('error-message').textContent = 'Payment initialization failed. Missing client secret.';
                    document.getElementById('error-alert').classList.remove('hidden');
                    document.getElementById('payment-section').classList.add('hidden');
                    document.getElementById('manual-payment').classList.remove('hidden');
                    return;
                }

                if (!stripeKey) {
                    console.error('Stripe publishable key is missing');
                    document.getElementById('error-message').textContent = 'Payment system configuration error.';
                    document.getElementById('error-alert').classList.remove('hidden');
                    document.getElementById('payment-section').classList.add('hidden');
                    document.getElementById('manual-payment').classList.remove('hidden');
                    return;
                }
                let stripeLoaded = false;
                let stripe = null;
                let elements = null;
                let cardElement = null;

                // Function to show error and fallback
                function showError(message) {
                    document.getElementById('error-message').textContent = message;
                    document.getElementById('error-alert').classList.remove('hidden');
                    document.getElementById('payment-section').classList.add('hidden');
                    document.getElementById('manual-payment').classList.remove('hidden');
                }

                // Function to load Stripe
                function loadStripe() {
                    return new Promise((resolve, reject) => {
                        if (typeof Stripe !== 'undefined') {
                            resolve();
                            return;
                        }

                        const script = document.createElement('script');
                        script.src = 'https://js.stripe.com/v3/';
                        script.onload = () => {
                            if (typeof Stripe !== 'undefined') {
                                resolve();
                            } else {
                                reject(new Error('Stripe failed to load'));
                            }
                        };
                        script.onerror = () => reject(new Error('Failed to load Stripe script'));
                        document.head.appendChild(script);
                    });
                }

                // Initialize payment system
                async function initializePayment() {
                    try {
                        console.log('Initializing payment system...');
                        await loadStripe();
                        console.log('Stripe loaded successfully');

                        // Initialize Stripe
                        stripe = Stripe(stripeKey);
                        elements = stripe.elements();
                        console.log('Stripe initialized');

                        // Create card element
                        cardElement = elements.create('card', {
                            style: {
                                base: {
                                    fontSize: '16px',
                                    color: '#424770',
                                    fontFamily: 'ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", sans-serif',
                                    '::placeholder': {
                                        color: '#aab7c4',
                                    },
                                },
                                invalid: {
                                    color: '#9e2146',
                                },
                            },
                        });

                        cardElement.mount('#card-element');
                        stripeLoaded = true;
                        console.log('Card element mounted successfully');

                        // Handle real-time validation errors
                        cardElement.on('change', ({
                            error
                        }) => {
                            const displayError = document.getElementById('card-errors');
                            if (error) {
                                displayError.textContent = error.message;
                            } else {
                                displayError.textContent = '';
                            }
                        });

                        // Handle form submission
                        const form = document.getElementById('payment-form');
                        const submitButton = document.getElementById('submit-button');
                        const buttonText = document.getElementById('button-text');
                        const spinner = document.getElementById('spinner');

                        form.addEventListener('submit', async (event) => {
                            event.preventDefault();

                            if (!stripeLoaded) {
                                showError(
                                    'Payment system not ready. Please try again or use manual payment option.'
                                    );
                                return;
                            }

                            // Disable the submit button
                            submitButton.disabled = true;
                            buttonText.classList.add('hidden');
                            spinner.classList.remove('hidden');

                            try {
                                // Confirm the Payment Intent
                                const {
                                    error,
                                    paymentIntent
                                } = await stripe.confirmCardPayment(
                                    paymentIntentSecret, {
                                        payment_method: {
                                            card: cardElement,
                                            billing_details: {
                                                name: @json($order->shipping_name),
                                                email: @json($order->shipping_email),
                                            },
                                        }
                                    }
                                );

                                if (error) {
                                    console.error('Stripe payment error:', error);
                                    document.getElementById('card-errors').textContent = error.message;
                                    submitButton.disabled = false;
                                    buttonText.classList.remove('hidden');
                                    spinner.classList.add('hidden');
                                } else if (paymentIntent && paymentIntent.status === 'succeeded') {
                                    console.log('Payment succeeded:', paymentIntent);
                                    document.getElementById('payment-intent-id').value = paymentIntent
                                        .id;

                                    // Add success feedback before form submission
                                    buttonText.textContent = 'Payment Successful!';
                                    buttonText.classList.remove('hidden');
                                    spinner.classList.add('hidden');

                                    // Submit form after a brief delay
                                    setTimeout(() => {
                                        form.submit();
                                    }, 1000);
                                } else {
                                    console.warn('Unexpected payment status:', paymentIntent);
                                    document.getElementById('card-errors').textContent =
                                        'Payment status unclear. Please contact support.';
                                    submitButton.disabled = false;
                                    buttonText.classList.remove('hidden');
                                    spinner.classList.add('hidden');
                                }
                            } catch (err) {
                                console.error('Payment processing error:', err);
                                console.error('Error details:', {
                                    name: err.name,
                                    message: err.message,
                                    stack: err.stack
                                });

                                let errorMessage = 'Payment processing failed. Please try again.';
                                if (err.message && err.message.includes('JSON')) {
                                    errorMessage =
                                        'Server communication error. Please refresh the page and try again.';
                                }

                                document.getElementById('card-errors').textContent = errorMessage;
                                submitButton.disabled = false;
                                buttonText.classList.remove('hidden');
                                spinner.classList.add('hidden');
                            }
                        });

                    } catch (error) {
                        console.error('Stripe initialization error:', error);
                        showError(
                            'Payment system initialization failed. This may be due to ad blockers or network issues.'
                            );
                    }
                }

                // Start initialization
                initializePayment();
            });
        </script>
    @endpush
</x-app-layout>
