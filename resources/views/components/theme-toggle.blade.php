{{-- Responsive Single-Icon Light / Dark Theme Toggle --}}
<button type="button"
        data-theme-toggle
        aria-label="Ubah tema terang atau gelap"
        title="Mode Terang / Gelap"
        {{ $attributes->merge(['class' => 'inline-flex items-center justify-center w-9 h-9 rounded-full border border-ulin-border bg-ulin-card text-ulin-espresso hover:border-ulin-amber hover:text-ulin-amber transition-all duration-200 cursor-pointer shrink-0']) }}>
    <i data-theme-icon class="fa-solid fa-sun text-sm transition-transform duration-200"></i>
</button>
