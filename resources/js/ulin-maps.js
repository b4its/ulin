/**
 * ULin Unified Maps Engine
 * Primary: Google Maps JavaScript API + Places API + Geocoding API (with caching to minimize API calls)
 * Fallback: Free unlimited Leaflet + OpenStreetMap / Esri World Street Map + Nominatim
 */

const SAMARINDA_CENTER = { lat: -0.5022, lng: 117.1536 };
const SAMARINDA_BOUNDS = {
    south: -0.6800,
    north: -0.3100,
    west: 117.0100,
    east: 117.3100,
};

const reverseCache = new Map();
const searchCache = new Map();
const authFailureListeners = new Set();

let providerPromise = null;
let googleMapsFailed = false;
let googleMapsInstanceCount = 0;

export function isValidCoord(lat, lng) {
    return (
        lat !== null &&
        lng !== null &&
        lat !== '' &&
        lng !== '' &&
        Number.isFinite(Number(lat)) &&
        Number.isFinite(Number(lng))
    );
}

export function isInSamarinda(lat, lng) {
    if (!isValidCoord(lat, lng)) return false;
    const lt = Number(lat);
    const lg = Number(lng);
    return (
        lt >= SAMARINDA_BOUNDS.south &&
        lt <= SAMARINDA_BOUNDS.north &&
        lg >= SAMARINDA_BOUNDS.west &&
        lg <= SAMARINDA_BOUNDS.east
    );
}

function escapeHtml(val) {
    const d = document.createElement('div');
    d.textContent = String(val ?? '-');
    return d.innerHTML;
}

function priorityStyle(priority) {
    const isCritical = priority === 'Kritis';
    const isHigh = priority === 'Tinggi';
    const isMedium = priority === 'Sedang';
    return {
        isCritical,
        vibrateClass: isCritical
            ? 'ulin-marker-critical'
            : isHigh
                ? 'ulin-marker-high'
                : isMedium
                    ? 'ulin-marker-medium'
                    : 'ulin-marker-low',
        color: isCritical ? '#DC2626' : isHigh ? '#EA580C' : isMedium ? '#EAB308' : '#0284C7',
        ring: isCritical
            ? 'rgba(220,38,38,0.32)'
            : isHigh
                ? 'rgba(234,88,12,0.30)'
                : isMedium
                    ? 'rgba(234,179,8,0.30)'
                    : 'rgba(2,132,199,0.28)',
    };
}

function triggerGoogleFallback() {
    if (googleMapsFailed) return;
    googleMapsFailed = true;
    providerPromise = Promise.resolve('leaflet');
    authFailureListeners.forEach((fn) => {
        try {
            fn();
        } catch {
            // ignore
        }
    });
}

if (typeof window !== 'undefined') {
    const prevAuthFailure = window.gm_authFailure;
    window.gm_authFailure = () => {
        if (typeof prevAuthFailure === 'function') prevAuthFailure();
        triggerGoogleFallback();
    };
}

export function loadMapProvider() {
    if (googleMapsFailed) {
        return Promise.resolve('leaflet');
    }
    if (typeof window !== 'undefined' && window.google?.maps?.Map) {
        return Promise.resolve('google');
    }
    if (providerPromise) {
        return providerPromise;
    }

    const apiKey = (window.ULIN_MAPS_CONFIG?.googleApiKey || '').trim();
    if (!apiKey) {
        providerPromise = Promise.resolve('leaflet');
        return providerPromise;
    }

    providerPromise = new Promise((resolve) => {
        let settled = false;
        const finish = (provider) => {
            if (settled) return;
            settled = true;
            if (provider === 'leaflet') {
                googleMapsFailed = true;
            }
            resolve(provider);
        };

        const timer = setTimeout(() => finish('leaflet'), 5000);

        window.__ulinGoogleMapsReady = () => {
            clearTimeout(timer);
            if (!googleMapsFailed && window.google?.maps?.Map) {
                finish('google');
            } else {
                finish('leaflet');
            }
        };

        const script = document.createElement('script');
        script.src = `https://maps.googleapis.com/maps/api/js?key=${encodeURIComponent(apiKey)}&libraries=places&language=id&region=ID&v=weekly&callback=__ulinGoogleMapsReady`;
        script.async = true;
        script.defer = true;
        script.onerror = () => {
            clearTimeout(timer);
            finish('leaflet');
        };
        document.head.appendChild(script);
    });

    return providerPromise;
}

