<?php

namespace App\Filament\Resources\AdminResource\Pages;

use App\Filament\Resources\AdminResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageAdmins extends ManageRecords
{
    protected static string $resource = AdminResource::class;

    protected ?string $subheading = 'Who can open the studio, and what they can touch.';

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('Invite a team member')->icon('heroicon-m-user-plus'),
        ];
    }
}
