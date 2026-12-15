<?php

namespace App\Filament\Resources\CustomerResource\RelationManagers;

use App\Filament\Resources\OrderResource;
use App\Models\Order;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\FontWeight;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class OrdersRelationManager extends RelationManager
{
    protected static string $relationship = 'orders';

    protected static ?string $title = 'Order history';

    protected static ?string $icon = 'heroicon-o-shopping-bag';

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        return (string) $ownerRecord->orders()->count() ?: null;
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('order_number')
            ->modifyQueryUsing(fn ($query) => $query->withCount('items'))
            ->columns([
                Tables\Columns\TextColumn::make('order_number')
                    ->label('Order')
                    ->weight(FontWeight::SemiBold)
                    ->description(fn (Order $record) => $record->placed_at?->format('j M Y')),
                Tables\Columns\TextColumn::make('items_count')->label('Items')->alignCenter(),
                Tables\Columns\TextColumn::make('grand_total')->label('Total')->formatStateUsing(fn ($state) => inr($state))->alignEnd(),
                Tables\Columns\TextColumn::make('status')->badge(),
            ])
            ->defaultSort('placed_at', 'desc')
            ->recordUrl(fn (Order $record) => OrderResource::getUrl('view', ['record' => $record]))
            ->emptyStateHeading('No orders yet');
    }
}