function addFreeLeafletTiles(map, onAllFail) {
    const primary = window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        subdomains: 'abc',
        attribution: '&copy; OpenStreetMap contributors',
        maxZoom: 19,
        updateWhenIdle: true,
        updateWhenZooming: false,
        keepBuffer: 2,
    }).addTo(map);

    let fallbackApplied = false;
    primary.on('tileerror', () => {
        if (fallbackApplied) return;
        fallbackApplied = true;
        const esri = window.L.tileLayer(
            'https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}',
            {
                attribution: 'Tiles &copy; Esri',
                maxZoom: 19,
                updateWhenIdle: true,
                updateWhenZooming: false,
            }
        ).addTo(map);
        if (onAllFail) {
            esri.on('tileerror', onAllFail);
        }
    });

    return primary;
}

function buildPopupHtml(item, showCoords = true) {
    const style = priorityStyle(item.priority);
    const latNum = Number(item.lat);
    const lngNum = Number(item.lng);
    const coordsText = `${latNum.toFixed(6)}, ${lngNum.toFixed(6)}`;
    const safeDetailUrl =
        (item.detail_url && String(item.detail_url).startsWith('/')) ||
        String(item.detail_url || '').startsWith(window.location.origin)
            ? String(item.detail_url)
            : '#';

    return `
        <div style="width:max-content;max-width:min(260px,68vw);overflow-wrap:anywhere;font-family:'Plus Jakarta Sans',sans-serif;line-height:1.45;">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                <span style="font-weight:800;font-size:11px;color:#9E5A28;">${escapeHtml(item.code)}</span>
                <span style="font-weight:700;font-size:10px;padding:2px 7px;border-radius:6px;background:${style.color};color:#fff;white-space:nowrap;">${escapeHtml(item.priority)}</span>
            </div>
            <div style="font-weight:700;font-size:13px;color:#2E1E16;margin-top:5px;">${escapeHtml(item.title)}</div>
            <div style="font-size:11px;color:#2E1E16;margin-top:4px;"><strong>Lokasi:</strong> ${escapeHtml(item.location)}</div>
            ${showCoords ? `<div style="font-size:10px;color:#6E5B4F;font-family:monospace;margin-top:2px;">Koordinat: ${escapeHtml(coordsText)}</div>` : ''}
            <div style="font-size:11px;color:#6E5B4F;margin-top:5px;">
                ${item.status ? `<strong>Status:</strong> ${escapeHtml(item.status)}<br>` : ''}
                ${item.unit ? `<strong>Unit:</strong> ${escapeHtml(item.unit)}<br>` : ''}
                ${item.remaining ? `<strong>Batas Waktu:</strong> ${escapeHtml(item.remaining)}<br>` : ''}
                ${item.assignee ? `<strong>Penanggung Jawab:</strong> ${escapeHtml(item.assignee)}<br>` : ''}
                ${item.incident ? `<strong>Insiden:</strong> ${escapeHtml(item.incident)}` : ''}
            </div>
            ${safeDetailUrl !== '#' ? `<a href="${escapeHtml(safeDetailUrl)}" style="display:inline-block;margin-top:7px;font-size:11px;font-weight:700;color:#9E5A28;text-decoration:underline;">Buka Detail Permohonan →</a>` : ''}
        </div>
    `;
}

