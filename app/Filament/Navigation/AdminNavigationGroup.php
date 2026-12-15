<?php

namespace App\Filament\Navigation;

use Filament\Support\Contracts\HasLabel;

enum AdminNavigationGroup implements HasLabel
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
}
