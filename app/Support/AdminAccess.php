<?php

namespace App\Support;

use App\Models\Admin;
use Filament\Facades\Filament;

/** Role check used by every admin screen (ARCHITECTURE.md §3.3). */
class AdminAccess
{
    public static function admin(): ?Admin
    {
        $user = Filament::auth()->user();

        return $user instanceof Admin ? $user : null;
    }

    public static function allows(string $area): bool
    {
        return (bool) self::admin()?->canManage($area);
    }
}