function googleMarkerIcon(priority) {
    const style = priorityStyle(priority);
    const radius = style.isCritical ? 11 : 8;
    const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 32 32">
        <circle cx="16" cy="16" r="${radius + 4}" fill="${style.ring}" />
        <circle cx="16" cy="16" r="${radius}" fill="${style.color}" stroke="#FAF6F0" stroke-width="2.5" />
    </svg>`;
    return {
        url: `data:image/svg+xml;charset=UTF-8,${encodeURIComponent(svg)}`,
        scaledSize: new window.google.maps.Size(32, 32),
        anchor: new window.google.maps.Point(16, 16),
    };
}

export async function reverseGeocode(lat, lng) {
    const key = `${Number(lat).toFixed(4)},${Number(lng).toFixed(4)}`;
    if (reverseCache.has(key)) {
        return reverseCache.get(key);
    }

    const provider = await loadMapProvider();
    if (provider === 'google' && window.google?.maps?.Geocoder) {
        try {
            const geocoder = new window.google.maps.Geocoder();
            const res = await geocoder.geocode({
                location: { lat: Number(lat), lng: Number(lng) },
                language: 'id',
            });
            const formatted = res?.results?.[0]?.formatted_address;
            if (formatted) {
                reverseCache.set(key, formatted);
                return formatted;
            }
        } catch {
            // Fall through to free Nominatim
        }
    }

    try {
        const res = await fetch(
            `https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${encodeURIComponent(lat)}&lon=${encodeURIComponent(lng)}&accept-language=id`
        );
        if (res.ok) {
            const data = await res.json();
            const full = data.display_name || 'Titik lokasi terpilih pada peta';
            reverseCache.set(key, full);
            return full;
        }
    } catch {
        // ignore
    }

    return null;
}

export async function searchAddressInSamarinda(query) {
    const trimmed = String(query || '').trim();
    if (!trimmed) return null;

    const cacheKey = trimmed.toLowerCase();
    if (searchCache.has(cacheKey)) {
        return searchCache.get(cacheKey);
    }

    const queryWithCity = /samarinda/i.test(trimmed) ? trimmed : `${trimmed}, Samarinda, Kalimantan Timur`;
    const provider = await loadMapProvider();

    if (provider === 'google' && window.google?.maps?.Geocoder) {
        try {
            const geocoder = new window.google.maps.Geocoder();
            const res = await geocoder.geocode({
                address: queryWithCity,
                region: 'ID',
                bounds: SAMARINDA_BOUNDS,
                language: 'id',
            });
            const hit = (res?.results || []).find((r) => {
                const loc = r.geometry?.location;
                return loc && isInSamarinda(loc.lat(), loc.lng());
            });
            if (hit) {
                const result = {
                    lat: hit.geometry.location.lat(),
                    lng: hit.geometry.location.lng(),
                    label: hit.formatted_address || trimmed,
                };
                searchCache.set(cacheKey, result);
                return result;
            }
        } catch {
            // Fall through to free Nominatim
        }
    }

    try {
        const res = await fetch(
            `https://nominatim.openstreetmap.org/search?format=jsonv2&limit=5&countrycodes=id&bounded=1&viewbox=117.0100,-0.3100,117.3100,-0.6800&q=${encodeURIComponent(queryWithCity)}&accept-language=id`
        );
        if (res.ok) {
            const list = await res.json();
            const hit = list.find((item) => isInSamarinda(parseFloat(item.lat), parseFloat(item.lon)));
            if (hit) {
                const result = {
                    lat: parseFloat(hit.lat),
                    lng: parseFloat(hit.lon),
                    label: hit.display_name || trimmed,
                };
                searchCache.set(cacheKey, result);
                return result;
            }
        }
    } catch {
        // ignore
    }

    return null;
}

