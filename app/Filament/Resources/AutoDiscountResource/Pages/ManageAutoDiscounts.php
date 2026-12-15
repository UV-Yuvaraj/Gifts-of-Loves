<?php

namespace App\Filament\Resources\AutoDiscountResource\Pages;

use App\Filament\Resources\AutoDiscountResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageAutoDiscounts extends ManageRecords
{
    protected static string $resource = AutoDiscountResource::class;

    protected ?string $subheading = 'Sales that apply on their own, no code required.';

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('New discount')->icon('heroicon-m-plus'),
        ];
    }
}
