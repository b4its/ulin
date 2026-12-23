<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Ulin · Platform Tata Kelola Darurat')</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/logo/no_bg/symbol_no_bg.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="bg-ulin-cream text-ulin-espresso min-h-screen antialiased selection:bg-ulin-amber selection:text-ulin-cream">
    @yield('content')
    @stack('scripts')
</body>
</html>