export async function createResponseMap(el, rawItems = [], options = {}) {
    if (!el) return null;
    const items = (rawItems || []).filter((item) => isInSamarinda(item.lat, item.lng));
    const loaderEl = options.loaderId ? document.getElementById(options.loaderId) : null;
    const hideLoader = () => {
        if (!loaderEl) return;
        loaderEl.classList.add('opacity-0');
        setTimeout(() => loaderEl.classList.add('hidden'), 280);
    };

    const provider = await loadMapProvider();
    let currentFilter = 'ALL';
    let controller = null;

    const initLeaflet = () => {
        if (typeof window.L === 'undefined') {
            document.getElementById('ulin-map-fallback')?.classList.remove('hidden');
            hideLoader();
            return null;
        }
        el.innerHTML = '';
        const center = items.length ? [Number(items[0].lat), Number(items[0].lng)] : [SAMARINDA_CENTER.lat, SAMARINDA_CENTER.lng];
        const map = window.L.map(el, {
            center,
            zoom: items.length ? 14 : 12,
            minZoom: 11,
            maxBounds: window.L.latLngBounds([SAMARINDA_BOUNDS.south, SAMARINDA_BOUNDS.west], [SAMARINDA_BOUNDS.north, SAMARINDA_BOUNDS.east]),
            maxBoundsViscosity: 1.0,
            zoomControl: true,
            scrollWheelZoom: Boolean(options.scrollWheelZoom),
        });

        const primaryTiles = addFreeLeafletTiles(map, () => {
            document.getElementById('ulin-map-fallback')?.classList.remove('hidden');
        });
        primaryTiles.once('load', hideLoader);
        setTimeout(hideLoader, 1600);

        const layerGroup = window.L.layerGroup().addTo(map);
        let markersByCode = {};

        const renderItems = (prioFilter = 'ALL') => {
            currentFilter = prioFilter;
            layerGroup.clearLayers();
            markersByCode = {};
            const filtered = prioFilter === 'ALL' ? items : items.filter((i) => i.priority === prioFilter);
            const bounds = [];

            filtered.forEach((item) => {
                const style = priorityStyle(item.priority);
                const icon = window.L.divIcon({
                    className: 'ulin-custom-marker',
                    html: `<div class="${style.vibrateClass}" style="width:${style.isCritical ? 22 : 16}px;height:${style.isCritical ? 22 : 16}px;border-radius:9999px;background:${style.color};border:3px solid #FAF6F0;box-shadow:0 0 0 4px ${style.ring};"></div>`,
                    iconSize: [24, 24],
                    iconAnchor: [12, 12],
                });
                const latNum = Number(item.lat);
                const lngNum = Number(item.lng);
                const marker = window.L.marker([latNum, lngNum], { icon }).addTo(layerGroup);
                marker.bindPopup(buildPopupHtml(item, true), { maxWidth: 280 });
                if (item.code) markersByCode[item.code] = marker;
                bounds.push([latNum, lngNum]);
            });

            if (bounds.length > 1) {
                map.fitBounds(bounds, { padding: [36, 36], maxZoom: 15 });
            } else if (bounds.length === 1) {
                map.setView(bounds[0], 15);
            } else {
                map.setView([SAMARINDA_CENTER.lat, SAMARINDA_CENTER.lng], 12);
            }
            options.onCountChange?.(filtered.length);
        };

        renderItems(currentFilter);

        return {
            provider: 'leaflet',
            renderItems,
            focusByCode(code) {
                const m = markersByCode[code];
                if (!m) return;
                map.setView(m.getLatLng(), 16, { animate: true });
                m.openPopup();
            },
            invalidateSize() {
                map.invalidateSize({ animate: false });
            },
            destroy() {
                map.remove();
            },
        };
    };

    const initGoogle = () => {
        el.innerHTML = '';
        googleMapsInstanceCount += 1;
        const map = new window.google.maps.Map(el, {
            center: items.length ? { lat: Number(items[0].lat), lng: Number(items[0].lng) } : SAMARINDA_CENTER,
            zoom: items.length ? 14 : 12,
            minZoom: 11,
            restriction: {
                latLngBounds: SAMARINDA_BOUNDS,
                strictBounds: false,
            },
            mapTypeControl: false,
            streetViewControl: false,
            fullscreenControl: false,
            gestureHandling: options.scrollWheelZoom ? 'greedy' : 'cooperative',
        });

        window.google.maps.event.addListenerOnce(map, 'idle', hideLoader);
        setTimeout(hideLoader, 1600);

        const infoWindow = new window.google.maps.InfoWindow();
        let activeMarkers = [];
        let markersByCode = {};

        const renderItems = (prioFilter = 'ALL') => {
            currentFilter = prioFilter;
            activeMarkers.forEach((m) => m.setMap(null));
            activeMarkers = [];
            markersByCode = {};
            infoWindow.close();

            const filtered = prioFilter === 'ALL' ? items : items.filter((i) => i.priority === prioFilter);
            const bounds = new window.google.maps.LatLngBounds();

            filtered.forEach((item) => {
                const pos = { lat: Number(item.lat), lng: Number(item.lng) };
                const marker = new window.google.maps.Marker({
                    map,
                    position: pos,
                    icon: googleMarkerIcon(item.priority),
                    title: `${item.code || ''} · ${item.title || ''}`,
                    animation: item.priority === 'Kritis' ? window.google.maps.Animation.BOUNCE : null,
                });
                marker.addListener('click', () => {
                    infoWindow.setContent(buildPopupHtml(item, true));
                    infoWindow.open({ anchor: marker, map });
                });
                activeMarkers.push(marker);
                if (item.code) markersByCode[item.code] = { marker, item };
                bounds.extend(pos);
            });

            if (filtered.length > 1) {
                map.fitBounds(bounds, 40);
            } else if (filtered.length === 1) {
                map.setCenter({ lat: Number(filtered[0].lat), lng: Number(filtered[0].lng) });
                map.setZoom(15);
            } else {
                map.setCenter(SAMARINDA_CENTER);
                map.setZoom(12);
            }
            options.onCountChange?.(filtered.length);
        };

        renderItems(currentFilter);

        return {
            provider: 'google',
            renderItems,
            focusByCode(code) {
                const entry = markersByCode[code];
                if (!entry) return;
                map.panTo(entry.marker.getPosition());
                map.setZoom(16);
                infoWindow.setContent(buildPopupHtml(entry.item, true));
                infoWindow.open({ anchor: entry.marker, map });
            },
            invalidateSize() {
                window.google.maps.event.trigger(map, 'resize');
            },
            destroy() {
                activeMarkers.forEach((m) => m.setMap(null));
                infoWindow.close();
            },
        };
    };

    if (provider === 'google') {
        controller = initGoogle();
        authFailureListeners.add(() => {
            if (controller?.provider === 'google') {
                controller.destroy();
                controller = initLeaflet();
                controller?.renderItems(currentFilter);
            }
        });
    } else {
        controller = initLeaflet();
    }

    return {
        renderItems(prio) {
            controller?.renderItems(prio);
        },
        focusByCode(code) {
            controller?.focusByCode(code);
        },
        invalidateSize() {
            controller?.invalidateSize();
        },
        destroy() {
            controller?.destroy();
        },
    };
}

