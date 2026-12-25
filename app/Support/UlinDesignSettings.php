<?php

namespace App\Support;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;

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
            'tts_voice_profile' => 'ramah_jelas',
            'tts_voice_speaker' => 'sari_wanita_id',
            'tts_rate' => '1.0',
            'timezone' => (string) config('ulin.timezone', 'Asia/Jakarta'),
            'auto_close_enabled' => config('ulin.auto_close_enabled', true) ? '1' : '0',
            'auto_close_hours' => (string) config('ulin.auto_close_hours', 48),
            'ai_review_default_status' => 'PERLU_DIPERTIMBANGKAN',
        ];
    }

    public static function aiReviewDefaultStatus(): string
    {
        $val = strtoupper(trim((string) (self::current()['ai_review_default_status'] ?? 'PERLU_DIPERTIMBANGKAN')));

        return in_array($val, ['PERLU_DIPERTIMBANGKAN', 'LOLOS_JIKA_TANPA_MASALAH'], true)
            ? $val
            : 'PERLU_DIPERTIMBANGKAN';
    }

    public static function timezone(): string
    {
        $tz = self::current()['timezone'] ?? config('ulin.timezone', 'Asia/Jakarta');

        return in_array($tz, timezone_identifiers_list(), true) ? $tz : 'Asia/Jakarta';
    }

    public static function autoCloseEnabled(): bool
    {
        return (self::current()['auto_close_enabled'] ?? '1') === '1';
    }

    public static function autoCloseHours(): int
    {
        $hours = (int) (self::current()['auto_close_hours'] ?? 48);

        return max(12, min(336, $hours));
    }

    /**
     * Varian gaya & intonasi suara (10 varian).
     *
     * @return array<string, array{label: string, lang: string, pitch: float, rate: float}>
     */
    public static function ttsVariants(): array
    {
        return [
            'ramah_jelas' => ['label' => 'Ramah & Jelas (Standar Layanan)', 'lang' => 'id-ID', 'pitchOffset' => 0.05, 'rate' => 1.00],
            'tegas_resmi' => ['label' => 'Tegas & Resmi (Komando Pimpinan)', 'lang' => 'id-ID', 'pitchOffset' => -0.10, 'rate' => 0.94],
            'darurat_siaga' => ['label' => 'Siaga Darurat (Peringatan Cepat)', 'lang' => 'id-ID', 'pitchOffset' => 0.12, 'rate' => 1.18],
            'tenang_empatik' => ['label' => 'Tenang & Empatik (Pendampingan)', 'lang' => 'id-ID', 'pitchOffset' => -0.05, 'rate' => 0.86],
            'artikulasi_pelan' => ['label' => 'Artikulasi Pelan (Disabilitas Netra)', 'lang' => 'id-ID', 'pitchOffset' => 0.00, 'rate' => 0.72],
            'narator_berita' => ['label' => 'Narator Berita (Informatif)', 'lang' => 'id-ID', 'pitchOffset' => 0.02, 'rate' => 1.05],
            'ringkas_cepat' => ['label' => 'Ringkas & Cepat (Navigasi Efisien)', 'lang' => 'id-ID', 'pitchOffset' => 0.06, 'rate' => 1.32],
            'asisten_hangat' => ['label' => 'Asisten Hangat (Interaktif)', 'lang' => 'id-ID', 'pitchOffset' => 0.15, 'rate' => 1.00],
            'edukasi_panduan' => ['label' => 'Panduan Edukasi (Langkah demi Langkah)', 'lang' => 'id-ID', 'pitchOffset' => 0.04, 'rate' => 0.88],
            'internasional_en' => ['label' => 'Internasional (English Support)', 'lang' => 'en-US', 'pitchOffset' => 0.00, 'rate' => 1.00],
        ];
    }

    /**
     * Daftar pengisi suara (persona ULin + katalog AI Voices Neural seperti json2video.com/ai-voices).
     *
     * @return array<string, array{label: string, gender: string, basePitch: float, lang: string, neural?: string}>
     */
    public static function ttsSpeakers(): array
    {
        return [
            // Persona Indonesia (GadisNeural & ArdiNeural)
            'sari_wanita_id' => ['label' => 'Sari · Pengisi Suara Wanita (Indonesia)', 'gender' => 'female', 'basePitch' => 1.24, 'lang' => 'id-ID', 'neural' => 'id-ID-GadisNeural'],
            'ardi_pria_id' => ['label' => 'Ardi · Pengisi Suara Pria (Indonesia)', 'gender' => 'male', 'basePitch' => 0.72, 'lang' => 'id-ID', 'neural' => 'id-ID-ArdiNeural'],
            'gadis_lembut_id' => ['label' => 'Gadis · Suara Wanita Lembut (Indonesia)', 'gender' => 'female', 'basePitch' => 1.38, 'lang' => 'id-ID', 'neural' => 'id-ID-GadisNeural'],
            'bima_komandan_id' => ['label' => 'Bima · Suara Pria Berat (Komando)', 'gender' => 'male', 'basePitch' => 0.58, 'lang' => 'id-ID', 'neural' => 'id-ID-ArdiNeural'],
            'nadia_narator_id' => ['label' => 'Nadia · Pembaca Berita Wanita (Indonesia)', 'gender' => 'female', 'basePitch' => 1.18, 'lang' => 'id-ID', 'neural' => 'id-ID-GadisNeural'],
            'dimas_petugas_id' => ['label' => 'Dimas · Petugas Lapangan Pria (Indonesia)', 'gender' => 'male', 'basePitch' => 0.78, 'lang' => 'id-ID', 'neural' => 'id-ID-ArdiNeural'],
            'maya_edukator_id' => ['label' => 'Maya · Pemandu Aksesibilitas Wanita', 'gender' => 'female', 'basePitch' => 1.30, 'lang' => 'id-ID', 'neural' => 'id-ID-GadisNeural'],
            'putra_cepat_id' => ['label' => 'Putra · Operator Posko Pria', 'gender' => 'male', 'basePitch' => 0.82, 'lang' => 'id-ID', 'neural' => 'id-ID-ArdiNeural'],

            // Katalog AI Voices (json2video.com/ai-voices / Microsoft Neural)
            'id-ID-GadisNeural' => ['label' => 'id-ID-GadisNeural · Indonesia (Wanita)', 'gender' => 'female', 'basePitch' => 1.00, 'lang' => 'id-ID', 'neural' => 'id-ID-GadisNeural'],
            'id-ID-ArdiNeural' => ['label' => 'id-ID-ArdiNeural · Indonesia (Pria)', 'gender' => 'male', 'basePitch' => 1.00, 'lang' => 'id-ID', 'neural' => 'id-ID-ArdiNeural'],
            'ms-MY-YasminNeural' => ['label' => 'ms-MY-YasminNeural · Melayu (Wanita)', 'gender' => 'female', 'basePitch' => 1.00, 'lang' => 'ms-MY', 'neural' => 'ms-MY-YasminNeural'],
            'ms-MY-OsmanNeural' => ['label' => 'ms-MY-OsmanNeural · Melayu (Pria)', 'gender' => 'male', 'basePitch' => 1.00, 'lang' => 'ms-MY', 'neural' => 'ms-MY-OsmanNeural'],
            'en-US-EmmaMultilingualNeural' => ['label' => 'en-US-EmmaMultilingualNeural · Multilingual (Wanita)', 'gender' => 'female', 'basePitch' => 1.00, 'lang' => 'en-US', 'neural' => 'en-US-EmmaMultilingualNeural'],
            'en-US-AndrewMultilingualNeural' => ['label' => 'en-US-AndrewMultilingualNeural · Multilingual (Pria)', 'gender' => 'male', 'basePitch' => 1.00, 'lang' => 'en-US', 'neural' => 'en-US-AndrewMultilingualNeural'],
            'en-US-AvaMultilingualNeural' => ['label' => 'en-US-AvaMultilingualNeural · Multilingual (Wanita)', 'gender' => 'female', 'basePitch' => 1.00, 'lang' => 'en-US', 'neural' => 'en-US-AvaMultilingualNeural'],
            'en-US-BrianMultilingualNeural' => ['label' => 'en-US-BrianMultilingualNeural · Multilingual (Pria)', 'gender' => 'male', 'basePitch' => 1.00, 'lang' => 'en-US', 'neural' => 'en-US-BrianMultilingualNeural'],
            'en-US-AriaNeural' => ['label' => 'en-US-AriaNeural · English US (Wanita)', 'gender' => 'female', 'basePitch' => 1.00, 'lang' => 'en-US', 'neural' => 'en-US-AriaNeural'],
            'en-US-GuyNeural' => ['label' => 'en-US-GuyNeural · English US (Pria)', 'gender' => 'male', 'basePitch' => 1.00, 'lang' => 'en-US', 'neural' => 'en-US-GuyNeural'],
            'en-US-JennyNeural' => ['label' => 'en-US-JennyNeural · English US (Wanita)', 'gender' => 'female', 'basePitch' => 1.00, 'lang' => 'en-US', 'neural' => 'en-US-JennyNeural'],
            'en-US-AvaNeural' => ['label' => 'en-US-AvaNeural · English US (Wanita)', 'gender' => 'female', 'basePitch' => 1.00, 'lang' => 'en-US', 'neural' => 'en-US-AvaNeural'],
            'en-US-AndrewNeural' => ['label' => 'en-US-AndrewNeural · English US (Pria)', 'gender' => 'male', 'basePitch' => 1.00, 'lang' => 'en-US', 'neural' => 'en-US-AndrewNeural'],
            'en-US-BrianNeural' => ['label' => 'en-US-BrianNeural · English US (Pria)', 'gender' => 'male', 'basePitch' => 1.00, 'lang' => 'en-US', 'neural' => 'en-US-BrianNeural'],
            'en-US-ChristopherNeural' => ['label' => 'en-US-ChristopherNeural · English US (Pria)', 'gender' => 'male', 'basePitch' => 1.00, 'lang' => 'en-US', 'neural' => 'en-US-ChristopherNeural'],
            'en-US-EricNeural' => ['label' => 'en-US-EricNeural · English US (Pria)', 'gender' => 'male', 'basePitch' => 1.00, 'lang' => 'en-US', 'neural' => 'en-US-EricNeural'],
            'en-US-MichelleNeural' => ['label' => 'en-US-MichelleNeural · English US (Wanita)', 'gender' => 'female', 'basePitch' => 1.00, 'lang' => 'en-US', 'neural' => 'en-US-MichelleNeural'],
            'en-US-RogerNeural' => ['label' => 'en-US-RogerNeural · English US (Pria)', 'gender' => 'male', 'basePitch' => 1.00, 'lang' => 'en-US', 'neural' => 'en-US-RogerNeural'],
            'en-US-SteffanNeural' => ['label' => 'en-US-SteffanNeural · English US (Pria)', 'gender' => 'male', 'basePitch' => 1.00, 'lang' => 'en-US', 'neural' => 'en-US-SteffanNeural'],
            'en-US-AnaNeural' => ['label' => 'en-US-AnaNeural · English US (Anak/Wanita)', 'gender' => 'female', 'basePitch' => 1.00, 'lang' => 'en-US', 'neural' => 'en-US-AnaNeural'],
            'en-GB-HollieNeural' => ['label' => 'en-GB-HollieNeural · English UK (Wanita)', 'gender' => 'female', 'basePitch' => 1.00, 'lang' => 'en-GB', 'neural' => 'en-GB-HollieNeural'],
            'en-GB-OliverNeural' => ['label' => 'en-GB-OliverNeural · English UK (Pria)', 'gender' => 'male', 'basePitch' => 1.00, 'lang' => 'en-GB', 'neural' => 'en-GB-OliverNeural'],
            'ja-JP-NanamiNeural' => ['label' => 'ja-JP-NanamiNeural · Jepang (Wanita)', 'gender' => 'female', 'basePitch' => 1.00, 'lang' => 'ja-JP', 'neural' => 'ja-JP-NanamiNeural'],
            'ja-JP-KeitaNeural' => ['label' => 'ja-JP-KeitaNeural · Jepang (Pria)', 'gender' => 'male', 'basePitch' => 1.00, 'lang' => 'ja-JP', 'neural' => 'ja-JP-KeitaNeural'],
            'ko-KR-SunHiNeural' => ['label' => 'ko-KR-SunHiNeural · Korea (Wanita)', 'gender' => 'female', 'basePitch' => 1.00, 'lang' => 'ko-KR', 'neural' => 'ko-KR-SunHiNeural'],
            'ko-KR-InJoonNeural' => ['label' => 'ko-KR-InJoonNeural · Korea (Pria)', 'gender' => 'male', 'basePitch' => 1.00, 'lang' => 'ko-KR', 'neural' => 'ko-KR-InJoonNeural'],
            'ko-KR-HyunsuMultilingualNeural' => ['label' => 'ko-KR-HyunsuMultilingualNeural · Korea Multilingual (Pria)', 'gender' => 'male', 'basePitch' => 1.00, 'lang' => 'ko-KR', 'neural' => 'ko-KR-HyunsuMultilingualNeural'],
            'ar-SA-ZariyahNeural' => ['label' => 'ar-SA-ZariyahNeural · Arab Saudi (Wanita)', 'gender' => 'female', 'basePitch' => 1.00, 'lang' => 'ar-SA', 'neural' => 'ar-SA-ZariyahNeural'],
            'ar-SA-HamedNeural' => ['label' => 'ar-SA-HamedNeural · Arab Saudi (Pria)', 'gender' => 'male', 'basePitch' => 1.00, 'lang' => 'ar-SA', 'neural' => 'ar-SA-HamedNeural'],
            'zh-CN-XiaoxiaoNeural' => ['label' => 'zh-CN-XiaoxiaoNeural · Mandarin (Wanita)', 'gender' => 'female', 'basePitch' => 1.00, 'lang' => 'zh-CN', 'neural' => 'zh-CN-XiaoxiaoNeural'],
            'zh-CN-YunxiNeural' => ['label' => 'zh-CN-YunxiNeural · Mandarin (Pria)', 'gender' => 'male', 'basePitch' => 1.00, 'lang' => 'zh-CN', 'neural' => 'zh-CN-YunxiNeural'],
            'aria_en_female' => ['label' => 'Aria · English Female Speaker', 'gender' => 'female', 'basePitch' => 1.22, 'lang' => 'en-US', 'neural' => 'en-US-AriaNeural'],
            'guy_en_male' => ['label' => 'Guy · English Male Speaker', 'gender' => 'male', 'basePitch' => 0.70, 'lang' => 'en-US', 'neural' => 'en-US-GuyNeural'],
        ];
    }

    /**
     * Backward-compatible alias including legacy keys.
     *
     * @return array<string, array{label: string, lang: string, pitch: float, rate: float, gender: string}>
     */
    public static function ttsProfiles(): array
    {
        $out = [];
        foreach (self::ttsVariants() as $k => $v) {
            $out[$k] = [
                'label' => $v['label'],
                'lang' => $v['lang'],
                'pitch' => 1.0 + $v['pitchOffset'],
                'pitchOffset' => $v['pitchOffset'],
                'rate' => $v['rate'],
                'gender' => 'female',
            ];
        }
        $out['id_female'] = ['label' => 'Suara Wanita Indonesia (Ramah & Jelas)', 'lang' => 'id-ID', 'pitch' => 1.24, 'pitchOffset' => 0.05, 'rate' => 1.0, 'gender' => 'female'];
        $out['id_male'] = ['label' => 'Suara Pria Indonesia (Tegas & Resmi)', 'lang' => 'id-ID', 'pitch' => 0.72, 'pitchOffset' => -0.10, 'rate' => 0.96, 'gender' => 'male'];
        $out['id_slow'] = ['label' => 'Suara Pelan & Artikulasi Jelas', 'lang' => 'id-ID', 'pitch' => 1.0, 'pitchOffset' => 0.0, 'rate' => 0.78, 'gender' => 'female'];
        $out['id_fast'] = ['label' => 'Suara Cepat & Ringkas', 'lang' => 'id-ID', 'pitch' => 1.1, 'pitchOffset' => 0.05, 'rate' => 1.25, 'gender' => 'female'];
        $out['en_neutral'] = ['label' => 'English Neutral (Internasional)', 'lang' => 'en-US', 'pitch' => 1.0, 'pitchOffset' => 0.0, 'rate' => 1.0, 'gender' => 'female'];

        return $out;
    }

    /**
     * @return array{profile: string, speaker: string, speakerName: ?string, lang: string, pitch: float, rate: float, gender: string}
     */
    public static function ttsConfig(): array
    {
        $s = self::current();
        $variants = self::ttsProfiles();
        $speakers = self::ttsSpeakers();

        $key = $s['tts_voice_profile'] ?? 'ramah_jelas';
        $meta = $variants[$key] ?? $variants['ramah_jelas'];

        $speakerKey = $s['tts_voice_speaker'] ?? 'sari_wanita_id';
        $speakerMeta = $speakers[$speakerKey] ?? null;
        $speakerName = $speakerMeta ? null : $speakerKey;

        $basePitch = ($speakerMeta['basePitch'] ?? $meta['pitch']) + ($meta['pitchOffset'] ?? 0.0);
        $userRate = is_numeric($s['tts_rate'] ?? null) ? (float) $s['tts_rate'] : 1.0;
        $effectiveRate = $meta['rate'] * $userRate;

        return [
            'profile' => $key,
            'speaker' => $speakerKey,
            'speakerName' => $speakerName,
            'lang' => $speakerMeta['lang'] ?? $meta['lang'],
            'pitch' => round(max(0.5, min(1.6, $basePitch)), 2),
            'rate' => round(max(0.55, min(1.75, $effectiveRate)), 2),
            'gender' => $speakerMeta['gender'] ?? ($meta['gender'] ?? 'female'),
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
        $families = [
            'Plus+Jakarta+Sans:ital,wght@0,400..800;1,400..800',
            'DM+Serif+Display:ital@0;1',
        ];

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

        if (! app()->runningUnitTests()) {
            try {
                $rows = Cache::remember('ulin:design_settings:v1', 300, static fn (): array => SiteSetting::query()->pluck('value', 'key')->all());

                return array_merge($defaults, array_filter($rows, fn ($v): bool => $v !== null && $v !== ''));
            } catch (\Throwable) {
                return $defaults;
            }
        }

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
        try {
            Cache::forget('ulin:design_settings:v1');
        } catch (\Throwable) {
            // ignore cache clear failure
        }
    }

    public static function reset(): void
    {
        SiteSetting::query()->delete();
        try {
            Cache::forget('ulin:design_settings:v1');
        } catch (\Throwable) {
            // ignore cache clear failure
        }
    }

    /**
     * Compute inline CSS variables for <head> based on global settings.
     */
    public static function cssVariables(): string
    {
        $s = self::current();
        $catalog = self::fontCatalog();
        $fontStack = $catalog[$s['font_family']]['stack'] ?? $catalog['plus_jakarta']['stack'];
        $serifStack = $catalog['editorial_serif']['stack'] ?? "'DM Serif Display', Georgia, Cambria, serif";
        $scale = in_array($s['font_scale'], ['90', '100', '110', '120'], true) ? $s['font_scale'] : '100';
        $accent = preg_match('/^#[0-9A-Fa-f]{6}$/', $s['accent_color']) ? $s['accent_color'] : '#9E5A28';

        return ":root { font-size: {$scale}%; --font-sans: {$fontStack}; --font-serif: {$serifStack}; --color-ulin-amber: {$accent}; }";
    }
}
