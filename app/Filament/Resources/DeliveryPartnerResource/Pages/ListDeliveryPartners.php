<?php

namespace App\Filament\Resources\DeliveryPartnerResource\Pages;

use App\Filament\Resources\DeliveryPartnerResource;
use App\Models\Order;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListDeliveryPartners extends ListRecords
{
    protected static string $resource = DeliveryPartnerResource::class;

    public function getSubheading(): ?string
    {
        $unassigned = Order::query()
            ->whereNull('delivery_partner_id')
            ->whereIn('status', ['ready_to_ship', 'shipped', 'out_for_delivery'])
            ->count();

        return 'Riders, the pincodes they cover, and how customers rate them.'
            .($unassigned ? " · {$unassigned} ready/shipped ".str('order')->plural($unassigned).' have no rider yet.' : '');
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('Add rider')->icon('heroicon-m-plus'),
        ];
    }
}
