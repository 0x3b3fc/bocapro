<?php

namespace App\Filament\Admin\Widgets;

use App\Models\Invoice;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class InvoicesOverview extends BaseWidget
{
    protected function getStats(): array
    {
        // Calculate invoice statistics
        $totalInvoices = Invoice::count();
        $lastMonthInvoices = Invoice::whereMonth('created_at', now()->subMonth())->count();
        $invoicesTrend = $lastMonthInvoices > 0
            ? (($totalInvoices - $lastMonthInvoices) / $lastMonthInvoices) * 100
            : 100;

        // Calculate paid invoices
        $paidInvoices = Invoice::where('status', 'paid')->count();
        $lastMonthPaid = Invoice::where('status', 'paid')
            ->whereMonth('created_at', now()->subMonth())->count();
        $paidTrend = $lastMonthPaid > 0
            ? (($paidInvoices - $lastMonthPaid) / $lastMonthPaid) * 100
            : 100;

        // Calculate overdue invoices
        $overdueInvoices = Invoice::where('due_date', '<', now())
            ->where('status', '!=', 'paid')->count();

        // Calculate pending invoices
        $pendingInvoices = Invoice::whereIn('status', ['draft', 'sent'])->count();

        // Calculate total invoice amount
        $totalAmount = Invoice::sum('total_amount');
        $lastMonthAmount = Invoice::whereMonth('created_at', now()->subMonth())->sum('total_amount');
        $amountTrend = $lastMonthAmount > 0
            ? (($totalAmount - $lastMonthAmount) / $lastMonthAmount) * 100
            : 100;

        // Calculate outstanding amount (unpaid invoices)
        $outstandingAmount = Invoice::whereIn('status', ['draft', 'sent', 'overdue'])->sum('total_amount');

        return [
            Stat::make('Total Invoices', number_format($totalInvoices))
                ->description($invoicesTrend >= 0 ? 'Increase from last month' : 'Decrease from last month')
                ->descriptionIcon($invoicesTrend >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->color($invoicesTrend >= 0 ? 'success' : 'danger')
                ->chart([7, 3, 4, 5, 6, 3, 5, 3]),

            Stat::make('Paid Invoices', number_format($paidInvoices))
                ->description($paidTrend >= 0 ? 'Increase from last month' : 'Decrease from last month')
                ->descriptionIcon($paidTrend >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->color($paidTrend >= 0 ? 'success' : 'danger')
                ->chart([7, 3, 4, 5, 6, 3, 5, 3]),

            Stat::make('Total Invoice Value', '$'.number_format((float) $totalAmount, 2))
                ->description($amountTrend >= 0 ? 'Increase from last month' : 'Decrease from last month')
                ->descriptionIcon($amountTrend >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->color($amountTrend >= 0 ? 'success' : 'danger')
                ->chart([7, 3, 4, 5, 6, 3, 5, 3]),

            Stat::make('Overdue Invoices', number_format((float) $overdueInvoices))
                ->description('Past due date')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($overdueInvoices > 0 ? 'danger' : 'success'),

            Stat::make('Pending Invoices', number_format($pendingInvoices))
                ->description('Draft and sent invoices')
                ->descriptionIcon('heroicon-m-clock')
                ->color('warning'),

            Stat::make('Outstanding Amount', '$'.number_format((float) $outstandingAmount, 2))
                ->description('Unpaid invoice value')
                ->descriptionIcon('heroicon-m-currency-dollar')
                ->color('info'),
        ];
    }
}
