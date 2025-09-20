<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Admin\Widgets\InvoicesOverview;
use App\Filament\Admin\Widgets\TransactionsOverview;
use Filament\Pages\Page;

class Finance extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-currency-dollar';

    protected static string $view = 'filament.admin.pages.finance';

    protected static ?string $navigationGroup = 'Shop Management';

    protected static ?int $navigationSort = 6;

    protected static ?string $title = 'Financial Overview';

    protected static ?string $navigationLabel = 'Finance';

    protected function getHeaderWidgets(): array
    {
        return [
            TransactionsOverview::class,
            InvoicesOverview::class,
        ];
    }
}
