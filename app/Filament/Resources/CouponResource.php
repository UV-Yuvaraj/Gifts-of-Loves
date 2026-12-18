<?php

namespace App\Filament\Resources;

use App\Enums\CouponAppliesTo;
use App\Enums\CouponType;
use App\Filament\Concerns\RestrictedToArea;
use App\Filament\Resources\CouponResource\Pages;
use App\Models\Coupon;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\FontWeight;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class CouponResource extends Resource
{
    use RestrictedToArea;

    protected static string $area = 'promotions';

    protected static ?string $model = Coupon::class;

    protected static ?string $navigationIcon = 'heroicon-o-ticket';

    protected static ?string $activeNavigationIcon = 'heroicon-s-ticket';

    protected static ?string $navigationGroup = 'Promotions';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'code';

    public static function type(Get $get): ?CouponType
    {
        $type = $get('type');

        return $type instanceof CouponType ? $type : CouponType::tryFrom((string) $type);
    }

    public static function appliesTo(Get $get): ?CouponAppliesTo
    {
        $value = $get('applies_to');

        return $value instanceof CouponAppliesTo ? $value : CouponAppliesTo::tryFrom((string) $value);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->columns(['default' => 1, 'lg' => 3])
            ->schema([
                Forms\Components\Group::make()
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        Forms\Components\Section::make('The offer')
                            ->icon('heroicon-o-ticket')
                            ->columns(2)
                            ->schema([
                                Forms\Components\TextInput::make('code')
                                    ->required()
                                    ->maxLength(40)
                                    ->unique(ignoreRecord: true)
                                    ->regex('/^[A-Za-z0-9_-]+$/')
                                    ->validationMessages(['regex' => 'Use letters, numbers, - or _ only.'])
                                    ->extraInputAttributes(['style' => 'text-transform: uppercase; letter-spacing: .08em; font-weight: 600'])
                                    ->live(onBlur: true)
                                    ->placeholder('LOVE20')
                                    ->suffixAction(
                                        Forms\Components\Actions\Action::make('generate')
                                            ->icon('heroicon-m-sparkles')
                                            ->tooltip('Generate a code')
                                            ->action(fn (Set $set) => $set('code', 'LOVE'.Str::upper(Str::random(5)))),
                                    ),
                                Forms\Components\TextInput::make('description')
                                    ->label('Internal note')
                                    ->placeholder('e.g. Instagram Valentine campaign'),
                                Forms\Components\ToggleButtons::make('type')
                                    ->options(CouponType::class)
                                    ->default(CouponType::Percent->value)
                                    ->inline()
                                    ->live()
                                    ->required()
                                    ->columnSpanFull(),
                                Forms\Components\TextInput::make('value')
                                    ->label(fn (Get $get) => static::type($get) === CouponType::Fixed ? 'Amount off' : 'Percentage off')
                                    ->numeric()
                                    ->required()
                                    ->minValue(1)
                                    ->maxValue(fn (Get $get) => static::type($get) === CouponType::Percent ? 100 : null)
                                    ->prefix(fn (Get $get) => static::type($get) === CouponType::Fixed ? '₹' : null)
                                    ->suffix(fn (Get $get) => static::type($get) === CouponType::Percent ? '%' : null)
                                    ->hidden(fn (Get $get) => static::type($get) === CouponType::FreeShipping)
                                    ->live(onBlur: true),
                                Forms\Components\TextInput::make('max_discount')
                                    ->label('Maximum discount')
                                    ->numeric()
                                    ->minValue(1)
                                    ->prefix('₹')
                                    ->helperText('Caps a percentage coupon, e.g. 20% off up to ₹200.')
                                    ->visible(fn (Get $get) => static::type($get) === CouponType::Percent)
                                    ->live(onBlur: true),
                            ]),

                        Forms\Components\Section::make('Who can use it')
                            ->icon('heroicon-o-user-group')
                            ->columns(2)
                            ->schema([
                                Forms\Components\TextInput::make('min_order_value')
                                    ->label('Minimum order')
                                    ->numeric()
                                    ->minValue(0)
                                    ->prefix('₹')
                                    ->live(onBlur: true),
                                Forms\Components\TextInput::make('per_user_limit')
                                    ->label('Uses per customer')
                                    ->integer()
                                    ->minValue(1)
                                    ->default(1)
                                    ->placeholder('Unlimited'),
                                Forms\Components\TextInput::make('usage_limit')
                                    ->label('Total uses')
                                    ->integer()
                                    ->minValue(1)
                                    ->placeholder('Unlimited'),
                                Forms\Components\Toggle::make('first_order_only')
                                    ->label('First order only')
                                    ->inline(false),
                                Forms\Components\Toggle::make('exclude_sale_items')
                                    ->label('Skip items already on sale')
                                    ->inline(false),
                                Forms\Components\Toggle::make('stackable_with_auto')
                                    ->label('Works with automatic discounts')
                                    ->default(true)
                                    ->inline(false),
                            ]),

                        Forms\Components\Section::make('Which products')
                            ->icon('heroicon-o-gift')
                            ->schema([
                                Forms\Components\Radio::make('applies_to')
                                    ->hiddenLabel()
                                    ->options(CouponAppliesTo::class)
                                    ->default(CouponAppliesTo::All->value)
                                    ->inline()
                                    ->inlineLabel(false)
                                    ->live(),
                                Forms\Components\Select::make('products')
                                    ->relationship('products', 'name')
                                    ->multiple()
                                    ->searchable()
                                    ->preload()
                                    ->visible(fn (Get $get) => static::appliesTo($get) === CouponAppliesTo::Products),
                                Forms\Components\Select::make('categories')
                                    ->relationship('categories', 'name')
                                    ->multiple()
                                    ->preload()
                                    ->visible(fn (Get $get) => static::appliesTo($get) === CouponAppliesTo::Categories),
                                Forms\Components\Select::make('collections')
                                    ->relationship('collections', 'name')
                                    ->multiple()
                                    ->preload()
                                    ->searchable()
                                    ->helperText('Works with hand-picked and rule-based collections: products that join a collection later are covered too.')
                                    ->visible(fn (Get $get) => static::appliesTo($get) === CouponAppliesTo::Collections),
                            ]),
                    ]),

                Forms\Components\Group::make()
                    ->columnSpan(['lg' => 1])
                    ->extraAttributes(['class' => 'gol-aside'])
                    ->schema([
                        Forms\Components\Section::make('Preview')
                            ->icon('heroicon-o-eye')
                            ->schema([
                                Forms\Components\Placeholder::make('ticket')
                                    ->hiddenLabel()
                                    ->content(fn (Get $get) => view('filament.components.coupon-ticket', [
                                        'code' => Str::upper((string) $get('code')) ?: 'YOURCODE',
                                        'type' => static::type($get),
                                        'value' => $get('value'),
                                        'max' => $get('max_discount'),
                                        'min' => $get('min_order_value'),
                                        'ends' => $get('ends_at'),
                                    ])),
                            ]),
                        Forms\Components\Section::make('When')
                            ->icon('heroicon-o-calendar-days')
                            ->schema([
                                Forms\Components\Toggle::make('is_active')
                                    ->label('Active')
                                    ->default(true),
                                Forms\Components\DateTimePicker::make('starts_at')
                                    ->label('Starts')
                                    ->native(false)
                                    ->seconds(false),
                                Forms\Components\DateTimePicker::make('ends_at')
                                    ->label('Ends')
                                    ->native(false)
                                    ->seconds(false)
                                    ->after('starts_at')
                                    ->live(),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->searchable()
                    ->sortable()
                    ->fontFamily(FontFamily::Mono)
                    ->weight(FontWeight::Bold)
                    ->copyable()
                    ->copyMessage('Code copied')
                    ->description(fn (Coupon $record) => $record->description),
                Tables\Columns\TextColumn::make('summary')
                    ->label('Offer')
                    ->state(fn (Coupon $record) => $record->summary)
                    ->icon(fn (Coupon $record) => $record->type?->getIcon())
                    ->iconColor(fn (Coupon $record) => $record->type?->getColor())
                    ->wrap(),
                Tables\Columns\TextColumn::make('times_used')
                    ->label('Used')
                    ->sortable()
                    ->formatStateUsing(fn (Coupon $record) => $record->usage_limit ? "{$record->times_used} / {$record->usage_limit}" : (string) $record->times_used)
                    ->badge()
                    ->color(fn (Coupon $record) => $record->usage_limit && $record->times_used >= $record->usage_limit ? 'warning' : 'gray'),
                Tables\Columns\TextColumn::make('state')
                    ->label('Status')
                    ->state(fn (Coupon $record) => $record->state)
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'active' => 'Active',
                        'scheduled' => 'Scheduled',
                        'expired' => 'Expired',
                        'used_up' => 'Used up',
                        default => 'Off',
                    })
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'active' => 'success',
                        'scheduled' => 'info',
                        'used_up' => 'warning',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('ends_at')
                    ->label('Valid till')
                    ->dateTime('j M Y')
                    ->description(fn (Coupon $record) => $record->ends_at?->isFuture() ? $record->ends_at->diffForHumans() : null)
                    ->placeholder('No end date')
                    ->sortable(),
                Tables\Columns\ToggleColumn::make('is_active')->label('On'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')->options(CouponType::class),
                Tables\Filters\Filter::make('running')
                    ->label('Running now')
                    ->toggle()
                    ->query(fn (Builder $query) => $query->where('is_active', true)
                        ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
                        ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()))),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->iconButton(),
                Tables\Actions\ReplicateAction::make()
                    ->iconButton()
                    ->excludeAttributes(['times_used'])
                    ->mutateRecordDataUsing(function (array $data) {
                        $data['code'] = ($data['code'] ?? 'COPY').'-'.Str::upper(Str::random(3));

                        return $data;
                    })
                    ->form(fn (Form $form) => $form->schema([
                        Forms\Components\TextInput::make('code')->required()->unique(Coupon::class, 'code'),
                    ])),
                Tables\Actions\DeleteAction::make()->iconButton(),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateIcon('heroicon-o-ticket')
            ->emptyStateHeading('No coupons yet')
            ->emptyStateDescription('Create a code like LOVE20 for your next Instagram post.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCoupons::route('/'),
            'create' => Pages\CreateCoupon::route('/create'),
            'edit' => Pages\EditCoupon::route('/{record}/edit'),
        ];
    }
}
