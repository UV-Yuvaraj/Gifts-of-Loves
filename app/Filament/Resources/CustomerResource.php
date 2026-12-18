<?php

namespace App\Filament\Resources;

use App\Enums\UserStatus;
use App\Filament\Concerns\RestrictedToArea;
use App\Filament\Resources\CustomerResource\Pages;
use App\Filament\Resources\CustomerResource\RelationManagers;
use App\Models\User;
use App\Support\IndianPhone;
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
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class CustomerResource extends Resource
{
    use RestrictedToArea;

    protected static string $area = 'customers';

    protected static ?string $model = User::class;

    protected static ?string $modelLabel = 'customer';

    protected static ?string $navigationIcon = 'heroicon-o-heart';

    protected static ?string $activeNavigationIcon = 'heroicon-s-heart';

    protected static ?string $navigationGroup = 'Sales';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $slug = 'customers';

    public static function canCreate(): bool
    {
        return false; // customers sign up on the shop
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'email', 'phone'];
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return array_filter(['Email' => $record->email, 'Phone' => $record->phone]);
    }

    /** Adds order count and lifetime spend to every customer query. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class])
            ->withCount('orders')
            ->withSum(['orders as total_spent' => fn (Builder $q) => $q->earning()], 'grand_total')
            ->withMax('orders as last_order_at', 'placed_at');
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Profile')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('name')->required()->maxLength(255),
                    Forms\Components\TextInput::make('email')->email()->required()->maxLength(255)->unique(ignoreRecord: true),
                    Forms\Components\TextInput::make('phone')
                        ->tel()
                        ->maxLength(20)
                        // Stored as 10 digits, like the shop's sign-up, so the customer can still log in with it.
                        ->dehydrateStateUsing(fn (?string $state) => filled($state) ? IndianPhone::tenDigits($state) : null)
                        ->rule(fn () => function (string $attribute, mixed $value, \Closure $fail) {
                            if (filled($value) && ! preg_match(IndianPhone::PATTERN, IndianPhone::tenDigits($value))) {
                                $fail(IndianPhone::MESSAGE);
                            }
                        })
                        ->unique(ignoreRecord: true),
                    Forms\Components\DatePicker::make('date_of_birth')
                        ->label('Date of birth')
                        ->native(false)
                        ->displayFormat('j M Y')
                        ->maxDate(today()->subYears(5))
                        ->minDate(today()->subYears(110))
                        ->prefixIcon('heroicon-m-cake'),
                    Forms\Components\Toggle::make('birthday_wishes')
                        ->label('Send birthday wishes')
                        ->helperText('The customer can turn this off from their account.')
                        ->default(true)
                        ->inline(false),
                    Forms\Components\ToggleButtons::make('status')
                        ->options(UserStatus::class)
                        ->icons([UserStatus::Active->value => 'heroicon-m-check-circle', UserStatus::Blocked->value => 'heroicon-m-no-symbol'])
                        ->inline()
                        ->required(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('avatar_url')
                    ->label('')
                    ->circular()
                    ->size(40)
                    ->state(fn (User $record) => filament()->getUserAvatarUrl($record)),
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight(FontWeight::SemiBold)
                    ->description(fn (User $record) => $record->email),
                Tables\Columns\TextColumn::make('phone')
                    ->searchable()
                    ->icon('heroicon-m-phone')
                    ->placeholder('—')
                    ->copyable(),
                Tables\Columns\TextColumn::make('orders_count')
                    ->label('Orders')
                    ->sortable()
                    ->alignCenter()
                    ->badge()
                    ->color(fn ($state) => $state >= 3 ? 'primary' : 'gray'),
                Tables\Columns\TextColumn::make('total_spent')
                    ->label('Lifetime spend')
                    ->sortable()
                    ->alignEnd()
                    ->weight(FontWeight::SemiBold)
                    ->formatStateUsing(fn ($state) => inr($state ?? 0))
                    ->description(fn (User $record) => ($record->total_spent ?? 0) >= 5000 ? '💎 Loyal' : null),
                Tables\Columns\TextColumn::make('last_order_at')
                    ->label('Last order')
                    ->since()
                    ->sortable()
                    ->placeholder('Never'),
                Tables\Columns\TextColumn::make('date_of_birth')
                    ->label('Birthday')
                    ->date('j M')
                    ->icon('heroicon-m-cake')
                    ->color(fn (User $record) => $record->daysToBirthday() === 0 ? 'primary' : null)
                    ->description(fn (User $record) => match ($days = $record->daysToBirthday()) {
                        null => null,
                        0 => 'Today 🎉',
                        1 => 'Tomorrow',
                        default => $days <= 30 ? "In {$days} days" : null,
                    })
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Joined')
                    ->date('j M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options(UserStatus::class),
                Tables\Filters\TernaryFilter::make('has_orders')
                    ->label('Has ordered')
                    ->queries(
                        true: fn (Builder $query) => $query->has('orders'),
                        false: fn (Builder $query) => $query->doesntHave('orders'),
                    ),
                Tables\Filters\SelectFilter::make('birthday')
                    ->label('Birthday')
                    ->options([
                        'today' => 'Today',
                        'week' => 'In the next 7 days',
                        'month' => 'This month',
                        'unknown' => 'Not known yet',
                    ])
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        'today' => $query->whereMonth('date_of_birth', today()->month)->whereDay('date_of_birth', today()->day),
                        'week' => $query->whereNotNull('date_of_birth')->where(function (Builder $query) {
                            foreach (range(0, 6) as $offset) {
                                $day = today()->addDays($offset);
                                $query->orWhere(fn (Builder $query) => $query->whereMonth('date_of_birth', $day->month)->whereDay('date_of_birth', $day->day));
                            }
                        }),
                        'month' => $query->whereMonth('date_of_birth', today()->month),
                        'unknown' => $query->whereNull('date_of_birth'),
                        default => $query,
                    }),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()->iconButton(),
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\EditAction::make(),
                    static::blockAction(Tables\Actions\Action::make('toggleBlock')),
                ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->striped()
            ->emptyStateIcon('heroicon-o-heart')
            ->emptyStateHeading('No customers yet')
            ->emptyStateDescription('People who sign up on the shop appear here.');
    }

    /** Shared block / unblock action (table row and the customer page). */
    public static function blockAction(Tables\Actions\Action|\Filament\Actions\Action $action): Tables\Actions\Action|\Filament\Actions\Action
    {
        return $action
            ->label(fn (User $record) => $record->isBlocked() ? 'Unblock' : 'Block')
            ->icon(fn (User $record) => $record->isBlocked() ? 'heroicon-m-lock-open' : 'heroicon-m-no-symbol')
            ->color(fn (User $record) => $record->isBlocked() ? 'success' : 'danger')
            ->requiresConfirmation()
            ->modalDescription(fn (User $record) => $record->isBlocked()
                ? 'They will be able to sign in and order again.'
                : 'They will not be able to sign in or place orders. Existing orders are not affected.')
            ->action(function (User $record) {
                $record->update(['status' => $record->isBlocked() ? UserStatus::Active : UserStatus::Blocked]);
                Notification::make()->title($record->name.' is now '.strtolower($record->status->getLabel()))->success()->send();
            });
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->columns(['default' => 1, 'lg' => 3])
            ->schema([
                Infolists\Components\Section::make()
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        Infolists\Components\ViewEntry::make('card')
                            ->hiddenLabel()
                            ->view('filament.infolists.customer-card'),
                    ]),
                Infolists\Components\Section::make('Saved addresses')
                    ->icon('heroicon-o-map-pin')
                    ->columnSpan(['lg' => 1])
                    ->extraAttributes(['class' => 'gol-aside'])
                    ->schema([
                        Infolists\Components\RepeatableEntry::make('addresses')
                            ->hiddenLabel()
                            ->contained(false)
                            ->schema([
                                Infolists\Components\TextEntry::make('name')
                                    ->hiddenLabel()
                                    ->weight(FontWeight::SemiBold)
                                    ->suffix(fn ($record) => $record->is_default ? ' · Default' : ''),
                                Infolists\Components\TextEntry::make('one_line')
                                    ->hiddenLabel()
                                    ->color('gray'),
                            ])
                            ->placeholder('No saved addresses.'),
                    ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\OrdersRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCustomers::route('/'),
            'view' => Pages\ViewCustomer::route('/{record}'),
            'edit' => Pages\EditCustomer::route('/{record}/edit'),
        ];
    }
}
