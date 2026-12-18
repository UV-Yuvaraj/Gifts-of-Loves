<?php

namespace App\Filament\Resources\CollectionResource\Pages;

use App\Filament\Concerns\ClearsShopCacheOnReorder;
use App\Filament\Resources\CollectionResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListCollections extends ListRecords
{
    use ClearsShopCacheOnReorder;

    protected static string $resource = CollectionResource::class;

    protected ?string $subheading = 'Seasonal edits and smart shelves, like “Under ₹299”.';

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('New collection')->icon('heroicon-m-plus'),
        ];
    }
}
