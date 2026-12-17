<?php

namespace App\Filament\Resources\DeliveryPartnerResource\RelationManagers;

use App\Enums\DeliveryEvent;
use App\Filament\Resources\OrderResource;
use App\Models\DeliveryLog;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class LogsRelationManager extends RelationManager
{
    protected static string $relationship = 'logs';

    protected static ?string $title = 'Delivery log';

    protected static ?string $icon = 'heroicon-m-clipboard-document-list';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['order', 'admin']))
            ->defaultSort('id', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label('When')
                    ->dateTime('j M, g:i A')
                    ->description(fn (DeliveryLog $record) => $record->created_at->diffForHumans())
                    ->sortable(),
                Tables\Columns\TextColumn::make('event')->badge(),
                Tables\Columns\TextColumn::make('order.order_number')
                    ->label('Order')
                    ->weight('bold')
                    ->url(fn (DeliveryLog $record) => $record->order ? OrderResource::getUrl('view', ['record' => $record->order]) : null),
                Tables\Columns\TextColumn::make('note')->wrap()->placeholder('—'),
                Tables\Columns\TextColumn::make('by')
                    ->label('By')
                    ->state(fn (DeliveryLog $record) => match (true) {
                        $record->source === 'rider' => 'Rider (app)',
                        (bool) $record->admin => $record->admin->name,
                        default => 'System',
                    })
                    ->badge()
                    ->color(fn (DeliveryLog $record) => $record->source === 'rider' ? 'sky' : 'gray'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('event')->options(DeliveryEvent::class)->multiple(),
            ])
            ->emptyStateHeading('Nothing logged yet');
    }
}
