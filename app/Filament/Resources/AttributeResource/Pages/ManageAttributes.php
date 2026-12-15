<?php

namespace App\Filament\Resources\AttributeResource\Pages;

use App\Filament\Resources\AttributeResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageAttributes extends ManageRecords
{
    protected static string $resource = AttributeResource::class;

    protected ?string $subheading = 'Building blocks for variants: Size, Material, Gift box…';

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('New attribute')->icon('heroicon-m-plus')->modalWidth('lg'),
        ];
    }
}
