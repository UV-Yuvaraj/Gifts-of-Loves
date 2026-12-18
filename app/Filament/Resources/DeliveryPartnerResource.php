<?php

namespace App\Filament\Resources;

use App\Filament\AvatarProviders\InitialsAvatarProvider;
use App\Filament\Concerns\RestrictedToArea;
use App\Filament\Resources\DeliveryPartnerResource\Pages;
use App\Filament\Resources\DeliveryPartnerResource\RelationManagers;
use App\Models\DeliveryPartner;
use App\Models\DeliveryPincode;
use Closure;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontWeight;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

/**
 * Delivery profiles: our riders. Each one covers a set of pincodes; new orders
 * to those pincodes are assigned to them automatically unless the team picks someone.
 */
class DeliveryPartnerResource extends Resource
{
    use RestrictedToArea;

    protected static string $area = 'orders';

    protected static ?string $model = DeliveryPartner::class;

    protected static ?string $modelLabel = 'delivery profile';

    protected static ?string $pluralModelLabel = 'delivery team';

    protected static ?string $navigationLabel = 'Delivery team';

    protected static ?string $slug = 'delivery-team';

    protected static ?string $navigationIcon = 'heroicon-o-truck';

    protected static ?string $activeNavigationIcon = 'heroicon-s-truck';

