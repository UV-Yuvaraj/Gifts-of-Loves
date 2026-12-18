<?php

namespace App\Filament\Resources;

use App\Enums\FieldType;
use App\Enums\ProductStatus;
use App\Filament\Concerns\RestrictedToArea;
use App\Filament\Resources\ProductResource\Pages;
use App\Filament\Resources\ProductResource\RelationManagers;
use App\Models\Category;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontWeight;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class ProductResource extends Resource
{
    use RestrictedToArea;

    protected static string $area = 'catalog';

    protected static ?string $model = Product::class;

    protected static ?string $navigationIcon = 'heroicon-o-gift';

    protected static ?string $activeNavigationIcon = 'heroicon-s-gift';

    protected static ?string $navigationGroup = 'Catalog';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'sku'];
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return ['Price' => inr($record->price), 'Stock' => $record->stockLabel()];
    }

    // ── Form ─────────────────────────────────────────────────────

    public static function form(Form $form): Form
    {
        return $form
            ->columns(['default' => 1, 'lg' => 3])
            ->schema([
                Forms\Components\Group::make()
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        Forms\Components\Section::make('The gift')
                            ->description('Name and story: what customers read first.')
                            ->icon('heroicon-o-sparkles')
                            ->columns(2)
                            ->schema([
                                Forms\Components\TextInput::make('name')
                                    ->required()
                                    ->maxLength(255)
                                    ->placeholder('e.g. Wooden Name Keychain')
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (Get $get, Set $set, ?string $old, ?string $state, string $operation) {
                                        if ($operation === 'create' || ($get('slug') ?? '') === Str::slug((string) $old)) {
                                            $set('slug', Str::slug((string) $state));
                                        }
                                    }),
                                Forms\Components\TextInput::make('slug')
                                    ->label('Web address')
                                    ->prefix('/product/')
                                    ->required()
                                    ->maxLength(255)
                                    ->unique(ignoreRecord: true)
                                    ->alphaDash(),
                                Forms\Components\Textarea::make('short_description')
                                    ->label('Short description')
                                    ->helperText('One or two lines shown under the price.')
                                    ->rows(2)
                                    ->maxLength(500)
                                    ->columnSpanFull(),
                                Forms\Components\RichEditor::make('description')
                                    ->label('Full description')
                                    ->toolbarButtons(['bold', 'italic', 'underline', 'bulletList', 'orderedList', 'h2', 'h3', 'link', 'blockquote', 'undo', 'redo'])
                                    ->placeholder('Materials, size, how it’s made, care instructions…')
                                    ->columnSpanFull(),
                            ]),

                        Forms\Components\Section::make('Photos')
                            ->description('Drag to reorder. The cover photo leads everywhere. WebP copies (300/800/1600 px) are made automatically.')
                            ->icon('heroicon-o-photo')
                            ->schema([
                                Forms\Components\Repeater::make('images')
                                    ->relationship()
                                    ->orderColumn('sort_order')
                                    ->hiddenLabel()
                                    ->grid(['default' => 1, 'sm' => 2, 'xl' => 3])
                                    ->defaultItems(0)
                                    ->reorderableWithDragAndDrop()
                                    ->addActionLabel('Add a photo')
                                    ->schema([
                                        Forms\Components\FileUpload::make('path')
                                            ->hiddenLabel()
                                            ->image()
                                            ->imageEditor()
                                            ->imageEditorAspectRatios([null, '1:1', '4:5', '4:3'])
                                            ->disk('public')
                                            ->directory('products')
                                            ->visibility('public')
                                            ->maxSize(8192)
                                            ->imagePreviewHeight('180')
                                            ->required(),
                                        Forms\Components\TextInput::make('alt')
                                            ->hiddenLabel()
                                            ->placeholder('Describe the photo (SEO & accessibility)'),
                                        Forms\Components\Toggle::make('is_primary')
                                            ->label('Cover photo'),
                                    ]),
                            ]),

                        Forms\Components\Section::make('Pricing')
                            ->description('Set an MRP above the price to show a sale (₹̶4̶9̶9̶ ₹349).')
                            ->icon('heroicon-o-currency-rupee')
                            ->columns(['default' => 2, 'md' => 4])
                            ->schema([
                                Forms\Components\TextInput::make('price')
                                    ->label('Selling price')
                                    ->numeric()
                                    ->prefix('₹')
                                    ->minValue(1)
                                    ->required()
                                    ->live(onBlur: true),
                                Forms\Components\TextInput::make('compare_at_price')
                                    ->label('MRP')
                                    ->numeric()
                                    ->prefix('₹')
                                    ->minValue(0)
                                    ->gt('price')
                                    ->validationMessages(['gt' => 'MRP must be higher than the selling price.'])
                                    ->live(onBlur: true),
                                Forms\Components\TextInput::make('cost_price')
                                    ->label('Your cost')
                                    ->numeric()
                                    ->prefix('₹')
                                    ->minValue(0)
                                    ->hint('Private')
                                    ->live(onBlur: true),
                                Forms\Components\Select::make('gst_rate')
                                    ->label('GST')
                                    ->options(['0' => '0%', '5' => '5%', '12' => '12%', '18' => '18%', '28' => '28%'])
                                    ->default('12')
                                    ->selectablePlaceholder(false)
                                    ->required(),
                                Forms\Components\Placeholder::make('pricing_summary')
                                    ->hiddenLabel()
                                    ->columnSpanFull()
                                    ->content(fn (Get $get) => static::pricingSummary($get)),
                            ]),

                        Forms\Components\Section::make('Personalization')
                            ->description('What the customer types or uploads on the product page: our superpower.')
                            ->icon('heroicon-o-pencil-square')
                            ->schema([
                                Forms\Components\Repeater::make('personalizationFields')
                                    ->relationship()
                                    ->orderColumn('sort_order')
                                    ->hiddenLabel()
                                    ->defaultItems(0)
                                    ->collapsible()
                                    ->cloneable()
                                    ->addActionLabel('Add a personalization field')
                                    ->itemLabel(fn (array $state): string => filled($state['label'] ?? null)
                                        ? $state['label'].' · '.(static::fieldType($state['type'] ?? null)?->getLabel() ?? '')
                                        : 'New field')
                                    ->columns(['default' => 2, 'md' => 4])
                                    ->schema([
                                        Forms\Components\TextInput::make('label')
                                            ->required()
                                            ->placeholder('e.g. Name on keychain')
                                            ->columnSpan(2),
                                        Forms\Components\Select::make('type')
                                            ->options(FieldType::class)
                                            ->default(FieldType::Text->value)
                                            ->selectablePlaceholder(false)
                                            ->required()
                                            ->live(),
                                        Forms\Components\Toggle::make('is_required')
                                            ->label('Required')
                                            ->default(true)
                                            ->inline(false),
                                        Forms\Components\TextInput::make('help_text')
                                            ->placeholder('Small hint shown under the field')
                                            ->columnSpan(2),
                                        Forms\Components\TextInput::make('max_length')
                                            ->label('Max letters')
                                            ->numeric()
                                            ->minValue(1)
                                            ->visible(fn (Get $get) => in_array(static::fieldType($get('type')), [FieldType::Text, FieldType::Textarea], true)),
                                        Forms\Components\TextInput::make('min_files')
                                            ->label('Min photos')
                                            ->numeric()
                                            ->minValue(0)
                                            ->maxValue(10)
                                            ->default(1)
                                            ->visible(fn (Get $get) => static::fieldType($get('type')) === FieldType::Photo),
                                        Forms\Components\TextInput::make('max_files')
                                            ->label('Max photos')
                                            ->numeric()
                                            ->minValue(1)
                                            ->maxValue(10)
                                            ->default(1)
                                            ->visible(fn (Get $get) => static::fieldType($get('type')) === FieldType::Photo),
                                        Forms\Components\Repeater::make('options')
                                            ->label('Choices')
                                            ->columns(2)
                                            ->columnSpanFull()
                                            ->defaultItems(2)
                                            ->addActionLabel('Add choice')
                                            ->visible(fn (Get $get) => static::fieldType($get('type')) === FieldType::Select)
                                            ->schema([
                                                Forms\Components\TextInput::make('label')->required()->placeholder('e.g. Cursive'),
                                                Forms\Components\TextInput::make('extra_price')->label('Extra price')->numeric()->prefix('+ ₹')->default(0),
                                            ]),
                                    ]),
                            ]),
                    ]),

                Forms\Components\Group::make()
                    ->columnSpan(['lg' => 1])
                    ->extraAttributes(['class' => 'gol-aside'])
                    ->schema([
                        Forms\Components\Section::make('Shop preview')
                            ->icon('heroicon-o-eye')
                            ->schema([
                                Forms\Components\Placeholder::make('preview')
                                    ->hiddenLabel()
                                    ->content(fn (Get $get, ?Product $record) => view('filament.components.product-preview', [
                                        'name' => $get('name'),
                                        'price' => $get('price'),
                                        'mrp' => $get('compare_at_price'),
                                        'image' => $record?->primaryImage?->url,
                                        'category' => ($id = $get('primary_category_id')) ? Category::find($id)?->name : null,
                                        'madeToOrder' => (bool) $get('is_made_to_order'),
                                        'days' => $get('production_days'),
                                        'personalized' => count($get('personalizationFields') ?? []) > 0,
                                    ])),
                            ]),

                        Forms\Components\Section::make('Visibility')
                            ->icon('heroicon-o-signal')
                            ->schema([
                                Forms\Components\ToggleButtons::make('status')
                                    ->hiddenLabel()
                                    ->options(ProductStatus::class)
                                    ->default(ProductStatus::Draft->value)
                                    ->inline()
                                    ->required(),
                                Forms\Components\Toggle::make('is_featured')
                                    ->label('Feature on the home page')
                                    ->onIcon('heroicon-m-star'),
                            ]),

                        Forms\Components\Section::make('Organise')
                            ->icon('heroicon-o-rectangle-stack')
                            ->schema([
                                Forms\Components\Select::make('primary_category_id')
                                    ->label('Main category')
                                    ->options(fn () => Category::treeOptions())
                                    ->default(fn () => Category::whereKey(request()->integer('category'))->value('id'))
                                    ->searchable()
                                    ->required()
                                    ->live(),
                                Forms\Components\Select::make('categories')
                                    ->label('Also show in')
                                    ->relationship('categories', 'name')
                                    ->multiple()
                                    ->preload(),
                                Forms\Components\Select::make('collections')
                                    ->relationship('collections', 'name')
                                    ->multiple()
                                    ->preload()
                                    ->helperText('e.g. Valentine’s Day Edition'),
                                Forms\Components\Select::make('tags')
                                    ->relationship('tags', 'name')
                                    ->multiple()
                                    ->preload()
                                    ->createOptionForm([
                                        Forms\Components\TextInput::make('name')->required()->maxLength(60),
                                    ]),
                                Forms\Components\TextInput::make('sku')
                                    ->label('SKU')
                                    ->maxLength(64)
                                    ->unique(ignoreRecord: true),
                            ]),

                        Forms\Components\Section::make('Stock')
                            ->icon('heroicon-o-archive-box')
                            ->schema([
                                Forms\Components\Toggle::make('is_made_to_order')
                                    ->label('Made to order')
                                    ->helperText('No stock limit. Shows “Ready in X days”.')
                                    ->live(),
                                Forms\Components\TextInput::make('production_days')
                                    ->label('Ready in')
                                    ->numeric()
                                    ->minValue(1)
                                    ->suffix('days')
                                    ->default(3)
                                    ->visible(fn (Get $get) => (bool) $get('is_made_to_order')),
                                Forms\Components\Toggle::make('track_stock')
                                    ->label('Track stock')
                                    ->default(true)
                                    ->live()
                                    ->hidden(fn (Get $get) => (bool) $get('is_made_to_order')),
                                Forms\Components\TextInput::make('stock_qty')
                                    ->label('Units in stock')
                                    ->integer()
                                    ->minValue(0)
                                    ->default(0)
                                    ->visible(fn (Get $get) => ! $get('is_made_to_order') && $get('track_stock')),
                                Forms\Components\Toggle::make('allow_cod')
                                    ->label('Allow Cash on Delivery')
                                    ->helperText(fn (Get $get) => count($get('personalizationFields') ?? []) > 0
                                        ? 'Not available: this gift is personalized.'
                                        : 'Off by default. Prepaid is safer.')
                                    ->disabled(fn (Get $get) => count($get('personalizationFields') ?? []) > 0),
                            ]),

                        Forms\Components\Section::make('Open-box delivery')
                            ->icon('heroicon-o-cube-transparent')
                            ->description('The rider opens the parcel at the door so the customer can check the gift before accepting it.')
                            ->schema([
                                Forms\Components\Toggle::make('open_box_allowed')
                                    ->label('Can be opened at the door')
                                    ->helperText(fn () => \App\Models\Setting::get('open_box_enabled') == '1'
                                        ? 'Leave off for sealed, fragile or perishable gifts (cakes, hampers, flowers).'
                                        : 'Open-box is switched off for the whole store in Settings › Delivery.')
                                    ->live(),
                                Forms\Components\TextInput::make('open_box_fee')
                                    ->label('Open-box fee')
                                    ->numeric()
                                    ->minValue(0)
                                    ->prefix('₹')
                                    ->placeholder(fn () => (string) (float) \App\Models\Setting::get('open_box_fee', 0))
                                    ->helperText('Empty = the store fee from Settings. 0 = free.')
                                    ->visible(fn (Get $get) => (bool) $get('open_box_allowed')),
                            ]),

                        Forms\Components\Section::make('Shipping')
                            ->icon('heroicon-o-truck')
                            ->collapsed()
                            ->columns(3)
                            ->schema([
                                Forms\Components\TextInput::make('weight_grams')
                                    ->label('Weight')
                                    ->integer()
                                    ->minValue(0)
                                    ->suffix('g')
                                    ->columnSpanFull(),
                                Forms\Components\TextInput::make('dimensions.length')->label('L')->numeric()->minValue(0)->suffix('cm'),
                                Forms\Components\TextInput::make('dimensions.width')->label('W')->numeric()->minValue(0)->suffix('cm'),
                                Forms\Components\TextInput::make('dimensions.height')->label('H')->numeric()->minValue(0)->suffix('cm'),
                            ]),

                        Forms\Components\Section::make('Search engines')
                            ->icon('heroicon-o-magnifying-glass')
                            ->collapsed()
                            ->schema([
                                Forms\Components\TextInput::make('seo_title')->maxLength(70)->helperText('Up to 70 characters.'),
                                Forms\Components\Textarea::make('seo_description')->rows(3)->maxLength(160)->helperText('Up to 160 characters.'),
                            ]),
                    ]),
            ]);
    }

    public static function fieldType(mixed $value): ?FieldType
    {
        return $value instanceof FieldType ? $value : FieldType::tryFrom((string) $value);
    }

    protected static function pricingSummary(Get $get): HtmlString
    {
        $price = (float) $get('price');
        $mrp = (float) $get('compare_at_price');
        $cost = (float) $get('cost_price');
        $chips = [];

        if ($price > 0 && $mrp > $price) {
            $off = round((1 - $price / $mrp) * 100);
            $chips[] = "<span class='gol-chip'><b>{$off}% off</b> customers save ".e(inr($mrp - $price, false)).'</span>';
        }

        if ($price > 0 && $cost > 0) {
            $margin = round((($price - $cost) / $price) * 100);
            $chips[] = "<span class='gol-chip'><b>{$margin}% margin</b> ".e(inr($price - $cost, false)).' profit per piece</span>';
        }

        if (! $chips) {
            return new HtmlString('<span class="text-sm text-gray-500 dark:text-gray-400">Add a price (and optionally an MRP and your cost) to see the discount and margin here.</span>');
        }

        return new HtmlString('<div class="flex flex-wrap gap-2">'.implode('', $chips).'</div>');
    }

    // ── Table ────────────────────────────────────────────────────

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['primaryImage', 'primaryCategory'])->withCount('personalizationFields'))
            ->columns([
                Tables\Columns\ImageColumn::make('primaryImage.path')
                    ->label('')
                    ->disk('public')
                    ->square()
                    ->size(56)
                    ->extraImgAttributes(['class' => 'rounded-xl object-cover shadow-sm'], merge: true)
                    ->defaultImageUrl(asset('images/placeholder-gift.svg')),
                Tables\Columns\TextColumn::make('name')
                    ->searchable(['name', 'sku'])
                    ->sortable()
                    ->weight(FontWeight::SemiBold)
                    ->description(fn (Product $record) => $record->sku ? 'SKU · '.$record->sku : null)
                    ->wrap(),
                Tables\Columns\TextColumn::make('primaryCategory.name')
                    ->label('Category')
                    ->badge()
                    ->color('gray')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('price')
                    ->sortable()
                    ->weight(FontWeight::SemiBold)
                    ->formatStateUsing(fn ($state) => inr($state))
                    ->description(fn (Product $record) => $record->discount_percent
                        ? new HtmlString('<s>'.e(inr($record->compare_at_price)).'</s> · <span class="text-primary-600 font-semibold">'.$record->discount_percent.'% off</span>')
                        : null),
                Tables\Columns\TextColumn::make('stock_qty')
                    ->label('Stock')
                    ->sortable()
                    ->badge()
                    ->formatStateUsing(fn (Product $record) => $record->stockLabel())
                    ->color(fn (Product $record) => match (true) {
                        $record->is_made_to_order => 'info',
                        ! $record->track_stock => 'gray',
                        $record->stock_qty <= 0 => 'danger',
                        $record->isLowStock() => 'warning',
                        default => 'success',
                    }),
                Tables\Columns\TextColumn::make('personalization_fields_count')
                    ->label('Personalised')
                    ->alignCenter()
                    ->badge()
                    ->color(fn ($state) => $state ? 'primary' : 'gray')
                    ->icon(fn ($state) => $state ? 'heroicon-m-pencil-square' : null)
                    ->formatStateUsing(fn ($state) => $state ? $state.' '.str('field')->plural($state) : 'No')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->sortable(),
                Tables\Columns\ToggleColumn::make('is_featured')
                    ->label('Featured')
                    ->onColor('primary')
                    ->onIcon('heroicon-m-star')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('avg_rating')
                    ->label('Rating')
                    ->formatStateUsing(fn ($state, Product $record) => $record->review_count ? '★ '.number_format((float) $state, 1).' ('.$record->review_count.')' : '—')
                    ->color('gold')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Updated')
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options(ProductStatus::class),
                Tables\Filters\SelectFilter::make('primary_category_id')
                    ->label('Category')
                    ->options(fn () => Category::treeOptions())
                    ->searchable(),
                Tables\Filters\TernaryFilter::make('is_made_to_order')->label('Made to order'),
                Tables\Filters\TernaryFilter::make('is_featured')->label('Featured'),
                Tables\Filters\Filter::make('on_sale')
                    ->label('On sale')
                    ->toggle()
                    ->query(fn ($query) => $query->whereColumn('compare_at_price', '>', 'price')),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->iconButton(),
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\Action::make('duplicate')
                        ->icon('heroicon-m-document-duplicate')
                        ->requiresConfirmation()
                        ->modalDescription('Creates a draft copy with the same photos, personalization and variants.')
                        ->action(function (Product $record, $livewire) {
                            $copy = static::duplicate($record);
                            Notification::make()->title('Draft copy created')->success()->send();
                            $livewire->redirect(static::getUrl('edit', ['record' => $copy]), navigate: true);
                        }),
                    Tables\Actions\Action::make('storefront')
                        ->label('View in shop')
                        ->icon('heroicon-m-arrow-top-right-on-square')
                        ->url(fn (Product $record) => url('/product/'.$record->slug))
                        ->openUrlInNewTab(),
                    Tables\Actions\DeleteAction::make(),
                ]),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('publish')
                        ->label('Make live')
                        ->icon('heroicon-m-sparkles')
                        ->color('success')
                        ->action(fn (Collection $records) => $records->each->update(['status' => ProductStatus::Active]))
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\BulkAction::make('archive')
                        ->label('Archive')
                        ->icon('heroicon-m-archive-box')
                        ->color('gray')
                        ->action(fn (Collection $records) => $records->each->update(['status' => ProductStatus::Archived]))
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('updated_at', 'desc')
            ->striped()
            ->emptyStateIcon('heroicon-o-gift')
            ->emptyStateHeading('No gifts here yet')
            ->emptyStateDescription('Add your first product and the shop comes alive.')
            ->emptyStateActions([
                Tables\Actions\CreateAction::make()->label('Add a product')->icon('heroicon-m-plus'),
            ]);
    }

    public static function duplicate(Product $record): Product
    {
        $record->load(['images', 'personalizationFields', 'variants.attributeValues', 'categories', 'collections', 'tags']);

        $copy = $record->replicate(['slug', 'sku', 'avg_rating', 'review_count']);
        $copy->name = $record->name.' (copy)';
        $copy->status = ProductStatus::Draft;
        $copy->save();

        $copy->categories()->sync($record->categories->modelKeys());
        $copy->collections()->sync($record->collections->modelKeys());
        $copy->tags()->sync($record->tags->modelKeys());

        foreach ($record->images as $image) {
            $copy->images()->create($image->only(['path', 'alt', 'sort_order', 'is_primary']));
        }

        foreach ($record->personalizationFields as $field) {
            $copy->personalizationFields()->create($field->replicate(['product_id'])->toArray());
        }

        foreach ($record->variants as $variant) {
            $newVariant = $copy->variants()->create([...$variant->only(['price', 'compare_at_price', 'stock_qty', 'is_active']), 'sku' => null]);
            $newVariant->attributeValues()->sync($variant->attributeValues->modelKeys());
        }

        return $copy;
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\VariantsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}
