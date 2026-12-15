<?php

namespace App\Filament\Resources\PageResource\Pages;

use App\Filament\Resources\PageResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListPages extends ListRecords
{
    protected static string $resource = PageResource::class;

    protected ?string $subheading = 'About, shipping, refund, privacy and terms pages.';

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('New page')->icon('heroicon-m-plus'),
        ];
    }
}