export async function createPickerMap({
    mapId,
    latId,
    lngId,
    locId,
    summaryId,
    gpsBtnId,
    searchInputId,
    searchBtnId,
}) {
    const el = document.getElementById(mapId);
    if (!el) return null;

    const latIn = document.getElementById(latId);
    const lngIn = document.getElementById(lngId);
    const locIn = document.getElementById(locId);
    const sumEl = document.getElementById(summaryId);
    const gpsEl = document.getElementById(gpsBtnId);
    const sInput = document.getElementById(searchInputId);
    const sBtn = document.getElementById(searchBtnId);

    const hasInitCoords = Boolean(latIn?.value && lngIn?.value && isInSamarinda(latIn.value, lngIn.value));
    let currentLat = hasInitCoords ? parseFloat(latIn.value) : SAMARINDA_CENTER.lat;
    let currentLng = hasInitCoords ? parseFloat(lngIn.value) : SAMARINDA_CENTER.lng;

    const updateSummary = (placeText) => {
        if (sumEl && placeText) sumEl.textContent = placeText;
    };

    let activeBackend = null;
    let reverseTimer = null;

    const applyCoordinates = (latVal, lngVal, doReverse = true) => {
        if (!isInSamarinda(latVal, lngVal)) {
            window.ulinToast?.('Lokasi di luar wilayah Kota Samarinda, Kalimantan Timur tidak didukung pada peta ini.');
            return false;
        }
        currentLat = Number(Number(latVal).toFixed(6));
        currentLng = Number(Number(lngVal).toFixed(6));
        if (latIn) latIn.value = currentLat.toFixed(6);
        if (lngIn) lngIn.value = currentLng.toFixed(6);
        activeBackend?.setMarker(currentLat, currentLng);

        if (doReverse) {
            clearTimeout(reverseTimer);
            updateSummary('Mencari nama lokasi...');
            reverseTimer = setTimeout(async () => {
                const addr = await reverseGeocode(currentLat, currentLng);
                if (addr && locIn && (locIn.readOnly || !locIn.value)) {
                    locIn.value = addr;
                }
                updateSummary(locIn?.value || addr || 'Titik lokasi terpilih pada peta');
            }, 220);
        } else {
            updateSummary(locIn?.value || 'Titik lokasi terpilih pada peta');
        }
        return true;
    };

    const provider = await loadMapProvider();

    const initLeafletBackend = () => {
        if (typeof window.L === 'undefined') return null;
        el.innerHTML = '';
        const bounds = window.L.latLngBounds([SAMARINDA_BOUNDS.south, SAMARINDA_BOUNDS.west], [SAMARINDA_BOUNDS.north, SAMARINDA_BOUNDS.east]);
        const map = window.L.map(el, {
            center: [currentLat, currentLng],
            zoom: hasInitCoords ? 15 : 12,
            minZoom: 11,
            maxBounds: bounds,
            maxBoundsViscosity: 1.0,
        });
        addFreeLeafletTiles(map);
        const marker = window.L.marker([currentLat, currentLng], { draggable: true }).addTo(map);
        map.on('click', (e) => applyCoordinates(e.latlng.lat, e.latlng.lng, true));
        marker.on('dragend', () => {
            const pos = marker.getLatLng();
            applyCoordinates(pos.lat, pos.lng, true);
        });

        return {
            provider: 'leaflet',
            setMarker(lt, lg, zoom = null) {
                marker.setLatLng([lt, lg]);
                if (zoom) map.setView([lt, lg], zoom);
                else map.panTo([lt, lg]);
            },
            invalidateSize() {
                if (el.offsetWidth > 0 && el.offsetHeight > 0) {
                    map.invalidateSize({ animate: false });
                }
            },
        };
    };

    const initGoogleBackend = () => {
        el.innerHTML = '';
        const map = new window.google.maps.Map(el, {
            center: { lat: currentLat, lng: currentLng },
            zoom: hasInitCoords ? 15 : 12,
            minZoom: 11,
            restriction: {
                latLngBounds: SAMARINDA_BOUNDS,
                strictBounds: false,
            },
            mapTypeControl: false,
            streetViewControl: false,
            fullscreenControl: false,
        });
        const marker = new window.google.maps.Marker({
            map,
            position: { lat: currentLat, lng: currentLng },
            draggable: true,
        });
        map.addListener('click', (e) => {
            if (e.latLng) applyCoordinates(e.latLng.lat(), e.latLng.lng(), true);
        });
        marker.addListener('dragend', () => {
            const pos = marker.getPosition();
            if (pos) applyCoordinates(pos.lat(), pos.lng(), true);
        });

        // Attach Places Autocomplete (Basic Data fields only to minimize billing)
        if (sInput && window.google?.maps?.places?.Autocomplete) {
            try {
                const ac = new window.google.maps.places.Autocomplete(sInput, {
                    bounds: SAMARINDA_BOUNDS,
                    strictBounds: false,
                    componentRestrictions: { country: 'id' },
                    fields: ['geometry', 'formatted_address', 'name'],
                });
                ac.addListener('place_changed', () => {
                    const place = ac.getPlace();
                    const loc = place?.geometry?.location;
                    if (!loc) return;
                    const lt = loc.lat();
                    const lg = loc.lng();
                    if (!isInSamarinda(lt, lg)) {
                        window.ulinToast?.('Lokasi di luar wilayah Kota Samarinda, Kalimantan Timur tidak didukung pada peta ini.');
                        return;
                    }
                    const label = place.formatted_address || place.name || sInput.value;
                    if (locIn) locIn.value = label;
                    map.setZoom(16);
                    applyCoordinates(lt, lg, false);
                });
            } catch {
                // ignore if Places widget cannot attach
            }
        }

        return {
            provider: 'google',
            setMarker(lt, lg, zoom = null) {
                const pos = { lat: lt, lng: lg };
                marker.setPosition(pos);
                if (zoom) map.setZoom(zoom);
                map.panTo(pos);
            },
            invalidateSize() {
                window.google.maps.event.trigger(map, 'resize');
                map.setCenter({ lat: currentLat, lng: currentLng });
            },
        };
    };

    if (provider === 'google') {
        activeBackend = initGoogleBackend();
        authFailureListeners.add(() => {
            if (activeBackend?.provider === 'google') {
                activeBackend = initLeafletBackend();
            }
        });
    } else {
        activeBackend = initLeafletBackend();
    }

    const refreshSize = () => activeBackend?.invalidateSize();
    window.addEventListener('ulin:page-ready', () => requestAnimationFrame(refreshSize));
    if (typeof ResizeObserver !== 'undefined') {
        new ResizeObserver(() => refreshSize()).observe(el);
    }

    gpsEl?.addEventListener('click', () => {
        if (!navigator.geolocation) {
            window.ulinToast?.('Perangkat ini tidak mendukung deteksi lokasi otomatis. Silakan pilih titik di peta.');
            return;
        }
        navigator.geolocation.getCurrentPosition(
            (pos) => applyCoordinates(pos.coords.latitude, pos.coords.longitude, true),
            () => window.ulinToast?.('Izin lokasi belum aktif. Silakan tandai titik langsung pada peta.'),
            { enableHighAccuracy: true, timeout: 8000 }
        );
    });

    const handleSearch = async () => {
        const q = sInput?.value?.trim();
        if (!q) return;
        const hit = await searchAddressInSamarinda(q);
        if (hit) {
            if (locIn) locIn.value = hit.label;
            activeBackend?.setMarker(hit.lat, hit.lng, 16);
            applyCoordinates(hit.lat, hit.lng, false);
        } else {
            window.ulinToast?.('Alamat tidak ditemukan di Samarinda. Coba nama jalan atau kelurahan terdekat.');
        }
    };

    sBtn?.addEventListener('click', handleSearch);
    sInput?.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            handleSearch();
        }
    });

    return {
        invalidateSize: refreshSize,
    };
}

