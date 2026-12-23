{{-- Responsive Segmented Light / Dark Theme Switch (Two Separate Icon Slots) --}}
<div data-theme-switch
     role="group"
     aria-label="Pengalih tema terang dan gelap"
     {{ $attributes->merge(['class' => 'inline-flex items-center p-1 rounded-full border border-ulin-border bg-ulin-card gap-0.5 shadow-xs shrink-0']) }}>
    <button type="button"
            data-theme-set="light"
            aria-label="Mode Terang"
            title="Mode Terang"
            class="w-7 h-7 sm:w-8 sm:h-8 rounded-full flex items-center justify-center text-xs transition-all duration-200 cursor-pointer bg-ulin-amber text-[#FAF6F0]">
        <i class="fa-solid fa-sun"></i>
    </button>
    <button type="button"
            data-theme-set="dark"
            aria-label="Mode Gelap"
            title="Mode Gelap"
            class="w-7 h-7 sm:w-8 sm:h-8 rounded-full flex items-center justify-center text-xs transition-all duration-200 cursor-pointer text-ulin-muted hover:text-ulin-espresso">
        <i class="fa-solid fa-moon"></i>
    </button>
</div>
