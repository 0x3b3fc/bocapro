<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('SmartShop - AI-Powered E-commerce') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <!-- Hero Section -->
        <div class="bg-gradient-to-r from-primary-600 to-primary-800 text-white">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-24">
                <div class="text-center">
                    <h1 class="text-4xl md:text-6xl font-bold mb-6">
                        Welcome to SmartShop
                    </h1>
                    <p class="text-xl md:text-2xl mb-8 text-primary-100">
                        Discover products tailored just for you with our AI-powered recommendations
                    </p>
                    <a href="{{ route('products.index') }}" class="btn btn-secondary text-lg px-8 py-3">
                        Start Shopping
                    </a>
                </div>
            </div>
        </div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Search Section -->
            <div class="my-12">
                <div class="max-w-2xl mx-auto" x-data="productSearch()">
                    <div class="relative">
                        <input
                            type="text"
                            x-model="query"
                            @input.debounce.300ms="search()"
                            placeholder="Search for products..."
                            class="form-input w-full pl-10 pr-4 py-3 text-lg"
                        >
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                            </svg>
                        </div>
                    </div>

                    <!-- Search Results -->
                    <div x-show="results.length > 0" class="absolute z-10 w-full mt-1 bg-white border border-gray-300 rounded-md shadow-lg">
                        <template x-for="product in results" :key="product.id">
                            <a :href="product.url" class="block px-4 py-3 hover:bg-gray-50 border-b border-gray-100">
                                <div class="flex items-center">
                                    <img :src="product.image" :alt="product.name" class="w-12 h-12 object-cover rounded mr-3">
                                    <div class="flex-1">
                                        <div class="font-medium text-gray-900" x-text="product.name"></div>
                                        <div class="text-sm text-gray-500">
                                            <span x-text="product.category"></span> - $<span x-text="product.price"></span>
                                        </div>
                                    </div>
                                </div>
                            </a>
                        </template>
                    </div>
                </div>
            </div>

            @if($recommendedProducts->isNotEmpty())
            <!-- AI Recommendations Section -->
            <section class="my-16">
                <div class="text-center mb-8">
                    <h2 class="text-3xl font-bold text-gray-900 mb-2">
                        @auth
                            Recommended For You
                        @else
                            Popular Products
                        @endauth
                    </h2>
                    <p class="text-gray-600">
                        @auth
                            Products selected based on your preferences and shopping history
                        @else
                            Discover our most popular products
                        @endauth
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach($recommendedProducts as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>
            </section>
            @endif

            @if($featuredProducts->isNotEmpty())
            <!-- Featured Products Section -->
            <section class="my-16">
                <div class="text-center mb-8">
                    <h2 class="text-3xl font-bold text-gray-900 mb-2">Featured Products</h2>
                    <p class="text-gray-600">Hand-picked products just for you</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    @foreach($featuredProducts as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>
            </section>
            @endif

            <!-- Latest Products Section -->
            <section class="my-16">
                <div class="flex justify-between items-center mb-8">
                    <div>
                        <h2 class="text-3xl font-bold text-gray-900 mb-2">Latest Products</h2>
                        <p class="text-gray-600">Fresh arrivals in our store</p>
                    </div>
                    <a href="{{ route('products.index') }}" class="btn btn-outline">
                        View All Products
                    </a>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    @foreach($latestProducts->take(8) as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
