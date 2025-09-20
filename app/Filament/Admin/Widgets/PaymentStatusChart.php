<?php

namespace App\Filament\Admin\Widgets;

use App\Models\Order;
use Filament\Widgets\ChartWidget;

class PaymentStatusChart extends ChartWidget
{
    protected static ?string $heading = 'Payment Status Distribution';

    protected int|string|array $columnSpan = 1;

    protected function getData(): array
    {
        $statusCounts = Order::selectRaw('payment_status, COUNT(*) as count')
            ->groupBy('payment_status')
            ->pluck('count', 'payment_status')
            ->toArray();

        return [
            'datasets' => [
                [
                    'label' => 'Orders',
                    'data' => array_values($statusCounts),
                    'backgroundColor' => [
                        'rgb(34, 197, 94)',   // green for paid
                        'rgb(251, 191, 36)',  // yellow for pending
                        'rgb(239, 68, 68)',   // red for failed
                        'rgb(156, 163, 175)', // gray for refunded
                    ],
                    'borderWidth' => 2,
                ],
            ],
            'labels' => array_map('ucfirst', array_keys($statusCounts)),
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getOptions(): array
    {
        return [
            'responsive' => true,
            'maintainAspectRatio' => false,
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => 'bottom',
                ],
            ],
        ];
    }
}
