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
    <link href="{{ \App\Support\UlinDesignSettings::googleFontsHref() }}" rel="stylesheet" id="ulin-google-font-link">
    <script>
        (function () {
            var saved = localStorage.getItem('ulin-theme');
            var def = @json($globalDesign['default_theme']);
            if (saved === 'dark' || (!saved && def === 'dark')) {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>{!! \App\Support\UlinDesignSettings::cssVariables() !!}</style>
    <script>
        window.ULIN_TTS_CONFIG = @json(\App\Support\UlinDesignSettings::ttsConfig());
        window.ULIN_MAPS_CONFIG = @json(['googleApiKey' => (string) config('services.google_maps.api_key')]);
        window.ULIN_ACCOUNT_SCOPE = @json($publicActiveUser ? ('user_' . $publicActiveUser['id']) : 'guest');
    </script>
    @stack('styles')
</head>
<body class="bg-ulin-cream text-ulin-espresso min-h-screen overflow-x-hidden antialiased selection:bg-ulin-amber selection:text-[#FAF6F0]">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-[10000] focus:px-4 focus:py-2 focus:rounded-full focus:bg-[#2E1E16] focus:text-[#FAF6F0] focus:text-xs focus:font-semibold focus:shadow-lg">
        Lewati ke konten utama
    </a>
    {{-- Top-right Fade-in / Fade-out Toast Container --}}
    <div id="ulin-toast-container" class="pointer-events-none fixed top-5 right-5 z-[9999] flex flex-col gap-2.5 items-end"></div>
    @if (session('status'))
        <div id="ulin-flash-message" data-message="{{ session('status') }}" class="hidden"></div>
    @endif
    @if ($errors->any())
        <script id="ulin-server-validation-errors" type="application/json">@json(['keys' => $errors->keys(), 'messages' => $errors->messages()])</script>
    @endif

    <main id="main-content" tabindex="-1" class="outline-none">
        @yield('content')
    </main>
    <x-peralatan-ulin />
    @stack('scripts')
</body>
</html>
