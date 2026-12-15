<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum DiscountScope: string implements HasLabel
{
    case All = 'all';
    case Category = 'category';
    case Product = 'product';

    public function getLabel(): string
    {
        return match ($this) {
            self::All => 'Whole store',
            self::Category => 'Selected categories',
            self::Product => 'Selected products',
        };
    }
}
