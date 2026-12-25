@php
    $chatActiveUser = \App\Support\UlinAuthService::activeUser();
    $initialSariGreeting = 'Halo! Saya Sari yang akan memandu anda, tanyakan tentang pengajuan, insiden aktif, dan apa yang bisa anda lakukan';
    $chatSessionSubtitle = $chatActiveUser
        ? "Sesi: {$chatActiveUser['name']} ({$chatActiveUser['role']})"
        : 'Siaga · Siap membantu';
@endphp
{{-- Unified "Peralatan Ulin" Floating Launcher (Bottom-Right, All Pages) --}}
<div id="peralatan-ulin-root" class="fixed bottom-5 right-5 z-[9990] flex flex-col items-end gap-3">
    {{-- 1. Asisten Ulin Chat Panel (Modal -> Auto Right Slide-Over on Typing) --}}
    <section id="asisten-ulin-panel"
             role="dialog"
             aria-modal="false"
             aria-label="Asisten Ulin"
             data-chat-mode="modal"
             class="hidden w-[calc(100vw-2.5rem)] sm:w-[370px] max-h-[84dvh] rounded-3xl border border-ulin-border bg-ulin-card shadow-2xl overflow-hidden flex flex-col transition-all duration-200">
        <div class="bg-[#2E1E16] dark:bg-[#140E0A] text-[#FAF6F0] px-5 py-4 flex items-center justify-between gap-3 border-b border-white/10 shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-[#9E5A28] flex items-center justify-center shrink-0">
                    <img src="{{ asset('assets/logo/no_bg/logo_no_bckg.png') }}" alt="Asisten Ulin" class="h-5 w-auto object-contain">
                </div>
                <div>
                    <h2 class="text-sm font-bold leading-tight text-[#FAF6F0]">Asisten Ulin</h2>
                    <p class="text-[11px] text-[#D4AD7A] flex items-center gap-1.5 mt-0.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                        <span>{{ $chatSessionSubtitle }}</span>
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-1">
                <button type="button" id="asisten-ulin-reset"
                        class="w-8 h-8 rounded-full hover:bg-white/10 flex items-center justify-center text-[#FAF6F0]/80 hover:text-[#FAF6F0] transition-colors cursor-pointer"
                        title="Mulai sesi obrolan baru"
                        aria-label="Mulai sesi obrolan baru">
                    <i class="fa-solid fa-rotate-right text-xs"></i>
                </button>
                <button type="button" id="asisten-ulin-expand"
                        class="w-8 h-8 rounded-full hover:bg-white/10 flex items-center justify-center text-[#FAF6F0]/80 hover:text-[#FAF6F0] transition-colors cursor-pointer"
                        title="Layar penuh (Slide kanan)"
                        aria-label="Layar penuh Asisten Ulin">
                    <i class="fa-solid fa-up-right-and-down-left-from-center text-xs"></i>
                </button>
                <button type="button" id="asisten-ulin-close"
                        class="w-8 h-8 rounded-full hover:bg-white/10 flex items-center justify-center text-[#FAF6F0]/80 hover:text-[#FAF6F0] transition-colors cursor-pointer"
                        aria-label="Tutup Asisten Ulin">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>
        </div>

        {{-- Live2D / Blender-Rigged Character Stage (Sari) --}}
        <div id="avatar-stage" class="avatar-stage">
            <div class="avatar-stage-viewport">
                <div id="avatar-stage-canvas" class="avatar-stage-canvas" tabindex="0" role="button" aria-label="Interaksi karakter Live2D Sari"></div>
                <div class="avatar-hud-top">
                    <span class="avatar-nameplate">SARI · ASISTEN ULIN</span>
                </div>
            </div>
            <div class="avatar-caption-bar">
                <p id="avatar-caption" class="avatar-caption truncate">Posko siap membantu layanan darurat ULin.</p>
                <div class="flex items-center gap-1 shrink-0">
                    <button type="button" id="btn-avatar-shrink" class="avatar-mini-btn" title="Perkecil layar karakter" aria-label="Perkecil tinggi karakter"><i class="fa-solid fa-chevron-up text-[10px]"></i></button>
                    <button type="button" id="btn-avatar-grow" class="avatar-mini-btn" title="Perbesar layar karakter" aria-label="Perbesar tinggi karakter"><i class="fa-solid fa-chevron-down text-[10px]"></i></button>
                    <button type="button" id="btn-avatar-voice" class="avatar-mini-btn">Suara</button>
                    <button type="button" id="btn-avatar-collapse" class="avatar-mini-btn">Ringkas</button>
                </div>
            </div>
        </div>

        {{-- Draggable Resize Handle for Character Viewport --}}
        <div id="avatar-resize-handle"
             class="avatar-resize-handle"
             role="separator"
             aria-orientation="horizontal"
             aria-label="Ubah tinggi layar karakter"
             title="Geser naik/turun untuk ubah ukuran karakter">
            <span class="avatar-resize-grip"></span>
        </div>

        <div id="asisten-ulin-messages"
             data-default-greeting="{{ $initialSariGreeting }}"
             class="p-3.5 sm:p-4 space-y-3 flex-1 min-h-[120px] max-h-[40dvh] overflow-y-auto bg-ulin-cream/55 text-xs sm:text-sm">
            <div class="flex items-start gap-2.5">
                <div class="max-w-[85%] rounded-2xl rounded-tl-sm bg-ulin-card border border-ulin-border px-3.5 py-2.5 text-ulin-espresso shadow-xs">
                    <p class="leading-relaxed">{{ $initialSariGreeting }}</p>
                </div>
            </div>
        </div>

        <div class="px-3 sm:px-4 py-2 border-t border-ulin-border bg-ulin-card flex items-center justify-between gap-2 shrink-0">
            <button type="button"
                    id="asisten-quick-toggle"
                    aria-expanded="false"
                    aria-controls="asisten-quick-menu"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-ulin-sand hover:bg-ulin-sand-deep text-[11px] font-semibold text-ulin-espresso transition-colors cursor-pointer">
                <i class="fa-solid fa-bolt text-ulin-amber"></i>
                <span>Pertanyaan Cepat</span>
                <i class="fa-solid fa-chevron-left text-[9px] text-ulin-muted"></i>
            </button>
            <span class="text-[10px] text-ulin-muted hidden sm:inline">Pilih topik instan atau ketik langsung</span>
        </div>

        {{-- Interactive Map Picker Widget (Only visible during guided pengajuan/laporan location step) --}}
        <div id="asisten-chat-map-wrap" class="hidden border-t border-ulin-border bg-ulin-cream/90 p-3 space-y-2 max-h-[38dvh] overflow-y-auto shrink-0 text-xs">
            <div class="flex items-center justify-between gap-2">
                <p class="font-bold text-ulin-espresso flex items-center gap-1.5">
                    <i class="fa-solid fa-map-location-dot text-ulin-amber"></i>
                    <span>Pilih Lokasi Kejadian (Samarinda)</span>
                </p>
                <button type="button" id="asisten-chat-gps-btn"
                        class="inline-flex items-center gap-1 rounded-lg border border-ulin-border bg-ulin-card px-2 py-1 text-[11px] font-semibold text-ulin-espresso hover:border-ulin-amber cursor-pointer">
                    <i class="fa-solid fa-location-crosshairs text-ulin-amber"></i> GPS
                </button>
            </div>
            <div class="flex items-center gap-1.5">
                <input id="asisten-chat-map-search" type="text" placeholder="Cari lokasi di Samarinda..."
                       class="flex-1 rounded-lg border border-ulin-border bg-ulin-card px-2.5 py-1.5 text-[11px] text-ulin-espresso focus:outline-none focus:border-ulin-amber">
                <button type="button" id="asisten-chat-map-search-btn"
                        class="rounded-lg bg-ulin-sand hover:bg-ulin-sand-deep px-2.5 py-1.5 text-[11px] font-semibold text-ulin-espresso cursor-pointer">
                    Cari
                </button>
            </div>
            <div id="asisten-chat-map" class="h-[120px] sm:h-[145px] w-full rounded-xl border border-ulin-border overflow-hidden"></div>
            <input type="hidden" id="asisten-chat-lat" value="">
            <input type="hidden" id="asisten-chat-lng" value="">
            <input type="hidden" id="asisten-chat-location-text" value="">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p id="asisten-chat-summary-place" class="text-[11px] text-ulin-muted truncate min-w-0 flex-1">Klik peta atau gunakan GPS untuk menandai titik.</p>
                <div class="flex items-center gap-1.5 shrink-0">
                    <button type="button" id="asisten-chat-map-clear"
                            class="hidden rounded-lg border border-red-300 bg-ulin-card px-2.5 py-1.5 text-[11px] font-semibold text-red-600 hover:bg-red-50 cursor-pointer">
                        Hapus Lokasi
                    </button>
                    <button type="button" id="asisten-chat-map-confirm"
                            class="rounded-lg bg-ulin-amber hover:bg-ulin-amber-hover px-3 py-1.5 text-[11px] font-semibold text-[#FAF6F0] cursor-pointer">
                        Gunakan Lokasi Ini
                    </button>
                </div>
            </div>
        </div>

        {{-- Document Upload Bar (ONLY active & visible during guided pengajuan/laporan document step) --}}
        <div id="asisten-chat-upload-wrap" class="hidden border-t border-ulin-border bg-ulin-sand/60 px-3 py-2 space-y-2 max-h-[34dvh] overflow-y-auto shrink-0 text-xs">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <label for="asisten-chat-file-input" class="flex-1 flex items-center gap-2 min-w-0 cursor-pointer">
                    <span class="inline-flex items-center gap-1 rounded-lg bg-ulin-card border border-ulin-border px-2.5 py-1 text-[11px] font-semibold text-ulin-espresso hover:border-ulin-amber shrink-0">
                        <i class="fa-solid fa-paperclip text-ulin-amber"></i> Pilih Bukti (PDF/Gambar)
                    </span>
                    <span id="asisten-chat-file-name" class="text-[11px] text-ulin-muted truncate">Belum ada file dipilih (maks 5MB)</span>
                    <input id="asisten-chat-file-input" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" disabled class="hidden">
                </label>
                <div class="flex items-center gap-1.5 shrink-0">
                    <button type="button" id="asisten-chat-file-preview" class="hidden rounded-md border border-ulin-border bg-ulin-card px-2 py-1 text-[11px] font-semibold text-ulin-espresso hover:border-ulin-amber cursor-pointer">
                        <i class="fa-solid fa-eye text-ulin-amber mr-1"></i>Pratinjau
                    </button>
                    <button type="button" id="asisten-chat-file-change" class="hidden rounded-md border border-ulin-border bg-ulin-card px-2 py-1 text-[11px] font-semibold text-ulin-espresso hover:border-ulin-amber cursor-pointer">
                        Ganti
                    </button>
                    <button type="button" id="asisten-chat-file-clear" class="hidden rounded-md border border-red-300 bg-ulin-card px-2 py-1 text-[11px] font-semibold text-red-600 hover:bg-red-50 cursor-pointer">
                        Hapus
                    </button>
                </div>
            </div>
            <div id="asisten-chat-file-preview-box" class="hidden rounded-xl border border-ulin-border bg-ulin-card p-2"></div>
        </div>

        <form id="asisten-ulin-form" class="p-3 border-t border-ulin-border bg-ulin-card flex items-center gap-2 shrink-0">
            <input id="asisten-ulin-input"
                   type="text"
                   autocomplete="off"
                   placeholder="Tanyakan Sari.."
                   class="flex-1 rounded-full border border-ulin-border bg-ulin-cream/60 px-4 py-2 text-xs sm:text-sm text-ulin-espresso placeholder:text-ulin-muted/70 focus:outline-none focus:ring-2 focus:ring-ulin-amber">
            <button type="submit"
                    aria-label="Kirim pesan"
                    class="w-9 h-9 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-[#FAF6F0] flex items-center justify-center shrink-0 transition-colors cursor-pointer">
                <i class="fa-solid fa-paper-plane text-xs"></i>
            </button>
        </form>
    </section>

    {{-- Interactive Quick-Questions Left-Side Dropdown Menu --}}
    <div id="asisten-quick-menu"
         role="dialog"
         aria-label="Daftar Pertanyaan Cepat"
         class="hidden fixed z-[9996] w-64 max-w-[calc(100vw-2rem)] rounded-2xl border border-ulin-border bg-ulin-card shadow-2xl overflow-hidden transition-all duration-150">
        <div class="px-3.5 py-2.5 bg-[#2E1E16] dark:bg-[#140E0A] text-[#FAF6F0] flex items-center justify-between gap-2">
            <span class="text-xs font-bold flex items-center gap-1.5">
                <i class="fa-solid fa-bolt text-[#D4AD7A]"></i>
                <span>Pertanyaan Cepat</span>
            </span>
            <button type="button" id="asisten-quick-close"
                    class="w-6 h-6 rounded-full hover:bg-white/15 flex items-center justify-center text-[#FAF6F0]/80 hover:text-[#FAF6F0] cursor-pointer"
                    aria-label="Tutup pertanyaan cepat">
                <i class="fa-solid fa-xmark text-xs"></i>
            </button>
        </div>
        <div class="p-2 space-y-1 max-h-64 overflow-y-auto bg-ulin-cream/40">
            @foreach ([
                'Cara buat pengajuan?',
                'Info insiden aktif',
                'Tugas yang menunggu saya',
                'Preview dokumen & status terbaru',
                'Apa yang bisa saya lakukan?',
                'Buka peta respons',
            ] as $prompt)
                <button type="button"
                        data-asisten-prompt="{{ $prompt }}"
                        class="w-full text-left px-3 py-2 rounded-xl bg-ulin-card hover:bg-ulin-sand border border-ulin-border/60 text-xs font-medium text-ulin-espresso transition-colors cursor-pointer flex items-center justify-between gap-2">
                    <span>{{ $prompt }}</span>
                    <i class="fa-solid fa-arrow-right text-[10px] text-ulin-amber shrink-0"></i>
                </button>
            @endforeach
        </div>
    </div>

    {{-- 2. Aksesibilitas Panel (4 Kategori Utama: Visual, Audio, Fisik, Fokus) --}}
    <section id="ulin-a11y-panel"
             role="dialog"
             aria-modal="false"
             aria-labelledby="ulin-a11y-title"
             data-panel-mode="modal"
             class="hidden w-[calc(100vw-2rem)] sm:w-[24.5rem] max-h-[78dvh] rounded-3xl border border-ulin-border bg-ulin-card shadow-2xl overflow-hidden flex flex-col transition-all duration-200">
        <div class="bg-[#2E1E16] dark:bg-[#140E0A] text-[#FAF6F0] px-5 py-3.5 flex items-center justify-between gap-3 border-b border-white/10 shrink-0">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="w-8 h-8 rounded-xl bg-[#9E5A28] flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-universal-access text-sm"></i>
                </span>
                <div class="min-w-0">
                    <div class="flex items-center gap-1.5">
                        <h2 id="ulin-a11y-title" class="text-sm font-bold leading-tight text-[#FAF6F0] truncate">Aksesibilitas</h2>
                        <span id="ulin-a11y-active-badge" class="hidden whitespace-nowrap shrink-0 rounded-full bg-[#9E5A28] px-2 py-0.5 text-[10px] font-bold leading-none text-[#FAF6F0]">0 Aktif</span>
                    </div>
                    <p class="text-[11px] text-[#D4AD7A] truncate">4 Kategori Alat Bantu Perangkat</p>
                </div>
            </div>
            <div class="flex items-center gap-1 shrink-0">
                <button type="button"
                        id="ulin-a11y-expand"
                        title="Layar penuh (Slide kanan)"
                        aria-label="Layar penuh panel aksesibilitas"
                        class="w-8 h-8 rounded-full hover:bg-white/10 flex items-center justify-center text-[#FAF6F0]/80 hover:text-[#FAF6F0] transition-colors cursor-pointer">
                    <i class="fa-solid fa-up-right-and-down-left-from-center text-xs"></i>
                </button>
                <button type="button"
                        id="ulin-a11y-close"
                        aria-label="Tutup panel aksesibilitas"
                        class="w-8 h-8 rounded-full hover:bg-white/10 flex items-center justify-center text-[#FAF6F0]/80 hover:text-[#FAF6F0] transition-colors cursor-pointer">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>
        </div>

        {{-- Category Tabs --}}
        <div role="tablist" aria-label="Kategori Aksesibilitas" class="px-3 py-2.5 bg-ulin-sand/65 border-b border-ulin-border grid grid-cols-4 gap-1 shrink-0 text-[11px] font-semibold">
            @foreach ([
                'visual' => ['icon' => 'fa-eye', 'label' => 'Visual'],
                'audio' => ['icon' => 'fa-ear-listen', 'label' => 'Audio'],
                'fisik' => ['icon' => 'fa-hand-pointer', 'label' => 'Fisik'],
                'fokus' => ['icon' => 'fa-brain', 'label' => 'Fokus'],
            ] as $catKey => $catMeta)
                <button type="button"
                        role="tab"
                        id="ulin-a11y-tab-{{ $catKey }}"
                        aria-selected="{{ $catKey === 'visual' ? 'true' : 'false' }}"
                        aria-controls="ulin-a11y-pane-{{ $catKey }}"
                        data-a11y-tab="{{ $catKey }}"
                        class="py-1.5 px-1.5 rounded-xl flex flex-col sm:flex-row items-center justify-center gap-1 transition-colors cursor-pointer {{ $catKey === 'visual' ? 'bg-ulin-amber text-[#FAF6F0]' : 'text-ulin-espresso hover:bg-ulin-card' }}">
                    <i class="fa-solid {{ $catMeta['icon'] }} text-[11px]"></i>
                    <span>{{ $catMeta['label'] }}</span>
                </button>
            @endforeach
        </div>

        {{-- Tab Contents --}}
        <div id="ulin-a11y-body" class="p-4 space-y-3 overflow-y-auto text-xs">
            {{-- 1. Penglihatan (Visual) --}}
            <div id="ulin-a11y-pane-visual" role="tabpanel" aria-labelledby="ulin-a11y-tab-visual" data-a11y-pane="visual" class="space-y-2.5">
                <p class="text-[11px] font-bold uppercase tracking-wider text-ulin-amber">1. Penglihatan (Visual)</p>

                <div class="space-y-1.5">
                    <span class="block font-semibold text-ulin-espresso">Pembesaran (Zoom / Ukuran Font)</span>
                    <div class="grid grid-cols-4 gap-1.5">
                        @foreach (['100' => '100%', '115' => '115%', '130' => '130%', '150' => '150%'] as $scale => $label)
                            <button type="button"
                                    data-a11y-scale="{{ $scale }}"
                                    aria-pressed="{{ $scale === '100' ? 'true' : 'false' }}"
                                    class="py-1.5 px-1 rounded-xl border border-ulin-border bg-ulin-cream/60 font-semibold text-ulin-espresso hover:border-ulin-amber transition-colors cursor-pointer">
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="space-y-1.5">
                    <span class="block font-semibold text-ulin-espresso">Kecepatan Pembaca Suara (TTS)</span>
                    <div class="grid grid-cols-3 gap-1.5">
                        @foreach (['0.85' => '0.85x Pelan', '1.0' => '1.0x Normal', '1.25' => '1.25x Cepat'] as $tRate => $tLabel)
                            <button type="button"
                                    data-a11y-tts-rate="{{ $tRate }}"
                                    aria-pressed="{{ $tRate === '1.0' ? 'true' : 'false' }}"
                                    class="py-1.5 px-1.5 rounded-xl border border-ulin-border bg-ulin-cream/60 font-semibold text-ulin-espresso hover:border-ulin-amber transition-colors cursor-pointer">
                                {{ $tLabel }}
                            </button>
                        @endforeach
                    </div>
                </div>

                @foreach ([
                    ['key' => 'tts_enabled', 'icon' => 'fa-volume-high', 'label' => 'Text-to-Speech (Suara Otomatis Halaman)'],
                    ['key' => 'select_speak', 'icon' => 'fa-comment-dots', 'label' => 'Select to Speak (Blok teks untuk dibaca)'],
                    ['key' => 'contrast', 'icon' => 'fa-circle-half-stroke', 'label' => 'Teks Kontras Tinggi'],
                    ['key' => 'invert', 'icon' => 'fa-adjust', 'label' => 'Inversi Warna'],
                    ['key' => 'colorblind', 'icon' => 'fa-palette', 'label' => 'Koreksi Buta Warna & Tautan'],
                    ['key' => 'extradim', 'icon' => 'fa-sun', 'label' => 'Ekstra Redup (Extra Dim)'],
                    ['key' => 'cursor_guide', 'icon' => 'fa-grip-lines', 'label' => 'Pemandu Kursor & Garis Baca (Cursor Guide)'],
                ] as $opt)
                    <button type="button"
                            data-a11y-toggle="{{ $opt['key'] }}"
                            aria-pressed="false"
                            class="w-full flex items-center justify-between gap-2 rounded-xl border border-ulin-border bg-ulin-cream/60 px-3 py-2 text-left font-medium text-ulin-espresso hover:border-ulin-amber transition-colors cursor-pointer">
                        <span class="flex items-center gap-2 min-w-0">
                            <i class="fa-solid {{ $opt['icon'] }} w-4 text-center text-ulin-amber shrink-0"></i>
                            <span class="leading-snug">{{ $opt['label'] }}</span>
                        </span>
                        <span data-a11y-state class="px-2 py-0.5 rounded-full bg-ulin-sand text-[10px] font-bold text-ulin-muted shrink-0">Mati</span>
                    </button>
                @endforeach

                <button type="button"
                        id="ulin-a11y-speak"
                        aria-pressed="false"
                        class="w-full py-2.5 px-3 rounded-xl bg-ulin-espresso dark:bg-ulin-amber text-[#FAF6F0] font-semibold inline-flex items-center justify-center gap-2 hover:opacity-90 transition-opacity cursor-pointer">
                    <i id="ulin-a11y-speak-icon" class="fa-solid fa-volume-high"></i>
                    <span>Pembaca Layar (Bacakan Halaman)</span>
                </button>
            </div>

            {{-- 2. Pendengaran (Audio) --}}
            <div id="ulin-a11y-pane-audio" role="tabpanel" aria-labelledby="ulin-a11y-tab-audio" data-a11y-pane="audio" class="hidden space-y-2.5">
                <p class="text-[11px] font-bold uppercase tracking-wider text-ulin-amber">2. Pendengaran (Audio)</p>

                @foreach ([
                    ['key' => 'live_caption', 'icon' => 'fa-closed-captioning', 'label' => 'Teks Otomatis & Transkripsi Instan'],
                    ['key' => 'flash_notif', 'icon' => 'fa-bolt', 'label' => 'Notifikasi Kilat (Visual Flash)'],
                    ['key' => 'audio_mono', 'icon' => 'fa-headphones', 'label' => 'Amplifier & Audio Mono (Tanda Visual)'],
                ] as $opt)
                    <button type="button"
                            data-a11y-toggle="{{ $opt['key'] }}"
                            aria-pressed="false"
                            class="w-full flex items-center justify-between gap-2 rounded-xl border border-ulin-border bg-ulin-cream/60 px-3 py-2.5 text-left font-medium text-ulin-espresso hover:border-ulin-amber transition-colors cursor-pointer">
                        <span class="flex items-center gap-2 min-w-0">
                            <i class="fa-solid {{ $opt['icon'] }} w-4 text-center text-ulin-amber shrink-0"></i>
                            <span class="leading-snug">{{ $opt['label'] }}</span>
                        </span>
                        <span data-a11y-state class="px-2 py-0.5 rounded-full bg-ulin-sand text-[10px] font-bold text-ulin-muted shrink-0">Mati</span>
                    </button>
                @endforeach

                <div class="rounded-xl border border-ulin-border bg-ulin-sand/50 p-3 text-[11px] text-ulin-muted leading-relaxed">
                    Saat <strong>Teks Otomatis</strong> aktif, panel transkripsi real-time muncul di bawah layar. Saat <strong>Amplifier &amp; Audio Mono</strong> aktif, suara digabung ke kanal mono tunggal yang diperkuat beserta indikator gelombang visual.
                </div>
            </div>

            {{-- 3. Interaksi & Mobilitas (Fisik) --}}
            <div id="ulin-a11y-pane-fisik" role="tabpanel" aria-labelledby="ulin-a11y-tab-fisik" data-a11y-pane="fisik" class="hidden space-y-2.5">
                <p class="text-[11px] font-bold uppercase tracking-wider text-ulin-amber">3. Interaksi &amp; Mobilitas (Fisik)</p>

                @foreach ([
                    ['key' => 'assistive_touch', 'icon' => 'fa-circle-dot', 'label' => 'Menu AssistiveTouch Mengambang'],
                    ['key' => 'voice_access', 'icon' => 'fa-microphone', 'label' => 'Akses Suara (Perintah Navigasi)'],
                    ['key' => 'focus', 'icon' => 'fa-keyboard', 'label' => 'Switch Access (Sorot Keyboard)'],
                    ['key' => 'quick_tap', 'icon' => 'fa-hand-sparkles', 'label' => 'Pintasan Ketuk Cepat (Alt+U / 2x Tap)'],
                ] as $opt)
                    <button type="button"
                            data-a11y-toggle="{{ $opt['key'] }}"
                            aria-pressed="false"
                            class="w-full flex items-center justify-between gap-2 rounded-xl border border-ulin-border bg-ulin-cream/60 px-3 py-2.5 text-left font-medium text-ulin-espresso hover:border-ulin-amber transition-colors cursor-pointer">
                        <span class="flex items-center gap-2 min-w-0">
                            <i class="fa-solid {{ $opt['icon'] }} w-4 text-center text-ulin-amber shrink-0"></i>
                            <span class="leading-snug">{{ $opt['label'] }}</span>
                        </span>
                        <span data-a11y-state class="px-2 py-0.5 rounded-full bg-ulin-sand text-[10px] font-bold text-ulin-muted shrink-0">Mati</span>
                    </button>
                @endforeach

                <div class="rounded-xl border border-ulin-border bg-ulin-sand/50 p-3 text-[11px] text-ulin-muted leading-relaxed">
                    <strong>Akses Suara</strong> mengenali perintah seperti <em>&ldquo;Dashboard&rdquo;</em>, <em>&ldquo;Pengajuan&rdquo;</em>, <em>&ldquo;Pelacakan&rdquo;</em>, <em>&ldquo;Peta&rdquo;</em>, <em>&ldquo;Bacakan&rdquo;</em>, <em>&ldquo;Berhenti&rdquo;</em>, <em>&ldquo;Atas&rdquo;</em>, <em>&ldquo;Bawah&rdquo;</em>, atau <em>&ldquo;Mode Gelap&rdquo;</em>.
                </div>
            </div>

            {{-- 4. Kognitif & Fokus --}}
            <div id="ulin-a11y-pane-fokus" role="tabpanel" aria-labelledby="ulin-a11y-tab-fokus" data-a11y-pane="fokus" class="hidden space-y-2.5">
                <p class="text-[11px] font-bold uppercase tracking-wider text-ulin-amber">4. Kognitif &amp; Fokus</p>

                @foreach ([
                    ['key' => 'guided_access', 'icon' => 'fa-bullseye', 'label' => 'Akses Terpandu (Mode Fokus Konten)'],
                    ['key' => 'spacing', 'icon' => 'fa-text-height', 'label' => 'Spasi Baca Lega (Ramah Disleksia)'],
                    ['key' => 'motion', 'icon' => 'fa-ban', 'label' => 'Kurangi Animasi & Gangguan Visual'],
                ] as $opt)
                    <button type="button"
                            data-a11y-toggle="{{ $opt['key'] }}"
                            aria-pressed="false"
                            class="w-full flex items-center justify-between gap-2 rounded-xl border border-ulin-border bg-ulin-cream/60 px-3 py-2.5 text-left font-medium text-ulin-espresso hover:border-ulin-amber transition-colors cursor-pointer">
                        <span class="flex items-center gap-2 min-w-0">
                            <i class="fa-solid {{ $opt['icon'] }} w-4 text-center text-ulin-amber shrink-0"></i>
                            <span class="leading-snug">{{ $opt['label'] }}</span>
                        </span>
                        <span data-a11y-state class="px-2 py-0.5 rounded-full bg-ulin-sand text-[10px] font-bold text-ulin-muted shrink-0">Mati</span>
                    </button>
                @endforeach

                <div class="space-y-1.5 pt-1">
                    <span class="block font-semibold text-ulin-espresso">Waktu Mengambil Tindakan (Durasi Notifikasi)</span>
                    <div class="grid grid-cols-3 gap-1.5">
                        @foreach (['4000' => '4 Detik', '10000' => '10 Detik', '30000' => '30 Detik'] as $ms => $label)
                            <button type="button"
                                    data-a11y-timeout="{{ $ms }}"
                                    aria-pressed="{{ $ms === '4000' ? 'true' : 'false' }}"
                                    class="py-1.5 px-2 rounded-xl border border-ulin-border bg-ulin-cream/60 font-semibold text-ulin-espresso hover:border-ulin-amber transition-colors cursor-pointer">
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Footer Reset --}}
            <div class="pt-2 border-t border-ulin-border flex items-center justify-between gap-2">
                <span class="text-[11px] text-ulin-muted truncate">
                    {{ $chatActiveUser ? 'Personalisasi akun: ' . $chatActiveUser['name'] : 'Tersimpan otomatis di perangkat' }}
                </span>
                <button type="button"
                        id="ulin-a11y-reset"
                        class="py-1.5 px-3 rounded-full border border-ulin-border bg-ulin-sand hover:bg-ulin-sand-deep text-ulin-espresso font-semibold inline-flex items-center gap-1.5 shrink-0 cursor-pointer">
                    <i class="fa-solid fa-rotate-left text-[10px]"></i>
                    <span>Reset</span>
                </button>
            </div>
        </div>
    </section>

    {{-- 2b. Panduan Penggunaan Sistem Panel (Step-by-step per bagian) --}}
    <section id="panduan-ulin-panel"
             role="dialog"
             aria-modal="false"
             aria-labelledby="ulin-panduan-title"
             data-panel-mode="modal"
             class="hidden w-[calc(100vw-2.5rem)] sm:w-[440px] max-h-[80dvh] rounded-3xl border border-ulin-border bg-ulin-card shadow-2xl overflow-hidden flex flex-col transition-all duration-200">
        <div class="bg-[#2E1E16] dark:bg-[#140E0A] text-[#FAF6F0] px-5 py-4 flex items-center justify-between gap-3 border-b border-white/10 shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <span class="w-9 h-9 rounded-xl bg-[#9E5A28] flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-book-open text-sm"></i>
                </span>
                <div class="min-w-0">
                    <h2 id="ulin-panduan-title" class="text-sm font-bold leading-tight text-[#FAF6F0]">Panduan Sistem ULin</h2>
                    <p class="text-[11px] text-[#D4AD7A] truncate">Tutorial step-by-step · Bagian per bagian</p>
                </div>
            </div>
            <div class="flex items-center gap-1 shrink-0">
                <button type="button"
                        id="ulin-panduan-expand"
                        title="Layar penuh (Slide kanan)"
                        aria-label="Layar penuh panduan sistem"
                        class="w-8 h-8 rounded-full hover:bg-white/10 flex items-center justify-center text-[#FAF6F0]/80 hover:text-[#FAF6F0] transition-colors cursor-pointer">
                    <i class="fa-solid fa-up-right-and-down-left-from-center text-xs"></i>
                </button>
                <button type="button"
                        id="ulin-panduan-close"
                        aria-label="Tutup panel panduan sistem"
                        class="w-8 h-8 rounded-full hover:bg-white/10 flex items-center justify-center text-[#FAF6F0]/80 hover:text-[#FAF6F0] transition-colors cursor-pointer">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>
        </div>

        <div id="ulin-panduan-body" class="p-4 overflow-y-auto text-xs flex-1">
            @include('partials.panduan-sistem', ['compact' => true])
        </div>
    </section>

    {{-- 3. Upward 3-Item Dropdown Above "Peralatan Ulin" --}}
    <div id="peralatan-ulin-menu"
         role="menu"
         aria-label="Pilihan Peralatan Ulin"
         class="hidden w-60 rounded-2xl border border-ulin-border bg-ulin-card shadow-2xl overflow-hidden p-1.5 space-y-1">
        <button type="button"
                id="peralatan-open-asisten"
                role="menuitem"
                class="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-left text-xs font-semibold text-ulin-espresso hover:bg-ulin-sand transition-colors cursor-pointer">
            <span class="w-7 h-7 rounded-lg bg-ulin-amber/15 text-ulin-amber flex items-center justify-center shrink-0">
                <i class="fa-solid fa-comments"></i>
            </span>
            <span>
                <span class="block font-bold">Asisten Ulin</span>
                <span class="block text-[10px] text-ulin-muted font-normal">Bantuan cepat &amp; navigasi</span>
            </span>
        </button>

        <button type="button"
                id="peralatan-open-panduan"
                role="menuitem"
                class="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-left text-xs font-semibold text-ulin-espresso hover:bg-ulin-sand transition-colors cursor-pointer">
            <span class="w-7 h-7 rounded-lg bg-ulin-amber/15 text-ulin-amber flex items-center justify-center shrink-0">
                <i class="fa-solid fa-book-open"></i>
            </span>
            <span>
                <span class="block font-bold">Panduan Penggunaan</span>
                <span class="block text-[10px] text-ulin-muted font-normal">Tutorial step-by-step sistem</span>
            </span>
        </button>

        <button type="button"
                id="peralatan-open-a11y"
                role="menuitem"
                class="w-full flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl text-left text-xs font-semibold text-ulin-espresso hover:bg-ulin-sand transition-colors cursor-pointer">
            <span class="flex items-center gap-3 min-w-0">
                <span class="w-7 h-7 rounded-lg bg-ulin-amber/15 text-ulin-amber flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-universal-access"></i>
                </span>
                <span class="min-w-0">
                    <span class="block font-bold">Aksesibilitas</span>
                    <span class="block text-[10px] text-ulin-muted font-normal truncate">Teks, kontras &amp; pembaca layar</span>
                </span>
            </span>
            <span id="peralatan-menu-a11y-count" class="hidden rounded-full bg-ulin-amber px-2 py-0.5 text-[10px] font-bold text-[#FAF6F0] shrink-0">0</span>
        </button>
    </div>

    {{-- 4. Unified "Peralatan Ulin" Main Trigger Button --}}
    <button type="button"
            id="peralatan-ulin-toggle"
            aria-expanded="false"
            aria-controls="peralatan-ulin-menu"
            class="relative inline-flex items-center gap-2.5 px-4 py-3 rounded-full bg-[#2E1E16] dark:bg-ulin-amber text-[#FAF6F0] shadow-xl border border-white/15 hover:scale-105 transition-transform cursor-pointer">
        <i class="fa-solid fa-toolbox text-sm shrink-0"></i>
        <span class="text-xs sm:text-sm font-semibold">Peralatan Ulin</span>
        <span id="peralatan-a11y-pill" class="hidden rounded-full bg-amber-400 text-[#2E1E16] px-1.5 py-0.2 text-[10px] font-extrabold leading-tight">0</span>
        <i id="peralatan-ulin-chevron" class="fa-solid fa-chevron-up text-[10px] opacity-80 transition-transform duration-200"></i>
    </button>
</div>

{{-- GPU Viewport Accessibility FX Layer (Invert, Colorblind, Extra Dim — Zero position:fixed bug) --}}
<div id="ulin-a11y-viewport-fx" aria-hidden="true"></div>

{{-- 60fps GPU Cursor & Reading Guide --}}
<div id="ulin-a11y-cursor-guide" aria-hidden="true"></div>

{{-- Voice Access Floating Command Bar (shown when Voice Access enabled) --}}
<div id="ulin-voice-access-bar"
     role="region"
     aria-label="Kontrol Akses Suara"
     class="hidden fixed top-3 left-1/2 -translate-x-1/2 z-[9991] w-[calc(100vw-1.5rem)] max-w-lg rounded-2xl bg-[#1E140E]/95 text-[#FAF6F0] border border-[#D4AD7A]/40 px-3.5 py-2.5 shadow-2xl text-xs space-y-2 backdrop-blur-sm">
    <div class="flex items-center justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <button type="button" id="ulin-voice-mic-btn" title="Aktifkan / jeda mikrofon perintah suara" aria-label="Aktifkan atau jeda mikrofon perintah suara"
                    class="w-7 h-7 rounded-full bg-[#9E5A28] text-[#FAF6F0] flex items-center justify-center shrink-0 cursor-pointer">
                <i id="ulin-voice-mic-icon" class="fa-solid fa-microphone text-[11px]"></i>
            </button>
            <div class="min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-wider text-[#D4AD7A]">Akses Suara Navigasi</p>
                <p id="ulin-voice-status" class="text-[11px] text-[#FAF6F0]/90 truncate">Siap menerima perintah suara atau ketik perintah di bawah.</p>
            </div>
        </div>
        <button type="button" id="ulin-voice-close-btn" title="Matikan Akses Suara" aria-label="Matikan Akses Suara"
                class="w-7 h-7 rounded-full hover:bg-white/15 flex items-center justify-center text-[#FAF6F0]/75 hover:text-[#FAF6F0] shrink-0 cursor-pointer">
            <i class="fa-solid fa-xmark text-xs"></i>
        </button>
    </div>
    <form id="ulin-voice-cmd-form" class="flex items-center gap-1.5">
        <input type="text" id="ulin-voice-cmd-input"
               placeholder="Ucapkan atau ketik perintah: Dashboard, Pengajuan, Pelacakan, Peta, Bacakan..."
               class="flex-1 rounded-xl border border-white/15 bg-white/10 px-2.5 py-1.5 text-[11px] text-[#FAF6F0] placeholder:text-[#FAF6F0]/50 focus:border-[#D4AD7A] focus:outline-none">
        <button type="submit" class="rounded-xl bg-[#9E5A28] hover:bg-[#B96C34] px-3 py-1.5 text-[11px] font-semibold text-[#FAF6F0] shrink-0 cursor-pointer">
            Jalankan
        </button>
    </form>
</div>

{{-- Non-Overlapping Accessibility Bottom Dock (AssistiveTouch, Live Caption, Audio Mono — zero overlap at 100%-150% zoom across all viewports) --}}
<div id="ulin-a11y-bottom-dock" class="pointer-events-none fixed left-3 right-3 bottom-[4.75rem] sm:left-4 sm:right-[15.5rem] sm:bottom-5 z-[9988] flex flex-col items-start gap-2">
    {{-- Draggable AssistiveTouch Floating Quick-Action Bar --}}
    <div id="ulin-assistive-touch"
         data-home-url="{{ $chatActiveUser ? route('panel.dashboard') : '/' }}"
         class="pointer-events-auto hidden max-w-full overflow-x-auto rounded-2xl border border-white/15 bg-[#2E1E16]/95 text-[#FAF6F0] p-1.5 shadow-2xl flex items-center gap-1 backdrop-blur-sm select-none">
        <button type="button" id="ulin-assistive-drag" title="Geser posisi AssistiveTouch" aria-label="Geser posisi AssistiveTouch" class="w-7 h-9 rounded-xl text-[#D4AD7A] hover:bg-white/10 flex items-center justify-center shrink-0 cursor-grab active:cursor-grabbing"><i class="fa-solid fa-grip-vertical text-xs"></i></button>
        <button type="button" data-assist-action="top" title="Gulir ke Atas" aria-label="Gulir ke Atas" class="w-9 h-9 rounded-xl hover:bg-white/15 flex items-center justify-center shrink-0 cursor-pointer"><i class="fa-solid fa-arrow-up text-xs"></i></button>
        <button type="button" data-assist-action="bottom" title="Gulir ke Bawah" aria-label="Gulir ke Bawah" class="w-9 h-9 rounded-xl hover:bg-white/15 flex items-center justify-center shrink-0 cursor-pointer"><i class="fa-solid fa-arrow-down text-xs"></i></button>
        <button type="button" data-assist-action="next-focus" title="Pindah Fokus Elemen Berikutnya (Switch Access)" aria-label="Pindah fokus ke elemen berikutnya" class="w-9 h-9 rounded-xl hover:bg-white/15 flex items-center justify-center shrink-0 cursor-pointer"><i class="fa-solid fa-forward-step text-xs"></i></button>
        <button type="button" data-assist-action="back" title="Halaman Sebelumnya" aria-label="Halaman Sebelumnya" class="w-9 h-9 rounded-xl hover:bg-white/15 flex items-center justify-center shrink-0 cursor-pointer"><i class="fa-solid fa-arrow-left text-xs"></i></button>
        <button type="button" data-assist-action="home" title="{{ $chatActiveUser ? 'Ke Dashboard' : 'Ke Beranda' }}" aria-label="{{ $chatActiveUser ? 'Ke Dashboard' : 'Ke Beranda' }}" class="w-9 h-9 rounded-xl hover:bg-white/15 flex items-center justify-center shrink-0 cursor-pointer"><i class="fa-solid fa-house text-xs"></i></button>
        <button type="button" data-assist-action="speak" title="Bacakan / Hentikan Suara Halaman" aria-label="Bacakan atau hentikan suara halaman" class="w-9 h-9 rounded-xl hover:bg-white/15 flex items-center justify-center shrink-0 cursor-pointer"><i class="fa-solid fa-volume-high text-xs"></i></button>
        <button type="button" data-assist-action="a11y" title="Buka Panel Aksesibilitas" aria-label="Buka Panel Aksesibilitas" class="w-9 h-9 rounded-xl bg-[#9E5A28] hover:bg-[#B96C34] flex items-center justify-center shrink-0 cursor-pointer"><i class="fa-solid fa-universal-access text-xs"></i></button>
    </div>

    {{-- Live Caption / Transcribe Banner --}}
    <div id="ulin-live-caption-bar"
         aria-live="polite"
         class="pointer-events-auto hidden w-full max-w-lg rounded-2xl bg-[#1E140E]/95 text-[#FAF6F0] border border-[#D4AD7A]/40 px-4 py-2.5 shadow-2xl text-xs flex items-start gap-2.5">
        <i class="fa-solid fa-closed-captioning text-[#D4AD7A] mt-0.5 shrink-0"></i>
        <p id="ulin-live-caption-text" class="flex-1 max-h-20 overflow-y-auto leading-relaxed break-words">Teks otomatis aktif · Siap menampilkan transkripsi suara &amp; pesan sistem secara utuh.</p>
        <button type="button" id="ulin-live-caption-clear" title="Bersihkan teks transkripsi" aria-label="Bersihkan teks transkripsi"
                class="text-[#FAF6F0]/70 hover:text-[#FAF6F0] px-1 shrink-0 cursor-pointer">
            <i class="fa-solid fa-eraser text-[11px]"></i>
        </button>
    </div>

    {{-- Audio Mono & Amplifier Visual Indicator --}}
    <div id="ulin-audio-mono-indicator"
         role="status"
         aria-live="off"
         class="pointer-events-auto hidden max-w-full rounded-full bg-[#1E140E]/95 text-[#FAF6F0] border border-[#D4AD7A]/40 px-3 py-1.5 shadow-xl text-[11px] font-semibold items-center gap-2">
        <span id="ulin-audio-mono-waves" class="inline-flex items-end gap-0.5 h-3 opacity-45 shrink-0">
            <span class="ulin-audio-wave-bar"></span>
            <span class="ulin-audio-wave-bar"></span>
            <span class="ulin-audio-wave-bar"></span>
        </span>
        <span id="ulin-audio-mono-label" class="truncate">Mono + Amplifier Siaga</span>
    </div>
</div>

<script src="{{ asset('js/ulin-avatar.js') }}?v={{ filemtime(public_path('js/ulin-avatar.js')) }}" defer></script>
