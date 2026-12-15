<?php

namespace App\Filament\Support;

use App\Services\AdminPermissions;
use Illuminate\Support\Facades\Lang;

class AccessLabels
{
    public static function role(string $name): string
    {
        $key = "admin.access.roles.{$name}";

        return Lang::has($key) ? __($key) : $name;
    }

    /**
     * Permission checkbox groups: area => [permission name => ability label].
     *
     * @return array<string, array<string, string>>
     */
    public static function groupedPermissions(): array
    {
        $groups = [];

        foreach (AdminPermissions::RESOURCES as $area) {
            foreach (AdminPermissions::ABILITIES as $ability) {
                $groups[$area]["{$area}.{$ability}"] = __("admin.access.abilities.{$ability}");
            }
        }

        foreach (AdminPermissions::EXTRA as $permission) {
            $groups['other'][$permission] = __("admin.access.extra.{$permission}");
        }

        return $groups;
    }

    public static function area(string $area): string
    {
        return __("admin.access.areas.{$area}");
    }
}
