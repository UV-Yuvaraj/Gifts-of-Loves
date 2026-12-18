<?php

namespace App\Filament\Resources;

use App\Enums\ShippingRuleType;
use App\Filament\Concerns\RestrictedToArea;
use App\Filament\Resources\ShippingRuleResource\Pages;
use App\Models\ShippingRule;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontWeight;
use Filament\Tables;
use Filament\Tables\Table;

class ShippingRuleResource extends Resource
{
    use RestrictedToArea;

    protected static string $area = 'promotions';

    protected static ?string $model = ShippingRule::class;

    protected static ?string $navigationLabel = 'Shipping charges';

    protected static ?string $modelLabel = 'shipping rule';

    protected static ?string $navigationIcon = 'heroicon-o-truck';

    protected static ?string $activeNavigationIcon = 'heroicon-s-truck';

    protected static ?string $navigationGroup = 'Promotions';

    protected static ?int $navigationSort = 3;

    protected static function ruleType(Get $get): ?ShippingRuleType
    {
        $value = $get('type');

        return $value instanceof ShippingRuleType ? $value : ShippingRuleType::tryFrom((string) $value);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->columns(2)
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->required()
                    ->maxLength(255)
                    ->placeholder('e.g. Free shipping above ₹999')
                    ->columnSpanFull(),
                Forms\Components\Radio::make('type')
                    ->options(ShippingRuleType::class)
                    ->default(ShippingRuleType::Flat->value)
                    ->live()
                    ->required()
                    ->columnSpanFull(),
                Forms\Components\TextInput::make('amount')
                    ->label('Charge')
                    ->numeric()
                    ->minValue(0)
                    ->prefix('₹')
                    ->default(0)
                    ->hidden(fn (Get $get) => static::ruleType($get) === ShippingRuleType::FreeAbove),
                Forms\Components\TextInput::make('threshold')
                    ->label('Free when order is at least')
                    ->numeric()
                    ->minValue(0)
                    ->prefix('₹')
                    ->visible(fn (Get $get) => static::ruleType($get) === ShippingRuleType::FreeAbove)
                    ->required(fn (Get $get) => static::ruleType($get) === ShippingRuleType::FreeAbove),
                Forms\Components\TagsInput::make('pincode_prefixes')
                    ->label('Pincodes starting with')
                    ->placeholder('e.g. 600, 641')
                    ->helperText('Press Enter after each prefix.')
                    ->nestedRecursiveRules(['regex:/^[1-9][0-9]{0,5}$/'])
                    ->validationMessages(['regex' => 'Each prefix is 1 to 6 digits and can\'t start with 0.'])
                    ->visible(fn (Get $get) => static::ruleType($get) === ShippingRuleType::Zone)
                    ->columnSpanFull(),
                Forms\Components\Toggle::make('is_active')->label('Active')->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                Tables\Columns\TextColumn::make('name')->weight(FontWeight::SemiBold),
                Tables\Columns\TextColumn::make('type')->badge()->color('sky'),
                Tables\Columns\TextColumn::make('details')
                    ->label('Rule')
                    ->state(fn (ShippingRule $record) => match ($record->type) {
                        ShippingRuleType::Flat => inr($record->amount, false).' on every order',
                        ShippingRuleType::FreeAbove => 'Free from '.inr($record->threshold, false),
                        ShippingRuleType::Zone => inr($record->amount, false).' for '.implode(', ', $record->pincode_prefixes ?? []).'…',
                        default => '',
                    }),
                Tables\Columns\ToggleColumn::make('is_active')->label('On'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->iconButton(),
                Tables\Actions\DeleteAction::make()->iconButton(),
            ])
            ->emptyStateIcon('heroicon-o-truck')
            ->emptyStateHeading('No shipping rules')
            ->emptyStateDescription('Add a flat charge and a “free above ₹999” rule to get started.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageShippingRules::route('/'),
        ];
    }
}
