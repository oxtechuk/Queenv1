<?php

namespace App\Filament\Support;

/**
 * Picks the Arabic or English value of a bilingual field for the panel locale.
 */
class Localized
{
    public static function isEnglish(): bool
    {
        return app()->getLocale() === 'en';
    }

    public static function pick(?string $arabic, ?string $english): string
    {
        if (static::isEnglish() && filled($english)) {
            return $english;
        }

        return $arabic ?? $english ?? '';
    }

    /**
     * The value shown under the main one: the other language, when it differs.
     */
    public static function secondary(?string $arabic, ?string $english): ?string
    {
        $secondary = static::isEnglish() ? $arabic : $english;

        return filled($secondary) && $secondary !== static::pick($arabic, $english) ? $secondary : null;
    }

    public static function column(string $base = 'name'): string
    {
        return $base.'_'.(static::isEnglish() ? 'en' : 'ar');
    }
}
