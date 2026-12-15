<?php

namespace App\Filament\Resources\ProductResource\Pages;

use App\Enums\ProductStatus;
use App\Filament\Resources\ProductResource;
use App\Models\Product;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    protected ?string $subheading = 'Everything customers can fall in love with.';

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('Add a product')->icon('heroicon-m-plus'),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All')
                ->badge(Product::count()),
            'live' => Tab::make('Live')
                ->icon('heroicon-m-sparkles')
                ->badge(Product::where('status', ProductStatus::Active)->count())
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', ProductStatus::Active)),
            'drafts' => Tab::make('Drafts')
                ->icon('heroicon-m-pencil-square')
                ->badge(Product::where('status', ProductStatus::Draft)->count())
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', ProductStatus::Draft)),
            'low_stock' => Tab::make('Low stock')
                ->icon('heroicon-m-exclamation-triangle')
                ->badge(Product::lowStock()->count() ?: null)
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query) => $query->lowStock()),
            'made_to_order' => Tab::make('Made to order')
                ->icon('heroicon-m-paint-brush')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_made_to_order', true)),
            'archived' => Tab::make('Archived')
                ->icon('heroicon-m-archive-box')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', ProductStatus::Archived)),
        ];
    }
}
