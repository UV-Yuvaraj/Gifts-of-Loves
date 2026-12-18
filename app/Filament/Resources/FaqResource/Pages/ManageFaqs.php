<?php

namespace App\Filament\Resources\FaqResource\Pages;

use App\Filament\Concerns\ClearsShopCacheOnReorder;
use App\Filament\Resources\FaqResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageFaqs extends ManageRecords
{
    use ClearsShopCacheOnReorder;

    protected static string $resource = FaqResource::class;

    protected ?string $subheading = 'Answer questions before customers have to ask. Drag to reorder.';

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('New question')->icon('heroicon-m-plus'),
        ];
    }
}
