<?php

namespace App\Filament\Resources\BannerResource\Pages;

use App\Filament\Concerns\ClearsShopCacheOnReorder;
use App\Filament\Resources\BannerResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageBanners extends ManageRecords
{
    use ClearsShopCacheOnReorder;

    protected static string $resource = BannerResource::class;

    protected ?string $subheading = 'The shop window. Drag to change the slide order.';

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('New banner')->icon('heroicon-m-plus')->modalWidth('3xl'),
        ];
    }
}
