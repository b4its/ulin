@php
    $globalDesign = \App\Support\UlinDesignSettings::current();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'ULin · Unit Layanan Insiden dan Notifikasi')</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/logo/no_bg/symbol_no_bg.png') }}">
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
    @stack('styles')
</head>
<body class="bg-ulin-cream text-ulin-espresso min-h-screen antialiased selection:bg-ulin-amber selection:text-[#FAF6F0]">
    {{-- Top-right Fade-in / Fade-out Toast Container --}}
    <div id="ulin-toast-container" class="pointer-events-none fixed top-5 right-5 z-[9999] flex flex-col gap-2.5 items-end"></div>
    @if (session('status'))
        <div id="ulin-flash-message" data-message="{{ session('status') }}" class="hidden"></div>
    @endif

    @yield('content')
    <x-asisten-ulin-chat />
    @stack('scripts')
</body>
</html>
