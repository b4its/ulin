@php
    $activeUser = $activeUser ?? \App\Support\UlinAuthService::activeUser();
    $navItems = \App\Support\UlinAuthService::menuForRole($activeUser['role_key']);
    $roleNotifications = \App\Support\UlinWorkflowStore::notificationsForRole($activeUser['role_key']);
    $globalDesign = \App\Support\UlinDesignSettings::current();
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
    <link rel="preconnect" href="https://tile.openstreetmap.org" crossorigin>
    <link rel="dns-prefetch" href="https://tile.openstreetmap.org">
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
    <script>window.ULIN_TTS_CONFIG = @json(\App\Support\UlinDesignSettings::ttsConfig());</script>
    @stack('styles')
</head>
<body class="bg-ulin-cream text-ulin-espresso min-h-screen antialiased selection:bg-ulin-amber selection:text-[#FAF6F0]">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-[10000] focus:px-4 focus:py-2 focus:rounded-full focus:bg-[#2E1E16] focus:text-[#FAF6F0] focus:text-xs focus:font-semibold focus:shadow-lg">
        Lewati ke konten utama
    </a>
    {{-- Top-right Fade-in / Fade-out Toast Container --}}
    <div id="ulin-toast-container" class="pointer-events-none fixed top-5 right-5 z-[9999] flex flex-col gap-2.5 items-end"></div>
    @if (session('status'))
        <div id="ulin-flash-message" data-message="{{ session('status') }}" class="hidden"></div>
    @endif

    <div class="min-h-dvh flex flex-col lg:flex-row">
        {{-- Mobile Top Bar --}}
        <div class="lg:hidden flex items-center justify-between px-5 py-3.5 bg-[#2E1E16] dark:bg-[#140E0A] text-[#F6EFE6] border-b border-white/10">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                <img src="{{ asset('assets/logo/symbol/logo_light.png') }}?v={{ filemtime(public_path('assets/logo/symbol/logo_light.png')) }}" alt="Logo Ulin" class="h-7 w-7 rounded-lg object-contain dark:hidden">
                <img src="{{ asset('assets/logo/symbol/logo_dark.png') }}?v={{ filemtime(public_path('assets/logo/symbol/logo_dark.png')) }}" alt="Logo Ulin" class="hidden dark:block h-7 w-7 rounded-lg object-contain">
                <span class="font-semibold text-base tracking-tight">Ulin</span>
            </a>
            <div class="flex items-center gap-2">
                <button type="button"
                        data-notif-toggle
                        aria-label="Notifikasi peran"
                        class="relative inline-flex items-center justify-center w-9 h-9 rounded-full border border-white/15 bg-[#3E2A20] text-[#F6EFE6] cursor-pointer">
                    <i class="fa-solid fa-bell text-sm"></i>
                    <span data-notif-badge class="absolute -top-0.5 -right-0.5 w-4 h-4 rounded-full bg-[#9E5A28] text-[10px] font-bold text-[#FAF6F0] flex items-center justify-center {{ count($roleNotifications) > 0 ? '' : 'hidden' }}">{{ count($roleNotifications) }}</span>
                </button>
                <x-theme-toggle class="!bg-[#3E2A20] !text-[#F6EFE6] !border-white/15" />
                <button type="button" id="mobile-sidebar-toggle" class="p-2 rounded-lg border border-white/15 text-[#F6EFE6] hover:bg-white/10 cursor-pointer" aria-label="Buka atau tutup menu navigasi">
                    <i class="fa-solid fa-bars text-sm"></i>
                </button>
            </div>
        </div>

        {{-- Mobile Drawer Backdrop --}}
        <div id="mobile-sidebar-backdrop" class="hidden fixed inset-0 z-[9980] bg-black/50 backdrop-blur-xs lg:hidden"></div>

        {{-- Dark Espresso Sidebar (Fixed on all screen sizes, dvh-safe for tablet/mobile landscape) --}}
        <aside id="panel-sidebar" class="hidden fixed inset-y-0 left-0 z-[9985] w-72 h-dvh lg:flex lg:flex-col lg:w-64 bg-[#2E1E16] dark:bg-[#140E0A] text-[#F6EFE6] px-4 py-4 border-r border-black/20 transition-all duration-200">
            {{-- Top Section (Scrollable Navigation) --}}
            <div class="flex-1 min-h-0 overflow-y-auto pr-1">
                <div class="flex items-center justify-between lg:justify-start gap-2 mb-5 px-1">
                    <a href="{{ route('home') }}" class="sidebar-brand flex items-center gap-3 px-2 group min-w-0">
                        <img src="{{ asset('assets/logo/symbol/logo_light.png') }}?v={{ filemtime(public_path('assets/logo/symbol/logo_light.png')) }}" alt="Logo Ulin" class="h-8 w-8 rounded-lg shrink-0 object-contain transition-transform group-hover:scale-105 dark:hidden">
                        <img src="{{ asset('assets/logo/symbol/logo_dark.png') }}?v={{ filemtime(public_path('assets/logo/symbol/logo_dark.png')) }}" alt="Logo Ulin" class="hidden dark:block h-8 w-8 rounded-lg shrink-0 object-contain transition-transform group-hover:scale-105">
                        <div class="sidebar-label flex flex-col truncate">
                            <span class="font-bold text-lg tracking-tight leading-none text-[#F6EFE6]">ULin</span>
                            <span class="text-[10px] uppercase tracking-wider text-[#D4AD7A] mt-1 truncate">Unit Layanan Insiden</span>
                        </div>
                    </a>

                    <button type="button" id="mobile-sidebar-close"
                            class="lg:hidden inline-flex items-center justify-center w-8 h-8 rounded-lg border border-white/15 text-[#F6EFE6]/80 hover:text-[#F6EFE6] hover:bg-white/10 cursor-pointer shrink-0"
                            aria-label="Tutup menu navigasi">
                        <i class="fa-solid fa-xmark text-sm"></i>
                    </button>
                </div>

                <nav class="space-y-1.5 pb-2" aria-label="Navigasi utama">
                    @foreach ($navItems as $item)
                        <a href="{{ route($item['route']) }}"
                           title="{{ $item['label'] }}"
                           class="sidebar-nav-link flex items-center gap-3 px-4 py-2.5 rounded-full text-sm font-medium transition-colors {{ $item['active'] ? 'bg-[#9E5A28] text-[#FAF6F0] shadow-sm' : 'text-[#F6EFE6]/85 hover:bg-white/10 hover:text-[#F6EFE6]' }}">
                            <i class="{{ $item['icon_class'] }} w-4 text-center shrink-0"></i>
                            <span class="sidebar-label truncate">{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </nav>
            </div>

            {{-- Bottom Section (Pinned Profile & Back Link) --}}
            <div class="shrink-0 pt-3 mt-2 border-t border-white/10 space-y-1.5">
                {{-- Active Account Profile with Right-Side Dropdown --}}
                <div class="relative" id="sidebar-profile-wrapper">
                    <button type="button"
                            id="sidebar-profile-toggle"
                            aria-expanded="false"
                            aria-controls="sidebar-profile-dropdown"
                            class="sidebar-nav-link w-full flex items-center justify-between gap-2.5 px-3 py-2.5 rounded-2xl bg-white/5 hover:bg-white/10 text-left transition-colors cursor-pointer">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="w-8 h-8 rounded-full bg-[#9E5A28] text-[#FAF6F0] text-xs font-bold flex items-center justify-center shrink-0">
                                {{ $activeUser['initials'] }}
                            </span>
                            <div class="sidebar-label min-w-0">
                                <p class="text-xs font-semibold text-[#FAF6F0] truncate">{{ $activeUser['name'] }}</p>
                                <p class="text-[11px] text-[#D4AD7A] truncate">{{ $activeUser['role'] }}</p>
                            </div>
                        </div>
                        <i class="sidebar-label fa-solid fa-chevron-right text-[10px] text-[#F6EFE6]/60 shrink-0"></i>
                    </button>

                    {{-- Dropdown (Right-side on Desktop, Upward on Mobile) --}}
                    <div id="sidebar-profile-dropdown"
                         class="hidden absolute bottom-full left-0 mb-2 w-full lg:bottom-0 lg:left-full lg:mb-0 lg:ml-3 lg:w-52 rounded-2xl border border-ulin-border bg-ulin-card text-ulin-espresso shadow-2xl overflow-hidden z-[9993]">
                        <div class="px-4 py-2.5 border-b border-ulin-border bg-ulin-sand/50">
                            <p class="text-xs font-bold truncate">{{ $activeUser['name'] }}</p>
                            <p class="text-[11px] text-ulin-muted truncate">{{ $activeUser['role'] }}</p>
                        </div>
                        <div class="p-1.5 space-y-1">
                            <a href="{{ route('panel.profil') }}"
                               class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold text-ulin-espresso hover:bg-ulin-sand transition-colors">
                                <i class="fa-solid fa-user-pen text-ulin-amber w-4 text-center"></i>
                                <span>Edit Profil</span>
                            </a>
                            <form method="POST" action="{{ route('panel.logout') }}">
                                @csrf
                                <button type="submit"
                                        class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold text-red-700 dark:text-red-400 hover:bg-red-500/10 transition-colors cursor-pointer">
                                    <i class="fa-solid fa-right-from-bracket w-4 text-center"></i>
                                    <span>Logout</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                {{-- Back to Public Home ("Kembali") --}}
                <a href="{{ route('home') }}"
                   title="Kembali"
                   class="sidebar-nav-link w-full flex items-center gap-3 px-4 py-2.5 rounded-full text-sm font-medium text-[#F6EFE6]/80 hover:bg-white/10 hover:text-[#F6EFE6] transition-colors">
                    <i class="fa-solid fa-arrow-left w-4 text-center shrink-0"></i>
                    <span class="sidebar-label">Kembali</span>
                </a>
            </div>
        </aside>

        {{-- Main Content (offset for fixed sidebar on desktop) --}}
        <main id="main-content" tabindex="-1" class="flex-1 min-w-0 lg:pl-64 overflow-x-hidden outline-none transition-all duration-200">
            <div class="max-w-6xl mx-auto space-y-5 px-4 py-4 sm:px-6 sm:py-6 lg:px-8 lg:py-7 pb-24">
                @php
                    $activeIncidentBar = \App\Models\Incident::query()->where('status', 'ACTIVE')->orderByDesc('id')->first();
                    $openCriticalCount = $activeIncidentBar
                        ? \App\Models\Ticket::query()->where('incident_id', $activeIncidentBar->id)->where('urgency_level', 'CRITICAL')->whereNotIn('status', ['CLOSED', 'REJECTED'])->count()
                        : 0;
                @endphp
                @if ($activeIncidentBar)
                    {{-- Persistent Incident Bar (40px strip) --}}
                    <div id="persistent-incident-bar" class="min-h-[40px] flex flex-wrap items-center justify-between gap-2 rounded-xl border border-ulin-border bg-ulin-card px-4 py-1.5 text-xs shadow-xs">
                        <div class="flex flex-wrap items-center gap-2.5 min-w-0">
                            <span class="inline-flex items-center gap-1.5 rounded-md border border-rose-300/70 bg-rose-500/15 px-2.5 py-0.5 text-[10px] font-bold uppercase text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/20 dark:text-rose-200">
                                <i class="fa-solid fa-circle-dot"></i> Siaga {{ \App\Support\UlinPrdService::humanUrgency($activeIncidentBar->severity_level) }}
                            </span>
                            <span class="font-semibold text-ulin-espresso truncate">{{ $activeIncidentBar->title }}</span>
                            <span class="rounded-md bg-ulin-sand/70 px-2 py-0.5 text-[11px] font-semibold tabular-nums text-rose-800 dark:text-rose-300">
                                {{ $openCriticalCount }} Kritis Terbuka
                            </span>
                        </div>
                        <a href="{{ route('panel.pengajuan') }}" class="inline-flex items-center gap-1.5 rounded-lg bg-ulin-amber px-3 py-1 text-[11px] font-semibold text-[#FAF6F0] hover:bg-ulin-amber-hover transition-colors">
                            <i class="fa-solid fa-plus"></i> Ajukan Layanan
                        </a>
                    </div>
                @endif
                {{-- Top Editorial Header Banner --}}
                <header class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#2E1E16] via-[#3E2A20] to-[#9E5A28]/90 dark:from-[#140E0A] dark:via-[#221813] dark:to-[#83471D] text-[#F6EFE6] px-5 py-5 sm:px-8 sm:py-6 shadow-sm">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div class="flex items-start gap-3.5">
                            <button type="button" id="desktop-sidebar-toggle"
                                    class="hidden lg:inline-flex items-center justify-center w-9 h-9 mt-0.5 rounded-xl border border-[#D4AD7A]/35 bg-[#1E140E]/45 text-[#FAF6F0] hover:bg-[#1E140E]/75 hover:border-[#D4AD7A] transition-colors cursor-pointer shrink-0"
                                    aria-label="Buka atau tutup sidebar"
                                    title="Buka / Tutup Sidebar">
                                <i class="fa-solid fa-bars text-sm"></i>
                            </button>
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
                        </div>

                        <div class="flex items-center gap-2.5 sm:gap-3 self-start sm:self-center">
                            {{-- Role-Specific Read-Only Notification Bell --}}
                            <div class="relative hidden lg:block">
                                <button type="button"
                                        data-notif-toggle
                                        aria-label="Notifikasi peran"
                                        title="Notifikasi {{ $activeUser['role'] }}"
                                        class="relative inline-flex items-center justify-center w-9 h-9 rounded-full border border-[#D4AD7A]/35 bg-[#1E140E]/55 text-[#FAF6F0] hover:border-[#D4AD7A] transition-colors cursor-pointer">
                                    <i class="fa-solid fa-bell text-sm"></i>
                                    <span data-notif-badge class="absolute -top-1 -right-1 w-4 h-4 rounded-full bg-[#9E5A28] text-[10px] font-bold text-[#FAF6F0] flex items-center justify-center {{ count($roleNotifications) > 0 ? '' : 'hidden' }}">{{ count($roleNotifications) }}</span>
                                </button>
                            </div>

                            <x-theme-toggle class="hidden lg:inline-flex !bg-[#1E140E]/55 !text-[#FAF6F0] !border-[#D4AD7A]/35 hover:!border-[#D4AD7A]" />
                            <a href="{{ $activeUser['role_key'] === 'pimpinan' ? route('panel.pengaturan') : route('panel.profil') }}" class="inline-flex flex-col px-4 py-2 rounded-xl border border-[#D4AD7A]/35 bg-[#1E140E]/45 hover:bg-[#1E140E]/65 transition-colors text-left min-w-[140px]">
                                <span class="text-xs font-semibold text-[#FAF6F0]">{{ $activeUser['name'] }}</span>
                                <span class="text-[11px] text-[#F6EFE6]/75">{{ $activeUser['role'] }}</span>
                            </a>
                        </div>
                    </div>
                </header>

                {{-- Initial Assets & Page Skeleton (hidden automatically once loaded) --}}
                <div id="ulin-page-skeleton" class="space-y-4 animate-pulse" aria-hidden="true">
                    <div class="h-10 rounded-xl bg-ulin-sand/70"></div>
                    <div class="h-28 rounded-2xl bg-ulin-sand/60"></div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3.5">
                        <div class="h-24 rounded-xl bg-ulin-sand/60"></div>
                        <div class="h-24 rounded-xl bg-ulin-sand/60"></div>
                        <div class="h-24 rounded-xl bg-ulin-sand/60"></div>
                        <div class="h-24 rounded-xl bg-ulin-sand/60"></div>
                    </div>
                </div>

                <div id="ulin-page-ready" class="hidden space-y-5">
                    @yield('content')
                </div>
            </div>
        </main>
    </div>

    <x-peralatan-ulin />

    {{-- Right Slide-Over Role Notification Drawer --}}
    <div id="ulin-notif-backdrop" class="hidden fixed inset-0 z-[9970] bg-black/40 backdrop-blur-[1px] transition-opacity"></div>
    <aside id="ulin-notif-popover"
           role="region"
           aria-hidden="true"
           aria-label="Notifikasi peran {{ $activeUser['role'] }}"
           class="fixed inset-y-0 right-0 z-[9975] w-full sm:w-[440px] max-w-full translate-x-full bg-ulin-card border-l border-ulin-border shadow-2xl transition-transform duration-200 flex flex-col">
        <div class="px-5 py-3.5 border-b border-ulin-border bg-ulin-sand/50 flex items-center justify-between gap-2">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-ulin-amber">Pusat Pemberitahuan</p>
                <p class="text-sm font-bold text-ulin-espresso">Notifikasi {{ $activeUser['role'] }}</p>
                <p class="text-[10px] text-ulin-muted">Maksimal 5 terbaru (maks. 2 minggu)</p>
            </div>
            <button type="button" id="ulin-notif-close" class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-ulin-border bg-ulin-cream text-ulin-espresso hover:bg-ulin-sand cursor-pointer" aria-label="Tutup notifikasi">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>
        <div id="ulin-notif-list" data-poll-url="{{ route('panel.api.notifications') }}" class="flex-1 overflow-y-auto divide-y divide-ulin-border p-2 space-y-1">
            @forelse ($roleNotifications as $notif)
                <div class="px-3.5 py-3 space-y-1 rounded-lg hover:bg-ulin-sand/40 transition-colors">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-bold text-ulin-espresso">{{ $notif['title'] }}</p>
                        <span data-notif-time="{{ $notif['timestamp'] }}" class="text-[10px] tabular-nums text-ulin-muted whitespace-nowrap">{{ $notif['time'] }}</span>
                    </div>
                    <p class="text-xs text-ulin-muted leading-relaxed">{{ $notif['detail'] }}</p>
                </div>
            @empty
                <div class="px-4 py-10 text-center text-xs text-ulin-muted">
                    Belum ada notifikasi baru untuk peran {{ $activeUser['role'] }}.
                </div>
            @endforelse
        </div>
        @if (\App\Support\UlinAuthService::canAccess($activeUser['role_key'], 'notifikasi'))
            <div class="px-5 py-3.5 border-t border-ulin-border bg-ulin-sand/40">
                <a href="{{ route('panel.notifikasi') }}" class="flex items-center justify-center gap-2 rounded-lg bg-ulin-amber px-4 py-2 text-xs font-semibold text-[#FAF6F0] hover:bg-ulin-amber-hover transition-colors">
                    <i class="fa-solid fa-bullhorn text-[11px]"></i>
                    <span>Buat Notifikasi Baru</span>
                </a>
            </div>
        @endif
    </aside>

    <script>
        (() => {
            const sidebar = document.getElementById('panel-sidebar');
            const backdrop = document.getElementById('mobile-sidebar-backdrop');
            const openBtn = document.getElementById('mobile-sidebar-toggle');
            const closeBtn = document.getElementById('mobile-sidebar-close');

            const setMobileDrawer = (open) => {
                if (!sidebar || !backdrop) return;
                sidebar.classList.toggle('hidden', !open);
                sidebar.classList.toggle('flex', open);
                sidebar.classList.toggle('flex-col', open);
                backdrop.classList.toggle('hidden', !open);
            };

            openBtn?.addEventListener('click', () => setMobileDrawer(true));
            closeBtn?.addEventListener('click', () => setMobileDrawer(false));
            backdrop?.addEventListener('click', () => setMobileDrawer(false));

            const notifDrawer = document.getElementById('ulin-notif-popover');
            const notifBackdrop = document.getElementById('ulin-notif-backdrop');
            const notifClose = document.getElementById('ulin-notif-close');
            const setNotifDrawer = (open) => {
                if (!notifDrawer || !notifBackdrop) return;
                notifDrawer.classList.toggle('translate-x-full', !open);
                notifDrawer.setAttribute('aria-hidden', open ? 'false' : 'true');
                notifBackdrop.classList.toggle('hidden', !open);
            };
            document.querySelectorAll('[data-notif-toggle]').forEach((btn) => {
                btn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    const isClosed = notifDrawer?.classList.contains('translate-x-full');
                    setNotifDrawer(Boolean(isClosed));
                });
            });
            notifClose?.addEventListener('click', () => setNotifDrawer(false));
            notifBackdrop?.addEventListener('click', () => setNotifDrawer(false));
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && notifDrawer && !notifDrawer.classList.contains('translate-x-full')) {
                    setNotifDrawer(false);
                }
            });

            const profileBtn = document.getElementById('sidebar-profile-toggle');
            const profileDrop = document.getElementById('sidebar-profile-dropdown');
            const profileWrap = document.getElementById('sidebar-profile-wrapper');
            profileBtn?.addEventListener('click', (e) => {
                e.stopPropagation();
                const isHidden = profileDrop?.classList.toggle('hidden');
                profileBtn.setAttribute('aria-expanded', isHidden ? 'false' : 'true');
            });
            document.addEventListener('click', (e) => {
                if (profileDrop && !profileDrop.classList.contains('hidden') && profileWrap && !profileWrap.contains(e.target)) {
                    profileDrop.classList.add('hidden');
                    profileBtn?.setAttribute('aria-expanded', 'false');
                }
            });
        })();
    </script>
    @include('panel.partials.inspection-drawer')
    <script>
        (function () {
            function revealPage() {
                var sk = document.getElementById('ulin-page-skeleton');
                var rd = document.getElementById('ulin-page-ready');
                if (sk) sk.classList.add('hidden');
                if (rd) rd.classList.remove('hidden');
            }
            if (document.readyState === 'complete') {
                revealPage();
            } else {
                window.addEventListener('load', revealPage, { once: true });
                document.addEventListener('DOMContentLoaded', function () { setTimeout(revealPage, 120); });
            }
        })();
    </script>
    @stack('scripts')
</body>
</html>
