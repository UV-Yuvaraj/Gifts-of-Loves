<?php

namespace App\Filament\Resources\CategoryResource\RelationManagers;

use App\Enums\ProductStatus;
use App\Filament\Resources\ProductResource;
use App\Models\Category;
use App\Models\Product;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\FontWeight;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;

/**
 * Every product in this category: its own products, products of its
 * sub-categories, and products that list it as an extra category.
 */
class ProductsRelationManager extends RelationManager
{
    protected static string $relationship = 'primaryProducts';

    protected static ?string $title = 'Products';

    protected static ?string $icon = 'heroicon-m-gift';

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        return (string) static::productsQuery($ownerRecord)->count();
    }

    /** @return array<int> this category and its sub-categories */
    public static function categoryIds(Category $category): array
    {
        return [$category->id, ...$category->children()->pluck('id')->all()];
    }

    public static function productsQuery(Category $category): Builder
    {
        $ids = static::categoryIds($category);

        return Product::query()->where(fn (Builder $query) => $query
            ->whereIn('primary_category_id', $ids)
            ->orWhereHas('categories', fn (Builder $query) => $query->whereIn('categories.id', $ids)));
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        /** @var Category $category */
        $category = $this->getOwnerRecord();
        $treeIds = static::categoryIds($category); // once, not once per row

        return $table
            ->query(static::productsQuery($category)->with(['primaryImage', 'primaryCategory']))
            ->recordTitleAttribute('name')
            ->defaultSort('name')
            ->columns([
                Tables\Columns\ImageColumn::make('primaryImage.path')
                    ->label('')
                    ->disk('public')
                    ->square()
                    ->size(48)
                    ->extraImgAttributes(['class' => 'rounded-xl object-cover shadow-sm'], merge: true)
                    ->defaultImageUrl(asset('images/placeholder-gift.svg')),
                Tables\Columns\TextColumn::make('name')
                    ->searchable(['name', 'sku'])
                    ->sortable()
                    ->weight(FontWeight::SemiBold)
                    ->wrap()
                    ->description(fn (Product $record) => $record->sku ? 'SKU · '.$record->sku : null),
                Tables\Columns\TextColumn::make('primaryCategory.name')
                    ->label('Sits in')
                    ->badge()
                    ->color(fn (Product $record) => $record->primary_category_id === $category->id ? 'primary' : 'gray')
                    ->formatStateUsing(fn (Product $record) => match (true) {
                        $record->primary_category_id === $category->id => 'This category',
                        in_array($record->primary_category_id, $treeIds, true) => $record->primaryCategory?->name,
                        default => 'Also listed · '.$record->primaryCategory?->name,
                    }),
                Tables\Columns\TextColumn::make('price')
                    ->sortable()
                    ->weight(FontWeight::SemiBold)
                    ->formatStateUsing(fn ($state) => inr($state))
                    ->description(fn (Product $record) => $record->discount_percent
                        ? new HtmlString('<span class="text-primary-600 font-semibold">'.$record->discount_percent.'% off</span>')
                        : null),
                Tables\Columns\TextColumn::make('stock_qty')
                    ->label('Stock')
                    ->badge()
                    ->formatStateUsing(fn (Product $record) => $record->stockLabel())
                    ->color(fn (Product $record) => match (true) {
                        $record->is_made_to_order => 'info',
                        ! $record->track_stock => 'gray',
                        $record->stock_qty <= 0 => 'danger',
                        $record->isLowStock() => 'warning',
                        default => 'success',
                    }),
                Tables\Columns\TextColumn::make('status')->badge(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options(ProductStatus::class),
                Tables\Filters\SelectFilter::make('primary_category_id')
                    ->label('Sub-category')
                    ->options(fn () => Category::whereIn('id', static::categoryIds($category))->pluck('name', 'id')),
            ])
            ->headerActions([
                Tables\Actions\Action::make('addProduct')
                    ->label('New product here')
                    ->icon('heroicon-m-plus')
                    ->url(fn () => ProductResource::getUrl('create').'?category='.$category->id),
                Tables\Actions\Action::make('openInProducts')
                    ->label('Open in Products')
                    ->icon('heroicon-m-arrow-top-right-on-square')
                    ->color('gray')
                    ->url(fn () => ProductResource::getUrl('index', ['tableFilters' => ['primary_category_id' => ['value' => $category->id]]])),
            ])
            ->actions([
                Tables\Actions\Action::make('edit')
                    ->icon('heroicon-m-pencil-square')
                    ->iconButton()
                    ->tooltip('Edit product')
                    ->url(fn (Product $record) => ProductResource::getUrl('edit', ['record' => $record])),
            ])
            ->recordUrl(fn (Product $record) => ProductResource::getUrl('edit', ['record' => $record]))
            ->bulkActions([
                Tables\Actions\BulkAction::make('move')
                    ->label('Move to category')
                    ->icon('heroicon-m-arrows-right-left')
                    ->form([
                        Forms\Components\Select::make('primary_category_id')
                            ->label('Main category')
                            ->options(fn () => Category::treeOptions())
                            ->searchable()
                            ->required(),
                    ])
                    ->action(function (Collection $records, array $data) {
                        Product::whereKey($records->modelKeys())->update(['primary_category_id' => $data['primary_category_id']]);
                        Notification::make()->title($records->count().' '.str('product')->plural($records->count()).' moved')->success()->send();
                    })
                    ->deselectRecordsAfterCompletion(),
            ])
            ->emptyStateIcon('heroicon-o-gift')
            ->emptyStateHeading('No products in this category yet')
            ->emptyStateDescription('Pick this category as the “Main category” when adding a product.');
    }
}
