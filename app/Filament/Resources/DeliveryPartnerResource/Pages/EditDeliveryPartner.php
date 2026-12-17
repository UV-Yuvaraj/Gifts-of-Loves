<?php

namespace App\Filament\Resources\DeliveryPartnerResource\Pages;

use App\Filament\Resources\DeliveryPartnerResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditDeliveryPartner extends EditRecord
{
    protected static string $resource = DeliveryPartnerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('call')
                ->label('Call')
                ->icon('heroicon-m-phone')
                ->color('success')
                ->outlined()
                ->url(fn () => 'tel:'.preg_replace('/[^\d+]/', '', (string) $this->record->phone)),
            Actions\DeleteAction::make()
                ->modalDescription('Their orders stay, but lose their rider. Turning off “Taking orders” is usually better.'),
        ];
    }

    public function hasCombinedRelationManagerTabsWithContent(): bool
    {
        return false;
    }
}
