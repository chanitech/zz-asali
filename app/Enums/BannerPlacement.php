<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum BannerPlacement: string implements HasLabel
{
    case HomeHero = 'home_hero';
    case HomePromo = 'home_promo';
    case ShopTop = 'shop_top';

    public function getLabel(): string
    {
        return str($this->value)->replace('_', ' ')->ucfirst()->toString();
    }
}