    protected static ?string $navigationGroup = 'Sales';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Form $form): Form
    {
        return $form
            ->columns(['default' => 1, 'lg' => 3])
            ->schema([
                Forms\Components\Group::make()
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        Forms\Components\Section::make('Who they are')
                            ->icon('heroicon-o-identification')
                            ->columns(2)
                            ->schema([
                                Forms\Components\TextInput::make('name')
                                    ->required()
                                    ->maxLength(120)
                                    ->placeholder('e.g. Ravi Kumar'),
                                Forms\Components\TextInput::make('phone')
                                    ->tel()
                                    ->required()
                                    ->maxLength(20)
                                    ->prefix('+91')
                                    // Store and compare 10 digits, so "+91 98420 12345" and "9842012345" are the same rider.
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(fn (?string $state, Forms\Set $set) => $set('phone', DeliveryPartner::normalisePhone($state)))
                                    ->dehydrateStateUsing(fn (?string $state) => DeliveryPartner::normalisePhone($state))
                                    ->unique(ignoreRecord: true)
                                    ->rule('regex:/^(\+?91[\s-]?)?[6-9]\d{4}[\s-]?\d{5}$/')
                                    ->validationMessages(['regex' => 'Enter a 10-digit Indian mobile number.'])
                                    ->helperText('Shared with the customer on the day of delivery. Also their sign-in for the rider app.'),
                                Forms\Components\TextInput::make('email')->email()->maxLength(255),
                                Forms\Components\Select::make('vehicle_type')
                                    ->label('Vehicle')
                                    ->options(array_combine(DeliveryPartner::VEHICLES, DeliveryPartner::VEHICLES)),
                                Forms\Components\TextInput::make('vehicle_number')
                                    ->label('Vehicle number')
                                    ->placeholder('TN 38 AB 1234')
                                    ->maxLength(20),
                                Forms\Components\Textarea::make('notes')
                                    ->label('Team notes')
                                    ->rows(2)
                                    ->columnSpanFull(),
                            ]),

                        Forms\Components\Section::make('Pincodes they cover')
                            ->icon('heroicon-o-map-pin')
                            ->description('Orders shipping to these pincodes are assigned to this rider automatically, unless the team picks someone else on the order.')
                            ->schema([
                                Forms\Components\TagsInput::make('pincode_list')
                                    ->hiddenLabel()
                                    ->placeholder('Type a 6-digit pincode, press Enter')
                                    ->splitKeys(['Tab', ',', ' '])
                                    ->reorderable(false)
                                    ->nestedRecursiveRules(['digits:6'])
                                    ->rule(fn (?DeliveryPartner $record): Closure => function (string $attribute, $value, Closure $fail) use ($record) {
                                        $taken = DeliveryPincode::query()
                                            ->with('partner')
                                            ->whereIn('pincode', (array) $value)
                                            ->when($record, fn (Builder $query) => $query->where('delivery_partner_id', '!=', $record->id))
                                            ->get();

                                        if ($taken->isNotEmpty()) {
                                            $fail('Already covered: '.$taken->map(fn ($p) => "{$p->pincode} ({$p->partner->name})")->implode(', ').'. Remove it from them first.');
                                        }
                                    })
                                    ->loadStateFromRelationshipsUsing(fn (Forms\Components\TagsInput $component, DeliveryPartner $record) => $component->state($record->pincodes()->pluck('pincode')->all()))
                                    ->saveRelationshipsUsing(function (DeliveryPartner $record, ?array $state) {
                                        $pincodes = collect($state ?? [])->map(fn ($p) => preg_replace('/\D+/', '', (string) $p))->filter()->unique()->values();

                                        $record->pincodes()->whereNotIn('pincode', $pincodes)->delete();
                                        $before = $record->orders()->count();

                                        // Each new pincode also hands over the orders already waiting for it.
                                        foreach ($pincodes as $pincode) {
                                            $record->pincodes()->firstOrCreate(['pincode' => $pincode]);
                                        }

                                        // And any open order still without a rider for these pincodes.
                                        app(\App\Services\DeliveryAssignmentService::class)->assignWaitingOrders($record->refresh(), $pincodes->all());

                                        if (($picked = $record->orders()->count() - $before) > 0) {
                                            \Filament\Notifications\Notification::make()
                                                ->title("{$picked} waiting ".str('order')->plural($picked)." assigned to {$record->name}")
                                                ->body('They ship to pincodes this rider covers.')
                                                ->icon('heroicon-o-bolt')
                                                ->success()
                                                ->send();
                                        }
                                    })
                                    ->dehydrated(false),
                            ]),
                    ]),

                Forms\Components\Group::make()
                    ->columnSpan(['lg' => 1])
                    ->extraAttributes(['class' => 'gol-aside'])
                    ->schema([
                        Forms\Components\Section::make('Photo')
                            ->schema([
                                Forms\Components\FileUpload::make('photo')
                                    ->hiddenLabel()
                                    ->image()
                                    ->avatar()
                                    ->imageEditor()
                                    ->disk('public')
                                    ->directory('delivery-team')
                                    ->visibility('public')
                                    ->alignCenter(),
                            ]),
                        Forms\Components\Section::make('Availability')
                            ->schema([
                                Forms\Components\Toggle::make('is_active')
                                    ->label('Taking orders')
                                    ->helperText('Off = no new orders, even for their pincodes.')
                                    ->default(true),
                            ]),
                        Forms\Components\Section::make('Rider app login')
                            ->icon('heroicon-o-device-phone-mobile')
                            ->description(fn () => new HtmlString('They sign in at <b>'.e(url('/rider')).'</b> with their mobile number and this password, and update their own orders from their phone.'))
                            ->schema([
                                Forms\Components\Toggle::make('can_login')
                                    ->label('Can sign in to the rider app')
                                    ->live(),
                                Forms\Components\TextInput::make('password')
                                    ->label(fn (?DeliveryPartner $record) => filled($record?->password) ? 'New password' : 'Password')
                                    ->password()
                                    ->revealable()
                                    ->minLength(8)
                                    ->maxLength(64)
                                    ->required(fn (Forms\Get $get, ?DeliveryPartner $record) => $get('can_login') && blank($record?->password))
                                    ->dehydrated(fn (?string $state) => filled($state))
                                    ->helperText(fn (?DeliveryPartner $record) => filled($record?->password)
                                        ? 'A password is set. Type a new one only to reset it.'
                                        : 'At least 8 characters. Tell the rider in person or on a call.')
                                    ->hintAction(
                                        Forms\Components\Actions\Action::make('generate')
                                            ->label('Suggest one')
                                            ->icon('heroicon-m-sparkles')
                                            ->action(fn (Forms\Set $set) => $set('password', static::friendlyPassword())),
                                    )
                                    ->visible(fn (Forms\Get $get) => (bool) $get('can_login'))
                                    ->autocomplete('new-password'),
                                Forms\Components\Placeholder::make('last_login')
                                    ->label('Last sign-in')
                                    ->content(fn (?DeliveryPartner $record) => $record?->last_login_at?->diffForHumans() ?? 'Never')
                                    ->visible(fn (Forms\Get $get, ?DeliveryPartner $record) => $record && (bool) $get('can_login')),
                            ]),
                        Forms\Components\Section::make('Rating')
                            ->visibleOn('edit')
                            ->schema([
                                Forms\Components\Placeholder::make('rating')
                                    ->hiddenLabel()
                                    ->content(fn (?DeliveryPartner $record) => static::stars($record)),
                            ]),
                    ]),
            ]);
    }

    /** Easy to read out on a call: "Rose-Kite-4821". */
    public static function friendlyPassword(): string
    {
        $words = ['Rose', 'Kite', 'Mango', 'Lotus', 'Tiger', 'River', 'Candle', 'Pearl', 'Maple', 'Comet', 'Jasmine', 'Peacock'];

        return collect(array_rand(array_flip($words), 2))->implode('-').'-'.random_int(1000, 9999);
    }

    public static function stars(?DeliveryPartner $record): HtmlString
    {
        if (! $record || ! $record->rating_count) {
            return new HtmlString('<span class="text-sm text-gray-400">No reviews yet</span>');
        }

        $full = (int) round((float) $record->rating_avg);

        return new HtmlString(
            '<span class="inline-flex items-center gap-1.5">'
            .'<span class="tracking-widest text-gold-500">'.str_repeat('★', $full).'</span>'
            .'<span class="tracking-widest text-gray-300 dark:text-gray-600">'.str_repeat('★', 5 - $full).'</span>'
            .'<span class="text-sm font-semibold text-gray-700 dark:text-gray-200">'.number_format((float) $record->rating_avg, 1).'</span>'
            .'<span class="text-xs text-gray-400">('.$record->rating_count.')</span>'
            .'</span>'
        );
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->withCount(['pincodes', 'openOrders', 'orders as delivered_count' => fn (Builder $query) => $query->whereNotNull('delivered_at')])
                ->with('pincodes'))
            ->columns([
                Tables\Columns\ImageColumn::make('photo')
                    ->label('')
                    ->disk('public')
                    ->circular()
                    ->size(44)
                    ->defaultImageUrl(fn (DeliveryPartner $record) => app(InitialsAvatarProvider::class)->get($record)),
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->weight(FontWeight::SemiBold)
                    ->description(fn (DeliveryPartner $record) => collect([$record->vehicle_type, $record->vehicle_number])->filter()->implode(' · ') ?: null),
                Tables\Columns\TextColumn::make('phone')
                    ->icon('heroicon-m-phone')
                    ->searchable()
                    ->copyable(),
                Tables\Columns\TextColumn::make('pincodes.pincode')
                    ->label('Pincodes')
                    ->badge()
                    ->color('gray')
                    ->limitList(3)
                    ->expandableLimitedList()
                    ->searchable(),
                Tables\Columns\TextColumn::make('open_orders_count')
                    ->label('On hand')
                    ->badge()
                    ->color(fn (int $state) => $state ? 'violet' : 'gray')
                    ->alignCenter()
                    ->sortable(),
                Tables\Columns\TextColumn::make('delivered_count')
                    ->label('Delivered')
                    ->alignCenter()
                    ->sortable(),
                Tables\Columns\TextColumn::make('rating_avg')
                    ->label('Rating')
                    ->formatStateUsing(fn (DeliveryPartner $record) => static::stars($record))
                    ->sortable(),
                Tables\Columns\IconColumn::make('can_login')
                    ->label('App')
                    ->boolean()
                    ->trueIcon('heroicon-m-device-phone-mobile')
                    ->falseIcon('heroicon-m-minus')
                    ->tooltip(fn (DeliveryPartner $record) => $record->can_login
                        ? 'Can use the rider app'.($record->last_login_at ? ' · last sign-in '.$record->last_login_at->diffForHumans() : ' · never signed in')
                        : 'No app access')
                    ->alignCenter(),
                Tables\Columns\ToggleColumn::make('is_active')->label('Active'),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')->label('Taking orders'),
                Tables\Filters\Filter::make('pincode')
                    ->form([
                        Forms\Components\TextInput::make('pincode')->label('Covers pincode')->maxLength(6),
                    ])
                    ->query(fn (Builder $query, array $data) => $query->when(
                        $data['pincode'] ?? null,
                        fn (Builder $query, $pincode) => $query->whereHas('pincodes', fn (Builder $query) => $query->where('pincode', $pincode)),
                    ))
                    ->indicateUsing(fn (array $data) => filled($data['pincode'] ?? null) ? 'Pincode '.$data['pincode'] : null),
            ])
            ->actions([
                Tables\Actions\Action::make('call')
                    ->icon('heroicon-m-phone')
                    ->iconButton()
                    ->color('success')
                    ->tooltip('Call')
                    ->url(fn (DeliveryPartner $record) => 'tel:'.preg_replace('/[^\d+]/', '', $record->phone)),
                Tables\Actions\EditAction::make()->iconButton(),
            ])
            ->emptyStateIcon('heroicon-o-truck')
            ->emptyStateHeading('No delivery team yet')
            ->emptyStateDescription('Add your riders and the pincodes they cover. Orders to those pincodes will find them automatically.');
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\OrdersRelationManager::class,
            RelationManagers\LogsRelationManager::class,
            RelationManagers\ReviewsRelationManager::class,
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        // once(): Filament asks for the badge several times while building the menu.
        $count = once(fn () => static::getModel()::active()->count());

        return $count ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'gray';
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDeliveryPartners::route('/'),
            'create' => Pages\CreateDeliveryPartner::route('/create'),
            'edit' => Pages\EditDeliveryPartner::route('/{record}/edit'),
        ];
    }
}
