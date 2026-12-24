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
        if (typeof window.L === 'undefined') {
            document.getElementById('ulin-map-fallback')?.classList.remove('hidden');
            return;
        }

        const esc = (val) => {
            const d = document.createElement('div');
            d.textContent = String(val ?? '-');
            return d.innerHTML;
        };

        const SAMARINDA_CENTER = [-0.5022, 117.1536];
        const SAMARINDA_BOUNDS = window.L.latLngBounds([-0.6800, 117.0100], [-0.3100, 117.3100]);
        const isValidCoord = (lat, lng) => lat !== null && lng !== null && lat !== '' && lng !== '' && Number.isFinite(Number(lat)) && Number.isFinite(Number(lng));
        const isInSamarinda = (lat, lng) => isValidCoord(lat, lng) && Number(lat) >= -0.6800 && Number(lat) <= -0.3100 && Number(lng) >= 117.0100 && Number(lng) <= 117.3100;

        const ulinMaps = [];
        window.ulinMapRegistry = window.ulinMapRegistry || {};

        document.querySelectorAll('.ulin-leaflet-map').forEach((el) => {
            const rawItems = JSON.parse(el.dataset.requests || '[]');
            const items = rawItems.filter((item) => isInSamarinda(item.lat, item.lng));
            const center = items.length ? [Number(items[0].lat), Number(items[0].lng)] : SAMARINDA_CENTER;

            const map = window.L.map(el.id, {
                center,
                zoom: items.length ? 14 : 12,
                minZoom: 11,
                maxBounds: SAMARINDA_BOUNDS,
                maxBoundsViscosity: 1.0,
                zoomControl: true,
                scrollWheelZoom: false,
            });

            const primaryTiles = window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                subdomains: 'abc',
                attribution: '&copy; OpenStreetMap contributors',
                maxZoom: 19,
                updateWhenIdle: true,
                updateWhenZooming: false,
                keepBuffer: 2,
            }).addTo(map);

            let fallbackApplied = false;
            primaryTiles.on('tileerror', () => {
                if (fallbackApplied) return;
                fallbackApplied = true;
                const freeFallback = window.L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}', {
                    attribution: 'Tiles &copy; Esri',
                    maxZoom: 19,
                    updateWhenIdle: true,
                    updateWhenZooming: false,
                }).addTo(map);
                freeFallback.on('tileerror', () => {
                    document.getElementById('ulin-map-fallback')?.classList.remove('hidden');
                });
            });

            const loaderEl = document.getElementById(`${el.id}-loader`);
            const hideLoader = () => {
                if (!loaderEl) return;
                loaderEl.classList.add('opacity-0');
                setTimeout(() => loaderEl.classList.add('hidden'), 280);
            };
            primaryTiles.once('load', hideLoader);
            setTimeout(hideLoader, 1800);

            const bounds = [];
            const markersByCode = {};

            items.forEach((item, index) => {
                const isCritical = item.priority === 'Kritis';
                const isHigh = item.priority === 'Tinggi';
                const isMedium = item.priority === 'Sedang';
                const vibrateClass = isCritical
                    ? 'ulin-marker-critical'
                    : (isHigh ? 'ulin-marker-high' : (isMedium ? 'ulin-marker-medium' : 'ulin-marker-low'));
                const markerColor = isCritical ? '#DC2626' : (isHigh ? '#EA580C' : (isMedium ? '#EAB308' : '#0284C7'));
                const ringColor = isCritical ? 'rgba(220,38,38,0.32)' : (isHigh ? 'rgba(234,88,12,0.30)' : (isMedium ? 'rgba(234,179,8,0.30)' : 'rgba(2,132,199,0.28)'));
                const markerHtml = `<div class="${vibrateClass}" style="width:${isCritical ? 22 : 16}px;height:${isCritical ? 22 : 16}px;border-radius:9999px;background:${markerColor};border:3px solid #FAF6F0;box-shadow:0 0 0 4px ${ringColor};"></div>`;

                const icon = window.L.divIcon({
                    className: 'ulin-custom-marker',
                    html: markerHtml,
                    iconSize: [24, 24],
                    iconAnchor: [12, 12],
                });

                const latNum = Number(item.lat);
                const lngNum = Number(item.lng);
                if (Number.isNaN(latNum) || Number.isNaN(lngNum)) return;

                const coordsText = `${latNum.toFixed(6)}, ${lngNum.toFixed(6)}`;
                const safeDetailUrl = (item.detail_url && String(item.detail_url).startsWith('/')) || String(item.detail_url || '').startsWith(window.location.origin)
                    ? String(item.detail_url)
                    : '#';

                const marker = window.L.marker([latNum, lngNum], { icon }).addTo(map);
                marker.bindPopup(`
                    <div style="width:max-content;max-width:min(260px,68vw);overflow-wrap:anywhere;font-family:'Plus Jakarta Sans',sans-serif;line-height:1.45;">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                            <span style="font-weight:800;font-size:11px;color:#9E5A28;">${esc(item.code)}</span>
                            <span style="font-weight:700;font-size:10px;padding:2px 7px;border-radius:6px;background:${markerColor};color:#fff;white-space:nowrap;">${esc(item.priority)}</span>
                        </div>
                        <div style="font-weight:700;font-size:13px;color:#2E1E16;margin-top:5px;">${esc(item.title)}</div>
                        <div style="font-size:11px;color:#2E1E16;margin-top:4px;"><strong>Lokasi:</strong> ${esc(item.location)}</div>
                        <div style="font-size:10px;color:#6E5B4F;font-family:monospace;margin-top:2px;">Koordinat: ${esc(coordsText)}</div>
                        <div style="font-size:11px;color:#6E5B4F;margin-top:5px;">
                            ${item.status ? `<strong>Status:</strong> ${esc(item.status)}<br>` : ''}
                            ${item.unit ? `<strong>Unit:</strong> ${esc(item.unit)}<br>` : ''}
                            ${item.remaining ? `<strong>Batas Waktu:</strong> ${esc(item.remaining)}<br>` : ''}
                            ${item.current_handler ? `<strong>PJ:</strong> ${esc(item.current_handler)}` : ''}
                        </div>
                        ${item.detail_url ? `<div style="margin-top:6px;"><a href="${esc(safeDetailUrl)}" style="font-size:11px;font-weight:700;color:#9E5A28;text-decoration:underline;">Buka Detail Permohonan →</a></div>` : ''}
                    </div>
                `, { maxWidth: 300, autoPanPadding: [24, 24] });

                if (item.code) markersByCode[item.code] = marker;
                bounds.push([latNum, lngNum]);

                if (index === 0) marker.openPopup();
            });

            const syncMapViewport = () => {
                if (el.offsetWidth === 0 || el.offsetHeight === 0) return;
                map.invalidateSize({ animate: false });
                if (bounds.length > 1) map.fitBounds(bounds, { padding: [36, 36], maxZoom: 16 });
                else if (bounds.length === 1) map.setView(bounds[0], 14);
                else map.setView(SAMARINDA_CENTER, 12);
            };

            syncMapViewport();
            window.addEventListener('ulin:page-ready', () => requestAnimationFrame(syncMapViewport));
            if (typeof ResizeObserver !== 'undefined') {
                new ResizeObserver(() => syncMapViewport()).observe(el);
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
