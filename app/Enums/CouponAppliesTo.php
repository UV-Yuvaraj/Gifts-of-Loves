<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum CouponAppliesTo: string implements HasLabel
{
    case All = 'all';
    case Products = 'products';
    case Categories = 'categories';
    case Collections = 'collections';

    public function getLabel(): string
    {
        return match ($this) {
            self::All => 'Every product',
            self::Products => 'Specific products',
            self::Categories => 'Specific categories',
            self::Collections => 'Specific collections',
        };
    }
}
