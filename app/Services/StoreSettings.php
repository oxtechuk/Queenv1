<?php

namespace App\Services;

use App\Models\Setting;

/**
 * The public `store` setting served to the storefront by GET /api/settings.
 *
 * Everything here is public: never put secrets (gateway keys) in it.
 */
class StoreSettings
{
    public const KEY = 'store';

    /**
     * @var list<string>
     */
    public const PAYMENT_METHODS = ['card', 'apple', 'google', 'tabby', 'tamara', 'cod'];

    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'name' => 'كوين سهيلة',
            'nameEn' => 'QUEEN SOUHAILA',
            'tagline' => 'ABAYA',
            'logo' => null,
            'logoTransparent' => null,
            'logoFooter' => null,
            'logoAdminSidebar' => null,
            'logoAdminLogin' => null,
            'currency' => 'د.إ',
            'freeShippingOver' => 0,
            'defaultShippingRate' => 35,
            'whatsapp' => '971506130103',
            'email' => 'info@queensouhaila.com',
            'phone' => '+971 50 613 0103',
            'announcements' => [],
            'social' => ['instagram' => 'https://www.instagram.com/queen99991114', 'tiktok' => '', 'snapchat' => ''],
            'paymentMethods' => self::PAYMENT_METHODS,
        ];
    }

    /**
     * Stored values over the defaults, so keys added later always exist.
     *
     * @return array<string, mixed>
     */
    public static function get(): array
    {
        $stored = Setting::getValue(self::KEY, []);

        return array_replace(static::defaults(), is_array($stored) ? $stored : []);
    }

    /**
     * Merges into the stored value, keeping any keys the panel does not manage.
     *
     * @param  array<string, mixed>  $values
     */
    public static function save(array $values): void
    {
        $stored = Setting::getValue(self::KEY, []);

        Setting::query()->updateOrCreate(
            ['key' => self::KEY],
            ['value' => array_replace(is_array($stored) ? $stored : [], $values)],
        );

        foreach (['logo', 'logoTransparent', 'logoFooter', 'logoAdminSidebar', 'logoAdminLogin'] as $logoKey) {
            if (! empty($values[$logoKey]) && is_string($values[$logoKey])) {
                ImageOptimizer::optimizePublicDiskPath($values[$logoKey]);
            }
        }

        StorefrontBootstrap::forget();
    }

    /**
     * @return list<string>
     */
    public static function enabledPaymentMethods(): array
    {
        $methods = static::get()['paymentMethods'] ?? self::PAYMENT_METHODS;

        return array_values(array_intersect(self::PAYMENT_METHODS, is_array($methods) ? $methods : []));
    }
}