export async function renderStaticPinMap(el, lat, lng, existingController = null, zoom = 15) {
    if (!el || !isValidCoord(lat, lng)) return null;
    const lt = Number(lat);
    const lg = Number(lng);

    if (existingController) {
        existingController.update(lt, lg, zoom);
        return existingController;
    }

    const provider = await loadMapProvider();

    if (provider === 'google' && window.google?.maps?.Map) {
        el.innerHTML = '';
        const map = new window.google.maps.Map(el, {
            center: { lat: lt, lng: lg },
            zoom,
            minZoom: 11,
            restriction: { latLngBounds: SAMARINDA_BOUNDS, strictBounds: false },
            disableDefaultUI: true,
            zoomControl: true,
            draggable: false,
            scrollwheel: false,
        });
        const marker = new window.google.maps.Marker({
            map,
            position: { lat: lt, lng: lg },
        });
        const ctrl = {
            provider: 'google',
            update(newLat, newLng, newZoom = zoom) {
                const pos = { lat: Number(newLat), lng: Number(newLng) };
                marker.setPosition(pos);
                map.setCenter(pos);
                map.setZoom(newZoom);
                window.google.maps.event.trigger(map, 'resize');
            },
        };
        authFailureListeners.add(() => {
            if (ctrl.provider === 'google') {
                ctrl.provider = 'leaflet';
                renderStaticPinMap(el, lt, lg, null, zoom);
            }
        });
        return ctrl;
    }

    if (typeof window.L !== 'undefined') {
        el.innerHTML = '';
        const map = window.L.map(el, {
            center: [lt, lg],
            zoom,
            minZoom: 11,
            maxBounds: window.L.latLngBounds([SAMARINDA_BOUNDS.south, SAMARINDA_BOUNDS.west], [SAMARINDA_BOUNDS.north, SAMARINDA_BOUNDS.east]),
            maxBoundsViscosity: 1.0,
            zoomControl: false,
            dragging: false,
            scrollWheelZoom: false,
            doubleClickZoom: false,
        });
        addFreeLeafletTiles(map);
        const marker = window.L.marker([lt, lg]).addTo(map);
        requestAnimationFrame(() => map.invalidateSize({ animate: false }));
        return {
            provider: 'leaflet',
            update(newLat, newLng, newZoom = zoom) {
                const pos = [Number(newLat), Number(newLng)];
                map.setView(pos, newZoom);
                marker.setLatLng(pos);
                requestAnimationFrame(() => map.invalidateSize({ animate: false }));
            },
        };
    }

    return null;
}

if (typeof window !== 'undefined') {
    window.UlinMaps = {
        SAMARINDA_CENTER,
        SAMARINDA_BOUNDS,
        isValidCoord,
        isInSamarinda,
        loadMapProvider,
        reverseGeocode,
        searchAddressInSamarinda,
        createResponseMap,
        createPickerMap,
        renderStaticPinMap,
    };
}
