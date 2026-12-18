<?php

namespace App\Filament\Resources;

use App\Enums\CollectionType;
use App\Enums\CouponAppliesTo;
use App\Enums\ProductStatus;
use App\Filament\Concerns\RestrictedToArea;
use App\Filament\Resources\CollectionResource\Pages;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\ProductCollection;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontWeight;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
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
                                    ->maxLength(255)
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
                            ->icon('heroicon-o-hand-raised')
                            ->description('Pick gifts, then give each one an extra % off inside this collection. Drag rows to set the order customers see.')
                            ->hidden(fn (Get $get) => static::isRule($get))
                            ->headerActions([
                                Forms\Components\Actions\Action::make('addCategory')
                                    ->label('Add a category')
                                    ->icon('heroicon-m-squares-plus')
                                    ->link()
                                    ->modalWidth('md')
                                    ->modalHeading('Add every product from a category')
                                    ->modalSubmitActionLabel('Add them')
                                    ->form([
                                        Forms\Components\Select::make('category_id')
                                            ->label('Category')
                                            ->options(fn () => Category::treeOptions())
                                            ->searchable()
                                            ->required(),
                                        Forms\Components\Toggle::make('only_live')->label('Only live products')->default(true),
                                    ])
                                    ->action(function (array $data, Get $get, Set $set) {
                                        $ids = Product::query()
                                            ->where(fn (Builder $query) => $query
                                                ->where('primary_category_id', $data['category_id'])
                                                ->orWhereHas('categories', fn (Builder $query) => $query->where('categories.id', $data['category_id'])))
                                            ->when($data['only_live'] ?? false, fn (Builder $query) => $query->where('status', ProductStatus::Active))
                                            ->pluck('id')
                                            ->map(fn ($id) => (string) $id);

                                        $all = collect($get('products') ?? [])->map(fn ($id) => (string) $id)->merge($ids)->unique()->values()->all();
                                        $set('products', $all);
                                        static::syncPricingRows($all, $get, $set);
                                    }),
                                Forms\Components\Actions\Action::make('discountAll')
                                    ->label('Apply % to all')
                                    ->icon('heroicon-m-receipt-percent')
                                    ->link()
                                    ->modalWidth('sm')
                                    ->modalHeading('Same discount for every product')
                                    ->modalSubmitActionLabel('Apply')
                                    ->visible(fn (Get $get) => filled($get('products')))
                                    ->form([
                                        Forms\Components\TextInput::make('percent')
                                            ->label('Extra % off')
                                            ->numeric()
                                            ->minValue(0)
                                            ->maxValue(90)
                                            ->step(0.5)
                                            ->suffix('%')
                                            ->default(2)
                                            ->required(),
                                    ])
                                    ->action(function (array $data, Get $get, Set $set) {
                                        $set('pricing', collect($get('pricing') ?? [])
                                            ->map(fn (array $row) => [...$row, 'discount_percent' => (float) $data['percent']])
                                            ->all());
                                    }),
                                Forms\Components\Actions\Action::make('clearProducts')
                                    ->label('Clear')
                                    ->icon('heroicon-m-x-mark')
                                    ->color('gray')
                                    ->link()
                                    ->requiresConfirmation()
                                    ->modalHeading('Remove every product from this collection?')
                                    ->visible(fn (Get $get) => filled($get('products')))
                                    ->action(function (Set $set) {
                                        $set('products', []);
                                        $set('pricing', []);
                                    }),
                            ])
                            ->schema([
                                // Which gifts (chips with thumbnails). Saved together with the pricing rows below.
                                Forms\Components\Select::make('products')
                                    ->hiddenLabel()
                                    ->placeholder('Search gifts by name or SKU to add…')
                                    ->multiple()
                                    ->searchable()
                                    ->allowHtml()
                                    ->getSearchResultsUsing(fn (string $search) => Product::query()
                                        ->with('primaryImage')
                                        ->where(fn (Builder $query) => $query->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%"))
                                        ->orderBy('name')
                                        ->limit(30)
                                        ->get()
                                        ->mapWithKeys(fn (Product $product) => [$product->id => static::productOption($product)])
                                        ->all())
                                    ->getOptionLabelsUsing(fn (array $values) => Product::query()
                                        ->with('primaryImage')
                                        ->whereKey($values)
                                        ->get()
                                        ->mapWithKeys(fn (Product $product) => [$product->id => static::productOption($product)])
                                        ->all())
                                    ->options(fn () => Product::query()->with('primaryImage')->orderBy('name')->limit(40)->get()
                                        ->mapWithKeys(fn (Product $product) => [$product->id => static::productOption($product)])
                                        ->all())
                                    ->live()
                                    ->afterStateUpdated(fn (?array $state, Get $get, Set $set) => static::syncPricingRows($state ?? [], $get, $set))
                                    ->loadStateFromRelationshipsUsing(fn (Forms\Components\Select $component, ProductCollection $record) => $component->state(
                                        $record->products()->pluck('products.id')->map(fn ($id) => (string) $id)->all()
                                    ))
                                    ->dehydrated(false),

                                // One row per gift: MRP and selling price (read-only), the collection %, the collection price.
                                Forms\Components\Repeater::make('pricing')
                                    ->hiddenLabel()
                                    ->addable(false)
                                    ->deletable(false)
                                    ->reorderable()
                                    ->reorderableWithDragAndDrop()
                                    ->extraAttributes(['class' => 'gol-pricing'])
                                    ->columns(['default' => 2, 'md' => 12])
                                    ->visible(fn (Get $get) => filled($get('products')))
                                    ->schema([
                                        Forms\Components\Hidden::make('product_id'),
                                        Forms\Components\Placeholder::make('gift')
                                            ->hiddenLabel()
                                            ->content(fn (Get $get) => static::productCell(static::pricingProduct($get)))
                                            ->columnSpan(['default' => 2, 'md' => 4]),
                                        Forms\Components\Placeholder::make('mrp')
                                            ->label('MRP')
                                            ->content(fn (Get $get) => ($product = static::pricingProduct($get))
                                                ? inr($product->compare_at_price ?: $product->price)
                                                : '—')
                                            ->columnSpan(['default' => 1, 'md' => 2]),
                                        Forms\Components\Placeholder::make('selling')
                                            ->label('Selling price')
                                            ->content(fn (Get $get) => ($product = static::pricingProduct($get)) ? inr($product->price) : '—')
                                            ->columnSpan(['default' => 1, 'md' => 2]),
                                        Forms\Components\TextInput::make('discount_percent')
                                            ->label('Extra % off')
                                            ->numeric()
                                            ->minValue(0)
                                            ->maxValue(90)
                                            ->step(0.5)
                                            ->suffix('%')
                                            ->default(0)
                                            ->live(debounce: 500)
                                            ->columnSpan(['default' => 1, 'md' => 2]),
                                        Forms\Components\Placeholder::make('final')
                                            ->label('Collection price')
                                            ->content(fn (Get $get) => static::finalCell(static::pricingProduct($get), (float) $get('discount_percent')))
                                            ->columnSpan(['default' => 1, 'md' => 2]),
                                    ])
                                    ->loadStateFromRelationshipsUsing(fn (Forms\Components\Repeater $component, ProductCollection $record) => $component->state(
                                        $record->products()->with('primaryImage')->get()
                                            ->each(fn (Product $product) => static::$productCache[$product->id] = $product)
                                            ->mapWithKeys(fn (Product $product) => [
                                            (string) Str::uuid() => [
                                                'product_id' => (string) $product->id,
                                                'discount_percent' => (float) $product->pivot->discount_percent,
                                            ],
                                        ])->all()
                                    ))
                                    // Replace every row in two queries; sync() would run one UPDATE per gift.
                                    ->saveRelationshipsUsing(fn (ProductCollection $record, ?array $state) => DB::transaction(function () use ($record, $state) {
                                        $record->products()->detach();
                                        $record->products()->attach(
                                            collect($state ?? [])->values()->mapWithKeys(fn (array $row, int $i) => [
                                                (int) $row['product_id'] => [
                                                    'sort_order' => $i,
                                                    'discount_percent' => min(max((float) ($row['discount_percent'] ?? 0), 0), 90),
                                                ],
                                            ])->all()
                                        );
                                    }))
                                    ->dehydrated(false),

                                Forms\Components\Placeholder::make('totals')
                                    ->hiddenLabel()
                                    ->content(fn (Get $get) => static::totals($get('pricing') ?? []))
                                    ->visible(fn (Get $get) => filled($get('products'))),
                            ]),

                        Forms\Components\Section::make('Rules')
                            ->icon('heroicon-o-bolt')
                            ->description('Products matching ALL of these join automatically, and leave when they stop matching.')
                            ->visible(fn (Get $get) => static::isRule($get))
                            ->columns(2)
                            ->schema([
                                Forms\Components\TextInput::make('rules.price_lte')->label('Price up to')->numeric()->minValue(0)->prefix('₹')->placeholder('e.g. 299')->live(onBlur: true),
                                Forms\Components\TextInput::make('rules.price_gte')->label('Price from')->numeric()->minValue(0)->prefix('₹')->live(onBlur: true),
                                Forms\Components\Select::make('rules.category_ids')
                                    ->label('In categories')
                                    ->options(fn () => Category::treeOptions())
                                    ->multiple()
                                    ->live()
                                    ->columnSpanFull(),
                                Forms\Components\TextInput::make('rules.new_within_days')->label('Added in the last')->integer()->minValue(1)->suffix('days')->live(onBlur: true),
                                Forms\Components\Group::make([
                                    Forms\Components\Toggle::make('rules.on_sale')->label('Only items on sale')->live(),
                                    Forms\Components\Toggle::make('rules.featured')->label('Only featured items')->live(),
                                ]),
                                Forms\Components\TextInput::make('discount_percent')
                                    ->label('Extra % off every product in this collection')
                                    ->helperText('0 = sell at the normal price.')
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(90)
                                    ->step(0.5)
                                    ->suffix('%')
                                    ->default(0)
                                    ->live(debounce: 500)
                                    ->columnSpanFull(),
                                Forms\Components\Placeholder::make('rule_preview')
                                    ->hiddenLabel()
                                    ->columnSpanFull()
                                    ->content(function (Get $get) {
                                        $collection = new ProductCollection;
                                        $collection->type = CollectionType::Rule;
                                        $collection->rules = $get('rules') ?? [];

                                        return static::preview($collection->resolveProducts(), 'rule', (float) $get('discount_percent'));
                                    }),
                            ]),
                    ]),

                Forms\Components\Group::make()
                    ->columnSpan(['lg' => 1])
                    ->extraAttributes(['class' => 'gol-aside'])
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
                        Forms\Components\Section::make('Coupons')
                            ->icon('heroicon-o-ticket')
                            ->description('Coupons that work only on this collection’s gifts, on top of the collection price.')
                            ->schema([
                                Forms\Components\Select::make('coupons')
                                    ->hiddenLabel()
                                    ->relationship('coupons', 'code', fn (Builder $query) => $query->whereIn('applies_to', [CouponAppliesTo::All->value, CouponAppliesTo::Collections->value]))
                                    ->getOptionLabelFromRecordUsing(fn (Coupon $record) => "{$record->code} · {$record->summary}")
                                    ->multiple()
                                    ->preload()
                                    ->searchable()
                                    ->placeholder('Pick coupons…')
                                    ->helperText('A coupon linked here works only on collections it is linked to (its “Which products” becomes “Specific collections”).')
                                    ->saveRelationshipsUsing(function (ProductCollection $record, ?array $state) {
                                        $record->coupons()->sync($state ?? []);

                                        Coupon::query()
                                            ->whereKey($state ?? [])
                                            ->where('applies_to', CouponAppliesTo::All->value)
                                            ->update(['applies_to' => CouponAppliesTo::Collections->value]);
                                    })
                                    ->hintAction(
                                        Forms\Components\Actions\Action::make('newCoupon')
                                            ->label('New coupon')
                                            ->icon('heroicon-m-plus')
                                            ->url(fn () => CouponResource::getUrl('create'), shouldOpenInNewTab: true),
                                    ),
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

    /** A product as a search option: thumbnail, name, price and stock. */
    public static function productOption(Product $product): string
    {
        $image = $product->primaryImage?->path
            ? Storage::disk('public')->url($product->primaryImage->path)
            : asset('images/placeholder-gift.svg');

        return '<span class="gol-opt">'
            .'<img src="'.e($image).'" alt="" loading="lazy" decoding="async">'
            .'<span class="gol-opt-text"><span class="gol-opt-name">'.e($product->name).'</span>'
            .'<span class="gol-opt-meta">'.e(inr($product->price)).' · '.e($product->stockLabel())
            .($product->status !== ProductStatus::Active ? ' · '.e($product->status->getLabel()) : '')
            .'</span></span></span>';
    }

    public static function preview(Builder $query, string $mode, float $discount = 0): HtmlString
    {
        $total = (clone $query)->count();
        $products = $query->with('primaryImage')->orderBy('name')->limit(24)->get();

        return new HtmlString(view('filament.components.collection-products', compact('products', 'total', 'mode', 'discount'))->render());
    }

    /** @var array<int, Product|null> products already loaded in this request */
    protected static array $productCache = [];

    public static function product(mixed $id): ?Product
    {
        if (blank($id)) {
            return null;
        }

        if (! array_key_exists((int) $id, static::$productCache)) {
            static::primeProducts([$id]);
        }

        return static::$productCache[(int) $id];
    }

    /** Load these products in one query, skipping any already loaded in this request. */
    public static function primeProducts(iterable $ids): void
    {
        $missing = collect($ids)->map(fn ($id) => (int) $id)->filter()->unique()
            ->reject(fn (int $id) => array_key_exists($id, static::$productCache));

        if ($missing->isEmpty()) {
            return;
        }

        $found = Product::with('primaryImage')->findMany($missing->all())->keyBy('id');

        foreach ($missing as $id) {
            static::$productCache[$id] = $found->get($id);
        }
    }

    /** The product of one pricing row. The first row asked loads every row's product at once. */
    public static function pricingProduct(Get $get): ?Product
    {
        static::primeProducts(collect($get('../../pricing') ?? [])->pluck('product_id'));

        return static::product($get('product_id'));
    }

    /** Keep one pricing row per picked product: existing rows keep their % and order, new ones are added at the end. */
    public static function syncPricingRows(array $ids, Get $get, Set $set): void
    {
        $ids = collect($ids)->map(fn ($id) => (string) $id)->values();
        $rows = collect($get('pricing') ?? [])->filter(fn (array $row) => $ids->contains((string) $row['product_id']));
        $have = $rows->pluck('product_id')->map(fn ($id) => (string) $id);

        foreach ($ids->diff($have) as $id) {
            $rows->put((string) Str::uuid(), ['product_id' => $id, 'discount_percent' => 0]);
        }

        $set('pricing', $rows->all());
    }

    public static function productCell(?Product $product): HtmlString
    {
        if (! $product) {
            return new HtmlString('');
        }

        $image = $product->primaryImage?->path
            ? Storage::disk('public')->url($product->primaryImage->path)
            : asset('images/placeholder-gift.svg');

        return new HtmlString(
            '<span class="gol-price-gift">'
            .'<img src="'.e($image).'" alt="" loading="lazy" decoding="async">'
            .'<span class="min-w-0"><a href="'.e(ProductResource::getUrl('edit', ['record' => $product])).'" target="_blank" class="gol-price-gift-name">'.e($product->name).'</a>'
            .'<span class="gol-price-gift-meta">'.e($product->stockLabel())
            .($product->status !== ProductStatus::Active ? ' · <b>'.e($product->status->getLabel()).'</b>' : '')
            .'</span></span></span>'
        );
    }

    public static function finalCell(?Product $product, float $percent): HtmlString
    {
        if (! $product) {
            return new HtmlString('—');
        }

        $final = ProductCollection::priceAfter((float) $product->price, $percent);
        $mrp = (float) ($product->compare_at_price ?: $product->price);
        $offMrp = $mrp > 0 ? (int) round((1 - $final / $mrp) * 100) : 0;

        return new HtmlString(
            '<span class="gol-price-final">'.e(inr($final))
            .($percent > 0 ? ' <s>'.e(inr($product->price)).'</s>' : '')
            .'</span>'
            .($offMrp > 0 ? '<span class="gol-price-off">'.$offMrp.'% below MRP</span>' : '')
        );
    }

    public static function totals(array $rows): HtmlString
    {
        $mrp = $selling = $final = 0;
        $count = 0;
        static::primeProducts(collect($rows)->pluck('product_id'));

        foreach ($rows as $row) {
            if (! $product = static::product($row['product_id'] ?? null)) {
                continue;
            }

            $count++;
            $mrp += (float) ($product->compare_at_price ?: $product->price);
            $selling += (float) $product->price;
            $final += ProductCollection::priceAfter((float) $product->price, (float) ($row['discount_percent'] ?? 0));
        }

        return new HtmlString(view('filament.components.collection-totals', compact('mrp', 'selling', 'final', 'count'))->render());
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount('products'))
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                Tables\Columns\ImageColumn::make('banner_image')
                    ->label('')
                    ->disk('public')
                    ->width(96)
                    ->height(48)
                    ->extraImgAttributes(['class' => 'rounded-lg object-cover'], merge: true)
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
                    ->state(fn (ProductCollection $record) => $record->type === CollectionType::Rule
                        ? $record->resolveProducts()->count() // each rule is its own query
                        : $record->products_count)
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
