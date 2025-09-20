<?php

namespace App\Filament\Admin\Widgets;

use App\Models\Product;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Support\Facades\DB;

class TopProductsWidget extends BaseWidget
{
    protected static ?string $heading = 'Top Selling Products';

    protected int|string|array $columnSpan = 4;

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Product::query()
                    ->select(
                        'products.*',
                        DB::raw('COALESCE(SUM(order_items.quantity), 0) as total_sold'),
                        DB::raw('COALESCE(SUM(order_items.total), 0) as total_revenue')
                    )
                    ->leftJoin('order_items', 'products.id', '=', 'order_items.product_id')
                    ->leftJoin('orders', function ($join) {
                        $join->on('order_items.order_id', '=', 'orders.id')
                            ->where('orders.payment_status', '=', 'paid');
                    })
                    ->groupBy('products.id')
                    ->orderByDesc('total_sold')
                    ->limit(10)
            )
            ->columns([
                Tables\Columns\ImageColumn::make('image_url')
                    ->label('Image')
                    ->circular()
                    ->size(40),

                Tables\Columns\TextColumn::make('name')
                    ->label('Product')
                    ->searchable()
                    ->limit(30),

                Tables\Columns\TextColumn::make('price')
                    ->money('USD')
                    ->sortable(),

                Tables\Columns\TextColumn::make('total_sold')
                    ->label('Sold')
                    ->alignCenter()
                    ->sortable()
                    ->badge()
                    ->color('success'),

                Tables\Columns\TextColumn::make('total_revenue')
                    ->label('Revenue')
                    ->money('USD')
                    ->sortable()
                    ->color('primary'),

                Tables\Columns\TextColumn::make('stock_quantity')
                    ->label('Stock')
                    ->alignCenter()
                    ->badge()
                    ->color(fn (int $state): string => match (true) {
                        $state > 10 => 'success',
                        $state > 5 => 'warning',
                        default => 'danger',
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('edit')
                    ->icon('heroicon-m-pencil')
                    ->url(fn (Product $record): string => route('filament.admin.resources.products.edit', $record)),
            ])
            ->defaultSort('total_sold', 'desc');
    }
}
