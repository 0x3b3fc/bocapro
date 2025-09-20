<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Order History') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <!-- Page Header -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-8">
                <div class="p-6">
                    <div class="flex justify-between items-center">
                        <div>
                            <h3 class="text-lg font-medium text-gray-900">Your Orders</h3>
                            <p class="text-gray-600">Track and manage all your orders in one place.</p>
                        </div>
                        <a href="{{ route('products.index') }}"
                           class="bg-blue-600 text-white py-2 px-4 rounded-md hover:bg-blue-700 transition-colors">
                            Shop More
                        </a>
                    </div>
                </div>
            </div>

            @if($orders->count() > 0)
                <!-- Orders List -->
                <div class="space-y-6">
                    @foreach($orders as $order)
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div class="p-6">
                                <div class="flex justify-between items-start mb-4">
                                    <div>
                                        <h4 class="text-lg font-medium text-gray-900">Order #{{ $order->order_number }}</h4>
                                        <p class="text-sm text-gray-600">
                                            Placed on {{ $order->created_at->format('M j, Y \a\t g:i A') }}
                                        </p>
                                    </div>
                                    <div class="text-right">
                                        <p class="text-xl font-semibold text-gray-900">${{ number_format($order->total, 2) }}</p>
                                        <div class="flex items-center space-x-2 mt-1">
                                            <!-- Payment Status -->
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                                @if($order->payment_status === 'paid') bg-green-100 text-green-800
                                                @elseif($order->payment_status === 'pending') bg-yellow-100 text-yellow-800
                                                @else bg-red-100 text-red-800 @endif">
                                                {{ ucfirst($order->payment_status) }}
                                            </span>

                                            <!-- Order Status -->
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                                @if($order->status === 'completed') bg-green-100 text-green-800
                                                @elseif($order->status === 'processing') bg-blue-100 text-blue-800
                                                @elseif($order->status === 'shipped') bg-purple-100 text-purple-800
                                                @else bg-gray-100 text-gray-800 @endif">
                                                {{ ucfirst($order->status) }}
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Order Items -->
                                <div class="border-t pt-4">
                                    <div class="space-y-3">
                                        @foreach($order->items as $item)
                                            <div class="flex items-center space-x-4">
                                                <div class="flex-shrink-0">
                                                    <img src="{{ $item->product->image_url ?? '/images/product-placeholder.jpg' }}"
                                                         alt="{{ $item->product_name }}"
                                                         class="w-16 h-16 object-cover rounded-lg">
                                                </div>
                                                <div class="flex-grow">
                                                    <h5 class="font-medium text-gray-900">{{ $item->product_name }}</h5>
                                                    <p class="text-sm text-gray-600">Quantity: {{ $item->quantity }}</p>
                                                    <p class="text-sm text-gray-600">${{ number_format($item->product_price, 2) }} each</p>
                                                </div>
                                                <div class="text-right">
                                                    <p class="font-medium text-gray-900">${{ number_format($item->total, 2) }}</p>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                                <!-- Order Summary -->
                                <div class="border-t pt-4 mt-4">
                                    <div class="flex justify-between items-center">
                                        <div class="text-sm text-gray-600">
                                            <p>Shipping to: {{ $order->shipping_name }}</p>
                                            <p>{{ $order->shipping_address }}, {{ $order->shipping_city }}, {{ $order->shipping_state }} {{ $order->shipping_zip }}</p>
                                        </div>
                                        <div class="flex space-x-3">
                                            <a href="{{ route('orders.show', $order) }}"
                                               class="bg-gray-200 text-gray-800 py-2 px-4 rounded-md hover:bg-gray-300 transition-colors text-sm">
                                                View Details
                                            </a>
                                            @if($order->payment_status === 'pending')
                                                <a href="{{ route('orders.pay', $order) }}"
                                                   class="bg-green-600 text-white py-2 px-4 rounded-md hover:bg-green-700 transition-colors text-sm font-medium">
                                                    Pay Now
                                                </a>
                                            @endif
                                            @if($order->status === 'processing' && $order->payment_status === 'paid')
                                                <button class="bg-red-600 text-white py-2 px-4 rounded-md hover:bg-red-700 transition-colors text-sm">
                                                    Request Cancel
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <!-- Transaction Info -->
                                @if($order->payment_details)
                                    <div class="border-t pt-4 mt-4">
                                        <div class="bg-gray-50 rounded-lg p-3">
                                            <h6 class="text-sm font-medium text-gray-900 mb-2">Transaction Details</h6>
                                            <div class="grid grid-cols-2 gap-4 text-sm">
                                                @if(isset($order->payment_details['payment_intent_id']))
                                                    <div>
                                                        <span class="text-gray-600">Payment ID:</span>
                                                        <span class="font-mono text-xs text-gray-900">{{ $order->payment_details['payment_intent_id'] }}</span>
                                                    </div>
                                                @endif
                                                @if(isset($order->payment_details['confirmed_at']))
                                                    <div>
                                                        <span class="text-gray-600">Paid At:</span>
                                                        <span class="text-gray-900">{{ \Carbon\Carbon::parse($order->payment_details['confirmed_at'])->format('M j, Y g:i A') }}</span>
                                                    </div>
                                                @endif
                                                <div>
                                                    <span class="text-gray-600">Payment Method:</span>
                                                    <span class="text-gray-900">{{ ucfirst($order->payment_method) }}</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Pagination -->
                <div class="mt-8">
                    {{ $orders->links() }}
                </div>
            @else
                <!-- Empty State -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-center">
                        <svg class="w-16 h-16 text-gray-400 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                        </svg>
                        <h3 class="text-lg font-medium text-gray-900 mb-2">No orders found</h3>
                        <p class="text-gray-600 mb-6">You haven't placed any orders yet. Start shopping to see your order history here!</p>
                        <a href="{{ route('products.index') }}"
                           class="bg-blue-600 text-white py-3 px-6 rounded-md hover:bg-blue-700 transition-colors inline-block">
                            Start Shopping
                        </a>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
