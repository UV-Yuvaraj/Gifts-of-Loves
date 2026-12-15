<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\OrderResource;
use App\Models\Order;
use Filament\Support\Enums\FontWeight;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestOrders extends TableWidget
{
    protected static ?int $sort = 6;

    protected int|string|array $columnSpan = ['md' => 2, 'xl' => 2];

    protected static ?string $heading = 'Fresh orders';

    public function table(Table $table): Table
    {
        return $table
            ->query(Order::query()->with('user')->withCount('items')->latest('placed_at'))
            ->paginated([6])
            ->defaultPaginationPageOption(6)
            ->columns([
                Tables\Columns\TextColumn::make('order_number')
                    ->label('Order')
                    ->weight(FontWeight::SemiBold)
                    ->description(fn (Order $o) => $o->placed_at?->diffForHumans()),
                Tables\Columns\TextColumn::make('customer_name')
                    ->label('Customer')
                    ->description(fn (Order $o) => $o->items_count.' '.str('item')->plural($o->items_count)),
                Tables\Columns\TextColumn::make('status')->badge(),
                Tables\Columns\TextColumn::make('grand_total')
                    ->label('Total')
                    ->alignEnd()
                    ->weight(FontWeight::SemiBold)
                    ->formatStateUsing(fn ($state) => inr($state)),
            ])
            ->recordUrl(fn (Order $record) => OrderResource::getUrl('view', ['record' => $record]))
            ->headerActions([
                Tables\Actions\Action::make('all')
                    ->label('All orders')
                    ->link()
                    ->icon('heroicon-m-arrow-right')
                    ->iconPosition('after')
                    ->url(OrderResource::getUrl('index')),
            ]);
    }
}
