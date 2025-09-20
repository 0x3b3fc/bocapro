<x-filament-panels::page>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        <div class="lg:col-span-2">
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Revenue Overview</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="text-center">
                        <div class="text-2xl font-bold text-blue-600">
                            ${{ number_format(\App\Models\Order::where('payment_status', 'paid')->sum('total'), 2) }}
                        </div>
                        <div class="text-sm text-gray-600">Total Revenue</div>
                    </div>
                    <div class="text-center">
                        <div class="text-2xl font-bold text-green-600">
                            ${{ number_format(\App\Models\Order::where('payment_status', 'paid')->where('created_at', '>=', now()->startOfMonth())->sum('total'), 2) }}
                        </div>
                        <div class="text-sm text-gray-600">This Month</div>
                    </div>
                    <div class="text-center">
                        <div class="text-2xl font-bold text-purple-600">
                            ${{ number_format(\App\Models\Order::where('payment_status', 'paid')->avg('total') ?? 0, 2) }}
                        </div>
                        <div class="text-sm text-gray-600">Avg Order Value</div>
                    </div>
                </div>
            </div>
        </div>

        <div>
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Quick Stats</h3>
                <div class="space-y-3">
                    <div class="flex justify-between">
                        <span class="text-gray-600">Total Orders</span>
                        <span class="font-semibold">{{ number_format(\App\Models\Order::count()) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Total Products</span>
                        <span class="font-semibold">{{ number_format(\App\Models\Product::count()) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Total Customers</span>
                        <span class="font-semibold">{{ number_format(\App\Models\User::where('is_admin', false)->count()) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Pending Orders</span>
                        <span class="font-semibold text-orange-600">{{ number_format(\App\Models\Order::where('status', 'pending')->count()) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Top Products by Revenue</h3>
            <div class="space-y-3">
                @foreach(\App\Models\Product::select('products.*', \DB::raw('COALESCE(SUM(order_items.total), 0) as total_revenue'))
                    ->leftJoin('order_items', 'products.id', '=', 'order_items.product_id')
                    ->leftJoin('orders', function($join) {
                        $join->on('order_items.order_id', '=', 'orders.id')
                             ->where('orders.payment_status', '=', 'paid');
                    })
                    ->groupBy('products.id')
                    ->orderByDesc('total_revenue')
                    ->limit(5)
                    ->get() as $product)
                    <div class="flex justify-between items-center">
                        <div class="flex items-center space-x-3">
                            <img src="{{ $product->image_url ?? '/images/product-placeholder.jpg' }}"
                                 alt="{{ $product->name }}"
                                 class="w-10 h-10 rounded object-cover">
                            <span class="text-sm">{{ Str::limit($product->name, 30) }}</span>
                        </div>
                        <span class="text-sm font-semibold text-green-600">
                            ${{ number_format($product->total_revenue, 2) }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Recent Activity</h3>
            <div class="space-y-3">
                @foreach(\App\Models\Order::with('user')->latest()->limit(5)->get() as $order)
                    <div class="flex justify-between items-center">
                        <div>
                            <div class="text-sm font-medium">Order #{{ $order->order_number }}</div>
                            <div class="text-xs text-gray-600">{{ $order->user->name ?? 'Guest' }}</div>
                        </div>
                        <div class="text-right">
                            <div class="text-sm font-semibold">${{ number_format($order->total, 2) }}</div>
                            <div class="text-xs text-gray-600">{{ $order->created_at->diffForHumans() }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-filament-panels::page>
