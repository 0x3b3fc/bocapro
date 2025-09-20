<?php

namespace App\Filament\Admin\Widgets;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    protected int|string|array $columnSpan = 'full';

    protected function getStats(): array
    {
        // Get current month and previous month data for comparisons
        $currentMonth = now()->startOfMonth();
        $previousMonth = now()->subMonth()->startOfMonth();

        // Total Revenue
        $totalRevenue = Order::where('payment_status', 'paid')->sum('total');
        $currentMonthRevenue = Order::where('payment_status', 'paid')
            ->where('created_at', '>=', $currentMonth)
            ->sum('total');
        $previousMonthRevenue = Order::where('payment_status', 'paid')
            ->whereBetween('created_at', [$previousMonth, $currentMonth])
            ->sum('total');

        $revenueChange = $previousMonthRevenue > 0
            ? (($currentMonthRevenue - $previousMonthRevenue) / $previousMonthRevenue) * 100
            : 0;

        // Total Orders
        $totalOrders = Order::count();
        $currentMonthOrders = Order::where('created_at', '>=', $currentMonth)->count();
        $previousMonthOrders = Order::whereBetween('created_at', [$previousMonth, $currentMonth])->count();

        $ordersChange = $previousMonthOrders > 0
            ? (($currentMonthOrders - $previousMonthOrders) / $previousMonthOrders) * 100
            : 0;

        // Total Customers
        $totalCustomers = User::where('is_admin', false)->count();
        $newCustomersThisMonth = User::where('is_admin', false)
            ->where('created_at', '>=', $currentMonth)
            ->count();
        $newCustomersLastMonth = User::where('is_admin', false)
            ->whereBetween('created_at', [$previousMonth, $currentMonth])
            ->count();

        $customersChange = $newCustomersLastMonth > 0
            ? (($newCustomersThisMonth - $newCustomersLastMonth) / $newCustomersLastMonth) * 100
            : 0;

        // Average Order Value
        $avgOrderValue = Order::where('payment_status', 'paid')->avg('total') ?? 0;
        $currentMonthAvg = Order::where('payment_status', 'paid')
            ->where('created_at', '>=', $currentMonth)
            ->avg('total') ?? 0;
        $previousMonthAvg = Order::where('payment_status', 'paid')
            ->whereBetween('created_at', [$previousMonth, $currentMonth])
            ->avg('total') ?? 0;

        $avgChange = $previousMonthAvg > 0
            ? (($currentMonthAvg - $previousMonthAvg) / $previousMonthAvg) * 100
            : 0;

        return [
            Stat::make('Total Revenue', '$'.number_format((float) $totalRevenue, 2))
                ->description($revenueChange >= 0 ? "+{$revenueChange}% from last month" : "{$revenueChange}% from last month")
                ->descriptionIcon($revenueChange >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->color($revenueChange >= 0 ? 'success' : 'danger')
                ->chart($this->getRevenueChart()),

            Stat::make('Total Orders', number_format((float) $totalOrders))
                ->description($ordersChange >= 0 ? "+{$ordersChange}% from last month" : "{$ordersChange}% from last month")
                ->descriptionIcon($ordersChange >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->color($ordersChange >= 0 ? 'success' : 'danger')
                ->chart($this->getOrdersChart()),

            Stat::make('Total Customers', number_format((float) $totalCustomers))
                ->description($customersChange >= 0 ? "+{$customersChange}% new this month" : "{$customersChange}% this month")
                ->descriptionIcon($customersChange >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->color($customersChange >= 0 ? 'success' : 'danger')
                ->chart($this->getCustomersChart()),

            Stat::make('Avg Order Value', '$'.number_format((float) $avgOrderValue, 2))
                ->description($avgChange >= 0 ? "+{$avgChange}% from last month" : "{$avgChange}% from last month")
                ->descriptionIcon($avgChange >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->color($avgChange >= 0 ? 'success' : 'danger'),

            Stat::make('Total Products', number_format(Product::count()))
                ->description('Active products in catalog')
                ->descriptionIcon('heroicon-m-cube')
                ->color('info'),

            Stat::make('Pending Orders', number_format(Order::where('status', 'pending')->count()))
                ->description('Orders awaiting processing')
                ->descriptionIcon('heroicon-m-clock')
                ->color('warning'),
        ];
    }

    private function getRevenueChart(): array
    {
        return Order::where('payment_status', 'paid')
            ->selectRaw('DATE(created_at) as date, SUM(total) as revenue')
            ->where('created_at', '>=', now()->subDays(7))
            ->groupBy('date')
            ->orderBy('date')
            ->pluck('revenue')
            ->toArray();
    }

    private function getOrdersChart(): array
    {
        return Order::selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->where('created_at', '>=', now()->subDays(7))
            ->groupBy('date')
            ->orderBy('date')
            ->pluck('count')
            ->toArray();
    }

    private function getCustomersChart(): array
    {
        return User::where('is_admin', false)
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->where('created_at', '>=', now()->subDays(7))
            ->groupBy('date')
            ->orderBy('date')
            ->pluck('count')
            ->toArray();
    }
}
