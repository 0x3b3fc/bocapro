<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Order Confirmation') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <!-- Success Message -->
            <div class="bg-green-50 border border-green-200 rounded-lg p-6 mb-8">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <svg class="w-8 h-8 text-green-400" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                        </svg>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-lg font-medium text-green-800">Order Placed Successfully!</h3>
                        <div class="mt-2 text-sm text-green-700">
                            <p>Thank you for your purchase. Your order has been confirmed and will be processed shortly.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Order Details -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        <!-- Order Information -->
                        <div>
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Order Details</h3>

                            <div class="space-y-3">
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Order Number:</span>
                                    <span class="font-medium">#{{ $order->order_number }}</span>
                                </div>

                                <div class="flex justify-between">
                                    <span class="text-gray-600">Order Date:</span>
                                    <span class="font-medium">{{ $order->created_at->format('M j, Y') }}</span>
                                </div>

                                <div class="flex justify-between">
                                    <span class="text-gray-600">Payment Status:</span>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                        {{ ucfirst($order->payment_status) }}
                                    </span>
                                </div>

                                <div class="flex justify-between">
                                    <span class="text-gray-600">Order Status:</span>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                        {{ ucfirst($order->status) }}
                                    </span>
                                </div>

                                <div class="flex justify-between">
                                    <span class="text-gray-600">Total Amount:</span>
                                    <span class="text-lg font-semibold text-blue-600">${{ number_format($order->total, 2) }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Shipping Information -->
                        <div>
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Shipping Information</h3>

                            <div class="space-y-2 text-sm">
                                <p class="font-medium">{{ $order->shipping_name }}</p>
                                <p>{{ $order->shipping_address }}</p>
                                <p>{{ $order->shipping_city }}, {{ $order->shipping_state }} {{ $order->shipping_zip }}</p>
                                @if($order->shipping_phone)
                                    <p>{{ $order->shipping_phone }}</p>
                                @endif
                            </div>

                            <div class="mt-4 pt-4 border-t">
                                <div class="flex justify-between items-center">
                                    <span class="text-gray-600">Estimated Delivery:</span>
                                    <span class="font-medium">{{ now()->addDays(3)->format('M j, Y') }} - {{ now()->addDays(7)->format('M j, Y') }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Order Items -->
                    <div class="mt-8 pt-8 border-t">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Items Ordered</h3>

                        <div class="space-y-4">
                            @if($order->items && $order->items->count() > 0)
                                @foreach($order->items as $item)
                                    <div class="flex items-center space-x-4 p-4 bg-gray-50 rounded-lg">
                                        <div class="flex-shrink-0">
                                            <img
                                                src="{{ $item->product->image_url ?? '/images/product-placeholder.jpg' }}"
                                                alt="{{ $item->product_name }}"
                                                class="w-16 h-16 object-cover rounded-lg"
                                            >
                                        </div>
                                        <div class="flex-grow">
                                            <h4 class="font-medium text-gray-900">{{ $item->product_name }}</h4>
                                            <p class="text-sm text-gray-600">Quantity: {{ $item->quantity }}</p>
                                        </div>
                                        <div class="text-right">
                                            <p class="font-medium text-gray-900">${{ number_format($item->total, 2) }}</p>
                                            <p class="text-sm text-gray-600">${{ number_format($item->product_price, 2) }} each</p>
                                        </div>
                                    </div>
                                @endforeach
                            @else
                                <div class="text-center py-8">
                                    <p class="text-gray-600">Order items will be listed in your confirmation email.</p>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Next Steps -->
                    <div class="mt-8 pt-8 border-t">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">What Happens Next?</h3>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <div class="text-center">
                                <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center mx-auto mb-3">
                                    <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                </div>
                                <h4 class="font-medium text-gray-900 mb-2">Order Confirmation</h4>
                                <p class="text-sm text-gray-600">You'll receive an email confirmation with your order details within a few minutes.</p>
                            </div>

                            <div class="text-center">
                                <div class="w-12 h-12 bg-yellow-100 rounded-lg flex items-center justify-center mx-auto mb-3">
                                    <svg class="w-6 h-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10"></path>
                                    </svg>
                                </div>
                                <h4 class="font-medium text-gray-900 mb-2">Order Processing</h4>
                                <p class="text-sm text-gray-600">We'll prepare your items for shipment. This typically takes 1-2 business days.</p>
                            </div>

                            <div class="text-center">
                                <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center mx-auto mb-3">
                                    <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path>
                                    </svg>
                                </div>
                                <h4 class="font-medium text-gray-900 mb-2">Shipment & Delivery</h4>
                                <p class="text-sm text-gray-600">Your order will be shipped and delivered within 3-7 business days.</p>
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="mt-8 pt-8 border-t">
                        <div class="flex flex-col sm:flex-row gap-4">
                            <a
                                href="{{ route('orders.index') }}"
                                class="bg-blue-600 text-white py-3 px-6 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 font-medium transition-colors text-center"
                            >
                                View Your Orders
                            </a>

                            <a
                                href="{{ route('products.index') }}"
                                class="bg-gray-200 text-gray-800 py-3 px-6 rounded-md hover:bg-gray-300 focus:outline-none focus:ring-2 focus:ring-gray-500 font-medium transition-colors text-center"
                            >
                                Continue Shopping
                            </a>

                            <a
                                href="{{ route('home') }}"
                                class="bg-gray-200 text-gray-800 py-3 px-6 rounded-md hover:bg-gray-300 focus:outline-none focus:ring-2 focus:ring-gray-500 font-medium transition-colors text-center"
                            >
                                Back to Home
                            </a>

                            <button
                                onclick="window.print()"
                                class="bg-white border border-gray-300 text-gray-700 py-3 px-6 rounded-md hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-gray-500 font-medium transition-colors"
                            >
                                Print Receipt
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Support Information -->
            <div class="mt-8 bg-blue-50 border border-blue-200 rounded-lg p-6">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <svg class="w-5 h-5 text-blue-400" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
                        </svg>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-medium text-blue-800">Need Help?</h3>
                        <div class="mt-2 text-sm text-blue-700">
                            <p>If you have any questions about your order, please contact our customer support team at <a href="mailto:support@smartshop.com" class="underline">support@smartshop.com</a> or call us at (555) 123-4567.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
