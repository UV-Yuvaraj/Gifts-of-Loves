<?php

namespace App\Filament\Resources;

use App\Enums\DiscountScope;
use App\Enums\DiscountType;
use App\Filament\Concerns\RestrictedToArea;
use App\Filament\Resources\AutoDiscountResource\Pages;
use App\Models\AutoDiscount;
use App\Models\Category;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontWeight;
use Filament\Tables;
use Filament\Tables\Table;

/** "10% off all Keychains, 1–14 Feb", applied automatically, no code needed. */
class AutoDiscountResource extends Resource
{
    use RestrictedToArea;

    protected static string $area = 'promotions';

    protected static ?string $model = AutoDiscount::class;

    protected static ?string $modelLabel = 'automatic discount';

    protected static ?string $navigationLabel = 'Automatic discounts';

    protected static ?string $navigationIcon = 'heroicon-o-bolt';

    protected static ?string $activeNavigationIcon = 'heroicon-s-bolt';

    protected static ?string $navigationGroup = 'Promotions';

    protected static ?int $navigationSort = 2;

    protected static function scope(Get $get): ?DiscountScope
    {
        $value = $get('scope');

        return $value instanceof DiscountScope ? $value : DiscountScope::tryFrom((string) $value);
    }

    protected static function isPercent(Get $get): bool
    {
        $value = $get('type');

        return ($value instanceof DiscountType ? $value : DiscountType::tryFrom((string) $value)) === DiscountType::Percent;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->columns(2)
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->required()
                    ->maxLength(255)
                    ->placeholder('e.g. Keychain Fest')
                    ->columnSpanFull(),
                Forms\Components\ToggleButtons::make('type')
                    ->options(DiscountType::class)
                    ->default(DiscountType::Percent->value)
                    ->inline()
                    ->live()
                    ->required(),
                Forms\Components\TextInput::make('value')
                    ->numeric()
                    ->required()
                    ->minValue(1)
                    ->prefix(fn (Get $get) => static::isPercent($get) ? null : '₹')
                    ->suffix(fn (Get $get) => static::isPercent($get) ? '%' : null)
                    ->maxValue(fn (Get $get) => static::isPercent($get) ? 90 : null),
                Forms\Components\Select::make('scope')
                    ->label('Applies to')
                    ->options(DiscountScope::class)
                    ->default(DiscountScope::All->value)
                    ->selectablePlaceholder(false)
                    ->live()
                    ->afterStateUpdated(fn (Forms\Set $set) => $set('scope_ids', []))
                    ->required(),
                Forms\Components\Select::make('scope_ids')
                    ->label(fn (Get $get) => static::scope($get) === DiscountScope::Product ? 'Products' : 'Categories')
                    ->multiple()
                    ->searchable()
                    ->options(fn (Get $get) => static::scope($get) === DiscountScope::Product
                        ? Product::orderBy('name')->pluck('name', 'id')->all()
                        : Category::treeOptions())
                    ->hidden(fn (Get $get) => static::scope($get) === DiscountScope::All)
                    ->required(fn (Get $get) => static::scope($get) !== DiscountScope::All),
                Forms\Components\DateTimePicker::make('starts_at')->label('Starts')->native(false)->seconds(false),
                Forms\Components\DateTimePicker::make('ends_at')->label('Ends')->native(false)->seconds(false)->after('starts_at'),
                Forms\Components\TextInput::make('priority')
                    ->numeric()
                    ->default(0)
                    ->helperText('If two discounts match, the higher priority wins.'),
                Forms\Components\Toggle::make('is_active')->label('Active')->default(true)->inline(false),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->description(fn (AutoDiscount $record) => $record->scope?->getLabel()
                        .($record->scope_ids ? ' · '.count($record->scope_ids).' selected' : '')),
                Tables\Columns\TextColumn::make('value')
                    ->label('Discount')
                    ->formatStateUsing(fn (AutoDiscount $record) => $record->type === DiscountType::Percent
                        ? rtrim(rtrim((string) $record->value, '0'), '.').'% off'
                        : inr($record->value, false).' off')
                    ->badge()
                    ->color('primary'),
                Tables\Columns\TextColumn::make('window')
                    ->label('When')
                    ->state(fn (AutoDiscount $record) => match (true) {
                        $record->starts_at && $record->ends_at => $record->starts_at->format('j M').' – '.$record->ends_at->format('j M Y'),
                        (bool) $record->ends_at => 'Until '.$record->ends_at->format('j M Y'),
                        (bool) $record->starts_at => 'From '.$record->starts_at->format('j M Y'),
                        default => 'Always',
                    }),
                Tables\Columns\TextColumn::make('state')
                    ->label('Status')
                    ->state(fn (AutoDiscount $record) => ucfirst($record->state))
                    ->badge()
                    ->color(fn (AutoDiscount $record) => match ($record->state) {
                        'active' => 'success',
                        'scheduled' => 'info',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('priority')->sortable()->alignCenter()->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\ToggleColumn::make('is_active')->label('On'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->iconButton(),
                Tables\Actions\DeleteAction::make()->iconButton(),
            ])
            ->defaultSort('priority', 'desc')
            ->emptyStateIcon('heroicon-o-bolt')
            ->emptyStateHeading('No automatic discounts')
            ->emptyStateDescription('Run a sale on a whole category without any code, e.g. 10% off Keychains for Valentine’s week.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageAutoDiscounts::route('/'),
        ];
    }
}
