@php
    $globalDesign = \App\Support\UlinDesignSettings::current();
    $publicActiveUser = \App\Support\UlinAuthService::activeUser();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'ULin · Unit Layanan Insiden dan Notifikasi')</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/logo/symbol/logo_light.png') }}?v={{ filemtime(public_path('assets/logo/symbol/logo_light.png')) }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    @include('partials.boot-skeleton-head', [
        'defaultTheme' => $globalDesign['default_theme'],
        'fontsHref' => \App\Support\UlinDesignSettings::googleFontsHref(),
        'accountScope' => $publicActiveUser ? ('user_' . $publicActiveUser['id']) : 'guest',
        'userA11yPrefs' => $publicActiveUser['a11y_preferences'] ?? null,
    ])
    <style>{!! \App\Support\UlinDesignSettings::cssVariables() !!}</style>
    <script>
        window.ULIN_TTS_CONFIG = @json(\App\Support\UlinDesignSettings::ttsConfig());
        window.ULIN_MAPS_CONFIG = @json(['googleApiKey' => (string) config('services.google_maps.api_key')]);
        window.ULIN_ACCOUNT_SCOPE = @json($publicActiveUser ? ('user_' . $publicActiveUser['id']) : 'guest');
        window.ULIN_PANDUAN_PREF = @json(\App\Support\UlinAuthService::panduanBootState($publicActiveUser, request()->routeIs('home')));
    </script>
    @stack('styles')
</head>
<body class="bg-ulin-cream text-ulin-espresso min-h-screen overflow-x-hidden antialiased selection:bg-ulin-amber selection:text-[#FAF6F0]">
    @include('partials.boot-skeleton-body', ['variant' => 'public'])
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-[10000] focus:px-4 focus:py-2 focus:rounded-full focus:bg-[#2E1E16] focus:text-[#FAF6F0] focus:text-xs focus:font-semibold focus:shadow-lg">
        Lewati ke konten utama
    </a>
    {{-- Top-right shadcn/ui Sonner Toaster --}}
    <ol id="ulin-toast-container"
        data-sonner-toaster
        data-rich-colors="true"
        data-position="top-right"
        data-expanded="false"
        role="region"
        aria-label="Notifikasi"
        aria-live="polite"
        tabindex="-1"></ol>
    @if (session('status'))
        <div id="ulin-flash-message" data-message="{{ session('status') }}" class="hidden"></div>
    @endif
    @if (session('error'))
        <div id="ulin-flash-error" data-message="{{ session('error') }}" class="hidden"></div>
    @endif
    @if ($errors->any())
        <script id="ulin-server-validation-errors" type="application/json">@json(['keys' => $errors->keys(), 'messages' => $errors->messages()])</script>
    @endif

    <main id="main-content" tabindex="-1" class="outline-none">
        @yield('content')
    </main>
    @include('partials.sari-audit-preview-modal')
    <x-peralatan-ulin />
    @stack('scripts')
</body>
</html>
