<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum BannerPosition: string implements HasLabel
{
    case HomeHero = 'home_hero';
    case HomeMiddle = 'home_middle';
    case CategoryTop = 'category_top';

    public function getLabel(): string
    {
        return match ($this) {
            self::HomeHero => 'Home: main slider',
            self::HomeMiddle => 'Home: middle strip',
            self::CategoryTop => 'Category pages: top',
        };
    }
}
