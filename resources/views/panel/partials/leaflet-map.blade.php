@props([
    'mapId' => 'ulin-response-map',
    'requests' => [],
    'heightClass' => 'h-[320px] sm:h-[360px]',
])

<div class="relative isolate z-0 rounded-2xl overflow-hidden border border-ulin-border bg-ulin-sand {{ $heightClass }}">
    <div id="{{ $mapId }}-loader" class="pointer-events-none absolute inset-0 z-[350] flex items-center justify-center bg-ulin-sand/85 text-xs font-semibold text-ulin-muted transition-opacity duration-300">
        <span class="inline-flex items-center gap-2 rounded-full border border-ulin-border bg-ulin-card px-3.5 py-1.5 shadow-xs">
            <i class="fa-solid fa-spinner fa-spin text-ulin-amber"></i> Memuat peta respons...
        </span>
    </div>
    <div id="{{ $mapId }}" class="ulin-leaflet-map w-full h-full" data-requests='@json($requests)'></div>
</div>

@once
@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (!window.UlinMaps) {
            document.getElementById('ulin-map-fallback')?.classList.remove('hidden');
            return;
        }

        const ulinMaps = [];
        window.ulinMapRegistry = window.ulinMapRegistry || {};

        document.querySelectorAll('.ulin-leaflet-map').forEach(async (el) => {
            const rawItems = JSON.parse(el.dataset.requests || '[]');
            const ctrl = await window.UlinMaps.createResponseMap(el, rawItems, {
                loaderId: `${el.id}-loader`,
                scrollWheelZoom: false,
            });
            if (!ctrl) return;

            window.ulinMapRegistry[el.id] = ctrl;
            ulinMaps.push(ctrl);

            window.addEventListener('ulin:page-ready', () => requestAnimationFrame(() => ctrl.invalidateSize()));
            if (typeof ResizeObserver !== 'undefined') {
                new ResizeObserver(() => ctrl.invalidateSize()).observe(el);
            }
        });

        window.addEventListener('resize', () => {
            ulinMaps.forEach((m) => m.invalidateSize());
        });
    });
</script>
@endpush
@endonce
