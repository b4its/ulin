<?php

namespace App\Support;

use App\Models\SiteSetting;

class UlinDesignSettings
{
    /**
     * @return array<string, string>
     */
    public static function defaults(): array
    {
        return [
            'font_family' => 'plus_jakarta',
            'font_scale' => '100',
            'accent_color' => '#9E5A28',
            'border_radius' => '16',
            'default_theme' => 'system',
            'layout_density' => 'comfortable',
        ];
    }

    /**
     * Get current global design settings from the real database.
     *
     * @return array<string, string>
     */
    public static function current(): array
    {
        $defaults = self::defaults();

        try {
            $rows = SiteSetting::query()->pluck('value', 'key')->all();
        } catch (\Throwable) {
            return $defaults;
        }

        return array_merge($defaults, array_filter($rows, fn ($v): bool => $v !== null && $v !== ''));
    }

    /**
     * Save global design settings to the database so everyone sees them.
     *
     * @param  array<string, string>  $settings
     */
    public static function save(array $settings): void
    {
        foreach (self::defaults() as $key => $default) {
            if (array_key_exists($key, $settings)) {
                SiteSetting::query()->updateOrCreate(
                    ['key' => $key],
                    ['value' => (string) $settings[$key]]
                );
            }
        }
    }

    public static function reset(): void
    {
        SiteSetting::query()->delete();
    }

    /**
     * Compute inline CSS variables for <head> based on global settings.
     */
    public static function cssVariables(): string
    {
        $s = self::current();

        $fontMap = [
            'plus_jakarta' => "'Josefin Sans', ui-sans-serif, system-ui, sans-serif",
            'system_ui' => "'Josefin Sans', ui-sans-serif, system-ui, -apple-system, sans-serif",
            'editorial_serif' => "'Josefin Sans', Georgia, Cambria, serif",
            'monospace' => "'Josefin Sans', ui-monospace, SFMono-Regular, Menlo, monospace",
        ];

        $fontStack = $fontMap[$s['font_family']] ?? $fontMap['plus_jakarta'];
        $scale = in_array($s['font_scale'], ['90', '100', '110', '120'], true) ? $s['font_scale'] : '100';
        $accent = preg_match('/^#[0-9A-Fa-f]{6}$/', $s['accent_color']) ? $s['accent_color'] : '#9E5A28';

        return ":root { font-size: {$scale}%; --font-sans: {$fontStack}; --font-serif: {$fontStack}; --color-ulin-amber: {$accent}; }";
    }
}
