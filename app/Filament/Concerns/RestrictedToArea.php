<?php

namespace App\Filament\Concerns;

use App\Support\AdminAccess;

/**
 * Hides a resource or page (menu item + URL) from admins whose role
 * does not include its area. Each class sets: protected static string $area.
 */
trait RestrictedToArea
{
    public static function canViewAny(): bool
    {
        return AdminAccess::allows(static::$area);
    }

    public static function canAccess(array $parameters = []): bool
    {
        return AdminAccess::allows(static::$area);
    }
}
