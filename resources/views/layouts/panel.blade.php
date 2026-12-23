@php
    $activeUser = $activeUser ?? \App\Support\UlinDummyData::activeUser();
    $navItems = [
        [
            'label' => 'Dashboard',
            'route' => 'panel.dashboard',
            'active' => request()->routeIs('panel.dashboard'),
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M3 10.5L12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1v-9.5z"/>',
        ],
        [
            'label' => 'Pengajuan',
            'route' => 'panel.pengajuan',
            'active' => request()->routeIs('panel.pengajuan*'),
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M7 3h7l5 5v13a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1zm7 1v4h4M9 13h6M9 17h4"/>',
        ],
        [
            'label' => 'Persetujuan',
            'route' => 'panel.persetujuan',
            'active' => request()->routeIs('panel.persetujuan*'),
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M5 12.5l4.5 4.5L19 7.5"/>',
        ],
        [
            'label' => 'Peta Respons',
            'route' => 'panel.peta',
            'active' => request()->routeIs('panel.peta*'),
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 4l6 2 5-2v14l-5 2-6-2-5 2V6l5-2zm0 0v14m6-12v14"/>',
        ],
        [
            'label' => 'Tindak Lanjut',
            'route' => 'panel.tindak-lanjut',
            'active' => request()->routeIs('panel.tindak-lanjut*'),
            'icon' => '<circle cx="12" cy="12" r="8.5" stroke-width="1.75"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 7.5V12l3 2"/>',
        ],
        [
            'label' => 'Pelacakan Permohonan',
            'route' => 'panel.pelacakan',
            'active' => request()->routeIs('panel.pelacakan*'),
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M6 19v-6m6 6V5m6 14v-9"/>',
        ],
        [
            'label' => 'Audit Trail',
            'route' => 'panel.audit-trail',
            'active' => request()->routeIs('panel.audit-trail*'),
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M4 7h16M4 12h12M4 17h8"/>',
        ],
        [
            'label' => 'Pengaturan',
            'route' => 'panel.pengaturan',
            'active' => request()->routeIs('panel.pengaturan*'),
            'icon' => '<circle cx="12" cy="12" r="3" stroke-width="1.75"/><path stroke-linecap="round" stroke-width="1.75" d="M12 3v3m0 12v3m9-9h-3M6 12H3"/>',
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'ULin · Unit Layanan Insiden dan Notifikasi')</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/logo/no_bg/symbol_no_bg.png') }}">
    <script>
        if (localStorage.getItem('ulin-theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="bg-ulin-cream text-ulin-espresso min-h-screen antialiased selection:bg-ulin-amber selection:text-[#FAF6F0]">
    {{-- Top-right Fade-in / Fade-out Toast Container --}}
    <div id="ulin-toast-container" class="pointer-events-none fixed top-5 right-5 z-[9999] flex flex-col gap-2.5 items-end"></div>
    @if (session('status'))
        <div id="ulin-flash-message" data-message="{{ session('status') }}" class="hidden"></div>
    @endif

    <div class="min-h-screen flex flex-col lg:flex-row">
        {{-- Mobile Top Bar --}}
        <div class="lg:hidden flex items-center justify-between px-5 py-3.5 bg-[#2E1E16] dark:bg-[#140E0A] text-[#F6EFE6] border-b border-white/10">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                <img src="{{ asset('assets/logo/no_bg/logo_no_bckg.png') }}" alt="Logo Ulin" class="h-7 w-auto object-contain">
                <span class="font-semibold text-base tracking-tight">Ulin</span>
            </a>
            <div class="flex items-center gap-2">
                <x-theme-toggle class="!bg-[#3E2A20] !text-[#F6EFE6] !border-white/15" />
                <button type="button" id="mobile-sidebar-toggle" class="p-2 rounded-lg border border-white/15 text-[#F6EFE6] hover:bg-white/10 cursor-pointer" aria-label="Buka atau tutup menu navigasi">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
            </div>
        </div>

        {{-- Dark Espresso Sidebar (always uses light/white Ulin symbol for crisp contrast) --}}
        <aside id="panel-sidebar" class="hidden lg:flex lg:flex-col lg:w-64 lg:shrink-0 bg-[#2E1E16] dark:bg-[#140E0A] text-[#F6EFE6] px-4 py-6 justify-between border-r border-black/20 transition-all duration-200">
            <div>
                <div class="flex items-center justify-between gap-2 mb-7 px-1">
                    <a href="{{ route('home') }}" class="sidebar-brand flex items-center gap-3 px-2 group min-w-0">
                        <img src="{{ asset('assets/logo/no_bg/logo_no_bckg.png') }}" alt="Logo Ulin" class="h-8 w-auto shrink-0 object-contain transition-transform group-hover:scale-105">
                        <div class="sidebar-label flex flex-col truncate">
                            <span class="font-bold text-lg tracking-tight leading-none text-[#F6EFE6]">ULin</span>
                            <span class="text-[10px] uppercase tracking-wider text-[#D4AD7A] mt-1 truncate">Unit Layanan Insiden</span>
                        </div>
                    </a>

                    <button type="button" id="desktop-sidebar-toggle"
                            class="hidden lg:inline-flex items-center justify-center w-8 h-8 rounded-lg border border-white/15 text-[#F6EFE6]/80 hover:text-[#F6EFE6] hover:bg-white/10 transition-colors cursor-pointer shrink-0"
                            aria-label="Buka atau tutup sidebar"
                            title="Buka / Tutup Sidebar">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 6h16M4 12h10M4 18h16"/>
                        </svg>
                    </button>
                </div>

                <nav class="space-y-1.5" aria-label="Navigasi utama">
                    @foreach ($navItems as $item)
                        <a href="{{ route($item['route']) }}"
                           title="{{ $item['label'] }}"
                           class="sidebar-nav-link flex items-center gap-3 px-4 py-2.5 rounded-full text-sm font-medium transition-colors {{ $item['active'] ? 'bg-[#9E5A28] text-[#FAF6F0] shadow-sm' : 'text-[#F6EFE6]/85 hover:bg-white/10 hover:text-[#F6EFE6]' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                {!! $item['icon'] !!}
                            </svg>
                            <span class="sidebar-label truncate">{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </nav>
            </div>

            <div class="pt-6 mt-6 border-t border-white/10">
                <form method="POST" action="{{ route('panel.logout') }}">
                    @csrf
                    <button type="submit" title="Keluar" class="sidebar-nav-link w-full flex items-center gap-3 px-4 py-2.5 rounded-full text-sm font-medium text-[#F6EFE6]/80 hover:bg-white/10 hover:text-[#F6EFE6] transition-colors cursor-pointer">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M15 19l-7-7 7-7"/>
                        </svg>
                        <span class="sidebar-label">Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- Main Content --}}
        <main class="flex-1 min-w-0 p-4 sm:p-6 lg:p-8">
            <div class="max-w-6xl mx-auto space-y-5">
                {{-- Top Editorial Header Banner --}}
                <header class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#2E1E16] via-[#3E2A20] to-[#9E5A28]/90 dark:from-[#140E0A] dark:via-[#221813] dark:to-[#83471D] text-[#F6EFE6] px-6 py-5 sm:px-8 sm:py-6 shadow-sm">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div class="space-y-1">
                            @hasSection('header_kicker')
                                <p class="text-[11px] uppercase tracking-[0.18em] text-[#D4AD7A] font-medium">@yield('header_kicker')</p>
                            @endif
                            <h1 class="font-editorial text-2xl sm:text-3xl lg:text-[34px] leading-tight tracking-tight text-[#FAF6F0]">
                                @yield('header_title')
                            </h1>
                            @hasSection('header_subtitle')
                                <p class="text-xs sm:text-sm text-[#F6EFE6]/80">@yield('header_subtitle')</p>
                            @endif
                        </div>

                        <div class="flex items-center gap-3 self-start sm:self-center">
                            <x-theme-toggle class="hidden lg:inline-flex !bg-[#1E140E]/55 !text-[#FAF6F0] !border-[#D4AD7A]/35 hover:!border-[#D4AD7A]" />
                            <a href="{{ route('panel.pengaturan') }}" class="inline-flex flex-col px-4 py-2 rounded-xl border border-[#D4AD7A]/35 bg-[#1E140E]/45 hover:bg-[#1E140E]/65 transition-colors text-left min-w-[140px]">
                                <span class="text-xs font-semibold text-[#FAF6F0]">{{ $activeUser['name'] }}</span>
                                <span class="text-[11px] text-[#F6EFE6]/75">{{ $activeUser['role'] }}</span>
                            </a>
                        </div>
                    </div>
                </header>

                @yield('content')
            </div>
        </main>
    </div>

    <x-asisten-ulin-chat />

    <script>
        document.getElementById('mobile-sidebar-toggle')?.addEventListener('click', () => {
            const sidebar = document.getElementById('panel-sidebar');
            sidebar?.classList.toggle('hidden');
            sidebar?.classList.toggle('flex');
            sidebar?.classList.toggle('flex-col');
        });
    </script>
    @stack('scripts')
</body>
</html>
