<?php

namespace App\Filament\Concerns;

use App\Services\SalesAnalytics;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

/**
 * Gives a dashboard widget the period chosen in the dashboard filters.
 */
trait UsesSalesPeriod
{
    use InteractsWithPageFilters;

    protected function period(): SalesAnalytics
    {
        return SalesAnalytics::fromFilters($this->pageFilters ?? []);
    }

    protected static function staffCan(string $permission): bool
    {
        return (bool) auth()->user()?->can($permission);
    }
}
