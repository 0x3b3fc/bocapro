@props(['product'])

<div class="card p-6 group" x-data="productCard({{ $product->id }}, '{{ addslashes($product->name) }}')">
    <div class="aspect-square overflow-hidden rounded-lg bg-gray-100 mb-4">
        <img
            src="{{ $product->image_url }}"
            alt="{{ $product->name }}"
            class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
        >
    </div>

    <div class="space-y-2">
        <h3 class="font-semibold text-gray-900 truncate">
            <a href="{{ route('products.show', $product) }}" class="hover:text-primary-600">
                {{ $product->name }}
            </a>
        </h3>

        @if($product->category)
            <p class="text-sm text-gray-500">{{ $product->category }}</p>
        @endif

        <div class="flex items-center justify-between">
            <span class="text-lg font-bold text-primary-600">${{ number_format($product->price, 2) }}</span>

            @if($product->stock > 0)
                <span class="text-sm text-green-600">In Stock ({{ $product->stock }})</span>
            @else
                <span class="text-sm text-red-600">Out of Stock</span>
            @endif
        </div>

        @if($product->is_featured)
            <span class="inline-block bg-yellow-100 text-yellow-800 text-xs px-2 py-1 rounded-full">
                Featured
            </span>
        @endif

        <div class="pt-2">
            @if($product->stock > 0)
                <button
                    @click="addToCart()"
                    :disabled="loading"
                    class="btn w-full disabled:opacity-50 disabled:cursor-not-allowed"
                >
                    <span x-show="!loading">Add to Cart</span>
                    <span x-show="loading" class="flex items-center justify-center">
                        <svg class="animate-spin -ml-1 mr-2 h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        Adding...
                    </span>
                </button>
            @else
                <button disabled class="btn w-full opacity-50 cursor-not-allowed">
                    Out of Stock
                </button>
            @endif
        </div>
    </div>
</div>
