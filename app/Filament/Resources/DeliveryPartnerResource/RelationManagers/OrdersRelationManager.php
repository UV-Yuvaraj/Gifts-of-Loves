<?php

namespace App\Filament\Resources\DeliveryPartnerResource\RelationManagers;

use App\Enums\OrderStatus;
use App\Filament\Resources\OrderResource;
use App\Models\Order;
use App\Services\DeliveryAssignmentService;
use App\Support\AdminAccess;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\FontWeight;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class OrdersRelationManager extends RelationManager
{
    protected static string $relationship = 'orders';

    protected static ?string $title = 'Orders';

    protected static ?string $icon = 'heroicon-m-shopping-bag';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('order_number')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('user'))
            ->defaultSort('placed_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('order_number')
                    ->label('Order')
                    ->weight(FontWeight::Bold)
                    ->searchable()
                    ->url(fn (Order $record) => OrderResource::getUrl('view', ['record' => $record]))
                    ->description(fn (Order $record) => $record->placed_at?->format('j M, g:i A')),
                Tables\Columns\TextColumn::make('customer_name')
                    ->label('Customer')
                    ->description(fn (Order $record) => $record->shipping_address['city'] ?? null),
                Tables\Columns\TextColumn::make('shipping_pincode')
                    ->label('Pincode')
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('delivery_assignment')
                    ->label('Assigned')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => $state === 'auto' ? 'By pincode' : 'By team')
                    ->color(fn (?string $state) => $state === 'auto' ? 'gold' : 'info')
                    ->description(fn (Order $record) => $record->delivery_assigned_at?->diffForHumans()),
                Tables\Columns\IconColumn::make('open_box_delivery')
                    ->label('Open-box')
                    ->boolean()
                    ->trueIcon('heroicon-m-cube-transparent')
                    ->falseIcon('heroicon-m-minus')
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('status')->badge(),
                Tables\Columns\TextColumn::make('grand_total')
                    ->label('Total')
                    ->alignEnd()
                    ->formatStateUsing(fn ($state) => inr($state)),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options(OrderStatus::class)->multiple(),
            ])
            ->headerActions([
                Tables\Actions\Action::make('assignOrders')
                    ->label('Give orders')
                    ->icon('heroicon-m-user-plus')
                    ->modalHeading(fn () => 'Give orders to '.$this->getOwnerRecord()->name)
                    ->modalDescription('Pick open orders. They move to this rider and it is written in each order’s delivery log.')
                    ->form([
                        Forms\Components\Select::make('orders')
                            ->label('Orders')
                            ->multiple()
                            ->searchable()
                            ->required()
                            ->options(fn () => Order::query()
                                ->where(fn (Builder $query) => $query->whereNull('delivery_partner_id')->orWhere('delivery_partner_id', '!=', $this->getOwnerRecord()->id))
                                ->whereNotIn('status', collect([OrderStatus::Delivered, OrderStatus::Cancelled, OrderStatus::PaymentFailed, OrderStatus::Refunded, OrderStatus::PendingPayment])->map->value)
                                ->latest('placed_at')
                                ->limit(300)
                                ->get()
                                ->mapWithKeys(fn (Order $order) => [$order->id => "{$order->order_number} · {$order->customer_name} · ".($order->shipping_pincode ?? '—')])),
                        Forms\Components\TextInput::make('note')->label('Note (optional)'),
                    ])
                    ->action(function (array $data, DeliveryAssignmentService $delivery) {
                        $orders = Order::with('deliveryPartner')->whereKey($data['orders'])->get();

                        foreach ($orders as $order) {
                            $delivery->assign($order, $this->getOwnerRecord(), $data['note'] ?? null, AdminAccess::admin());
                        }

                        Notification::make()->title($orders->count().' '.str('order')->plural($orders->count()).' given to '.$this->getOwnerRecord()->name)->success()->send();
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('unassign')
                    ->label('Take back')
                    ->icon('heroicon-m-user-minus')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->visible(fn (Order $record) => $record->delivered_at === null)
                    ->action(fn (Order $record, DeliveryAssignmentService $delivery) => $delivery->assign($record, null, by: AdminAccess::admin())),
            ])
            ->bulkActions([
                Tables\Actions\BulkAction::make('unassignMany')
                    ->label('Take back')
                    ->icon('heroicon-m-user-minus')
                    ->requiresConfirmation()
                    ->action(function (Collection $records, DeliveryAssignmentService $delivery) {
                        $records->each(fn (Order $order) => $delivery->assign($order, null, by: AdminAccess::admin()));
                    })
                    ->deselectRecordsAfterCompletion(),
            ])
            ->emptyStateHeading('No orders yet')
            ->emptyStateDescription('Orders to this rider’s pincodes land here automatically.');
    }
}
