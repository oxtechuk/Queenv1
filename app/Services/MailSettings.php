<?php

namespace App\Services;

use App\Models\Setting;

/**
 * Private admin mail & SMTP settings stored separately from public storefront settings,
 * so SMTP credentials are never returned by public endpoints.
 */
class MailSettings
{
    public const KEY = 'mail';

    /**
     * @return array{
     *     orderEmailEnabled: bool,
     *     orderNotifyEmail: ?string,
     *     mailHost: ?string,
     *     mailPort: int,
     *     mailEncryption: string,
     *     mailUsername: ?string,
     *     mailPassword: ?string,
     *     mailFromAddress: ?string,
     *     mailFromName: ?string,
     * }
     */
    public static function defaults(): array
    {
        return [
            'orderEmailEnabled' => false,
            'orderNotifyEmail' => StoreSettings::get()['email'] ?? null,
            'mailHost' => null,
            'mailPort' => 587,
            'mailEncryption' => 'tls',
            'mailUsername' => null,
            'mailPassword' => null,
            'mailFromAddress' => null,
            'mailFromName' => StoreSettings::get()['nameEn'] ?? 'Queen Souhaila',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function get(): array
    {
        $stored = Setting::getValue(self::KEY, []);

        return array_replace(static::defaults(), is_array($stored) ? $stored : []);
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public static function save(array $values): void
    {
        $stored = Setting::getValue(self::KEY, []);

        Setting::query()->updateOrCreate(
            ['key' => self::KEY],
            ['value' => array_replace(is_array($stored) ? $stored : [], $values)],
        );
    }
}
