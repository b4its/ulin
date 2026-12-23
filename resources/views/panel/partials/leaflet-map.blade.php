@props([
    'mapId' => 'ulin-response-map',
    'requests' => [],
    'heightClass' => 'h-[320px] sm:h-[360px]',
    'showBadge' => true,
])

<div class="relative isolate z-0 rounded-2xl overflow-hidden border border-ulin-border bg-ulin-sand {{ $heightClass }}">
    @if ($showBadge)
        <div class="pointer-events-none absolute top-3.5 left-3.5 z-[400] px-3.5 py-1.5 rounded-full border border-white/25 bg-[#2E1E16]/90 backdrop-blur-sm text-xs font-medium text-[#FAF6F0] shadow-sm">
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

        const ulinMaps = [];

        document.querySelectorAll('.ulin-leaflet-map').forEach((el) => {
            const items = JSON.parse(el.dataset.requests || '[]');
            const center = items.length ? [items[0].lat, items[0].lng] : [-6.8915, 107.6107];

            const map = window.L.map(el.id, {
                center,
                zoom: 16,
                zoomControl: true,
                scrollWheelZoom: false,
            });

            // Free, unlimited OpenStreetMap tile layer (no API key required)
            window.L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors',
                maxZoom: 19,
            }).addTo(map);

            items.forEach((item, index) => {
                const isCritical = item.priority === 'Kritis';
                const markerColor = isCritical ? '#DC2626' : (item.priority === 'Tinggi' ? '#EA580C' : '#EAB308');
                const ringColor = isCritical ? 'rgba(220,38,38,0.32)' : (item.priority === 'Tinggi' ? 'rgba(234,88,12,0.30)' : 'rgba(234,179,8,0.30)');
                const markerHtml = `
                    <div style="width:${isCritical ? 22 : 16}px;height:${isCritical ? 22 : 16}px;border-radius:9999px;background:${markerColor};border:3px solid #FAF6F0;box-shadow:0 0 0 4px ${ringColor};"></div>
                `;

                const icon = window.L.divIcon({
                    className: 'ulin-custom-marker',
                    html: markerHtml,
                    iconSize: [24, 24],
                    iconAnchor: [12, 12],
                });

                const marker = window.L.marker([item.lat, item.lng], { icon }).addTo(map);
                marker.bindPopup(`
                    <div style="min-width:165px;font-family:'Plus Jakarta Sans',sans-serif;">
                        <div style="font-weight:700;font-size:13px;color:#2E1E16;">${item.location}</div>
                        <div style="font-size:11px;color:#6E5B4F;margin-top:2px;">${item.remaining}</div>
                        <div style="font-size:11px;color:#9E5A28;font-weight:600;margin-top:4px;">${item.code} · ${item.title}</div>
                    </div>
                `);

                if (index === 0) {
                    marker.openPopup();
                }
            });

            ulinMaps.push(map);
        });

        window.addEventListener('resize', () => {
            ulinMaps.forEach((m) => m.invalidateSize());
        });
    });
</script>
@endpush
@endonce
