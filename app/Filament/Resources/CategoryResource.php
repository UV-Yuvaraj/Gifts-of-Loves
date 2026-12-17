<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\RestrictedToArea;
use App\Filament\Resources\CategoryResource\Pages;
use App\Filament\Resources\CategoryResource\RelationManagers;
use App\Models\Category;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontWeight;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class CategoryResource extends Resource
{
    use RestrictedToArea;

    protected static string $area = 'catalog';

    protected static ?string $model = Category::class;

    protected static ?string $navigationIcon = 'heroicon-o-squares-2x2';

    protected static ?string $activeNavigationIcon = 'heroicon-s-squares-2x2';

    protected static ?string $navigationGroup = 'Catalog';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Form $form): Form
    {
        return $form
            ->columns(['default' => 1, 'lg' => 3])
            ->schema([
                Forms\Components\Section::make('Category')
                    ->columnSpan(['lg' => 2])
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Get $get, Set $set, ?string $old, ?string $state, string $operation) {
                                if ($operation === 'create' || ($get('slug') ?? '') === Str::slug((string) $old)) {
                                    $set('slug', Str::slug((string) $state));
                                }
                            }),
                        Forms\Components\TextInput::make('slug')
                            ->label('Web address')
                            ->prefix('/category/')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->alphaDash(),
                        Forms\Components\Select::make('parent_id')
                            ->label('Inside')
                            ->placeholder('Top level')
                            ->options(fn (?Category $record) => collect(Category::treeOptions())->except($record?->id)->all())
                            ->searchable()
                            ->helperText('e.g. Photo Keychains sit inside Keychains.'),
                        Forms\Components\TextInput::make('sort_order')
                            ->label('Position')
                            ->numeric()
                            ->default(0),
                        Forms\Components\Textarea::make('description')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
                Forms\Components\Group::make()
                    ->columnSpan(['lg' => 1])
                    ->extraAttributes(['class' => 'gol-aside'])
                    ->schema([
                        Forms\Components\Section::make('Cover image')
                            ->schema([
                                Forms\Components\FileUpload::make('image')
                                    ->hiddenLabel()
                                    ->image()
                                    ->imageEditor()
                                    ->disk('public')
                                    ->directory('categories')
                                    ->visibility('public')
                                    ->maxSize(4096),
                                Forms\Components\Toggle::make('is_active')
                                    ->label('Visible in the shop')
                                    ->default(true),
                            ]),
                        Forms\Components\Section::make('Search engines')
                            ->collapsed()
                            ->schema([
                                Forms\Components\TextInput::make('seo_title')->maxLength(70),
                                Forms\Components\Textarea::make('seo_description')->rows(3)->maxLength(160),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['parent', 'children:id,parent_id'])->withCount('primaryProducts'))
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                Tables\Columns\ImageColumn::make('image')
                    ->label('')
                    ->disk('public')
                    ->circular()
                    ->size(44)
                    ->defaultImageUrl(asset('images/placeholder-gift.svg')),
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->weight(FontWeight::SemiBold)
                    ->description(fn (Category $record) => $record->parent ? 'in '.$record->parent->name : 'Top level'),
                Tables\Columns\TextColumn::make('slug')
                    ->label('Address')
                    ->prefix('/category/')
                    ->color('gray')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('products_total')
                    ->label('Products')
                    ->state(fn (Category $record) => static::productTotals()[$record->id] ?? 0)
                    ->description(fn (Category $record) => $record->children->isNotEmpty() && $record->primary_products_count !== (static::productTotals()[$record->id] ?? 0)
                        ? 'incl. sub-categories'
                        : null)
                    ->badge()
                    ->color(fn ($state) => $state ? 'primary' : 'gray')
                    ->icon('heroicon-m-eye')
                    ->tooltip('See the products')
                    ->url(fn (Category $record) => static::getUrl('edit', ['record' => $record]))
                    ->alignCenter(),
                Tables\Columns\ToggleColumn::make('is_active')
                    ->label('Visible'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('parent_id')
                    ->label('Inside')
                    ->relationship('parent', 'name'),
                Tables\Filters\TernaryFilter::make('is_active')->label('Visible'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->iconButton(),
                Tables\Actions\DeleteAction::make()->iconButton(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ])
            ->paginated([25, 50, 100]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\ProductsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCategories::route('/'),
            'create' => Pages\CreateCategory::route('/create'),
            'edit' => Pages\EditCategory::route('/{record}/edit'),
        ];
    }

    /**
     * Products per category, counting its direct sub-categories and extra-category listings,
     * worked out for the whole table in 4 queries (instead of 2+ per row).
     *
     * @return array<int, int>
     */
    public static function productTotals(): array
    {
        // Worked out once per request (the table asks for every row).
        static $memo = [null, []];
        if ($memo[0] === spl_object_id(request())) {
            return $memo[1];
        }

        $totals = (function () {
            $children = \Illuminate\Support\Facades\DB::table('categories')->pluck('parent_id', 'id')
                ->filter()->groupBy(fn ($parent) => $parent, preserveKeys: true)->map->keys();

            // product ids sitting directly in each category (primary or extra listing)
            $direct = [];
            foreach (\App\Models\Product::query()->whereNotNull('primary_category_id')->pluck('primary_category_id', 'id') as $product => $category) {
                $direct[$category][$product] = true;
            }
            foreach (\Illuminate\Support\Facades\DB::table('category_product')->get(['category_id', 'product_id']) as $row) {
                $direct[$row->category_id][$row->product_id] = true;
            }

            // Same rule as the Products tab: the category itself plus its direct sub-categories.
            return \Illuminate\Support\Facades\DB::table('categories')->pluck('id')
                ->mapWithKeys(function ($id) use ($children, $direct) {
                    $ids = $direct[$id] ?? [];
                    foreach ($children[$id] ?? [] as $child) {
                        $ids += $direct[$child] ?? [];
                    }

                    return [$id => count($ids)];
                })
                ->all();
        })();

        $memo = [spl_object_id(request()), $totals];

        return $totals;
    }
}
