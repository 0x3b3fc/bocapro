<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Payment Failed') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <!-- Error Message -->
            <div class="bg-red-50 border border-red-200 rounded-lg p-6 mb-8">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <svg class="w-8 h-8 text-red-400" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path>
                        </svg>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-lg font-medium text-red-800">Payment Could Not Be Processed</h3>
                        <div class="mt-2 text-sm text-red-700">
                            <p>We were unable to process your payment. Please try again or use a different payment method.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Error Details -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-8">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">What Went Wrong?</h3>

                    @if(isset($error_message))
                        <div class="bg-gray-50 border border-gray-200 rounded-md p-4 mb-6">
                            <p class="text-sm text-gray-700"><strong>Error:</strong> {{ $error_message }}</p>
                        </div>
                    @endif

                    <div class="space-y-4">
                        <div class="flex items-start space-x-3">
                            <div class="flex-shrink-0 mt-1">
                                <div class="w-2 h-2 bg-gray-400 rounded-full"></div>
                            </div>
                            <div>
                                <p class="text-sm text-gray-700"><strong>Card Declined:</strong> Your card may have been declined by your bank. Please check with your card issuer or try a different payment method.</p>
                            </div>
                        </div>

                        <div class="flex items-start space-x-3">
                            <div class="flex-shrink-0 mt-1">
                                <div class="w-2 h-2 bg-gray-400 rounded-full"></div>
                            </div>
                            <div>
                                <p class="text-sm text-gray-700"><strong>Insufficient Funds:</strong> Make sure your account has sufficient funds to complete the transaction.</p>
                            </div>
                        </div>

                        <div class="flex items-start space-x-3">
                            <div class="flex-shrink-0 mt-1">
                                <div class="w-2 h-2 bg-gray-400 rounded-full"></div>
                            </div>
                            <div>
                                <p class="text-sm text-gray-700"><strong>Incorrect Information:</strong> Verify that your card number, expiration date, and security code are correct.</p>
                            </div>
                        </div>

                        <div class="flex items-start space-x-3">
                            <div class="flex-shrink-0 mt-1">
                                <div class="w-2 h-2 bg-gray-400 rounded-full"></div>
                            </div>
                            <div>
                                <p class="text-sm text-gray-700"><strong>Network Issues:</strong> Temporary connectivity issues may have interrupted the payment process.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Your Cart is Safe -->
            <div class="bg-green-50 border border-green-200 rounded-lg p-6 mb-8">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <svg class="w-5 h-5 text-green-400" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"></path>
                        </svg>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-medium text-green-800">Don't Worry - Your Cart is Saved</h3>
                        <div class="mt-2 text-sm text-green-700">
                            <p>All items in your cart have been saved. You can return to checkout and try again whenever you're ready.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Next Steps -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-8">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">What You Can Do Next</h3>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="border border-gray-200 rounded-lg p-4">
                            <div class="flex items-center mb-3">
                                <div class="w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center mr-3">
                                    <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                                    </svg>
                                </div>
                                <h4 class="font-medium text-gray-900">Try Again</h4>
                            </div>
                            <p class="text-sm text-gray-600 mb-4">Return to checkout and try your payment again. Sometimes a simple retry works.</p>
                            <a
                                href="{{ route('checkout.index') }}"
                                class="inline-flex items-center text-sm text-blue-600 hover:text-blue-800 font-medium"
                            >
                                Back to Checkout
                                <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                                </svg>
                            </a>
                        </div>

                        <div class="border border-gray-200 rounded-lg p-4">
                            <div class="flex items-center mb-3">
                                <div class="w-8 h-8 bg-green-100 rounded-lg flex items-center justify-center mr-3">
                                    <svg class="w-4 h-4 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path>
                                    </svg>
                                </div>
                                <h4 class="font-medium text-gray-900">Different Payment Method</h4>
                            </div>
                            <p class="text-sm text-gray-600 mb-4">Try using a different credit card or payment method at checkout.</p>
                            <a
                                href="{{ route('checkout.index') }}"
                                class="inline-flex items-center text-sm text-green-600 hover:text-green-800 font-medium"
                            >
                                Choose Payment Method
                                <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                                </svg>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Alternative Actions -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="flex flex-col sm:flex-row gap-4">
                        <a
                            href="{{ route('cart.index') }}"
                            class="bg-blue-600 text-white py-3 px-6 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 font-medium transition-colors text-center"
                        >
                            Review Your Cart
                        </a>

                        <a
                            href="{{ route('products.index') }}"
                            class="bg-gray-200 text-gray-800 py-3 px-6 rounded-md hover:bg-gray-300 focus:outline-none focus:ring-2 focus:ring-gray-500 font-medium transition-colors text-center"
                        >
                            Continue Shopping
                        </a>

                        <a
                            href="mailto:support@smartshop.com"
                            class="bg-white border border-gray-300 text-gray-700 py-3 px-6 rounded-md hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-gray-500 font-medium transition-colors text-center"
                        >
                            Contact Support
                        </a>
                    </div>
                </div>
            </div>

            <!-- Support Information -->
            <div class="mt-8 bg-yellow-50 border border-yellow-200 rounded-lg p-6">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <svg class="w-5 h-5 text-yellow-400" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                        </svg>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-medium text-yellow-800">Still Having Issues?</h3>
                        <div class="mt-2 text-sm text-yellow-700">
                            <p>If you continue to experience payment problems, please contact our customer support team. We're here to help!</p>
                            <div class="mt-2">
                                <p><strong>Email:</strong> <a href="mailto:support@smartshop.com" class="underline">support@smartshop.com</a></p>
                                <p><strong>Phone:</strong> (555) 123-4567</p>
                                <p><strong>Hours:</strong> Monday - Friday, 9 AM - 6 PM EST</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
