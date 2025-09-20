<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Order #{{ $order->order_number }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <!-- Back Button -->
            <div class="mb-6">
                <a href="{{ route('orders.index') }}"
                   class="text-blue-600 hover:text-blue-800 flex items-center">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                    </svg>
                    Back to Orders
                </a>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Order Details (Left Column) -->
                <div class="lg:col-span-2 space-y-6">
                    <!-- Order Info -->
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <div class="flex justify-between items-start mb-6">
                                <div>
                                    <h3 class="text-xl font-semibold text-gray-900">Order #{{ $order->order_number }}</h3>
                                    <p class="text-gray-600">Placed on {{ $order->created_at->format('F j, Y \a\t g:i A') }}</p>
                                </div>
                                <div class="text-right">
                                    <p class="text-2xl font-bold text-gray-900">${{ number_format($order->total, 2) }}</p>
                                    <div class="flex items-center space-x-2 mt-2">
                                        <!-- Payment Status -->
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium
                                            @if($order->payment_status === 'paid') bg-green-100 text-green-800
                                            @elseif($order->payment_status === 'pending') bg-yellow-100 text-yellow-800
                                            @else bg-red-100 text-red-800 @endif">
                                            {{ ucfirst($order->payment_status) }}
                                        </span>

                                        <!-- Order Status -->
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium
                                            @if($order->status === 'completed') bg-green-100 text-green-800
                                            @elseif($order->status === 'processing') bg-blue-100 text-blue-800
                                            @elseif($order->status === 'shipped') bg-purple-100 text-purple-800
                                            @else bg-gray-100 text-gray-800 @endif">
                                            {{ ucfirst($order->status) }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Order Progress -->
                            <div class="mb-6">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center">
                                        <div class="w-8 h-8
                                            @if(in_array($order->status, ['pending', 'processing', 'shipped', 'completed'])) bg-blue-600 @else bg-gray-300 @endif
                                            rounded-full flex items-center justify-center">
                                            <svg class="w-4 h-4 text-white" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                                            </svg>
                                        </div>
                                        <span class="ml-2 text-sm font-medium text-gray-900">Order Placed</span>
                                    </div>

                                    <div class="flex-1 h-1 mx-4
                                        @if(in_array($order->status, ['processing', 'shipped', 'completed'])) bg-blue-600 @else bg-gray-300 @endif">
                                    </div>

                                    <div class="flex items-center">
                                        <div class="w-8 h-8
                                            @if(in_array($order->status, ['processing', 'shipped', 'completed'])) bg-blue-600 @else bg-gray-300 @endif
                                            rounded-full flex items-center justify-center">
                                            <svg class="w-4 h-4 text-white" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                                            </svg>
                                        </div>
                                        <span class="ml-2 text-sm font-medium text-gray-900">Processing</span>
                                    </div>

                                    <div class="flex-1 h-1 mx-4
                                        @if(in_array($order->status, ['shipped', 'completed'])) bg-blue-600 @else bg-gray-300 @endif">
                                    </div>

                                    <div class="flex items-center">
                                        <div class="w-8 h-8
                                            @if(in_array($order->status, ['shipped', 'completed'])) bg-blue-600 @else bg-gray-300 @endif
                                            rounded-full flex items-center justify-center">
                                            <svg class="w-4 h-4 text-white" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                                            </svg>
                                        </div>
                                        <span class="ml-2 text-sm font-medium text-gray-900">Shipped</span>
                                    </div>

                                    <div class="flex-1 h-1 mx-4
                                        @if($order->status === 'completed') bg-blue-600 @else bg-gray-300 @endif">
                                    </div>

                                    <div class="flex items-center">
                                        <div class="w-8 h-8
                                            @if($order->status === 'completed') bg-blue-600 @else bg-gray-300 @endif
                                            rounded-full flex items-center justify-center">
                                            <svg class="w-4 h-4 text-white" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                                            </svg>
                                        </div>
                                        <span class="ml-2 text-sm font-medium text-gray-900">Delivered</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Order Items -->
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <h4 class="text-lg font-medium text-gray-900 mb-4">Items Ordered</h4>

                            <div class="space-y-4">
                                @foreach($order->items as $item)
                                    <div class="flex items-center space-x-4 p-4 bg-gray-50 rounded-lg">
                                        <div class="flex-shrink-0">
                                            <img src="{{ $item->product->image_url ?? '/images/product-placeholder.jpg' }}"
                                                 alt="{{ $item->product_name }}"
                                                 class="w-20 h-20 object-cover rounded-lg">
                                        </div>
                                        <div class="flex-grow">
                                            <h5 class="font-medium text-gray-900">{{ $item->product_name }}</h5>
                                            <p class="text-sm text-gray-600 mt-1">Quantity: {{ $item->quantity }}</p>
                                            <p class="text-sm text-gray-600">${{ number_format($item->product_price, 2) }} each</p>
                                            @if($item->product)
                                                <a href="{{ route('products.show', $item->product) }}"
                                                   class="text-sm text-blue-600 hover:text-blue-800 mt-2 inline-block">
                                                    View Product →
                                                </a>
                                            @endif
                                        </div>
                                        <div class="text-right">
                                            <p class="text-lg font-semibold text-gray-900">${{ number_format($item->total, 2) }}</p>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <!-- Order Totals -->
                            <div class="border-t pt-4 mt-6">
                                <div class="space-y-2">
                                    <div class="flex justify-between text-sm">
                                        <span class="text-gray-600">Subtotal:</span>
                                        <span class="font-medium">${{ number_format($order->subtotal, 2) }}</span>
                                    </div>
                                    <div class="flex justify-between text-sm">
                                        <span class="text-gray-600">Tax:</span>
                                        <span class="font-medium">${{ number_format($order->tax, 2) }}</span>
                                    </div>
                                    <div class="flex justify-between text-sm">
                                        <span class="text-gray-600">Shipping:</span>
                                        <span class="font-medium">${{ number_format($order->shipping, 2) }}</span>
                                    </div>
                                    <div class="border-t pt-2">
                                        <div class="flex justify-between text-lg font-semibold">
                                            <span>Total:</span>
                                            <span class="text-blue-600">${{ number_format($order->total, 2) }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sidebar (Right Column) -->
                <div class="space-y-6">
                    <!-- Shipping Information -->
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <h4 class="text-lg font-medium text-gray-900 mb-4">Shipping Information</h4>

                            <div class="space-y-3 text-sm">
                                <div>
                                    <p class="font-medium text-gray-900">{{ $order->shipping_name }}</p>
                                    <p class="text-gray-600">{{ $order->shipping_email }}</p>
                                    @if($order->shipping_phone)
                                        <p class="text-gray-600">{{ $order->shipping_phone }}</p>
                                    @endif
                                </div>

                                <div class="pt-2 border-t">
                                    <p class="text-gray-900">{{ $order->shipping_address }}</p>
                                    <p class="text-gray-900">
                                        {{ $order->shipping_city }}, {{ $order->shipping_state }} {{ $order->shipping_zip }}
                                    </p>
                                    <p class="text-gray-900">{{ $order->shipping_country ?? 'US' }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Payment Information -->
                    @if($order->payment_details)
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div class="p-6">
                                <h4 class="text-lg font-medium text-gray-900 mb-4">Payment Information</h4>

                                <div class="space-y-3 text-sm">
                                    <div class="flex justify-between">
                                        <span class="text-gray-600">Payment Method:</span>
                                        <span class="font-medium capitalize">{{ $order->payment_method }}</span>
                                    </div>

                                    @if(isset($order->payment_details['payment_intent_id']))
                                        <div class="flex justify-between">
                                            <span class="text-gray-600">Transaction ID:</span>
                                            <span class="font-mono text-xs font-medium">
                                                {{ substr($order->payment_details['payment_intent_id'], -8) }}
                                            </span>
                                        </div>
                                    @endif

                                    @if(isset($order->payment_details['confirmed_at']))
                                        <div class="flex justify-between">
                                            <span class="text-gray-600">Paid At:</span>
                                            <span class="font-medium">
                                                {{ \Carbon\Carbon::parse($order->payment_details['confirmed_at'])->format('M j, Y') }}
                                            </span>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- Order Actions -->
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <h4 class="text-lg font-medium text-gray-900 mb-4">Order Actions</h4>

                            <div class="space-y-3">
                                <button onclick="window.print()"
                                        class="w-full bg-gray-200 text-gray-800 py-2 px-4 rounded-md hover:bg-gray-300 transition-colors">
                                    Print Order
                                </button>

                                @if($order->payment_status === 'pending')
                                    <a href="{{ route('orders.pay', $order) }}"
                                       class="w-full bg-green-600 text-white py-2 px-4 rounded-md hover:bg-green-700 transition-colors text-center block font-medium">
                                        Pay Now
                                    </a>
                                @endif

                                @if($order->status === 'processing' && $order->payment_status === 'paid')
                                    <button class="w-full bg-red-600 text-white py-2 px-4 rounded-md hover:bg-red-700 transition-colors">
                                        Request Cancellation
                                    </button>
                                @endif

                                <a href="{{ route('products.index') }}"
                                   class="w-full bg-blue-600 text-white py-2 px-4 rounded-md hover:bg-blue-700 transition-colors text-center block">
                                    Shop Again
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Support -->
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                        <div class="flex">
                            <svg class="w-5 h-5 text-blue-400 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
                            </svg>
                            <div class="ml-3">
                                <h3 class="text-sm font-medium text-blue-800">Need Help?</h3>
                                <div class="mt-2 text-sm text-blue-700">
                                    <p>Contact our support team for assistance with your order.</p>
                                    <p class="mt-1">
                                        <a href="mailto:support@bocapro.test?subject=Order {{ $order->order_number }}"
                                           class="underline">support@bocapro.test</a>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
