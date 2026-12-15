<?php

namespace App\Filament\Resources\ShippingRuleResource\Pages;

use App\Filament\Resources\ShippingRuleResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageShippingRules extends ManageRecords
{
    protected static string $resource = ShippingRuleResource::class;

    protected ?string $subheading = 'How much delivery costs the customer. Drag to set which rule is checked first.';

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('New rule')->icon('heroicon-m-plus'),
        ];
    }
}
