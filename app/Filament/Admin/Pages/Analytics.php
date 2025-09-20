<?php

namespace App\Filament\Admin\Pages;

use Filament\Pages\Page;

class Analytics extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';

    protected static ?string $navigationGroup = 'Analytics';

    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.admin.pages.analytics';

    protected function getHeaderWidgets(): array
    {
        return [
            \App\Filament\Admin\Widgets\SalesChart::class,
            \App\Filament\Admin\Widgets\PaymentStatusChart::class,
        ];
    }
}
