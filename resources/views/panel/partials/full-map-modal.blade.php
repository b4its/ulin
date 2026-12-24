@props(['requests' => []])

{{-- Centered Full-Size Map Modal with Interactive Legend --}}
<div id="ulin-full-map-modal"
     role="dialog"
     aria-modal="true"
     aria-labelledby="ulin-full-map-title"
     class="hidden fixed inset-0 z-[9995] flex items-center justify-center p-2.5 sm:p-5 lg:p-8 bg-black/65 backdrop-blur-sm">
    <div id="ulin-full-map-dialog"
         class="w-full max-w-6xl h-[90vh] sm:h-[86vh] rounded-3xl border border-ulin-border bg-ulin-card shadow-2xl flex flex-col overflow-hidden">
        {{-- Modal Header --}}
        <div class="px-4 sm:px-6 py-3.5 sm:py-4 bg-[#2E1E16] dark:bg-[#140E0A] text-[#FAF6F0] flex flex-wrap items-center justify-between gap-3 border-b border-white/10 shrink-0">
            <div>
                <p class="text-[10px] uppercase tracking-[0.18em] text-[#D4AD7A] font-semibold">ULIN / PETA RESPONS PENUH</p>
                <h2 id="ulin-full-map-title" class="font-editorial text-xl sm:text-2xl text-[#FAF6F0] leading-tight">
                    Peta Sebaran Kondisi Darurat
                </h2>
            </div>

            <div class="flex items-center gap-2 sm:gap-3">
                {{-- Priority Filter Pills --}}
                <div class="hidden sm:flex items-center gap-1.5" role="group" aria-label="Filter prioritas peta">
                    @foreach (['semua' => 'Semua', 'Kritis' => 'Kritis', 'Tinggi' => 'Tinggi', 'Sedang' => 'Sedang'] as $key => $label)
                        <button type="button"
                                data-fullmap-filter="{{ $key }}"
                                class="px-3 py-1 rounded-full text-xs font-semibold transition-colors cursor-pointer {{ $key === 'semua' ? 'bg-[#9E5A28] text-[#FAF6F0]' : 'bg-white/10 text-[#F6EFE6]/85 hover:bg-white/20' }}">
                            {{ $label }}
                        </button>
                    @endforeach
                </div>

                <button type="button"
                        id="ulin-full-map-close"
                        aria-label="Tutup peta penuh"
                        class="w-9 h-9 rounded-full border border-white/20 hover:bg-white/15 flex items-center justify-center text-[#FAF6F0] transition-colors cursor-pointer">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>
        </div>

        {{-- Mobile Priority Filter Bar --}}
        <div class="sm:hidden px-4 py-2.5 bg-ulin-sand/70 border-b border-ulin-border flex items-center gap-1.5 overflow-x-auto shrink-0">
            @foreach (['semua' => 'Semua', 'Kritis' => 'Kritis', 'Tinggi' => 'Tinggi', 'Sedang' => 'Sedang'] as $key => $label)
                <button type="button"
                        data-fullmap-filter="{{ $key }}"
                        class="px-3 py-1 rounded-full text-xs font-semibold whitespace-nowrap transition-colors cursor-pointer {{ $key === 'semua' ? 'bg-ulin-amber text-[#FAF6F0]' : 'bg-ulin-card text-ulin-espresso border border-ulin-border' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>

        {{-- Modal Body: Map + Responsive Legend Sidebar --}}
        <div class="flex-1 min-h-0 grid grid-cols-1 lg:grid-cols-12">
            {{-- Full-size Leaflet Map --}}
            <div class="lg:col-span-9 relative min-h-[260px] h-full bg-ulin-sand">
                <div id="ulin-full-leaflet-map" class="ulin-leaflet-modal-map w-full h-full" data-requests='@json($requests)'></div>
            </div>

            {{-- Legend & Info Panel --}}
            <aside class="lg:col-span-3 border-t lg:border-t-0 lg:border-l border-ulin-border bg-ulin-cream/85 p-4 sm:p-5 overflow-y-auto space-y-4">
                <div>
                    <h3 class="font-editorial text-lg text-ulin-espresso">Legenda Peta</h3>
                    <p class="text-xs text-ulin-muted mt-0.5">Panduan simbol tingkat urgensi &amp; status respons lapangan.</p>
                </div>

                <ul class="space-y-2.5 text-xs">
                    <li class="flex items-start gap-3 rounded-xl bg-ulin-card border border-ulin-border p-3">
                        <span class="w-4 h-4 mt-0.5 rounded-full bg-[#DC2626] border-2 border-[#FAF6F0] ring-2 ring-[#DC2626]/35 shrink-0"></span>
                        <div>
                            <p class="font-bold text-ulin-espresso">Kritis (Merah · Darurat Segera)</p>
                            <p class="text-ulin-muted mt-0.5">Penanganan mendesak &lt; 4 jam atau risiko tinggi keselamatan.</p>
                        </div>
                    </li>
                    <li class="flex items-start gap-3 rounded-xl bg-ulin-card border border-ulin-border p-3">
                        <span class="w-3.5 h-3.5 mt-0.5 rounded-full bg-[#EA580C] border-2 border-[#FAF6F0] ring-2 ring-[#EA580C]/35 shrink-0"></span>
                        <div>
                            <p class="font-bold text-ulin-espresso">Tinggi (Oranye · Prioritas Utama)</p>
                            <p class="text-ulin-muted mt-0.5">Kebutuhan logistik &amp; layanan vital dalam pelaksanaan.</p>
                        </div>
                    </li>
                    <li class="flex items-start gap-3 rounded-xl bg-ulin-card border border-ulin-border p-3">
                        <span class="w-3.5 h-3.5 mt-0.5 rounded-full bg-[#EAB308] border-2 border-[#FAF6F0] ring-2 ring-[#EAB308]/35 shrink-0"></span>
                        <div>
                            <p class="font-bold text-ulin-espresso">Sedang (Kuning · Terjadwal)</p>
                            <p class="text-ulin-muted mt-0.5">Pemulihan fasilitas atau tindak lanjut terjadwal.</p>
                        </div>
                    </li>
                </ul>

                <div class="rounded-xl bg-ulin-sand/70 border border-ulin-border p-3.5 space-y-1.5 text-xs">
                    <p class="font-semibold text-ulin-espresso">Tips Navigasi</p>
                    <p class="text-ulin-muted leading-relaxed">Klik pin di peta untuk melihat kode permohonan, lokasi terdampak, sisa waktu, dan penanggung jawab saat ini.</p>
                </div>

                <div id="ulin-fullmap-count" class="text-xs font-semibold text-ulin-amber">
                    Menampilkan {{ count($requests) }} titik lokasi
                </div>
            </aside>
        </div>
    </div>
