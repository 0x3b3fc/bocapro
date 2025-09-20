<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Shopping Cart') }}
        </h2>
    </x-slot>

    <div class="py-12" x-data="cartManager()" x-init="init()">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div x-show="cartItems.length > 0">
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    <!-- Cart Items -->
                    <div class="lg:col-span-2">
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div class="p-6">
                                <h3 class="text-lg font-medium text-gray-900 mb-6">Cart Items (<span x-text="totalItems"></span>)</h3>

                                <div class="space-y-6">
                                    <template x-for="item in cartItems" :key="item.id">
                                        <div class="flex items-start space-x-4 py-4 border-b border-gray-200 last:border-b-0">
                                            <!-- Product Image -->
                                            <div class="flex-shrink-0">
                                                <img
                                                    :src="item.product.image_url"
                                                    :alt="item.product.name"
                                                    class="w-20 h-20 object-cover rounded-lg"
                                                >
                                            </div>

                                            <!-- Product Details -->
                                            <div class="flex-grow">
                                                <div class="flex justify-between">
                                                    <div>
                                                        <h4 class="text-lg font-medium text-gray-900">
                                                            <a :href="`/products/${item.product.id}`" class="hover:text-blue-600" x-text="item.product.name"></a>
                                                        </h4>
                                                        <p class="text-sm text-gray-600 mt-1 capitalize" x-text="item.product.category"></p>
                                                        <p class="text-lg font-semibold text-blue-600 mt-2">$<span x-text="parseFloat(item.product.price).toFixed(2)"></span></p>
                                                    </div>

                                                    <!-- Remove Button -->
                                                    <button
                                                        @click="removeItem(item.id)"
                                                        class="text-red-600 hover:text-red-800 p-2"
                                                        title="Remove from cart"
                                                        :disabled="loading"
                                                    >
                                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                                        </svg>
                                                    </button>
                                                </div>

                                                <!-- Quantity Controls -->
                                                <div class="flex items-center mt-4">
                                                    <label class="text-sm font-medium text-gray-700 mr-4">Quantity:</label>
                                                    <div class="flex items-center border border-gray-300 rounded-md">
                                                        <button
                                                            type="button"
                                                            @click="updateQuantity(item.id, item.quantity - 1)"
                                                            :disabled="item.quantity <= 1 || loading"
                                                            class="px-3 py-1 hover:bg-gray-100 disabled:opacity-50 disabled:cursor-not-allowed"
                                                        >
                                                            -
                                                        </button>
                                                        <input
                                                            type="number"
                                                            :value="item.quantity"
                                                            @change="updateQuantity(item.id, parseInt($event.target.value))"
                                                            min="1"
                                                            :max="item.product.stock"
                                                            class="w-16 px-2 py-1 text-center border-0 focus:ring-0"
                                                            :disabled="loading"
                                                        >
                                                        <button
                                                            type="button"
                                                            @click="updateQuantity(item.id, item.quantity + 1)"
                                                            :disabled="item.quantity >= item.product.stock || loading"
                                                            class="px-3 py-1 hover:bg-gray-100 disabled:opacity-50 disabled:cursor-not-allowed"
                                                        >
                                                            +
                                                        </button>
                                                    </div>
                                                    <span class="ml-4 text-sm text-gray-600">
                                                        Subtotal: $<span x-text="(item.quantity * parseFloat(item.product.price)).toFixed(2)"></span>
                                                    </span>
                                                </div>

                                                <div x-show="item.product.stock < item.quantity" class="mt-2 p-2 bg-yellow-50 border border-yellow-200 rounded-md">
                                                    <p class="text-sm text-yellow-800">
                                                        ⚠️ Only <span x-text="item.product.stock"></span> items available in stock
                                                    </p>
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Cart Summary -->
                    <div class="lg:col-span-1">
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg sticky top-4">
                            <div class="p-6">
                                <h3 class="text-lg font-medium text-gray-900 mb-4">Order Summary</h3>

                                <div class="space-y-3">
                                    <div class="flex justify-between text-sm">
                                        <span class="text-gray-600">Items (<span x-text="totalItems"></span>)</span>
                                        <span class="font-medium">$<span x-text="subtotal.toFixed(2)"></span></span>
                                    </div>

                                    <div class="flex justify-between text-sm">
                                        <span class="text-gray-600">Shipping</span>
                                        <span class="font-medium">Free</span>
                                    </div>

                                    <div class="flex justify-between text-sm">
                                        <span class="text-gray-600">Tax</span>
                                        <span class="font-medium">$<span x-text="tax.toFixed(2)"></span></span>
                                    </div>

                                    <div class="border-t pt-3">
                                        <div class="flex justify-between text-lg font-semibold">
                                            <span>Total</span>
                                            <span class="text-blue-600">$<span x-text="total.toFixed(2)"></span></span>
                                        </div>
                                    </div>
                                </div>

                                <div class="mt-6 space-y-3">
                                    @auth
                                        <a
                                            href="{{ route('checkout.index') }}"
                                            class="w-full bg-blue-600 text-white py-3 px-4 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 font-medium transition-colors text-center block"
                                        >
                                            Proceed to Checkout
                                        </a>
                                    @else
                                        <a
                                            href="{{ route('login') }}"
                                            class="w-full bg-blue-600 text-white py-3 px-4 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 font-medium transition-colors text-center block"
                                        >
                                            Login to Checkout
                                        </a>
                                    @endauth

                                    <a
                                        href="{{ route('products.index') }}"
                                        class="w-full bg-gray-200 text-gray-800 py-3 px-4 rounded-md hover:bg-gray-300 focus:outline-none focus:ring-2 focus:ring-gray-500 font-medium transition-colors text-center block"
                                    >
                                        Continue Shopping
                                    </a>
                                </div>

                                <!-- Promo Code Section -->
                                <div class="mt-6 pt-6 border-t">
                                    <div class="space-y-3">
                                        <label for="promo_code" class="block text-sm font-medium text-gray-700">Promo Code</label>
                                        <div class="flex space-x-2">
                                            <input
                                                type="text"
                                                id="promo_code"
                                                x-model="promoCode"
                                                placeholder="Enter code"
                                                class="flex-grow px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm"
                                            >
                                            <button
                                                type="button"
                                                @click="applyPromoCode()"
                                                :disabled="!promoCode.trim() || loading"
                                                class="px-4 py-2 bg-gray-800 text-white rounded-md hover:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-500 text-sm font-medium disabled:opacity-50 disabled:cursor-not-allowed"
                                            >
                                                Apply
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Empty Cart -->
            <div x-show="cartItems.length === 0" class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-12 text-center">
                    <div class="text-gray-400 text-8xl mb-6">
                        🛒
                    </div>
                    <h3 class="text-2xl font-medium text-gray-900 mb-4">Your cart is empty</h3>
                    <p class="text-gray-600 mb-8 max-w-md mx-auto">
                        Looks like you haven't added any items to your cart yet.
                        Start shopping to fill it up!
                    </p>
                    <a
                        href="{{ route('products.index') }}"
                        class="inline-flex items-center px-6 py-3 bg-blue-600 text-white rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 font-medium transition-colors"
                    >
                        Start Shopping
                    </a>
                </div>
            </div>

            <!-- Loading Overlay -->
            <div x-show="loading" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
                <div class="bg-white rounded-lg p-6">
                    <div class="flex items-center">
                        <svg class="animate-spin -ml-1 mr-3 h-5 w-5 text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span>Updating cart...</span>
                    </div>
                </div>
            </div>

            <!-- Success/Error Messages -->
            <div x-show="notification.show"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 transform translate-y-2"
                 x-transition:enter-end="opacity-100 transform translate-y-0"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100 transform translate-y-0"
                 x-transition:leave-end="opacity-0 transform translate-y-2"
                 class="fixed top-4 right-4 z-50 max-w-sm">
                <div class="rounded-md p-4"
                     :class="notification.type === 'success' ? 'bg-green-50 border border-green-200' : 'bg-red-50 border border-red-200'">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <svg x-show="notification.type === 'success'" class="w-5 h-5 text-green-400" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                            </svg>
                            <svg x-show="notification.type === 'error'" class="w-5 h-5 text-red-400" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L10 10.586l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path>
                            </svg>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm font-medium"
                               :class="notification.type === 'success' ? 'text-green-800' : 'text-red-800'"
                               x-text="notification.message"></p>
                        </div>
                        <div class="ml-auto pl-3">
                            <button @click="notification.show = false"
                                    class="inline-flex rounded-md p-1.5 hover:bg-gray-100 focus:outline-none">
                                <span class="sr-only">Dismiss</span>
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"></path>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
