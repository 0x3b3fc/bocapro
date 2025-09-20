<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ $product->name }}
            </h2>
            <a
                href="{{ route('products.index') }}"
                class="inline-flex items-center px-3 py-1 text-sm bg-gray-100 text-gray-700 rounded-md hover:bg-gray-200"
            >
                ← Back to Products
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <!-- Product Details -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-8">
                <div class="p-6">
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                        <!-- Product Image -->
                        <div class="space-y-4">
                            <div class="aspect-square bg-gray-100 rounded-lg overflow-hidden">
                                <img
                                    src="{{ $product->image_url }}"
                                    alt="{{ $product->name }}"
                                    class="w-full h-full object-cover"
                                >
                            </div>
                        </div>

                        <!-- Product Info -->
                        <div class="space-y-6">
                            <div>
                                <h1 class="text-3xl font-bold text-gray-900 mb-2">{{ $product->name }}</h1>
                                <div class="flex items-center space-x-4 mb-4">
                                    <span class="text-2xl font-bold text-blue-600">${{ number_format($product->price, 2) }}</span>
                                    @if($product->is_featured)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                            ⭐ Featured
                                        </span>
                                    @endif
                                </div>

                                <div class="flex items-center space-x-4 text-sm text-gray-600">
                                    <span class="flex items-center">
                                        <span class="font-medium">Category:</span>
                                        <span class="ml-1 bg-gray-100 px-2 py-1 rounded">{{ ucfirst($product->category) }}</span>
                                    </span>
                                    <span class="flex items-center">
                                        <span class="font-medium">Stock:</span>
                                        <span class="ml-1 {{ $product->stock > 10 ? 'text-green-600' : ($product->stock > 0 ? 'text-yellow-600' : 'text-red-600') }}">
                                            {{ $product->stock }} available
                                        </span>
                                    </span>
                                </div>
                            </div>

                            <div>
                                <h3 class="text-lg font-medium text-gray-900 mb-3">Description</h3>
                                <p class="text-gray-600 leading-relaxed">{{ $product->description }}</p>
                            </div>

                            @if($product->features && count($product->features) > 0)
                                <div>
                                    <h3 class="text-lg font-medium text-gray-900 mb-3">Features</h3>
                                    <ul class="space-y-2">
                                        @foreach($product->features as $feature)
                                            <li class="flex items-center text-gray-600">
                                                <span class="text-green-500 mr-2">✓</span>
                                                {{ $feature }}
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <!-- Add to Cart -->
                            <div class="border-t pt-6" x-data="productShow({{ $product->id }}, '{{ addslashes($product->name) }}')">>
                                @if($product->stock > 0)
                                    <div class="space-y-4">
                                        <div class="flex items-center space-x-4">
                                            <label for="quantity" class="text-sm font-medium text-gray-700">Quantity:</label>
                                            <select
                                                x-model="quantity"
                                                id="quantity"
                                                class="px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                            >
                                                @for($i = 1; $i <= min($product->stock, 10); $i++)
                                                    <option value="{{ $i }}">{{ $i }}</option>
                                                @endfor
                                            </select>
                                        </div>

                                        <button
                                            @click="addToCart()"
                                            :disabled="loading"
                                            class="w-full bg-blue-600 text-white py-3 px-6 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 font-medium transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                                        >
                                            <span x-show="!loading">Add to Cart</span>
                                            <span x-show="loading" class="flex items-center justify-center">
                                                <svg class="animate-spin -ml-1 mr-3 h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                                </svg>
                                                Adding to Cart...
                                            </span>
                                        </button>
                                    </div>
                                @else
                                    <div class="text-center py-4">
                                        <span class="text-red-600 font-medium">Out of Stock</span>
                                        <p class="text-gray-500 text-sm mt-1">This product is currently unavailable</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- AI Recommendations -->
            @if($recommendedProducts->count() > 0)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-8">
                    <div class="p-6">
                        <h2 class="text-xl font-semibold text-gray-900 mb-6">AI Recommended for You</h2>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                            @foreach($recommendedProducts as $recommendedProduct)
                                <x-product-card :product="$recommendedProduct" />
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            <!-- Related Products -->
            @if($relatedProducts->count() > 0)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h2 class="text-xl font-semibold text-gray-900 mb-6">Related Products</h2>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                            @foreach($relatedProducts as $relatedProduct)
                                <x-product-card :product="$relatedProduct" />
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
