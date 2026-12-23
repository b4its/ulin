{{-- Full Accessibility (A11y) Floating Widget (Bottom-Left, All Pages) --}}
<div id="ulin-a11y-root" class="fixed bottom-5 left-5 z-[9989] flex flex-col items-start gap-3">
    {{-- Accessibility Panel --}}
    <section id="ulin-a11y-panel"
             role="dialog"
             aria-modal="false"
             aria-labelledby="ulin-a11y-title"
             class="hidden w-[calc(100vw-2.5rem)] sm:w-[340px] max-h-[75vh] rounded-3xl border border-ulin-border bg-ulin-card shadow-2xl overflow-hidden flex flex-col">
        {{-- Header --}}
        <div class="bg-[#2E1E16] dark:bg-[#140E0A] text-[#FAF6F0] px-5 py-3.5 flex items-center justify-between gap-3 border-b border-white/10 shrink-0">
            <div class="flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-xl bg-[#9E5A28] flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-universal-access text-sm"></i>
                </span>
                <div>
                    <h2 id="ulin-a11y-title" class="text-sm font-bold leading-tight text-[#FAF6F0]">Aksesibilitas</h2>
                    <p class="text-[11px] text-[#D4AD7A]">Penyesuaian kenyamanan baca &amp; navigasi</p>
                </div>
            </div>
            <button type="button"
                    id="ulin-a11y-close"
                    aria-label="Tutup panel aksesibilitas"
                    class="w-8 h-8 rounded-full hover:bg-white/10 flex items-center justify-center text-[#FAF6F0]/80 hover:text-[#FAF6F0] transition-colors cursor-pointer">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        {{-- Controls --}}
        <div class="p-4 space-y-3.5 overflow-y-auto text-xs">
            {{-- Text Size --}}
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

            {{-- Toggle Options --}}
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

            {{-- Text-to-Speech Reader --}}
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

    {{-- Floating Trigger Button --}}
    <button type="button"
            id="ulin-a11y-toggle"
            aria-expanded="false"
            aria-controls="ulin-a11y-panel"
            aria-label="Buka menu aksesibilitas"
            title="Fitur Aksesibilitas"
            class="inline-flex items-center gap-2 px-3.5 py-3 rounded-full bg-ulin-card border border-ulin-border text-ulin-espresso shadow-xl hover:border-ulin-amber hover:text-ulin-amber transition-all cursor-pointer">
        <i class="fa-solid fa-universal-access text-base text-ulin-amber"></i>
        <span class="hidden sm:inline text-xs font-semibold">Aksesibilitas</span>
    </button>
</div>
