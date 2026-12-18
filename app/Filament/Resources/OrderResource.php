<?php

namespace App\Filament\Resources;

use App\Enums\FieldType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Filament\Concerns\RestrictedToArea;
use App\Filament\Resources\OrderResource\Pages;
use App\Models\DeliveryPartner;
use App\Models\Order;
use App\Services\DeliveryAssignmentService;
use App\Services\OrderStatusService;
use App\Support\AdminAccess;
use DomainException;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontWeight;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class OrderResource extends Resource
{
    use RestrictedToArea;

    protected static string $area = 'orders';

    protected static ?string $model = Order::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';

    protected static ?string $activeNavigationIcon = 'heroicon-s-shopping-bag';

    protected static ?string $navigationGroup = 'Sales';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'order_number';

    public static function canCreate(): bool
    {
        return false; // orders come from checkout
    }

    public static function getNavigationBadge(): ?string
    {
        // once(): Filament asks for the badge several times while building the menu.
        $count = once(fn () => Order::status(OrderStatus::needsAction())->count());

        return $count ?: null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Orders that need your hands';
    }

    // ── Global search (⌘K) ───────────────────────────────────────

    public static function getGloballySearchableAttributes(): array
    {
        return ['order_number', 'user.name', 'user.email', 'user.phone'];
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return [
            'Customer' => $record->customer_name,
            'Total' => inr($record->grand_total),
            'Status' => $record->status->getLabel(),
        ];
    }

    public static function getGlobalSearchEloquentQuery(): Builder
    {
        return parent::getGlobalSearchEloquentQuery()->with('user');
    }

    // ── Table ────────────────────────────────────────────────────

    public static function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['user', 'personalizations', 'deliveryPartner', 'latestShipment', 'items.product'])->withCount('items'))
            ->columns([
                Tables\Columns\TextColumn::make('order_number')
                    ->label('Order')
                    ->searchable()
                    ->sortable()
                    ->weight(FontWeight::Bold)
                    ->copyable()
                    ->copyMessage('Order number copied')
                    ->description(fn (Order $record) => $record->placed_at?->format('j M, g:i A')),
                Tables\Columns\TextColumn::make('customer_name')
                    ->label('Customer')
                    ->description(fn (Order $record) => $record->customer_phone)
                    ->searchable(query: fn (Builder $query, string $search) => $query->where(fn (Builder $q) => $q
                        ->whereHas('user', fn (Builder $u) => $u->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%"))
                        ->orWhere('shipping_address->name', 'like', "%{$search}%")
                        ->orWhere('shipping_address->phone', 'like', "%{$search}%"))),
                Tables\Columns\TextColumn::make('items_count')
                    ->label('Items')
                    ->alignCenter()
                    ->badge()
                    ->color('gray'),
                Tables\Columns\IconColumn::make('photos')
                    ->label('Photos')
                    ->alignCenter()
                    ->state(fn (Order $record) => match (true) {
                        $record->isMissingPhotos() => 'missing',
                        $record->hasPhotos() => 'yes',
                        default => 'none',
                    })
                    ->icon(fn (string $state) => match ($state) {
                        'missing' => 'heroicon-m-exclamation-triangle',
                        'yes' => 'heroicon-m-camera',
                        default => 'heroicon-m-minus',
                    })
                    ->color(fn (string $state) => match ($state) {
                        'missing' => 'warning',
                        'yes' => 'primary',
                        default => 'gray',
                    })
                    ->tooltip(fn (string $state) => match ($state) {
                        'missing' => 'Required photos are still missing',
                        'yes' => 'Customer photos attached',
                        default => 'No photos needed',
                    }),
                Tables\Columns\TextColumn::make('grand_total')
                    ->label('Total')
                    ->sortable()
                    ->alignEnd()
                    ->weight(FontWeight::SemiBold)
                    ->formatStateUsing(fn ($state) => inr($state))
                    ->description(fn (Order $record) => $record->coupon_code ? '🏷️ '.$record->coupon_code : strtoupper($record->payment_method)),
                Tables\Columns\TextColumn::make('payment_status')
                    ->label('Payment')
                    ->badge(),
                Tables\Columns\TextColumn::make('expected_delivery_at')
                    ->label('Deliver by')
                    ->state(fn (Order $record) => in_array($record->deliverByState(), ['delivered', 'closed'], true) ? null : $record->deliver_by)
                    ->date('D, j M')
                    ->placeholder(fn (Order $record) => $record->delivered_at ? 'Delivered' : '—')
                    ->icon(fn (Order $record) => $record->deliverByState() === 'late' ? 'heroicon-m-exclamation-triangle' : 'heroicon-m-calendar-days')
                    ->color(fn (Order $record) => match ($record->deliverByState()) {
                        'late' => 'danger',
                        'today' => 'warning',
                        'tomorrow' => 'primary',
                        default => 'gray',
                    })
                    ->sortable(query: fn (Builder $query, string $direction) => $query->orderByRaw('expected_delivery_at is null')->orderBy('expected_delivery_at', $direction))
                    ->toggleable(),
                Tables\Columns\TextColumn::make('deliveryPartner.name')
                    ->label('Rider')
                    ->icon('heroicon-m-user-circle')
                    ->placeholder('No rider')
                    ->description(fn (Order $record) => $record->open_box_delivery ? 'Open-box' : null)
                    ->toggleable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->sortable(),
                Tables\Columns\TextColumn::make('placed_at')
                    ->label('Placed')
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options(OrderStatus::class)
                    ->multiple(),
                Tables\Filters\SelectFilter::make('payment_status')
                    ->label('Payment')
                    ->options(PaymentStatus::class),
                Tables\Filters\Filter::make('placed_at')
                    ->form([
                        Forms\Components\DatePicker::make('from')->label('Placed from')->native(false)->maxDate(fn (Forms\Get $get) => $get('until')),
                        Forms\Components\DatePicker::make('until')->label('Placed until')->native(false)->minDate(fn (Forms\Get $get) => $get('from')),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn ($q, $date) => $q->whereDate('placed_at', '>=', $date))
                        ->when($data['until'] ?? null, fn ($q, $date) => $q->whereDate('placed_at', '<=', $date)))
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['from'] ?? null) {
                            $indicators[] = 'From '.Carbon::parse($data['from'])->format('j M Y');
                        }
                        if ($data['until'] ?? null) {
                            $indicators[] = 'Until '.Carbon::parse($data['until'])->format('j M Y');
                        }

                        return $indicators;
                    }),
                Tables\Filters\SelectFilter::make('delivery_partner_id')
                    ->label('Rider')
                    ->relationship('deliveryPartner', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\Filter::make('late')
                    ->label('Late (past deliver-by date)')
                    ->toggle()
                    ->query(fn (Builder $query) => $query->whereNull('delivered_at')
                        ->whereDate('expected_delivery_at', '<', today())
                        ->whereNotIn('status', [OrderStatus::Cancelled->value, OrderStatus::Refunded->value, OrderStatus::PaymentFailed->value])),
                Tables\Filters\Filter::make('no_rider')
                    ->label('No rider yet')
                    ->toggle()
                    ->query(fn (Builder $query) => $query->whereNull('delivery_partner_id')),
                Tables\Filters\Filter::make('open_box')
                    ->label('Open-box delivery')
                    ->toggle()
                    ->query(fn (Builder $query) => $query->where('open_box_delivery', true)),
                Tables\Filters\Filter::make('has_photos')
                    ->label('Has customer photos')
                    ->toggle()
                    ->query(fn (Builder $query) => $query->whereHas('personalizations', fn ($q) => $q->where('type', FieldType::Photo))),
                Tables\Filters\Filter::make('coupon')
                    ->label('Used a coupon')
                    ->toggle()
                    ->query(fn (Builder $query) => $query->whereNotNull('coupon_code')),
            ])
            ->filtersFormColumns(2)
            ->actions([
                Tables\Actions\Action::make('advance')
                    ->label(fn (Order $record) => static::quickNext($record)?->getLabel() ?? '')
                    ->icon(fn (Order $record) => static::quickNext($record)?->getIcon())
                    ->color('primary')
                    ->button()
                    ->size('xs')
                    ->outlined()
                    ->visible(fn (Order $record) => static::quickNext($record) !== null)
                    ->requiresConfirmation()
                    ->modalHeading(fn (Order $record) => "Move {$record->order_number} to “".static::quickNext($record)?->getLabel().'”?')
                    ->modalDescription('The customer gets an email about the update.')
                    ->action(function (Order $record) {
                        $to = static::quickNext($record);
                        app(OrderStatusService::class)->transition($record, $to, by: AdminAccess::admin());
                        Notification::make()->title("{$record->order_number} → {$to->getLabel()}")->success()->send();
                    }),
                Tables\Actions\ViewAction::make()->iconButton(),
            ])
            ->bulkActions([
                Tables\Actions\BulkAction::make('bulk_status')
                    ->label('Update status')
                    ->icon('heroicon-m-arrow-path')
                    ->form([
                        Forms\Components\Select::make('status')
                            ->options(OrderStatus::class)
                            ->required(),
                        Forms\Components\Toggle::make('notify')->label('Email customers')->default(true),
                    ])
                    ->action(function (Collection $records, array $data) {
                        $to = OrderStatus::from($data['status'] instanceof OrderStatus ? $data['status']->value : $data['status']);
                        $done = 0;
                        $skipped = 0;

                        foreach ($records as $order) {
                            try {
                                app(OrderStatusService::class)->transition($order, $to, notify: (bool) $data['notify'], by: AdminAccess::admin());
                                $done++;
                            } catch (DomainException) {
                                $skipped++;
                            }
                        }

                        Notification::make()
                            ->title("{$done} ".str('order')->plural($done)." moved to “{$to->getLabel()}”")
                            ->body($skipped ? "{$skipped} skipped because that change is not allowed from their current status." : null)
                            ->{$skipped ? 'warning' : 'success'}()
                            ->send();
                    })
                    ->deselectRecordsAfterCompletion(),
                Tables\Actions\BulkAction::make('bulk_rider')
                    ->label('Assign rider')
                    ->icon('heroicon-m-user-plus')
                    ->form([
                        Forms\Components\Select::make('delivery_partner_id')
                            ->label('Rider')
                            ->options(fn () => DeliveryPartner::active()->orderBy('name')->pluck('name', 'id'))
                            ->required(),
                    ])
                    ->action(function (Collection $records, array $data) {
                        $rider = DeliveryPartner::findOrFail($data['delivery_partner_id']);
                        $records->each(fn (Order $order) => app(DeliveryAssignmentService::class)->assign($order, $rider, by: AdminAccess::admin()));
                        Notification::make()->title($records->count().' '.str('order')->plural($records->count()).' given to '.$rider->name)->success()->send();
                    })
                    ->deselectRecordsAfterCompletion(),
                Tables\Actions\BulkAction::make('bulk_auto_rider')
                    ->label('Assign by pincode')
                    ->icon('heroicon-m-bolt')
                    ->requiresConfirmation()
                    ->modalDescription('Orders without a rider go to whoever covers their pincode. Orders that already have a rider are left alone.')
                    ->action(function (Collection $records) {
                        $done = $records->filter(fn (Order $order) => ! $order->delivery_partner_id && app(DeliveryAssignmentService::class)->autoAssign($order))->count();
                        $left = $records->count() - $done;
                        Notification::make()
                            ->title("{$done} ".str('order')->plural($done).' assigned')
                            ->body($left ? "{$left} skipped: already had a rider, or nobody covers the pincode." : null)
                            ->{$left ? 'warning' : 'success'}()
                            ->send();
                    })
                    ->deselectRecordsAfterCompletion(),
            ])
            ->recordUrl(fn (Order $record) => static::getUrl('view', ['record' => $record]))
            ->defaultSort('placed_at', 'desc')
            ->poll('60s')
            ->striped()
            ->emptyStateIcon('heroicon-o-shopping-bag')
            ->emptyStateHeading('No orders here')
            ->emptyStateDescription('When customers check out, their orders appear here.');
    }

    /** The obvious next step for the one-click button in the list. Shipping needs tracking, so it’s done on the order page. */
    public static function quickNext(Order $order): ?OrderStatus
    {
        return match ($order->status) {
            OrderStatus::Confirmed, OrderStatus::WaitingForPhotos => $order->isMissingPhotos() ? null : OrderStatus::BeingMade,
            OrderStatus::BeingMade => OrderStatus::ReadyToShip,
            OrderStatus::Shipped => OrderStatus::OutForDelivery,
            OrderStatus::OutForDelivery => OrderStatus::Delivered,
            default => null,
        };
    }

    // ── Order page ───────────────────────────────────────────────

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->columns(['default' => 1, 'lg' => 3])
            ->schema([
                Infolists\Components\Group::make()
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        Infolists\Components\Section::make('Journey')
                            ->icon('heroicon-o-map')
                            ->schema([
                                Infolists\Components\ViewEntry::make('journey')
                                    ->hiddenLabel()
                                    ->view('filament.infolists.order-journey'),
                            ]),
                        Infolists\Components\Section::make('What they ordered')
                            ->icon('heroicon-o-gift')
                            ->description(fn (Order $record) => $record->items->sum('qty').' '.str('piece')->plural($record->items->sum('qty')).' · '.$record->photoCount().' '.str('photo')->plural($record->photoCount()))
                            ->schema([
                                Infolists\Components\ViewEntry::make('items')
                                    ->hiddenLabel()
                                    ->view('filament.infolists.order-items'),
                            ]),
                        Infolists\Components\Section::make('Timeline')
                            ->icon('heroicon-o-clock')
                            ->collapsible()
                            ->schema([
                                Infolists\Components\ViewEntry::make('history')
                                    ->hiddenLabel()
                                    ->view('filament.infolists.order-timeline'),
                            ]),
                    ]),
                Infolists\Components\Group::make()
                    ->columnSpan(['lg' => 1])
                    ->extraAttributes(['class' => 'gol-aside'])
                    ->schema([
                        Infolists\Components\Section::make('Customer')
                            ->icon('heroicon-o-user')
                            ->schema([
                                Infolists\Components\TextEntry::make('customer_name')
                                    ->hiddenLabel()
                                    ->weight(FontWeight::Bold)
                                    ->size(Infolists\Components\TextEntry\TextEntrySize::Large)
                                    ->url(fn (Order $record) => $record->user_id && AdminAccess::allows('customers')
                                        ? CustomerResource::getUrl('view', ['record' => $record->user_id])
                                        : null),
                                Infolists\Components\TextEntry::make('user.email')
                                    ->hiddenLabel()
                                    ->icon('heroicon-m-envelope')
                                    ->copyable(),
                                Infolists\Components\TextEntry::make('customer_phone')
                                    ->hiddenLabel()
                                    ->icon('heroicon-m-phone')
                                    ->copyable()
                                    ->suffixAction(
                                        Infolists\Components\Actions\Action::make('whatsapp')
                                            ->icon('heroicon-m-chat-bubble-oval-left-ellipsis')
                                            ->color('success')
                                            ->tooltip('Chat on WhatsApp')
                                            ->url(fn (Order $record) => 'https://wa.me/'.static::whatsappNumber($record->customer_phone), shouldOpenInNewTab: true)
                                            ->visible(fn (Order $record) => filled($record->customer_phone)),
                                    ),
                                Infolists\Components\TextEntry::make('shipping_address_line')
                                    ->label('Ship to')
                                    ->icon('heroicon-m-map-pin'),
                                Infolists\Components\TextEntry::make('customer_note')
                                    ->label('Note from customer')
                                    ->icon('heroicon-m-chat-bubble-left-ellipsis')
                                    ->color('primary')
                                    ->visible(fn (Order $record) => filled($record->customer_note)),
                            ]),
                        Infolists\Components\Section::make('Payment')
                            ->icon('heroicon-o-credit-card')
                            ->schema([
                                Infolists\Components\ViewEntry::make('totals')
                                    ->hiddenLabel()
                                    ->view('filament.infolists.order-totals'),
                            ]),
                        Infolists\Components\Section::make('Rider & delivery log')
                            ->icon('heroicon-o-user-circle')
                            ->schema([
                                Infolists\Components\ViewEntry::make('delivery')
                                    ->hiddenLabel()
                                    ->view('filament.infolists.order-delivery'),
                            ]),
                        Infolists\Components\Section::make('Courier')
                            ->icon('heroicon-o-truck')
                            ->visible(fn (Order $record) => $record->shipments->isNotEmpty())
                            ->schema([
                                Infolists\Components\ViewEntry::make('shipment')
                                    ->hiddenLabel()
                                    ->view('filament.infolists.order-shipment'),
                            ]),
                        Infolists\Components\Section::make('Team note')
                            ->icon('heroicon-o-pencil')
                            ->description('Only visible to the team.')
                            ->schema([
                                Infolists\Components\TextEntry::make('admin_note')
                                    ->hiddenLabel()
                                    ->placeholder('No note yet.')
                                    ->markdown(),
                            ]),
                    ]),
            ]);
    }

    public static function whatsappNumber(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        return strlen($digits) === 10 ? '91'.$digits : $digits;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'view' => Pages\ViewOrder::route('/{record}'),
        ];
    }
}
