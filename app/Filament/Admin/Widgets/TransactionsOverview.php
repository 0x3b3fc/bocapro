<?php

namespace App\Filament\Admin\Widgets;

use App\Models\Transaction;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TransactionsOverview extends BaseWidget
{
    protected function getStats(): array
    {
        // Calculate transaction statistics
        $totalTransactions = Transaction::count();
        $lastMonthTransactions = Transaction::whereMonth('created_at', now()->subMonth())->count();
        $transactionsTrend = $lastMonthTransactions > 0
            ? (($totalTransactions - $lastMonthTransactions) / $lastMonthTransactions) * 100
            : 100;

        // Calculate successful payments
        $successfulTransactions = Transaction::where('status', 'completed')->count();
        $lastMonthSuccessful = Transaction::where('status', 'completed')
            ->whereMonth('created_at', now()->subMonth())->count();
        $successfulTrend = $lastMonthSuccessful > 0
            ? (($successfulTransactions - $lastMonthSuccessful) / $lastMonthSuccessful) * 100
            : 100;

        // Calculate total transaction amount
        $totalAmount = Transaction::where('status', 'completed')->sum('amount');
        $lastMonthAmount = Transaction::where('status', 'completed')
            ->whereMonth('created_at', now()->subMonth())->sum('amount');
        $amountTrend = $lastMonthAmount > 0
            ? (($totalAmount - $lastMonthAmount) / $lastMonthAmount) * 100
            : 100;

        // Calculate failed transactions
        $failedTransactions = Transaction::where('status', 'failed')->count();
        $lastMonthFailed = Transaction::where('status', 'failed')
            ->whereMonth('created_at', now()->subMonth())->count();
        $failedTrend = $lastMonthFailed > 0
            ? (($failedTransactions - $lastMonthFailed) / $lastMonthFailed) * 100
            : ($failedTransactions > 0 ? 100 : 0);

        // Calculate pending transactions
        $pendingTransactions = Transaction::where('status', 'pending')->count();

        // Calculate refunds
        $refunds = Transaction::where('type', 'refund')->count();
        $refundAmount = Transaction::where('type', 'refund')->sum('amount');

        return [
            Stat::make('Total Transactions', number_format($totalTransactions))
                ->description($transactionsTrend >= 0 ? 'Increase from last month' : 'Decrease from last month')
                ->descriptionIcon($transactionsTrend >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->color($transactionsTrend >= 0 ? 'success' : 'danger')
                ->chart([7, 3, 4, 5, 6, 3, 5, 3]),

            Stat::make('Successful Payments', number_format($successfulTransactions))
                ->description($successfulTrend >= 0 ? 'Increase from last month' : 'Decrease from last month')
                ->descriptionIcon($successfulTrend >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->color($successfulTrend >= 0 ? 'success' : 'danger')
                ->chart([7, 3, 4, 5, 6, 3, 5, 3]),

            Stat::make('Transaction Volume', '$'.number_format((float) $totalAmount, 2))
                ->description($amountTrend >= 0 ? 'Increase from last month' : 'Decrease from last month')
                ->descriptionIcon($amountTrend >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->color($amountTrend >= 0 ? 'success' : 'danger')
                ->chart([7, 3, 4, 5, 6, 3, 5, 3]),

            Stat::make('Failed Transactions', number_format((float) $failedTransactions))
                ->description($failedTrend <= 0 ? 'Decrease from last month' : 'Increase from last month')
                ->descriptionIcon($failedTrend <= 0 ? 'heroicon-m-arrow-trending-down' : 'heroicon-m-arrow-trending-up')
                ->color($failedTrend <= 0 ? 'success' : 'danger')
                ->chart([2, 1, 3, 1, 2, 1, 1, 2]),

            Stat::make('Pending Transactions', number_format((float) $pendingTransactions))
                ->description('Awaiting processing')
                ->descriptionIcon('heroicon-m-clock')
                ->color('warning'),

            Stat::make('Total Refunds', '$'.number_format((float) $refundAmount, 2))
                ->description(number_format((float) $refunds).' refund transactions')
                ->descriptionIcon('heroicon-m-arrow-uturn-left')
                ->color('info'),
        ];
    }
}
