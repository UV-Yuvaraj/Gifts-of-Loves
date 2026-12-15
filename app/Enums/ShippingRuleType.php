<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ShippingRuleType: string implements HasLabel
{
    case Flat = 'flat';
    case FreeAbove = 'free_above';
    case Zone = 'zone';

    public function getLabel(): string
    {
        return match ($this) {
            self::Flat => 'Flat charge',
            self::FreeAbove => 'Free above an order value',
            self::Zone => 'Pincode zone charge',
        };
    }
}
