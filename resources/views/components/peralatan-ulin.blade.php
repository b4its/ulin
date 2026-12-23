{{-- Unified "Peralatan Ulin" Floating Launcher (Bottom-Right, All Pages) --}}
<div id="peralatan-ulin-root" class="fixed bottom-5 right-5 z-[9990] flex flex-col items-end gap-3">
    {{-- 1. Asisten Ulin Chat Panel --}}
    <section id="asisten-ulin-panel"
             role="dialog"
             aria-modal="false"
             aria-label="Asisten Ulin"
             class="hidden w-[calc(100vw-2.5rem)] sm:w-[370px] max-h-[75vh] rounded-3xl border border-ulin-border bg-ulin-card shadow-2xl overflow-hidden flex flex-col transition-all duration-200">
        <div class="bg-[#2E1E16] dark:bg-[#140E0A] text-[#FAF6F0] px-5 py-4 flex items-center justify-between gap-3 border-b border-white/10 shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-[#9E5A28] flex items-center justify-center shrink-0">
                    <img src="{{ asset('assets/logo/no_bg/logo_no_bckg.png') }}" alt="Asisten Ulin" class="h-5 w-auto object-contain">
                </div>
                <div>
                    <h2 class="text-sm font-bold leading-tight text-[#FAF6F0]">Asisten Ulin</h2>
                    <p class="text-[11px] text-[#D4AD7A] flex items-center gap-1.5 mt-0.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                        <span>Siaga · Siap membantu</span>
                    </p>
                </div>
            </div>
            <button type="button" id="asisten-ulin-close"
                    class="w-8 h-8 rounded-full hover:bg-white/10 flex items-center justify-center text-[#FAF6F0]/80 hover:text-[#FAF6F0] transition-colors cursor-pointer"
                    aria-label="Tutup Asisten Ulin">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <div id="asisten-ulin-messages" class="p-4 space-y-3 max-h-[260px] overflow-y-auto bg-ulin-cream/55 text-xs sm:text-sm">
            <div class="flex items-start gap-2.5">
                <div class="max-w-[85%] rounded-2xl rounded-tl-sm bg-ulin-card border border-ulin-border px-3.5 py-2.5 text-ulin-espresso shadow-xs">
                    <p class="leading-relaxed">Halo! Saya <strong>Asisten Ulin</strong>. Ada yang bisa saya bantu terkait pengajuan darurat, pelacakan <strong>UL-0151</strong>, atau navigasi panel?</p>
                </div>
            </div>
        </div>

        <div class="px-4 py-2.5 border-t border-ulin-border bg-ulin-card flex flex-wrap gap-1.5 shrink-0">
            @foreach ([
                'Cara buat pengajuan?',
                'Lacak UL-0151',
                'Info akun demo',
                'Buka peta respons',
            ] as $prompt)
                <button type="button"
                        data-asisten-prompt="{{ $prompt }}"
                        class="px-2.5 py-1 rounded-full bg-ulin-sand hover:bg-ulin-sand-deep text-[11px] font-medium text-ulin-espresso transition-colors cursor-pointer">
                    {{ $prompt }}
                </button>
            @endforeach
        </div>

        <form id="asisten-ulin-form" class="p-3 border-t border-ulin-border bg-ulin-card flex items-center gap-2 shrink-0">
            <input id="asisten-ulin-input"
                   type="text"
                   autocomplete="off"
                   placeholder="Tanya Asisten Ulin..."
                   class="flex-1 rounded-full border border-ulin-border bg-ulin-cream/60 px-4 py-2 text-xs sm:text-sm text-ulin-espresso placeholder:text-ulin-muted/70 focus:outline-none focus:ring-2 focus:ring-ulin-amber">
            <button type="submit"
                    aria-label="Kirim pesan"
                    class="w-9 h-9 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-[#FAF6F0] flex items-center justify-center shrink-0 transition-colors cursor-pointer">
                <i class="fa-solid fa-paper-plane text-xs"></i>
            </button>
        </form>
    </section>

    {{-- 2. Aksesibilitas Panel --}}
    <section id="ulin-a11y-panel"
             role="dialog"
             aria-modal="false"
             aria-labelledby="ulin-a11y-title"
             class="hidden w-[calc(100vw-2.5rem)] sm:w-[350px] max-h-[75vh] rounded-3xl border border-ulin-border bg-ulin-card shadow-2xl overflow-hidden flex flex-col transition-all duration-200">
        <div class="bg-[#2E1E16] dark:bg-[#140E0A] text-[#FAF6F0] px-5 py-3.5 flex items-center justify-between gap-3 border-b border-white/10 shrink-0">
            <div class="flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-xl bg-[#9E5A28] flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-universal-access text-sm"></i>
                </span>
                <div>
                    <h2 id="ulin-a11y-title" class="text-sm font-bold leading-tight text-[#FAF6F0]">Aksesibilitas</h2>
                    <p class="text-[11px] text-[#D4AD7A]">Kenyamanan baca &amp; navigasi</p>
                </div>
            </div>
            <button type="button"
                    id="ulin-a11y-close"
                    aria-label="Tutup panel aksesibilitas"
                    class="w-8 h-8 rounded-full hover:bg-white/10 flex items-center justify-center text-[#FAF6F0]/80 hover:text-[#FAF6F0] transition-colors cursor-pointer">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <div class="p-4 space-y-3.5 overflow-y-auto text-xs">
            <div class="space-y-1.5">
                <span class="block font-semibold text-ulin-espresso">Ukuran Teks Aksesibel</span>
                <div class="grid grid-cols-3 gap-1.5">
                    @foreach (['100' => 'Normal', '115' => 'Besar', '130' => 'Maksimal'] as $scale => $label)
                        <button type="button"
                                data-a11y-scale="{{ $scale }}"
                                class="py-2 px-2 rounded-xl border border-ulin-border bg-ulin-cream/60 font-semibold text-ulin-espresso hover:border-ulin-amber transition-colors cursor-pointer">
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="space-y-2">
                @foreach ([
                    ['key' => 'contrast', 'icon' => 'fa-circle-half-stroke', 'label' => 'Kontras Tinggi'],
                    ['key' => 'spacing', 'icon' => 'fa-text-height', 'label' => 'Spasi Baca Lega (Disleksia)'],
                    ['key' => 'focus', 'icon' => 'fa-keyboard', 'label' => 'Sorot Fokus Keyboard'],
                    ['key' => 'links', 'icon' => 'fa-underline', 'label' => 'Garis Bawahi Semua Tautan'],
                    ['key' => 'motion', 'icon' => 'fa-ban', 'label' => 'Kurangi Animasi'],
                ] as $opt)
                    <button type="button"
                            data-a11y-toggle="{{ $opt['key'] }}"
                            aria-pressed="false"
                            class="w-full flex items-center justify-between gap-3 rounded-xl border border-ulin-border bg-ulin-cream/60 px-3.5 py-2.5 text-left font-medium text-ulin-espresso hover:border-ulin-amber transition-colors cursor-pointer">
                        <span class="flex items-center gap-2.5">
                            <i class="fa-solid {{ $opt['icon'] }} w-4 text-center text-ulin-amber"></i>
                            <span>{{ $opt['label'] }}</span>
                        </span>
                        <span data-a11y-state class="px-2 py-0.5 rounded-full bg-ulin-sand text-[10px] font-bold text-ulin-muted">Mati</span>
                    </button>
                @endforeach
            </div>

            <div class="pt-1 flex items-center gap-2">
                <button type="button"
                        id="ulin-a11y-speak"
                        class="flex-1 py-2.5 px-3 rounded-xl bg-ulin-espresso dark:bg-ulin-amber text-[#FAF6F0] font-semibold inline-flex items-center justify-center gap-2 hover:opacity-90 transition-opacity cursor-pointer">
                    <i class="fa-solid fa-volume-high"></i>
                    <span>Bacakan Halaman</span>
                </button>
                <button type="button"
                        id="ulin-a11y-reset"
                        title="Reset Aksesibilitas"
                        aria-label="Reset semua pengaturan aksesibilitas"
                        class="py-2.5 px-3.5 rounded-xl border border-ulin-border bg-ulin-sand hover:bg-ulin-sand-deep text-ulin-espresso font-semibold cursor-pointer">
                    <i class="fa-solid fa-rotate-left"></i>
                </button>
            </div>
        </div>
    </section>

    {{-- 3. Upward 2-Item Dropdown Above "Peralatan Ulin" --}}
    <div id="peralatan-ulin-menu"
         role="menu"
         aria-label="Pilihan Peralatan Ulin"
         class="hidden w-56 rounded-2xl border border-ulin-border bg-ulin-card shadow-2xl overflow-hidden p-1.5 space-y-1">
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
                id="peralatan-open-a11y"
                role="menuitem"
                class="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-left text-xs font-semibold text-ulin-espresso hover:bg-ulin-sand transition-colors cursor-pointer">
            <span class="w-7 h-7 rounded-lg bg-ulin-amber/15 text-ulin-amber flex items-center justify-center shrink-0">
                <i class="fa-solid fa-universal-access"></i>
            </span>
            <span>
                <span class="block font-bold">Aksesibilitas</span>
                <span class="block text-[10px] text-ulin-muted font-normal">Teks, kontras &amp; pembaca layar</span>
            </span>
        </button>
    </div>

    {{-- 4. Unified "Peralatan Ulin" Main Trigger Button --}}
    <button type="button"
            id="peralatan-ulin-toggle"
            aria-expanded="false"
            aria-controls="peralatan-ulin-menu"
            class="inline-flex items-center gap-2.5 px-4 py-3 rounded-full bg-[#2E1E16] dark:bg-ulin-amber text-[#FAF6F0] shadow-xl border border-white/15 hover:scale-105 transition-transform cursor-pointer">
        <i class="fa-solid fa-toolbox text-sm shrink-0"></i>
        <span class="text-xs sm:text-sm font-semibold">Peralatan Ulin</span>
        <i id="peralatan-ulin-chevron" class="fa-solid fa-chevron-up text-[10px] opacity-80 transition-transform duration-200"></i>
    </button>
</div>
