{{-- Floating "Asisten Ulin" Chat Widget (Bottom-Right, All Pages) --}}
<div id="asisten-ulin-root" class="fixed bottom-5 right-5 z-[9990] flex flex-col items-end gap-3">
    {{-- Chat Panel --}}
    <section id="asisten-ulin-panel"
             aria-label="Asisten Ulin"
             class="hidden w-[calc(100vw-2.5rem)] sm:w-[370px] rounded-3xl border border-ulin-border bg-ulin-card shadow-2xl overflow-hidden transition-all duration-200">
        {{-- Header --}}
        <div class="bg-[#2E1E16] dark:bg-[#140E0A] text-[#FAF6F0] px-5 py-4 flex items-center justify-between gap-3 border-b border-white/10">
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
                ✕
            </button>
        </div>

        {{-- Messages --}}
        <div id="asisten-ulin-messages" class="p-4 space-y-3 max-h-[300px] overflow-y-auto bg-ulin-cream/55 text-xs sm:text-sm">
            <div class="flex items-start gap-2.5">
                <div class="max-w-[85%] rounded-2xl rounded-tl-sm bg-ulin-card border border-ulin-border px-3.5 py-2.5 text-ulin-espresso shadow-xs">
                    <p class="leading-relaxed">Halo! Saya <strong>Asisten Ulin</strong>. Ada yang bisa saya bantu terkait pengajuan darurat, pelacakan <strong>UL-0151</strong>, atau navigasi panel?</p>
                </div>
            </div>
        </div>

        {{-- Quick Prompts --}}
        <div class="px-4 py-2.5 border-t border-ulin-border bg-ulin-card flex flex-wrap gap-1.5">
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

        {{-- Input Form --}}
        <form id="asisten-ulin-form" class="p-3 border-t border-ulin-border bg-ulin-card flex items-center gap-2">
            <input id="asisten-ulin-input"
                   type="text"
                   autocomplete="off"
                   placeholder="Tanya Asisten Ulin..."
                   class="flex-1 rounded-full border border-ulin-border bg-ulin-cream/60 px-4 py-2 text-xs sm:text-sm text-ulin-espresso placeholder:text-ulin-muted/70 focus:outline-none focus:ring-2 focus:ring-ulin-amber">
            <button type="submit"
                    aria-label="Kirim pesan"
                    class="w-9 h-9 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-[#FAF6F0] flex items-center justify-center shrink-0 transition-colors cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M13 5l7 7-7 7"/>
                </svg>
            </button>
        </form>
    </section>

    {{-- Floating Toggle Button --}}
    <button type="button"
            id="asisten-ulin-toggle"
            aria-expanded="false"
            aria-controls="asisten-ulin-panel"
            class="inline-flex items-center gap-2.5 px-4 py-3 rounded-full bg-[#2E1E16] dark:bg-ulin-amber text-[#FAF6F0] shadow-xl border border-white/15 hover:scale-105 transition-transform cursor-pointer">
        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 10h8M8 14h5m-9 6l2.5-3.5A8.5 8.5 0 1 1 20.5 12 8.5 8.5 0 0 1 6.5 16.5L4 20z"/>
        </svg>
        <span class="text-xs sm:text-sm font-semibold">Asisten Ulin</span>
    </button>
</div>
