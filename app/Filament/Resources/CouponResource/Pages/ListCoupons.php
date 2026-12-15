<?php

namespace App\Filament\Resources\CouponResource\Pages;

use App\Filament\Resources\CouponResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListCoupons extends ListRecords
{
    protected static string $resource = CouponResource::class;

    protected ?string $subheading = 'One coupon per order. Prices are always checked on the server.';

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('New coupon')->icon('heroicon-m-plus'),
        ];
    }
}
