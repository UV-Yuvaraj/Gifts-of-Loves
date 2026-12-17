<?php

namespace App\Filament\Resources\DeliveryPartnerResource\Pages;

use App\Filament\Resources\DeliveryPartnerResource;
use Filament\Resources\Pages\CreateRecord;

class CreateDeliveryPartner extends CreateRecord
{
    protected static string $resource = DeliveryPartnerResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('edit', ['record' => $this->record]);
    }
}
