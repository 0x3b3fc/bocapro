<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Checkout') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Checkout Form -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-6">Billing Information</h3>

                        <form action="{{ route('checkout.process') }}" method="POST" id="checkout-form">
                            @csrf

                            <!-- Customer Information -->
                            <div class="space-y-4 mb-8">
                                <div>
                                    <label for="name" class="block text-sm font-medium text-gray-700 mb-2">Full Name</label>
                                    <input
                                        type="text"
                                        id="name"
                                        readonly
                                        name="name"
                                        value="{{ old('name', $user->name ?? '') }}"
                                        required
                                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 @error('name') border-red-500 @enderror"
                                    >
                                    @error('name')
                                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="email" class="block text-sm font-medium text-gray-700 mb-2">Email Address</label>
                                    <input
                                        type="email"
                                        id="email"
                                        readonly
                                        name="email"
                                        value="{{ old('email', $user->email ?? '') }}"
                                        required
                                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 @error('email') border-red-500 @enderror"
                                    >
                                    @error('email')
                                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="phone" class="block text-sm font-medium text-gray-700 mb-2"><span style="color:red">*</span> Phone Number</label>
                                    <input
                                        type="tel"
                                        id="phone"
                                        required
                                        name="phone"
                                        value="{{ old('phone') }}"
                                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 @error('phone') border-red-500 @enderror"
                                    >
                                    @error('phone')
                                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            <!-- Shipping Address -->
                            <div class="space-y-4 mb-8">
                                <h4 class="text-md font-medium text-gray-900">Shipping Address</h4>

                                <div>
                                    <label for="address" class="block text-sm font-medium text-gray-700 mb-2"><span style="color:red">*</span>  Street Address</label>
                                    <input
                                        type="text"
                                        id="address"
                                        required
                                        name="address"
                                        value="{{ old('address') }}"
                                        required
                                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 @error('address') border-red-500 @enderror"
                                    >
                                    @error('address')
                                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div>
                                        <label for="city" class="block text-sm font-medium text-gray-700 mb-2"><span style="color:red">*</span>  City</label>
                                        <input
                                            type="text"
                                            id="city"
                                            required
                                            name="city"
                                            value="{{ old('city') }}"
                                            required
                                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 @error('city') border-red-500 @enderror"
                                        >
                                        @error('city')
                                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div>
                                        <label for="state" class="block text-sm font-medium text-gray-700 mb-2"><span style="color:red">*</span>  State</label>
                                        <input
                                            type="text"
                                            id="state"
                                            name="state"
                                            required
                                            value="{{ old('state') }}"
                                            required
                                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 @error('state') border-red-500 @enderror"
                                        >
                                        @error('state')
                                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div>
                                        <label for="zip" class="block text-sm font-medium text-gray-700 mb-2"><span style="color:red">*</span>  ZIP Code</label>
                                        <input
                                            type="text"
                                            id="zip"
                                            required
                                            name="zip"
                                            value="{{ old('zip') }}"
                                            required
                                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 @error('zip') border-red-500 @enderror"
                                        >
                                        @error('zip')
                                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>

                                <div>
                                    <label for="country" class="block text-sm font-medium text-gray-700 mb-2">Country</label>
                                    <input
                                        type="text"
                                        id="country"
                                        readonly
                                        name="country"
                                        value="{{ old('country', 'US') }}"
                                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 @error('country') border-red-500 @enderror"
                                    >
                                    @error('country')
                                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            <button
                                type="submit"
                                class="w-full bg-blue-600 text-white py-3 px-4 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 font-medium transition-colors"
                            >
                                Continue to Payment
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Order Summary -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-6">Order Summary</h3>

                        <!-- Cart Items -->
                        <div class="space-y-4 mb-6">
                            @foreach($cart->items as $item)
                                <div class="flex items-center space-x-4">
                                    <div class="flex-shrink-0">
                                        <img
                                            src="{{ $item->product->image_url }}"
                                            alt="{{ $item->product->name }}"
                                            class="w-16 h-16 object-cover rounded-lg"
                                        >
                                    </div>
                                    <div class="flex-grow">
                                        <h4 class="font-medium text-gray-900">{{ $item->product->name }}</h4>
                                        <p class="text-sm text-gray-600">Quantity: {{ $item->quantity }}</p>
                                        <p class="text-sm font-medium text-blue-600">${{ number_format($item->quantity * $item->product->price, 2) }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <!-- Pricing Breakdown -->
                        <div class="border-t pt-4 space-y-2">
                            <div class="flex justify-between text-sm">
                                <span class="text-gray-600">Subtotal</span>
                                <span class="font-medium">${{ number_format($cart->subtotal, 2) }}</span>
                            </div>

                            <div class="flex justify-between text-sm">
                                <span class="text-gray-600">Shipping</span>
                                <span class="font-medium">
                                    @if($cart->subtotal >= 100)
                                        Free
                                    @else
                                        $10.00
                                    @endif
                                </span>
                            </div>

                            <div class="flex justify-between text-sm">
                                <span class="text-gray-600">Tax (8.5%)</span>
                                <span class="font-medium">${{ number_format($cart->subtotal * 0.085, 2) }}</span>
                            </div>

                            <div class="border-t pt-2">
                                <div class="flex justify-between text-lg font-semibold">
                                    <span>Total</span>
                                    <span class="text-blue-600">
                                        ${{ number_format($cart->subtotal + ($cart->subtotal >= 100 ? 0 : 10) + ($cart->subtotal * 0.085), 2) }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Return to Cart -->
                        <div class="mt-6 pt-6 border-t">
                            <a
                                href="{{ route('cart.index') }}"
                                class="w-full bg-gray-200 text-gray-800 py-2 px-4 rounded-md hover:bg-gray-300 focus:outline-none focus:ring-2 focus:ring-gray-500 font-medium transition-colors text-center block"
                            >
                                ← Return to Cart
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        // Simple form validation
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('checkout-form');

            form.addEventListener('submit', function(e) {
                // Basic client-side validation
                const requiredFields = form.querySelectorAll('input[required]');
                let allValid = true;

                requiredFields.forEach(field => {
                    if (!field.value.trim()) {
                        field.classList.add('border-red-500');
                        allValid = false;
                    } else {
                        field.classList.remove('border-red-500');
                    }
                });

                if (!allValid) {
                    e.preventDefault();
                    alert('Please fill in all required fields.');
                }
            });
        });
    </script>
    @endpush
</x-app-layout>
