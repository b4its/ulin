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
        window.ulinMapRegistry = window.ulinMapRegistry || {};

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

            const bounds = [];
            const markersByCode = {};

            items.forEach((item, index) => {
                const isCritical = item.priority === 'Kritis';
                const markerColor = isCritical ? '#DC2626' : (item.priority === 'Tinggi' ? '#EA580C' : (item.priority === 'Sedang' ? '#EAB308' : '#0284C7'));
                const ringColor = isCritical ? 'rgba(220,38,38,0.32)' : (item.priority === 'Tinggi' ? 'rgba(234,88,12,0.30)' : (item.priority === 'Sedang' ? 'rgba(234,179,8,0.30)' : 'rgba(2,132,199,0.28)'));
                const markerHtml = `
                    <div style="width:${isCritical ? 22 : 16}px;height:${isCritical ? 22 : 16}px;border-radius:9999px;background:${markerColor};border:3px solid #FAF6F0;box-shadow:0 0 0 4px ${ringColor};"></div>
                `;

                const icon = window.L.divIcon({
                    className: 'ulin-custom-marker',
                    html: markerHtml,
                    iconSize: [24, 24],
                    iconAnchor: [12, 12],
                });

                const latNum = Number(item.lat);
                const lngNum = Number(item.lng);
                const coordsText = (!Number.isNaN(latNum) && !Number.isNaN(lngNum)) ? `${latNum.toFixed(6)}, ${lngNum.toFixed(6)}` : '-';
                const marker = window.L.marker([latNum, lngNum], { icon }).addTo(map);
                marker.bindPopup(`
                    <div style="min-width:210px;max-width:260px;font-family:'Josefin Sans',sans-serif;line-height:1.4;">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;">
                            <span style="font-weight:800;font-size:11px;color:#9E5A28;">${item.code || '-'}</span>
                            <span style="font-weight:700;font-size:10px;padding:1px 6px;border-radius:4px;background:${markerColor};color:#fff;">${item.priority || '-'}</span>
                        </div>
                        <div style="font-weight:700;font-size:13px;color:#2E1E16;margin-top:4px;">${item.title || '-'}</div>
                        <div style="font-size:11px;color:#2E1E16;margin-top:4px;"><strong>Lokasi:</strong> ${item.location || '-'}</div>
                        <div style="font-size:10px;color:#6E5B4F;font-family:monospace;margin-top:2px;">Koordinat: ${coordsText}</div>
                        <div style="font-size:11px;color:#6E5B4F;margin-top:4px;">
                            ${item.status ? `<strong>Status:</strong> ${item.status}<br>` : ''}
                            ${item.unit ? `<strong>Unit:</strong> ${item.unit}<br>` : ''}
                            ${item.remaining ? `<strong>Batas Waktu:</strong> ${item.remaining}<br>` : ''}
                            ${item.current_handler ? `<strong>PJ:</strong> ${item.current_handler}` : ''}
                        </div>
                        ${item.detail_url ? `<div style="margin-top:6px;"><a href="${item.detail_url}" style="font-size:11px;font-weight:700;color:#9E5A28;text-decoration:underline;">Buka Detail Permohonan →</a></div>` : ''}
                    </div>
                `);

                if (item.code) markersByCode[item.code] = marker;
                bounds.push([latNum, lngNum]);

                if (index === 0) {
                    marker.openPopup();
                }
            });

            if (bounds.length > 1) {
                map.fitBounds(bounds, { padding: [36, 36], maxZoom: 16 });
            } else if (bounds.length === 1) {
                map.setView(bounds[0], 16);
            }

            window.ulinMapRegistry[el.id] = { map, markersByCode };
            ulinMaps.push(map);
        });

        window.addEventListener('resize', () => {
            ulinMaps.forEach((m) => m.invalidateSize());
        });
    });
</script>
@endpush
@endonce
