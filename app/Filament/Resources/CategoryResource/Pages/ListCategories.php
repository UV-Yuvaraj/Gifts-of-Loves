<?php

namespace App\Filament\Resources\CategoryResource\Pages;

use App\Filament\Concerns\ClearsShopCacheOnReorder;
use App\Filament\Resources\CategoryResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListCategories extends ListRecords
{
    use ClearsShopCacheOnReorder;

    protected static string $resource = CategoryResource::class;

    protected ?string $subheading = 'Drag rows to change the order in the shop menu.';

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('New category')->icon('heroicon-m-plus'),
        ];
    }
}
