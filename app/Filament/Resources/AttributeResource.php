<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\RestrictedToArea;
use App\Filament\Resources\AttributeResource\Pages;
use App\Models\ProductAttribute;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontWeight;
use Filament\Tables;
use Filament\Tables\Table;

/** Size, Material, Gift box… used to build product variants. */
class AttributeResource extends Resource
{
    use RestrictedToArea;

    protected static string $area = 'catalog';

    protected static ?string $model = ProductAttribute::class;

    protected static ?string $modelLabel = 'attribute';

    protected static ?string $slug = 'attributes';

    protected static ?string $navigationIcon = 'heroicon-o-adjustments-horizontal';

    protected static ?string $navigationGroup = 'Catalog';

    protected static ?int $navigationSort = 4;

    public static function form(Form $form): Form
    {
        return $form
            ->columns(1)
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->required()
                    ->maxLength(255)
                    ->placeholder('e.g. Size'),
                Forms\Components\Repeater::make('values')
                    ->relationship()
                    ->orderColumn('sort_order')
                    ->simple(Forms\Components\TextInput::make('value')->required()->placeholder('e.g. 6×8'))
                    ->grid(2)
                    ->defaultItems(2)
                    ->addActionLabel('Add value'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('values'))
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->weight(FontWeight::SemiBold)
                    ->searchable(),
                Tables\Columns\TextColumn::make('values.value')
                    ->label('Values')
                    ->badge()
                    ->color('primary'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->iconButton()->modalWidth('lg'),
                Tables\Actions\DeleteAction::make()->iconButton(),
            ])
            ->emptyStateIcon('heroicon-o-adjustments-horizontal')
            ->emptyStateHeading('No attributes yet')
            ->emptyStateDescription('Create “Size” or “Gift box”, then use them to build variants on a product.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageAttributes::route('/'),
        ];
    }
}
