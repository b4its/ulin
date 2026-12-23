{{-- Reusable Light / Dark Theme Toggle Button (Font Awesome) --}}
<button type="button"
        data-theme-toggle
        aria-label="Ubah tema terang atau gelap"
        title="Ubah tema terang / gelap"
        {{ $attributes->merge(['class' => 'inline-flex items-center justify-center w-9 h-9 rounded-full border border-ulin-border bg-ulin-card text-ulin-espresso hover:border-ulin-amber hover:text-ulin-amber transition-colors cursor-pointer']) }}>
    <i data-theme-sun class="fa-solid fa-sun text-sm hidden"></i>
    <i data-theme-moon class="fa-solid fa-moon text-sm"></i>
</button>