</div>

@once
@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const modal = document.getElementById('ulin-full-map-modal');
        const mapEl = document.getElementById('ulin-full-leaflet-map');
        const closeBtn = document.getElementById('ulin-full-map-close');
        const countEl = document.getElementById('ulin-fullmap-count');
        if (!modal || !mapEl || typeof window.L === 'undefined') return;

        const SAMARINDA_CENTER = [-0.5022, 117.1536];
        const SAMARINDA_BOUNDS = window.L.latLngBounds([-0.6800, 117.0100], [-0.3100, 117.3100]);
        const isValidCoord = (lat, lng) => lat !== null && lng !== null && lat !== '' && lng !== '' && Number.isFinite(Number(lat)) && Number.isFinite(Number(lng));
        const isInSamarinda = (lat, lng) => isValidCoord(lat, lng) && Number(lat) >= -0.6800 && Number(lat) <= -0.3100 && Number(lng) >= 117.0100 && Number(lng) <= 117.3100;
        const allItems = JSON.parse(mapEl.dataset.requests || '[]').filter((i) => isInSamarinda(i.lat, i.lng));
        let fullMap = null;
        let markerLayer = null;

        const getColor = (priority) => {
            if (priority === 'Kritis') return '#DC2626';
            if (priority === 'Tinggi') return '#EA580C';
            if (priority === 'Rendah') return '#0284C7';
            return '#EAB308';
        };

        const getRingColor = (priority) => {
            if (priority === 'Kritis') return 'rgba(220,38,38,0.32)';
            if (priority === 'Tinggi') return 'rgba(234,88,12,0.30)';
            if (priority === 'Rendah') return 'rgba(2,132,199,0.28)';
            return 'rgba(234,179,8,0.30)';
        };

        const esc = (val) => {
            const d = document.createElement('div');
            d.textContent = String(val ?? '-');
            return d.innerHTML;
        };

        const renderMarkers = (filterKey = 'semua') => {
            if (!fullMap || !markerLayer) return;
            markerLayer.clearLayers();

            const filtered = filterKey === 'semua'
                ? allItems
                : allItems.filter((i) => (i.priority || '').toLowerCase() === filterKey.toLowerCase());

            const bounds = [];
            filtered.forEach((item, index) => {
                const isCritical = item.priority === 'Kritis';
                const isHigh = item.priority === 'Tinggi';
                const isMedium = item.priority === 'Sedang';
                const vibrateClass = isCritical
                    ? 'ulin-marker-critical'
                    : (isHigh ? 'ulin-marker-high' : (isMedium ? 'ulin-marker-medium' : 'ulin-marker-low'));
                const color = getColor(item.priority);
                const ring = getRingColor(item.priority);
                const size = isCritical ? 22 : 16;

                const icon = window.L.divIcon({
                    className: 'ulin-custom-marker',
                    html: `<div class="${vibrateClass}" style="width:${size}px;height:${size}px;border-radius:9999px;background:${color};border:3px solid #FAF6F0;box-shadow:0 0 0 4px ${ring};"></div>`,
                    iconSize: [24, 24],
                    iconAnchor: [12, 12],
                });

                const latNum = Number(item.lat);
                const lngNum = Number(item.lng);
                if (!Number.isFinite(latNum) || !Number.isFinite(lngNum)) return;
                const coordsText = `${latNum.toFixed(6)}, ${lngNum.toFixed(6)}`;
                const marker = window.L.marker([latNum, lngNum], { icon }).addTo(markerLayer);
                marker.bindPopup(`
                    <div style="width:max-content;max-width:min(260px,68vw);overflow-wrap:anywhere;font-family:'Plus Jakarta Sans',sans-serif;line-height:1.45;">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                            <span style="font-weight:800;font-size:11px;color:#9E5A28;">${esc(item.code)}</span>
                            <span style="font-weight:700;font-size:10px;padding:2px 7px;border-radius:6px;background:${color};color:#fff;white-space:nowrap;">${esc(item.priority)}</span>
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
                    </div>
                `, { maxWidth: 300, autoPanPadding: [24, 24] });

                if (index === 0) marker.openPopup();
                bounds.push([item.lat, item.lng]);
            });

            if (bounds.length > 1) {
                fullMap.fitBounds(bounds, { padding: [45, 45], maxZoom: 16 });
            } else if (bounds.length === 1) {
                fullMap.setView(bounds[0], 14);
            } else {
                fullMap.setView(SAMARINDA_CENTER, 12);
            }

            if (countEl) {
                countEl.textContent = `Menampilkan ${filtered.length} titik lokasi`;
            }
        };

        const openModal = () => {
            modal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');

            if (!fullMap) {
                const center = allItems.length ? [Number(allItems[0].lat), Number(allItems[0].lng)] : SAMARINDA_CENTER;
                fullMap = window.L.map('ulin-full-leaflet-map', {
                    center,
                    zoom: allItems.length ? 14 : 12,
                    minZoom: 11,
                    maxBounds: SAMARINDA_BOUNDS,
                    maxBoundsViscosity: 1.0,
                    zoomControl: true,
                    scrollWheelZoom: true,
                });

                const modalTiles = window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    subdomains: 'abc',
                    attribution: '&copy; OpenStreetMap contributors',
                    maxZoom: 19,
                    updateWhenIdle: true,
                    updateWhenZooming: false,
                    keepBuffer: 2,
                }).addTo(fullMap);

                let modalFallback = false;
                modalTiles.on('tileerror', () => {
                    if (modalFallback) return;
                    modalFallback = true;
                    window.L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}', {
                        attribution: 'Tiles &copy; Esri',
                        maxZoom: 19,
                        updateWhenIdle: true,
                        updateWhenZooming: false,
                    }).addTo(fullMap);
                });

                markerLayer = window.L.layerGroup().addTo(fullMap);
                renderMarkers('semua');
            }

            setTimeout(() => fullMap.invalidateSize(), 120);
        };

        const closeModal = () => {
            modal.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        };

        document.querySelectorAll('[data-open-full-map]').forEach((btn) => {
            btn.addEventListener('click', openModal);
        });

        closeBtn?.addEventListener('click', closeModal);
        modal.addEventListener('click', (e) => {
            if (e.target === modal) closeModal();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !modal.classList.contains('hidden')) closeModal();
        });

        document.querySelectorAll('[data-fullmap-filter]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const key = btn.getAttribute('data-fullmap-filter') || 'semua';
                document.querySelectorAll('[data-fullmap-filter]').forEach((b) => {
                    const active = b.getAttribute('data-fullmap-filter') === key;
                    b.classList.toggle('bg-[#9E5A28]', active);
                    b.classList.toggle('bg-ulin-amber', active);
                    b.classList.toggle('text-[#FAF6F0]', active);
                });
                renderMarkers(key);
            });
        });
    });
</script>
@endpush
@endonce
