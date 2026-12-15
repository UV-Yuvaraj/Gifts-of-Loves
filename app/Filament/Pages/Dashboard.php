<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Contracts\Support\Htmlable;

class Dashboard extends BaseDashboard
{
    protected static ?string $navigationIcon = 'heroicon-o-sparkles';

    protected static ?string $activeNavigationIcon = 'heroicon-s-sparkles';

    public function getTitle(): string|Htmlable
    {
        return 'Dashboard';
    }

    public function getHeading(): string|Htmlable
    {
        return '';
    }

    public function getColumns(): int|string|array
    {
        return ['md' => 2, 'xl' => 3];
    }
}
