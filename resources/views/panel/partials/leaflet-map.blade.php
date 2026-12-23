@props([
    'mapId' => 'ulin-response-map',
    'requests' => [],
    'heightClass' => 'h-[320px] sm:h-[360px]',
    'showBadge' => true,
])

<div class="relative rounded-2xl overflow-hidden border border-ulin-border bg-ulin-espresso {{ $heightClass }}">
    @if ($showBadge)
        <div class="pointer-events-none absolute top-3.5 left-3.5 z-[400] px-3.5 py-1.5 rounded-full border border-white/25 bg-ulin-espresso/85 backdrop-blur-sm text-xs font-medium text-ulin-cream">
            Peta respons kampus
        </div>
    @endif
    <div id="{{ $mapId }}" class="ulin-leaflet-map w-full h-full" data-requests='@json($requests)'></div>
</div>

@once
@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (typeof window.L === 'undefined') return;

        document.querySelectorAll('.ulin-leaflet-map').forEach((el) => {
            const items = JSON.parse(el.dataset.requests || '[]');
            const center = items.length ? [items[0].lat, items[0].lng] : [-6.8915, 107.6107];

            const map = window.L.map(el.id, {
                center,
                zoom: 16,
                zoomControl: true,
                scrollWheelZoom: false,
            });

            window.L.tileLayer('https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png', {
                attribution: '&copy; OpenStreetMap &copy; CARTO',
                maxZoom: 19,
            }).addTo(map);

            items.forEach((item, index) => {
                const isCritical = item.priority === 'Kritis';
                const markerColor = isCritical ? '#9E5A28' : '#D4AD7A';
                const markerHtml = `
                    <div style="width:${isCritical ? 22 : 16}px;height:${isCritical ? 22 : 16}px;border-radius:9999px;background:${markerColor};border:3px solid #FAF6F0;box-shadow:0 0 0 4px rgba(158,90,40,0.28);"></div>
                `;

                const icon = window.L.divIcon({
                    className: 'ulin-custom-marker',
                    html: markerHtml,
                    iconSize: [24, 24],
                    iconAnchor: [12, 12],
                });

                const marker = window.L.marker([item.lat, item.lng], { icon }).addTo(map);
                marker.bindPopup(`
                    <div style="min-width:160px;font-family:'Plus Jakarta Sans',sans-serif;">
                        <div style="font-weight:700;font-size:13px;color:#2E1E16;">${item.location}</div>
                        <div style="font-size:11px;color:#6E5B4F;margin-top:2px;">${item.remaining}</div>
                        <div style="font-size:11px;color:#9E5A28;font-weight:600;margin-top:4px;">${item.code} · ${item.title}</div>
                    </div>
                `);

                if (index === 0) {
                    marker.openPopup();
                }
            });
        });
    });
</script>
@endpush
@endonce
