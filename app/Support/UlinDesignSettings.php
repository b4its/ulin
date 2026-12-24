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
            'font_family' => 'josefin_sans',
            'font_scale' => '100',
            'accent_color' => '#9E5A28',
            'border_radius' => '16',
            'default_theme' => 'system',
            'layout_density' => 'comfortable',
            'tts_voice_profile' => 'id_female',
            'tts_rate' => '1.0',
        ];
    }

    /**
     * @return array<string, array{label: string, lang: string, pitch: float, rate: float, gender: string}>
     */
    public static function ttsProfiles(): array
    {
        return [
            'id_female' => ['label' => 'Suara Wanita Indonesia (Ramah & Jelas)', 'lang' => 'id-ID', 'pitch' => 1.12, 'rate' => 1.0, 'gender' => 'female'],
            'id_male' => ['label' => 'Suara Pria Indonesia (Tegas & Resmi)', 'lang' => 'id-ID', 'pitch' => 0.85, 'rate' => 0.96, 'gender' => 'male'],
            'id_slow' => ['label' => 'Suara Pelan & Artikulasi Jelas', 'lang' => 'id-ID', 'pitch' => 1.0, 'rate' => 0.82, 'gender' => 'female'],
            'id_fast' => ['label' => 'Suara Cepat & Ringkas', 'lang' => 'id-ID', 'pitch' => 1.05, 'rate' => 1.22, 'gender' => 'female'],
            'en_neutral' => ['label' => 'English Neutral (Internasional)', 'lang' => 'en-US', 'pitch' => 1.0, 'rate' => 1.0, 'gender' => 'female'],
        ];
    }

    /**
     * @return array{profile: string, lang: string, pitch: float, rate: float, gender: string}
     */
    public static function ttsConfig(): array
    {
        $s = self::current();
        $profiles = self::ttsProfiles();
        $key = $s['tts_voice_profile'] ?? 'id_female';
        $meta = $profiles[$key] ?? $profiles['id_female'];
        $rate = is_numeric($s['tts_rate'] ?? null) ? (float) $s['tts_rate'] : $meta['rate'];

        return [
            'profile' => $key,
            'lang' => $meta['lang'],
            'pitch' => $meta['pitch'],
            'rate' => max(0.6, min(1.6, $rate)),
            'gender' => $meta['gender'],
        ];
    }

    /**
     * Full Google Fonts catalog grouped by category (Sans-Serif, Serif, Display, Handwriting, Monospace).
     *
     * @return array<string, array{label: string, category: string, stack: string, google: ?string}>
     */
    public static function fontCatalog(): array
    {
        return [
            // Sans-Serif
            'josefin_sans' => ['label' => 'Josefin Sans (Default)', 'category' => 'Sans-Serif', 'stack' => "'Josefin Sans', ui-sans-serif, system-ui, sans-serif", 'google' => 'Josefin+Sans:ital,wght@0,300..700;1,300..700'],
            'plus_jakarta' => ['label' => 'Plus Jakarta Sans', 'category' => 'Sans-Serif', 'stack' => "'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif", 'google' => 'Plus+Jakarta+Sans:ital,wght@0,300..800;1,300..800'],
            'inter' => ['label' => 'Inter', 'category' => 'Sans-Serif', 'stack' => "'Inter', ui-sans-serif, system-ui, sans-serif", 'google' => 'Inter:wght@300..800'],
            'roboto' => ['label' => 'Roboto', 'category' => 'Sans-Serif', 'stack' => "'Roboto', ui-sans-serif, system-ui, sans-serif", 'google' => 'Roboto:ital,wght@0,300..700;1,300..700'],
            'open_sans' => ['label' => 'Open Sans', 'category' => 'Sans-Serif', 'stack' => "'Open Sans', ui-sans-serif, system-ui, sans-serif", 'google' => 'Open+Sans:ital,wght@0,300..800;1,300..800'],
            'poppins' => ['label' => 'Poppins', 'category' => 'Sans-Serif', 'stack' => "'Poppins', ui-sans-serif, system-ui, sans-serif", 'google' => 'Poppins:wght@300;400;500;600;700'],
            'montserrat' => ['label' => 'Montserrat', 'category' => 'Sans-Serif', 'stack' => "'Montserrat', ui-sans-serif, system-ui, sans-serif", 'google' => 'Montserrat:wght@300..800'],
            'lato' => ['label' => 'Lato', 'category' => 'Sans-Serif', 'stack' => "'Lato', ui-sans-serif, system-ui, sans-serif", 'google' => 'Lato:wght@300;400;700;900'],
            'nunito' => ['label' => 'Nunito', 'category' => 'Sans-Serif', 'stack' => "'Nunito', ui-sans-serif, system-ui, sans-serif", 'google' => 'Nunito:wght@300..800'],
            'dm_sans' => ['label' => 'DM Sans', 'category' => 'Sans-Serif', 'stack' => "'DM Sans', ui-sans-serif, system-ui, sans-serif", 'google' => 'DM+Sans:wght@300..700'],
            'manrope' => ['label' => 'Manrope', 'category' => 'Sans-Serif', 'stack' => "'Manrope', ui-sans-serif, system-ui, sans-serif", 'google' => 'Manrope:wght@300..800'],
            'work_sans' => ['label' => 'Work Sans', 'category' => 'Sans-Serif', 'stack' => "'Work Sans', ui-sans-serif, system-ui, sans-serif", 'google' => 'Work+Sans:wght@300..800'],
            'rubik' => ['label' => 'Rubik', 'category' => 'Sans-Serif', 'stack' => "'Rubik', ui-sans-serif, system-ui, sans-serif", 'google' => 'Rubik:wght@300..800'],
            'system_ui' => ['label' => 'System UI (Bawaan Perangkat)', 'category' => 'Sans-Serif', 'stack' => 'ui-sans-serif, system-ui, -apple-system, sans-serif', 'google' => null],

            // Serif
            'editorial_serif' => ['label' => 'DM Serif Display', 'category' => 'Serif', 'stack' => "'DM Serif Display', Georgia, Cambria, serif", 'google' => 'DM+Serif+Display:ital@0;1'],
            'playfair_display' => ['label' => 'Playfair Display', 'category' => 'Serif', 'stack' => "'Playfair Display', Georgia, Cambria, serif", 'google' => 'Playfair+Display:wght@400..800'],
            'merriweather' => ['label' => 'Merriweather', 'category' => 'Serif', 'stack' => "'Merriweather', Georgia, Cambria, serif", 'google' => 'Merriweather:wght@300;400;700;900'],
            'lora' => ['label' => 'Lora', 'category' => 'Serif', 'stack' => "'Lora', Georgia, Cambria, serif", 'google' => 'Lora:wght@400..700'],
            'pt_serif' => ['label' => 'PT Serif', 'category' => 'Serif', 'stack' => "'PT Serif', Georgia, Cambria, serif", 'google' => 'PT+Serif:wght@400;700'],
            'libre_baskerville' => ['label' => 'Libre Baskerville', 'category' => 'Serif', 'stack' => "'Libre Baskerville', Georgia, Cambria, serif", 'google' => 'Libre+Baskerville:wght@400;700'],
            'eb_garamond' => ['label' => 'EB Garamond', 'category' => 'Serif', 'stack' => "'EB Garamond', Georgia, Cambria, serif", 'google' => 'EB+Garamond:wght@400..800'],
            'crimson_pro' => ['label' => 'Crimson Pro', 'category' => 'Serif', 'stack' => "'Crimson Pro', Georgia, Cambria, serif", 'google' => 'Crimson+Pro:wght@300..800'],

            // Display
            'oswald' => ['label' => 'Oswald', 'category' => 'Display', 'stack' => "'Oswald', ui-sans-serif, system-ui, sans-serif", 'google' => 'Oswald:wght@300..700'],
            'bebas_neue' => ['label' => 'Bebas Neue', 'category' => 'Display', 'stack' => "'Bebas Neue', ui-sans-serif, system-ui, sans-serif", 'google' => 'Bebas+Neue'],
            'space_grotesk' => ['label' => 'Space Grotesk', 'category' => 'Display', 'stack' => "'Space Grotesk', ui-sans-serif, system-ui, sans-serif", 'google' => 'Space+Grotesk:wght@300..700'],
            'syne' => ['label' => 'Syne', 'category' => 'Display', 'stack' => "'Syne', ui-sans-serif, system-ui, sans-serif", 'google' => 'Syne:wght@400..800'],
            'righteous' => ['label' => 'Righteous', 'category' => 'Display', 'stack' => "'Righteous', ui-sans-serif, system-ui, sans-serif", 'google' => 'Righteous'],
            'abril_fatface' => ['label' => 'Abril Fatface', 'category' => 'Display', 'stack' => "'Abril Fatface', Georgia, serif", 'google' => 'Abril+Fatface'],

            // Handwriting
            'dancing_script' => ['label' => 'Dancing Script', 'category' => 'Handwriting', 'stack' => "'Dancing Script', cursive, sans-serif", 'google' => 'Dancing+Script:wght@400..700'],
            'pacifico' => ['label' => 'Pacifico', 'category' => 'Handwriting', 'stack' => "'Pacifico', cursive, sans-serif", 'google' => 'Pacifico'],
            'caveat' => ['label' => 'Caveat', 'category' => 'Handwriting', 'stack' => "'Caveat', cursive, sans-serif", 'google' => 'Caveat:wght@400..700'],
            'great_vibes' => ['label' => 'Great Vibes', 'category' => 'Handwriting', 'stack' => "'Great Vibes', cursive, serif", 'google' => 'Great+Vibes'],

            // Monospace
            'monospace' => ['label' => 'JetBrains Mono', 'category' => 'Monospace', 'stack' => "'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace", 'google' => 'JetBrains+Mono:wght@400..700'],
            'fira_code' => ['label' => 'Fira Code', 'category' => 'Monospace', 'stack' => "'Fira Code', ui-monospace, SFMono-Regular, Menlo, monospace", 'google' => 'Fira+Code:wght@400..700'],
            'source_code_pro' => ['label' => 'Source Code Pro', 'category' => 'Monospace', 'stack' => "'Source Code Pro', ui-monospace, SFMono-Regular, Menlo, monospace", 'google' => 'Source+Code+Pro:wght@400..700'],
            'ibm_plex_mono' => ['label' => 'IBM Plex Mono', 'category' => 'Monospace', 'stack' => "'IBM Plex Mono', ui-monospace, SFMono-Regular, Menlo, monospace", 'google' => 'IBM+Plex+Mono:wght@400..700'],
            'space_mono' => ['label' => 'Space Mono', 'category' => 'Monospace', 'stack' => "'Space Mono', ui-monospace, SFMono-Regular, Menlo, monospace", 'google' => 'Space+Mono:wght@400;700'],
        ];
    }

    /**
     * @return array<string, array<string, array{label: string, category: string, stack: string, google: ?string}>>
     */
    public static function groupedFonts(): array
    {
        $grouped = [];
        foreach (self::fontCatalog() as $key => $meta) {
            $grouped[$meta['category']][$key] = $meta;
        }

        return $grouped;
    }

    public static function googleFontsHref(?string $fontKey = null): string
    {
        $catalog = self::fontCatalog();
        $key = $fontKey ?? self::current()['font_family'];
        $families = ['Josefin+Sans:ital,wght@0,300..700;1,300..700'];

        $selected = $catalog[$key]['google'] ?? null;
        if ($selected && ! in_array($selected, $families, true)) {
            $families[] = $selected;
        }

        $query = implode('&family=', $families);

        return "https://fonts.googleapis.com/css2?family={$query}&display=swap";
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
        $catalog = self::fontCatalog();
        $fontStack = $catalog[$s['font_family']]['stack'] ?? $catalog['josefin_sans']['stack'];
        $scale = in_array($s['font_scale'], ['90', '100', '110', '120'], true) ? $s['font_scale'] : '100';
        $accent = preg_match('/^#[0-9A-Fa-f]{6}$/', $s['accent_color']) ? $s['accent_color'] : '#9E5A28';

        return ":root { font-size: {$scale}%; --font-sans: {$fontStack}; --font-serif: {$fontStack}; --color-ulin-amber: {$accent}; }";
    }
}
