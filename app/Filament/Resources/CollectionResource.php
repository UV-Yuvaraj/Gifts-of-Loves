<?php

namespace App\Filament\Resources;

use App\Enums\CollectionType;
use App\Filament\Concerns\RestrictedToArea;
use App\Filament\Resources\CollectionResource\Pages;
use App\Models\Category;
use App\Models\ProductCollection;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontWeight;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

/** "Valentine's Day Edition", "Under ₹299", "Best sellers"… */
class CollectionResource extends Resource
{
    use RestrictedToArea;

    protected static string $area = 'catalog';

    protected static ?string $model = ProductCollection::class;

    protected static ?string $modelLabel = 'collection';

    protected static ?string $slug = 'collections';

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $activeNavigationIcon = 'heroicon-s-rectangle-stack';

    protected static ?string $navigationGroup = 'Catalog';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    protected static function isRule(Get $get): bool
    {
        $type = $get('type');

        return ($type instanceof CollectionType ? $type : CollectionType::tryFrom((string) $type)) === CollectionType::Rule;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->columns(['default' => 1, 'lg' => 3])
            ->schema([
                Forms\Components\Group::make()
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        Forms\Components\Section::make('Collection')
                            ->columns(2)
                            ->schema([
                                Forms\Components\TextInput::make('name')
                                    ->required()
                                    ->placeholder('e.g. Valentine’s Day Edition')
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (Get $get, Set $set, ?string $old, ?string $state, string $operation) {
                                        if ($operation === 'create' || ($get('slug') ?? '') === Str::slug((string) $old)) {
                                            $set('slug', Str::slug((string) $state));
                                        }
                                    }),
                                Forms\Components\TextInput::make('slug')
                                    ->label('Web address')
                                    ->prefix('/collection/')
                                    ->required()
                                    ->unique(ignoreRecord: true)
                                    ->alphaDash(),
                                Forms\Components\Textarea::make('description')->rows(2)->columnSpanFull(),
                                Forms\Components\ToggleButtons::make('type')
                                    ->label('How are products chosen?')
                                    ->options(CollectionType::class)
                                    ->icons([CollectionType::Manual->value => 'heroicon-m-hand-raised', CollectionType::Rule->value => 'heroicon-m-bolt'])
                                    ->default(CollectionType::Manual->value)
                                    ->inline()
                                    ->live()
                                    ->required()
                                    ->columnSpanFull(),
                            ]),

                        Forms\Components\Section::make('Hand-picked products')
                            ->hidden(fn (Get $get) => static::isRule($get))
                            ->schema([
                                Forms\Components\Select::make('products')
                                    ->hiddenLabel()
                                    ->relationship('products', 'name')
                                    ->multiple()
                                    ->searchable()
                                    ->preload(),
                            ]),

                        Forms\Components\Section::make('Rules')
                            ->description('Products matching ALL of these join automatically.')
                            ->visible(fn (Get $get) => static::isRule($get))
                            ->columns(2)
                            ->schema([
                                Forms\Components\TextInput::make('rules.price_lte')->label('Price up to')->numeric()->prefix('₹')->placeholder('e.g. 299'),
                                Forms\Components\TextInput::make('rules.price_gte')->label('Price from')->numeric()->prefix('₹'),
                                Forms\Components\Select::make('rules.category_ids')
                                    ->label('In categories')
                                    ->options(fn () => Category::treeOptions())
                                    ->multiple()
                                    ->columnSpanFull(),
                                Forms\Components\TextInput::make('rules.new_within_days')->label('Added in the last')->numeric()->suffix('days'),
                                Forms\Components\Group::make([
                                    Forms\Components\Toggle::make('rules.on_sale')->label('Only items on sale'),
                                    Forms\Components\Toggle::make('rules.featured')->label('Only featured items'),
                                ]),
                            ]),
                    ]),

                Forms\Components\Group::make()
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        Forms\Components\Section::make('Banner')
                            ->schema([
                                Forms\Components\FileUpload::make('banner_image')
                                    ->hiddenLabel()
                                    ->image()
                                    ->imageEditor()
                                    ->disk('public')
                                    ->directory('collections')
                                    ->visibility('public'),
                            ]),
                        Forms\Components\Section::make('When')
                            ->description('Leave empty to keep it running.')
                            ->schema([
                                Forms\Components\Toggle::make('is_active')->label('Active')->default(true),
                                Forms\Components\DateTimePicker::make('starts_at')->label('Starts')->native(false)->seconds(false),
                                Forms\Components\DateTimePicker::make('ends_at')->label('Ends')->native(false)->seconds(false)->after('starts_at'),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                Tables\Columns\ImageColumn::make('banner_image')
                    ->label('')
                    ->disk('public')
                    ->width(96)
                    ->height(48)
                    ->extraImgAttributes(['class' => 'rounded-lg object-cover'])
                    ->defaultImageUrl(asset('images/placeholder-gift.svg')),
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->weight(FontWeight::SemiBold)
                    ->description(fn (ProductCollection $record) => '/collection/'.$record->slug),
                Tables\Columns\TextColumn::make('type')
                    ->badge()
                    ->color(fn (ProductCollection $record) => $record->type === CollectionType::Rule ? 'gold' : 'gray'),
                Tables\Columns\TextColumn::make('products_total')
                    ->label('Products')
                    ->state(fn (ProductCollection $record) => $record->resolveProducts()->count())
                    ->badge()
                    ->color('primary')
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('schedule')
                    ->label('Running')
                    ->state(fn (ProductCollection $record) => match (true) {
                        ! $record->is_active => 'Off',
                        $record->starts_at?->isFuture() => 'Starts '.$record->starts_at->format('j M'),
                        $record->ends_at?->isPast() => 'Ended',
                        (bool) $record->ends_at => 'Until '.$record->ends_at->format('j M'),
                        default => 'Always',
                    })
                    ->badge()
                    ->color(fn (ProductCollection $record) => $record->isLive() ? 'success' : 'gray'),
                Tables\Columns\ToggleColumn::make('is_active')->label('Active'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->iconButton(),
                Tables\Actions\DeleteAction::make()->iconButton(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCollections::route('/'),
            'create' => Pages\CreateCollection::route('/create'),
            'edit' => Pages\EditCollection::route('/{record}/edit'),
        ];
    }
}
