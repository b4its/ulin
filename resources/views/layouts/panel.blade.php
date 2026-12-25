@php
    $activeUser = $activeUser ?? \App\Support\UlinAuthService::activeUser();
    $groupedNav = $activeUser ? \App\Support\UlinAuthService::groupedMenuForRole($activeUser['role_key']) : [];
    $notifData = $activeUser ? \App\Services\NotificationService::dropdownForUser((int) $activeUser['id']) : ['unread_count' => 0, 'items' => []];
    $roleNotifications = $notifData['items'];
    $unreadNotifCount = $notifData['unread_count'];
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
    <link rel="preconnect" href="https://server.arcgisonline.com" crossorigin>
    <link rel="dns-prefetch" href="https://server.arcgisonline.com">
    @include('partials.boot-skeleton-head', [
        'defaultTheme' => $globalDesign['default_theme'],
        'fontsHref' => \App\Support\UlinDesignSettings::googleFontsHref(),
        'accountScope' => $activeUser ? ('user_' . $activeUser['id']) : 'guest',
        'userA11yPrefs' => $activeUser['a11y_preferences'] ?? null,
    ])
    <style>{!! \App\Support\UlinDesignSettings::cssVariables() !!}</style>
    <script>
        window.ULIN_TTS_CONFIG = @json(\App\Support\UlinDesignSettings::ttsConfig());
        window.ULIN_MAPS_CONFIG = @json(['googleApiKey' => (string) config('services.google_maps.api_key')]);
        window.ULIN_ACCOUNT_SCOPE = @json($activeUser ? ('user_' . $activeUser['id']) : 'guest');
        window.ULIN_PANDUAN_PREF = @json(\App\Support\UlinAuthService::panduanBootState($activeUser, $activeUser !== null));
    </script>
    @stack('styles')
