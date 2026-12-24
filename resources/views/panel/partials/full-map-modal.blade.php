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
        if (!modal || !mapEl || !window.UlinMaps) return;

        const allItems = JSON.parse(mapEl.dataset.requests || '[]');
        let fullMapCtrl = null;
        let currentFilter = 'ALL';

        const openModal = async () => {
            modal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');

            if (!fullMapCtrl) {
                fullMapCtrl = await window.UlinMaps.createResponseMap(mapEl, allItems, {
                    scrollWheelZoom: true,
                    onCountChange(cnt) {
                        if (countEl) countEl.textContent = `Menampilkan ${cnt} titik lokasi`;
                    },
                });
                fullMapCtrl?.renderItems(currentFilter);
            } else {
                setTimeout(() => fullMapCtrl.invalidateSize(), 120);
            }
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
                currentFilter = key === 'semua' ? 'ALL' : key.charAt(0).toUpperCase() + key.slice(1).toLowerCase();
                document.querySelectorAll('[data-fullmap-filter]').forEach((b) => {
                    const active = b.getAttribute('data-fullmap-filter') === key;
                    b.classList.toggle('bg-[#9E5A28]', active);
                    b.classList.toggle('bg-ulin-amber', active);
                    b.classList.toggle('text-[#FAF6F0]', active);
                });
                fullMapCtrl?.renderItems(currentFilter);
            });
        });
    });
</script>
@endpush
@endonce
