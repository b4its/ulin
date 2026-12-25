@php
    $bootDefaultTheme = $defaultTheme ?? 'system';
    $bootFontsHref = $fontsHref ?? \App\Support\UlinDesignSettings::googleFontsHref();
    $bootAccountScope = $accountScope ?? 'guest';
    $bootUserA11yPrefs = $userA11yPrefs ?? null;
@endphp
<script>
    window.ULIN_ACCOUNT_SCOPE = @json($bootAccountScope);
    window.ULIN_USER_A11Y_PREFS = @json($bootUserA11yPrefs);
    (function () {
        var saved = localStorage.getItem('ulin-theme');
        var def = @json($bootDefaultTheme);
        var root = document.documentElement;
        if (saved === 'dark' || (!saved && def === 'dark')) {
            root.classList.add('dark');
        }
        root.classList.add('ulin-booting');

        try {
            var scope = window.ULIN_ACCOUNT_SCOPE || 'guest';
            var serverPrefs = (window.ULIN_USER_A11Y_PREFS && typeof window.ULIN_USER_A11Y_PREFS === 'object')
                ? window.ULIN_USER_A11Y_PREFS
                : null;
            var localRaw = localStorage.getItem('ulin-a11y-prefs:' + scope);
            var localPrefs = localRaw ? JSON.parse(localRaw) : null;
            var prefs = Object.assign({}, serverPrefs || {}, localPrefs || {});
            if (serverPrefs && !localRaw) {
                localStorage.setItem('ulin-a11y-prefs:' + scope, JSON.stringify(serverPrefs));
            }
            var map = {
                contrast: 'a11y-high-contrast',
                invert: 'a11y-invert',
                colorblind: 'a11y-colorblind',
                extradim: 'a11y-extra-dim',
                cursor_guide: 'a11y-cursor-guide',
                spacing: 'a11y-readable-spacing',
                focus: 'a11y-focus-highlight',
                motion: 'a11y-reduce-motion',
                guided_access: 'a11y-guided-access',
                live_caption: 'a11y-live-caption',
                flash_notif: 'a11y-flash-notif',
                audio_mono: 'a11y-audio-mono',
                tts_enabled: 'a11y-tts-active'
            };
            for (var k in map) {
                if (prefs[k]) root.classList.add(map[k]);
            }
            if (prefs.scale && ['100', '115', '130', '150'].indexOf(String(prefs.scale)) !== -1 && String(prefs.scale) !== '100') {
                root.style.fontSize = String(prefs.scale) + '%';
            }
        } catch (e) {}
    })();
</script>
<style id="ulin-critical-boot-css">
    :root {
        --bs-bg: #F7F3EE;
        --bs-card: #FFFFFF;
        --bs-sand: #E8DDD0;
        --bs-border: #E4D9CE;
        --bs-sb: #2E1E16;
        --bs-accent: #9E5A28;
        --bs-text: #2E1E16;
        --bs-muted: #695B52;
    }
    html.dark {
        --bs-bg: #18110D;
        --bs-card: #221813;
        --bs-sand: #382920;
        --bs-border: #3E2D23;
        --bs-sb: #140E0A;
        --bs-accent: #B96C34;
        --bs-text: #F5EDE4;
        --bs-muted: #B9A698;
    }
    html, body {
        margin: 0;
        padding: 0;
        background-color: var(--bs-bg);
        color: var(--bs-text);
    }
    html.ulin-booting body > *:not(#ulin-boot-skeleton) {
        opacity: 0 !important;
        visibility: hidden !important;
        pointer-events: none !important;
    }
    #ulin-boot-skeleton {
        position: fixed;
        inset: 0;
        z-index: 2147483000;
        display: none;
        background-color: var(--bs-bg);
        color: var(--bs-text);
        font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, sans-serif;
        transition: opacity 0.16s ease;
        overflow: hidden;
    }
    html.ulin-booting #ulin-boot-skeleton {
        display: flex;
    }
    #ulin-boot-skeleton.ulin-skel-fade {
        opacity: 0;
        pointer-events: none;
    }
    .ulin-skel-sb {
        display: none;
    }
    @media (min-width: 1024px) {
        .ulin-skel-sb {
            display: flex;
            flex-direction: column;
            width: 256px;
            flex-shrink: 0;
            background: var(--bs-sb);
            padding: 20px 16px;
            gap: 14px;
            box-sizing: border-box;
        }
    }
    .ulin-skel-main {
        flex: 1;
        min-width: 0;
        padding: 20px;
        display: flex;
        flex-direction: column;
        gap: 16px;
        box-sizing: border-box;
    }
    .ulin-skel-box {
        background: var(--bs-card);
        border: 1px solid var(--bs-border);
        border-radius: 16px;
        padding: 18px;
        box-sizing: border-box;
    }
    .ulin-skel-grid {
        display: grid;
        grid-template-columns: repeat(1, minmax(0, 1fr));
        gap: 14px;
    }
    @media (min-width: 640px) {
        .ulin-skel-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    @media (min-width: 1024px) {
        .ulin-skel-grid {
            grid-template-columns: repeat(4, minmax(0, 1fr));
        }
    }
    .ulin-shimmer {
        background: linear-gradient(90deg, var(--bs-sand) 25%, rgba(158, 90, 40, 0.18) 50%, var(--bs-sand) 75%);
        background-size: 200% 100%;
        animation: ulinBootShimmer 1.2s infinite linear;
        border-radius: 10px;
    }
    .ulin-shimmer-sb {
        background: linear-gradient(90deg, rgba(255, 255, 255, 0.08) 25%, rgba(212, 173, 122, 0.22) 50%, rgba(255, 255, 255, 0.08) 75%);
        background-size: 200% 100%;
        animation: ulinBootShimmer 1.2s infinite linear;
        border-radius: 8px;
    }
    @keyframes ulinBootShimmer {
        0% { background-position: 200% 0; }
        100% { background-position: -200% 0; }
    }
    /* Prevent unstyled flash of drawers/icons while external bundle parses without overriding Tailwind @layer utilities */
    html.ulin-booting .hidden { display: none; }
    html.ulin-booting svg { max-width: 100%; height: auto; }
</style>
{{-- Prioritize CSS bundle first, defer external Google Fonts so custom fonts never block first paint --}}
@vite(['resources/css/app.css'])
<link href="{{ $bootFontsHref }}" rel="stylesheet" media="print" onload="this.media='all'" id="ulin-google-font-link">
<noscript><link href="{{ $bootFontsHref }}" rel="stylesheet"></noscript>
@vite(['resources/js/app.js'])
