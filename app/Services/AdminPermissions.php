<?php

namespace App\Services;

use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * The single list of admin-panel permissions and the built-in roles.
 *
 * Permissions are named "{area}.{ability}", e.g. "orders.update".
 */
class AdminPermissions
{
    public const SUPER_ADMIN = 'super_admin';

    /**
     * Panel areas backed by a resource, each with view/create/update/delete.
     *
     * @var list<string>
     */
    public const RESOURCES = [
        'orders',
        'customers',
        'products',
        'categories',
        'colors',
        'sizes',
        'fabrics',
        'reviews',
        'promotions',
        'coupons',
        'banners',
        'reels',
        'menu',
        'newsletter',
        'shipping_cities',
        'settings',
        'staff',
        'roles',
    ];

    /**
     * @var list<string>
     */
    public const ABILITIES = ['view', 'create', 'update', 'delete'];

    /**
     * Permissions that are not tied to a resource.
     *
     * @var list<string>
     */
    public const EXTRA = [
        'reports.view',
        'appearance.manage',
        'activity.view',
    ];

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        $permissions = [];

        foreach (self::RESOURCES as $resource) {
            foreach (self::ABILITIES as $ability) {
                $permissions[] = "{$resource}.{$ability}";
            }
        }

        return [...$permissions, ...self::EXTRA];
    }

    /**
     * Built-in roles and their permissions. `super_admin` always gets everything.
     *
     * @return array<string, list<string>>
     */
    public static function defaultRoles(): array
    {
        $everything = static::all();
        $full = fn (string ...$resources): array => collect($resources)
            ->flatMap(fn (string $resource): array => array_map(fn (string $ability): string => "{$resource}.{$ability}", self::ABILITIES))
            ->all();

        return [
            self::SUPER_ADMIN => $everything,
            'store_manager' => array_values(array_filter(
                $everything,
                fn (string $permission): bool => ! str_starts_with($permission, 'staff.') && ! str_starts_with($permission, 'roles.'),
            )),
            'order_staff' => [
                'orders.view', 'orders.update',
                'customers.view', 'customers.update',
                'reviews.view',
                'products.view',
            ],
            'catalog_manager' => [
                ...$full('products', 'categories', 'colors', 'sizes', 'fabrics', 'reviews'),
            ],
            'marketing' => [
                ...$full('promotions', 'coupons', 'banners', 'reels', 'menu', 'newsletter'),
                'products.view', 'categories.view', 'customers.view', 'reports.view',
            ],
            'accountant' => [
                'orders.view', 'customers.view', 'coupons.view', 'promotions.view', 'reports.view',
            ],
        ];
    }

    /**
     * Creates missing permissions and built-in roles. Custom roles and any
     * changes made to built-in roles other than super_admin are kept.
     */
    public static function sync(): void
    {
        $guard = config('auth.defaults.guard', 'web');

        foreach (static::all() as $name) {
            Permission::findOrCreate($name, $guard);
        }

        foreach (static::defaultRoles() as $roleName => $permissions) {
            $role = Role::query()->where('name', $roleName)->where('guard_name', $guard)->first();

            if ($role === null) {
                Role::create(['name' => $roleName, 'guard_name' => $guard])->syncPermissions($permissions);
            } elseif ($roleName === self::SUPER_ADMIN) {
                $role->syncPermissions($permissions);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
