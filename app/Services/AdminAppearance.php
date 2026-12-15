<?php

namespace App\Services;

use App\Models\Setting;
use Filament\Support\Colors\Color;
use Throwable;

/**
 * Resolves the admin panel palette from the `appearance` setting so the
 * brand colors can be switched from the panel without touching code.
 */
class AdminAppearance
{
    public const SETTING_KEY = 'appearance';

    public const DEFAULT_PRESET = 'evergreen';

    /**
     * @var array{preset: string, primary: string, accent: string, danger: string, surface: string, sand: string}|null
     */
    protected static ?array $resolved = null;

    /**
     * @return array<string, array{primary: string, accent: string, danger: string, surface: string, sand: string}>
     */
    public static function presets(): array
    {
        return [
            'evergreen' => [
                'primary' => '#173D35',
                'accent' => '#B99A60',
                'danger' => '#641316',
                'surface' => '#F6F1E9',
                'sand' => '#C8B9A5',
            ],
            'burgundy' => [
                'primary' => '#641316',
                'accent' => '#B99A60',
                'danger' => '#9F1D23',
                'surface' => '#F7F0EC',
                'sand' => '#CDB7A8',
            ],
            'gold' => [
                'primary' => '#8A6D3B',
                'accent' => '#173D35',
                'danger' => '#641316',
                'surface' => '#F8F3EA',
                'sand' => '#D3C3A8',
            ],
            'midnight' => [
                'primary' => '#1E2A3A',
                'accent' => '#C2A46B',
                'danger' => '#7A1A1F',
                'surface' => '#F3F1EE',
                'sand' => '#BDB3A6',
            ],
        ];
    }

    /**
     * @return array{preset: string, primary: string, accent: string, danger: string, surface: string, sand: string}
     */
    public static function current(): array
    {
        if (static::$resolved !== null) {
            return static::$resolved;
        }

        try {
            $stored = Setting::getValue(self::SETTING_KEY, []);
        } catch (Throwable) {
            $stored = [];
        }

        $stored = is_array($stored) ? $stored : [];
        $preset = array_key_exists($stored['preset'] ?? '', static::presets()) || ($stored['preset'] ?? null) === 'custom'
            ? $stored['preset']
            : self::DEFAULT_PRESET;

        $palette = static::presets()[$preset] ?? static::presets()[self::DEFAULT_PRESET];

        if ($preset === 'custom') {
            foreach (array_keys($palette) as $key) {
                if (static::isHexColor($stored[$key] ?? null)) {
                    $palette[$key] = $stored[$key];
                }
            }
        }

        return static::$resolved = ['preset' => $preset, ...$palette];
    }

    public static function flush(): void
    {
        static::$resolved = null;
    }

    /**
     * @return array<string, array<int|string, string|int>>
     */
    public static function filamentColors(): array
    {
        $palette = static::current();

        return [
            'primary' => Color::hex($palette['primary']),
            'gray' => Color::hex(static::mix($palette['sand'], '#3A342C', 0.55)),
            'danger' => Color::hex($palette['danger']),
            'warning' => Color::hex($palette['accent']),
            'success' => Color::hex('#2F6B4F'),
            'info' => Color::hex('#3B5B7A'),
            'gold' => Color::hex($palette['accent']),
            'burgundy' => Color::hex('#641316'),
        ];
    }

    public static function cssVariables(): string
    {
        $palette = static::current();

        return sprintf(
            ':root{--qs-primary:%s;--qs-accent:%s;--qs-danger:%s;--qs-surface:%s;--qs-sand:%s;--qs-surface-dark:%s;}',
            $palette['primary'],
            $palette['accent'],
            $palette['danger'],
            $palette['surface'],
            $palette['sand'],
            static::mix($palette['primary'], '#0B0F0E', 0.78),
        );
    }

    public static function isHexColor(mixed $value): bool
    {
        return is_string($value) && preg_match('/^#[0-9A-Fa-f]{6}$/', $value) === 1;
    }

    /**
     * Blend two hex colors; a weight of 1 returns the second color.
     */
    protected static function mix(string $from, string $to, float $weight): string
    {
        $fromRgb = sscanf($from, '#%02x%02x%02x');
        $toRgb = sscanf($to, '#%02x%02x%02x');

        $channels = array_map(
            fn (int $start, int $end): int => (int) round($start + ($end - $start) * $weight),
            $fromRgb,
            $toRgb,
        );

        return vsprintf('#%02X%02X%02X', $channels);
    }
}
