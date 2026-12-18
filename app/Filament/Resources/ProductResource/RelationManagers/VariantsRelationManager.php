<?php

namespace App\Filament\Resources\ProductResource\RelationManagers;

use App\Models\AttributeValue;
use App\Models\ProductVariant;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\FontWeight;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Size 4×6 / 6×8, Gift box yes/no… each with its own price and stock. */
class VariantsRelationManager extends RelationManager
{
    protected static string $relationship = 'variants';

    protected static ?string $title = 'Variants';

    protected static ?string $icon = 'heroicon-o-squares-2x2';

    public function form(Form $form): Form
    {
        return $form
            ->columns(2)
            ->schema([
                Forms\Components\Select::make('attributeValues')
                    ->label('Options')
                    ->relationship('attributeValues', 'value', fn (Builder $query) => $query->with('attribute')->orderBy('attribute_id')->orderBy('sort_order'))
                    ->getOptionLabelFromRecordUsing(fn (AttributeValue $record) => $record->full_label)
                    ->multiple()
                    ->preload()
                    ->required()
                    ->helperText('Pick one value per attribute, e.g. “Size: 6×8” and “Gift box: With box”. Manage attributes under Catalog → Attributes.')
                    ->columnSpanFull(),
                Forms\Components\TextInput::make('sku')
                    ->label('SKU')
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),
                Forms\Components\TextInput::make('price')
                    ->numeric()
                    ->prefix('₹')
                    ->minValue(1)
                    ->required()
                    ->default(fn () => $this->getOwnerRecord()->price),
                Forms\Components\TextInput::make('compare_at_price')
                    ->label('MRP')
                    ->numeric()
                    ->prefix('₹')
                    ->gt('price')
                    ->validationMessages(['gt' => 'MRP must be higher than the price.']),
                Forms\Components\TextInput::make('stock_qty')
                    ->label('Units in stock')
                    ->integer()
                    ->minValue(0)
                    ->default(0)
                    ->required(),
                Forms\Components\Toggle::make('is_active')
                    ->label('Available')
                    ->default(true),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('attributeValues.attribute'))
            ->columns([
                Tables\Columns\TextColumn::make('label')
                    ->label('Variant')
                    ->weight(FontWeight::SemiBold)
                    ->description(fn (ProductVariant $record) => $record->sku ? 'SKU · '.$record->sku : null),
                Tables\Columns\TextColumn::make('price')
                    ->formatStateUsing(fn ($state) => inr($state))
                    ->description(fn (ProductVariant $record) => $record->compare_at_price ? 'MRP '.inr($record->compare_at_price) : null)
                    ->sortable(),
                Tables\Columns\TextColumn::make('stock_qty')
                    ->label('Stock')
                    ->badge()
                    ->color(fn ($state) => $state <= 0 ? 'danger' : ($state <= 5 ? 'warning' : 'success'))
                    ->sortable(),
                Tables\Columns\ToggleColumn::make('is_active')->label('Available'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()->label('Add variant')->icon('heroicon-m-plus'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->iconButton(),
                Tables\Actions\DeleteAction::make()->iconButton(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ])
            ->emptyStateIcon('heroicon-o-squares-2x2')
            ->emptyStateHeading('No variants')
            ->emptyStateDescription('Only needed if this gift comes in sizes, materials or a gift-box option.');
    }
}
