<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum CouponType: string implements HasColor, HasIcon, HasLabel
{
    case Percent = 'percent';
    case Fixed = 'fixed';
    case FreeShipping = 'free_shipping';

    public function getLabel(): string
    {
        return match ($this) {
            self::Percent => 'Percentage off',
            self::Fixed => 'Flat amount off',
            self::FreeShipping => 'Free shipping',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Percent => 'primary',
            self::Fixed => 'warning',
            self::FreeShipping => 'sky',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::Percent => 'heroicon-m-receipt-percent',
            self::Fixed => 'heroicon-m-currency-rupee',
            self::FreeShipping => 'heroicon-m-truck',
        };
    }
}
