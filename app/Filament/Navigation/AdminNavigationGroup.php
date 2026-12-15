<?php

namespace App\Filament\Navigation;

use BackedEnum;
use Filament\Support\Contracts\Collapsible;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

enum AdminNavigationGroup implements Collapsible, HasIcon, HasLabel
{
    case Sales;
    case Catalog;
    case Marketing;
    case Customers;
    case Settings;
    case Administration;

    public function getLabel(): string
    {
        return __('admin.navigation.'.strtolower($this->name));
    }

    public function getIcon(): string|BackedEnum|Htmlable|null
    {
        return match ($this) {
            self::Sales => Heroicon::OutlinedShoppingBag,
            self::Catalog => Heroicon::OutlinedSquares2x2,
            self::Marketing => Heroicon::OutlinedMegaphone,
            self::Customers => Heroicon::OutlinedUsers,
            self::Settings => Heroicon::OutlinedCog6Tooth,
            self::Administration => Heroicon::OutlinedShieldCheck,
        };
    }

    public function isCollapsible(): bool
    {
        return true;
    }

    public function isCollapsed(): bool
    {
        return true;
    }
}
