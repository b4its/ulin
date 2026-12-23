{{-- Reusable Light / Dark Theme Toggle Button --}}
<button type="button"
        data-theme-toggle
        aria-label="Ubah tema terang atau gelap"
        title="Ubah tema terang / gelap"
        {{ $attributes->merge(['class' => 'inline-flex items-center justify-center w-9 h-9 rounded-full border border-ulin-border bg-ulin-card text-ulin-espresso hover:border-ulin-amber hover:text-ulin-amber transition-colors cursor-pointer']) }}>
    {{-- Sun Icon (shown when dark mode is active to switch to light) --}}
    <svg data-theme-sun class="w-4 h-4 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <circle cx="12" cy="12" r="4" stroke-width="1.8"/>
        <path stroke-linecap="round" stroke-width="1.8" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41"/>
    </svg>
    {{-- Moon Icon (shown when light mode is active to switch to dark) --}}
    <svg data-theme-moon class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 12.79A9 9 0 1 1 11.21 3a7 7 0 0 0 9.79 9.79z"/>
    </svg>
</button>