</head>
<body class="bg-ulin-cream text-[#28211D] dark:text-ulin-espresso min-h-screen antialiased selection:bg-ulin-amber selection:text-[#FAF6F0]">
    @include('partials.boot-skeleton-body', ['variant' => 'panel'])
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-[10000] focus:px-4 focus:py-2 focus:rounded-full focus:bg-[#2E1E16] focus:text-[#FAF6F0] focus:text-xs focus:font-semibold focus:shadow-lg">
        Lewati ke konten utama
    </a>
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

    <div class="min-h-dvh flex flex-col lg:flex-row">
        {{-- Mobile / Tablet Compact Top Bar --}}
        <div class="lg:hidden flex items-center justify-between px-4 py-3 bg-[#2E1E16] dark:bg-[#140E0A] text-[#F7F3EE] border-b border-white/10">
            <a href="{{ route('panel.dashboard') }}" class="flex items-center gap-2.5 min-h-[44px]">
                <img src="{{ asset('assets/logo/symbol/logo_light.png') }}?v={{ filemtime(public_path('assets/logo/symbol/logo_light.png')) }}" alt="Logo ULin" class="h-7 w-7 rounded-lg object-contain dark:hidden">
                <img src="{{ asset('assets/logo/symbol/logo_dark.png') }}?v={{ filemtime(public_path('assets/logo/symbol/logo_dark.png')) }}" alt="Logo ULin" class="hidden dark:block h-7 w-7 rounded-lg object-contain">
                <span class="font-bold text-base tracking-tight">ULin</span>
            </a>
            <div class="flex items-center gap-2">
                <button type="button"
                        data-notif-toggle
                        aria-label="Notifikasi peran"
                        class="relative inline-flex items-center justify-center w-11 h-11 rounded-xl border border-white/15 bg-[#3E2A20] text-[#F7F3EE] cursor-pointer">
                    <i class="fa-solid fa-bell text-sm"></i>
                    <span data-notif-badge class="absolute top-1.5 right-1.5 min-w-[16px] h-4 px-1 rounded-full bg-[#9E5A28] text-[10px] font-bold text-[#FAF6F0] flex items-center justify-center {{ $unreadNotifCount > 0 ? '' : 'hidden' }}">{{ $unreadNotifCount }}</span>
                </button>
                <x-theme-toggle class="!bg-[#3E2A20] !text-[#F7F3EE] !border-white/15 !w-11 !h-11" />
                <button type="button" id="mobile-sidebar-toggle" class="inline-flex items-center justify-center w-11 h-11 rounded-xl border border-white/15 text-[#F7F3EE] hover:bg-white/10 cursor-pointer" aria-label="Buka atau tutup menu navigasi">
                    <i class="fa-solid fa-bars text-sm"></i>
                </button>
            </div>
        </div>

        <div id="mobile-sidebar-backdrop" class="hidden fixed inset-0 z-[9980] bg-black/50 backdrop-blur-xs lg:hidden"></div>

        {{-- Espresso Sidebar (Grouped Navigation, Fixed 256px / Collapsible 80px) --}}
        <aside id="panel-sidebar" class="hidden fixed inset-y-0 left-0 z-[9985] w-72 h-dvh lg:flex lg:flex-col lg:w-64 bg-[#2E1E16] dark:bg-[#140E0A] text-[#F7F3EE] px-3.5 py-4 border-r border-black/20 transition-all duration-200">
            <div class="sidebar-scroll-area flex-1 min-h-0 overflow-y-auto pr-1">
                <div class="sidebar-brand-row flex items-center justify-between lg:justify-start gap-2 mb-5 px-1">
                    <a href="{{ route('panel.dashboard') }}" class="sidebar-brand flex items-center gap-3 px-1.5 group min-w-0">
                        <img src="{{ asset('assets/logo/symbol/logo_light.png') }}?v={{ filemtime(public_path('assets/logo/symbol/logo_light.png')) }}" alt="Logo ULin" class="h-8 w-8 rounded-lg shrink-0 object-contain transition-transform group-hover:scale-105 dark:hidden">
                        <img src="{{ asset('assets/logo/symbol/logo_dark.png') }}?v={{ filemtime(public_path('assets/logo/symbol/logo_dark.png')) }}" alt="Logo ULin" class="hidden dark:block h-8 w-8 rounded-lg shrink-0 object-contain transition-transform group-hover:scale-105">
                        <div class="sidebar-label flex flex-col truncate">
                            <span class="font-bold text-lg tracking-tight leading-none text-[#F7F3EE]">ULin</span>
                            <span class="text-[10px] uppercase tracking-wider text-[#D4AD7A] mt-1 truncate">Unit Layanan Insiden</span>
                        </div>
                    </a>

                    <button type="button" id="mobile-sidebar-close"
                            class="lg:hidden inline-flex items-center justify-center w-10 h-10 rounded-lg border border-white/15 text-[#F7F3EE]/80 hover:text-[#F7F3EE] hover:bg-white/10 cursor-pointer shrink-0"
                            aria-label="Tutup menu navigasi">
                        <i class="fa-solid fa-xmark text-sm"></i>
                    </button>
                </div>

                <nav class="space-y-4 pb-3" aria-label="Navigasi utama">
                    @foreach ($groupedNav as $groupTitle => $items)
                        <div class="space-y-1">
                            <p class="sidebar-label px-3 text-[10px] font-bold uppercase tracking-[0.14em] text-[#D4AD7A]/75">{{ $groupTitle }}</p>
                            @foreach ($items as $item)
                                <a href="{{ route($item['route']) }}"
                                   title="{{ $item['label'] }}"
                                   class="sidebar-nav-link flex items-center gap-3 px-3.5 py-2.5 min-h-[40px] rounded-xl text-[13px] font-medium transition-colors {{ $item['active'] ? 'bg-[#9E5A28] text-[#FAF6F0] shadow-xs font-semibold' : 'text-[#F7F3EE]/85 hover:bg-white/10 hover:text-[#F7F3EE]' }}">
                                    <i class="{{ $item['icon_class'] }} w-4 text-center shrink-0"></i>
                                    <span class="sidebar-label truncate">{{ $item['label'] }}</span>
                                </a>
                            @endforeach
                        </div>
                    @endforeach
                </nav>
            </div>

            {{-- Bottom Section: Active Profile & Logout --}}
            @if ($activeUser)
                <div class="shrink-0 pt-3 mt-2 border-t border-white/10 space-y-1.5">
                    <div class="relative" id="sidebar-profile-wrapper">
                        <button type="button"
                                id="sidebar-profile-toggle"
                                aria-expanded="false"
                                aria-controls="sidebar-profile-dropdown"
                                class="sidebar-nav-link w-full flex items-center justify-between gap-2.5 px-3 py-2.5 rounded-xl bg-white/5 hover:bg-white/10 text-left transition-colors cursor-pointer">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="w-8 h-8 rounded-full bg-[#9E5A28] text-[#FAF6F0] text-xs font-bold flex items-center justify-center shrink-0">
                                    {{ $activeUser['initials'] }}
                                </span>
                                <div class="sidebar-label min-w-0">
                                    <p class="text-xs font-semibold text-[#FAF6F0] truncate">{{ $activeUser['name'] }}</p>
                                    <p class="text-[11px] text-[#D4AD7A] truncate">{{ $activeUser['role'] }}</p>
                                </div>
                            </div>
                            <i class="sidebar-label fa-solid fa-chevron-right text-[10px] text-[#F7F3EE]/60 shrink-0"></i>
                        </button>

                        <div id="sidebar-profile-dropdown"
                             class="hidden absolute bottom-full left-0 mb-2 w-full lg:bottom-0 lg:left-full lg:mb-0 lg:ml-3 lg:w-52 rounded-2xl border border-ulin-border bg-ulin-card text-ulin-espresso shadow-2xl overflow-hidden z-[9993]">
                            <div class="px-4 py-2.5 border-b border-ulin-border bg-ulin-sand/70">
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

                    <a href="{{ route('home') }}"
                       title="Kembali"
                       class="sidebar-nav-link w-full flex items-center gap-3 px-3.5 py-2 rounded-xl text-xs font-medium text-[#F7F3EE]/75 hover:bg-white/10 hover:text-[#F7F3EE] transition-colors">
                        <i class="fa-solid fa-arrow-left w-4 text-center shrink-0"></i>
                        <span class="sidebar-label">Kembali</span>
                    </a>
                </div>
            @endif
        </aside>

        {{-- Main Content Area --}}
        <main id="main-content" tabindex="-1" class="flex-1 min-w-0 lg:pl-64 overflow-x-hidden outline-none transition-all duration-200">
            <div class="max-w-[1400px] mx-auto space-y-4 px-4 py-4 sm:px-6 sm:py-5 lg:px-8 lg:py-6 pb-24">
                {{-- Compact Institutional Topbar --}}
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-ulin-border bg-ulin-card px-4 py-3 sm:px-5 shadow-2xs">
                    <div class="flex items-center gap-3 min-w-0">
                        <button type="button" id="desktop-sidebar-toggle"
                                class="hidden lg:inline-flex items-center justify-center w-9 h-9 rounded-xl border border-ulin-border bg-ulin-sand/70 text-ulin-espresso hover:border-ulin-amber transition-colors cursor-pointer shrink-0"
                                aria-label="Buka atau tutup sidebar"
                                title="Buka / Tutup Sidebar">
                            <i class="fa-solid fa-bars text-sm"></i>
                        </button>
                        <div class="min-w-0">
                            @hasSection('header_kicker')
                                <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-ulin-amber truncate">@yield('header_kicker')</p>
                            @endif
                            <h1 class="text-lg sm:text-xl font-bold tracking-tight text-ulin-espresso truncate">
                                @hasSection('header_title') @yield('header_title') @else @yield('title', 'ULin') @endif
                            </h1>
                            @hasSection('header_subtitle')
                                <p class="text-xs text-ulin-muted truncate hidden sm:block">@yield('header_subtitle')</p>
                            @endif
                        </div>
                    </div>

                    @if ($activeUser)
                        <div class="flex items-center gap-2.5 shrink-0">
                            <button type="button"
                                    data-notif-toggle
                                    aria-label="Notifikasi peran"
                                    title="Notifikasi {{ $activeUser['role'] }}"
                                    class="hidden lg:inline-flex relative items-center justify-center w-10 h-10 rounded-xl border border-ulin-border bg-ulin-sand/60 text-ulin-espresso hover:border-ulin-amber transition-colors cursor-pointer">
                                <i class="fa-solid fa-bell text-sm"></i>
                                <span data-notif-badge class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-[#B42318] text-[10px] font-bold text-white flex items-center justify-center {{ $unreadNotifCount > 0 ? '' : 'hidden' }}">{{ $unreadNotifCount }}</span>
                            </button>

                            <x-theme-toggle class="hidden lg:inline-flex !w-10 !h-10 !rounded-xl" />

                            <a href="{{ route('panel.profil') }}" class="inline-flex items-center gap-2.5 px-3 py-1.5 rounded-xl border border-ulin-border bg-ulin-sand/50 hover:border-ulin-amber transition-colors">
                                <span class="w-7 h-7 rounded-full bg-[#2E1E16] text-[#FAF6F0] text-[11px] font-bold flex items-center justify-center shrink-0">{{ $activeUser['initials'] }}</span>
                                <span class="hidden sm:block text-left">
                                    <span class="block text-xs font-semibold text-ulin-espresso leading-tight">{{ $activeUser['name'] }}</span>
                                    <span class="block text-[10px] text-ulin-muted leading-tight">{{ $activeUser['role'] }}</span>
                                </span>
                            </a>
                        </div>
                    @endif
                </div>

                @php
                    $activeIncidentBar = \App\Models\Incident::query()->where('status', 'ACTIVE')->orderByDesc('id')->first();
                    $openCriticalCount = $activeIncidentBar
                        ? \App\Models\Ticket::query()->where('incident_id', $activeIncidentBar->id)->where('urgency_level', 'CRITICAL')->whereNotIn('status', ['CLOSED', 'REJECTED', 'CANCELLED'])->count()
                        : 0;
                @endphp
                @if ($activeIncidentBar)
                    <div id="persistent-incident-bar" class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[#B42318]/25 bg-[#B42318]/5 dark:bg-[#B42318]/15 px-4 py-2 text-xs">
                        <div class="flex flex-wrap items-center gap-2 min-w-0">
                            <span class="inline-flex items-center gap-1.5 rounded-md bg-[#B42318] px-2 py-0.5 text-[10px] font-bold uppercase text-white">
                                <i class="fa-solid fa-triangle-exclamation"></i> Siaga {{ \App\Support\UlinPrdService::humanUrgency($activeIncidentBar->severity_level) }}
                            </span>
                            <span class="font-semibold text-ulin-espresso truncate">{{ $activeIncidentBar->title }}</span>
                            @if ($openCriticalCount > 0)
                                <span class="rounded-md bg-[#7F1D1D] dark:bg-[#4A100D] border border-[#991B1B]/40 dark:border-rose-400/20 px-2.5 py-0.5 text-[11px] font-semibold text-[#FDE2E1] dark:text-[#EBB4B0]">
                                    Kritis Aktif
                                </span>
                            @endif
                        </div>
                        @if ($activeUser && \App\Support\UlinAuthService::canAccess($activeUser['role_key'], 'pengajuan'))
                            <a href="{{ route('panel.pengajuan') }}" class="inline-flex items-center gap-1.5 rounded-lg bg-ulin-amber px-3 py-1.5 text-[11px] font-semibold text-[#FAF6F0] hover:bg-ulin-amber-hover transition-colors">
                                <i class="fa-solid fa-plus"></i> Ajukan Layanan
                            </a>
                        @endif
                    </div>
                @endif

                <div id="ulin-page-skeleton" class="space-y-4 animate-pulse" aria-hidden="true">
                    <div class="h-10 rounded-xl bg-ulin-sand/70"></div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3.5">
                        <div class="h-24 rounded-xl bg-ulin-sand/60"></div>
                        <div class="h-24 rounded-xl bg-ulin-sand/60"></div>
                        <div class="h-24 rounded-xl bg-ulin-sand/60"></div>
                        <div class="h-24 rounded-xl bg-ulin-sand/60"></div>
                    </div>
                </div>

                <div id="ulin-page-ready" class="hidden space-y-5">
                    @if ($errors->any())
                        <script id="ulin-server-validation-errors" type="application/json">@json(['keys' => $errors->keys(), 'messages' => $errors->messages()])</script>
                        <div class="rounded-xl border border-[#B42318]/40 bg-[#B42318]/10 px-4 py-3 text-xs text-[#B42318] dark:text-rose-200">
                            <p class="font-bold"><i class="fa-solid fa-circle-exclamation mr-1"></i> Data belum lengkap / perlu diperbaiki pada bagian berikut:</p>
                            <ul class="mt-1.5 space-y-1">
                                @foreach ($errors->messages() as $errField => $errMsgs)
                                    @foreach ($errMsgs as $errMsg)
                                        <li>
                                            <button type="button" data-ulin-jump-error="{{ $errField }}" class="text-left underline decoration-rose-400/70 hover:text-ulin-espresso cursor-pointer">
                                                <i class="fa-solid fa-arrow-right text-[10px] mr-1"></i>{{ $errMsg }}
                                            </button>
                                        </li>
                                    @endforeach
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    @yield('content')
                </div>
            </div>
        </main>
    </div>

    <x-peralatan-ulin />

    {{-- Global Center Delete Confirmation Modal --}}
    <div id="ulin-delete-confirm-modal"
         role="dialog"
         aria-modal="true"
         aria-labelledby="ulin-delete-confirm-title"
         class="hidden fixed inset-0 z-[9999] items-center justify-center p-4 bg-black/60 backdrop-blur-xs">
        <div class="w-full max-w-sm rounded-2xl border border-ulin-border bg-ulin-card shadow-2xl overflow-hidden">
            <div class="p-5 space-y-3">
                <div class="flex items-start gap-3">
                    <span class="w-10 h-10 rounded-xl bg-rose-500/15 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-triangle-exclamation text-base"></i>
                    </span>
                    <div class="min-w-0">
                        <h3 id="ulin-delete-confirm-title" class="font-editorial text-lg text-ulin-espresso">Konfirmasi Hapus Data</h3>
                        <p id="ulin-delete-confirm-message" class="mt-1 text-xs text-ulin-muted leading-relaxed">Apakah Anda yakin ingin menghapus data ini?</p>
                    </div>
                </div>
                <div class="pt-2 flex items-center justify-end gap-2.5 border-t border-ulin-border/60">
                    <button type="button" id="ulin-delete-confirm-cancel"
                            class="px-4 py-2 rounded-xl border border-ulin-border bg-ulin-cream text-xs font-semibold text-ulin-espresso hover:bg-ulin-sand cursor-pointer">
                        Batal
                    </button>
                    <button type="button" id="ulin-delete-confirm-submit"
                            class="px-4 py-2 rounded-xl bg-[#B42318] hover:bg-[#911B12] text-xs font-semibold text-[#FAF6F0] cursor-pointer inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-trash-can text-[11px]"></i>
                        <span>Ya, Hapus</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Right Slide-Over Personal Notification Drawer --}}
    <div id="ulin-notif-backdrop" class="hidden fixed inset-0 z-[9970] bg-black/40 backdrop-blur-[1px] transition-opacity"></div>
    <aside id="ulin-notif-popover"
           role="region"
           aria-hidden="true"
           aria-label="Notifikasi {{ $activeUser['role'] ?? 'Pengguna' }}"
           class="fixed inset-y-0 right-0 z-[9975] w-full sm:w-[440px] max-w-full translate-x-full bg-ulin-card border-l border-ulin-border shadow-2xl transition-transform duration-200 flex flex-col">
        <div class="px-5 py-3.5 border-b border-ulin-border bg-ulin-sand/60 flex items-center justify-between gap-2">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-ulin-amber">Pusat Pemberitahuan</p>
                <p class="text-sm font-bold text-ulin-espresso">Notifikasi {{ $activeUser['role'] ?? '' }}</p>
                <p class="text-[10px] text-ulin-muted">Menampilkan hingga 5 terbaru (14 hari terakhir)</p>
            </div>
            <div class="flex items-center gap-1.5">
                @if ($unreadNotifCount > 0)
                    <form method="POST" action="{{ route('panel.notifikasi.read-all') }}">
                        @csrf
                        <button type="submit" class="rounded-lg border border-ulin-border bg-ulin-card px-2.5 py-1.5 text-[11px] font-semibold text-ulin-espresso hover:border-ulin-amber cursor-pointer">
                            Tandai semua dibaca
                        </button>
                    </form>
                @endif
                <button type="button" id="ulin-notif-close" class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-ulin-border bg-ulin-cream text-ulin-espresso hover:bg-ulin-sand cursor-pointer" aria-label="Tutup notifikasi">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>
        </div>
        <div id="ulin-notif-list" data-poll-url="{{ route('panel.api.notifications') }}" class="flex-1 overflow-y-auto divide-y divide-ulin-border p-2 space-y-1">
            @forelse ($roleNotifications as $notif)
                <a href="{{ $notif['action_url'] ?? route('panel.notifikasi.riwayat') }}" class="block px-3.5 py-3 space-y-1 rounded-lg hover:bg-ulin-sand/50 transition-colors {{ ! ($notif['is_read'] ?? true) ? 'bg-ulin-amber/5 border-l-2 border-ulin-amber' : '' }}">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-bold text-ulin-espresso">{{ $notif['title'] }}</p>
                        <span data-notif-time="{{ $notif['timestamp'] }}" class="text-[10px] tabular-nums text-ulin-muted whitespace-nowrap">{{ $notif['time'] }}</span>
                    </div>
                    <p class="text-xs text-ulin-muted leading-relaxed">{{ $notif['detail'] }}</p>
                </a>
            @empty
                <div class="px-4 py-10 text-center text-xs text-ulin-muted">
                    Belum ada notifikasi baru.
                </div>
            @endforelse
        </div>
        <div class="px-5 py-3.5 border-t border-ulin-border bg-ulin-sand/40 flex flex-wrap items-center justify-between gap-2">
            <a href="{{ route('panel.notifikasi.riwayat') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-ulin-border bg-ulin-card px-3.5 py-2 text-xs font-semibold text-ulin-espresso hover:border-ulin-amber transition-colors">
                <i class="fa-solid fa-clock-rotate-left text-[11px]"></i>
                <span>Riwayat Lengkap</span>
            </a>
            @if ($activeUser && \App\Support\UlinAuthService::canAccess($activeUser['role_key'], 'notifikasi'))
                <a href="{{ route('panel.notifikasi') }}" class="inline-flex items-center gap-1.5 rounded-lg bg-ulin-amber px-3.5 py-2 text-xs font-semibold text-[#FAF6F0] hover:bg-ulin-amber-hover transition-colors">
                    <i class="fa-solid fa-bullhorn text-[11px]"></i>
                    <span>Buat Siaran</span>
                </a>
            @endif
        </div>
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
    @include('partials.sari-audit-preview-modal')
    @includeWhen(session()->has('guest_account_card'), 'panel.partials.guest-account-modal')
    <script>
        (function () {
            function revealPage() {
                var sk = document.getElementById('ulin-page-skeleton');
                var rd = document.getElementById('ulin-page-ready');
                if (sk) sk.classList.add('hidden');
                if (rd) rd.classList.remove('hidden');
                window.dispatchEvent(new Event('ulin:page-ready'));
                window.dispatchEvent(new Event('resize'));
            }
            if (document.readyState === 'interactive' || document.readyState === 'complete') {
                requestAnimationFrame(revealPage);
            } else {
                document.addEventListener('DOMContentLoaded', function () { requestAnimationFrame(revealPage); }, { once: true });
                window.addEventListener('load', revealPage, { once: true });
            }
        })();
    </script>
    @stack('scripts')
</body>
</html>
