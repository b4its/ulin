@php
    $queueItems = $items ?? collect();
    $queueStats = $stats ?? ['tickets' => 0, 'reports' => 0, 'total' => $queueItems->count()];
    $queueListId = $listId ?? 'pertimbangan-queue';
    $queueHeading = $heading ?? 'Daftar Antrean "Perlu Dipertimbangkan" (AI Sari)';
    $queueSubheading = $subheading ?? 'Klik "Lihat Data Lengkap" pada setiap antrean untuk meninjau seluruh informasi, lokasi, dokumen pendukung, dan alasan AI Sari.';
@endphp

<div class="rounded-2xl border border-ulin-border bg-ulin-card p-5 sm:p-6 space-y-4">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="font-editorial text-xl text-ulin-espresso">{{ $queueHeading }}</h2>
                <span class="inline-flex items-center gap-1 rounded-full border border-orange-300/80 bg-orange-500/15 px-2.5 py-0.5 text-[11px] font-bold tabular-nums text-orange-800 dark:border-orange-500/40 dark:bg-orange-500/20 dark:text-orange-200">
                    {{ $queueStats['total'] ?? $queueItems->count() }} Total
                </span>
            </div>
            <p class="text-xs text-ulin-muted mt-0.5">{{ $queueSubheading }}</p>
        </div>
        <div class="relative w-full sm:w-64">
            <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-xs text-ulin-muted"></i>
            <input type="text" data-ulin-search="{{ $queueListId }}" placeholder="Cari kode, judul, pemohon..."
                   class="w-full rounded-xl border border-ulin-border bg-ulin-cream pl-8 pr-3 py-2 text-xs text-ulin-espresso focus:border-ulin-amber focus:outline-none">
        </div>
    </div>

    <div class="divide-y divide-ulin-border text-xs" data-ulin-list="{{ $queueListId }}" data-per-page="4">
        @forelse ($queueItems as $cItem)
            <div data-ulin-item class="py-3.5 space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button"
                                data-consideration-detail='@json($cItem)'
                                class="font-mono font-bold text-ulin-amber hover:underline cursor-pointer">
                            {{ $cItem['code'] }}
                        </button>
                        <span class="rounded-md bg-ulin-sand px-2 py-0.5 text-[10px] font-semibold text-ulin-espresso">{{ $cItem['kind'] }}</span>
                        <span class="rounded-md border border-ulin-border bg-ulin-cream px-2 py-0.5 text-[10px] font-semibold text-ulin-espresso">{{ $cItem['status_label'] ?? '-' }}</span>
                        <span class="inline-flex items-center gap-1 rounded-md border border-orange-300/80 bg-orange-500/15 px-2 py-0.5 text-[10px] font-bold text-orange-800 dark:border-orange-500/40 dark:bg-orange-500/20 dark:text-orange-200">
                            <i class="fa-solid fa-triangle-exclamation"></i> Perlu Dipertimbangkan
                        </span>
                    </div>
                    <span class="text-[11px] text-ulin-muted">{{ $cItem['actor'] }} · {{ $cItem['created_at'] ?? '-' }}</span>
                </div>

                <div>
                    <p class="font-bold text-ulin-espresso">{{ $cItem['title'] }}</p>
                    <p class="mt-0.5 text-[11px] text-ulin-muted">
                        <i class="fa-solid fa-building mr-1 text-ulin-amber"></i>{{ $cItem['unit_name'] ?? '-' }}
                        · <i class="fa-solid fa-tag mr-1 text-ulin-amber"></i>{{ $cItem['category'] ?? '-' }}
                        · <i class="fa-solid fa-location-dot mr-1 text-ulin-amber"></i>{{ $cItem['location'] }}
                    </p>
                </div>

                <p class="rounded-lg border border-orange-300/60 bg-orange-50/70 dark:bg-orange-500/10 px-2.5 py-1.5 text-[11px] text-orange-900 dark:text-orange-200">
                    <i class="fa-solid fa-robot mr-1 text-ulin-amber"></i>{{ $cItem['note'] }}
                </p>

                <div class="flex flex-wrap items-center gap-2 pt-0.5">
                    <button type="button"
                            data-consideration-detail='@json($cItem)'
                            class="inline-flex items-center gap-1.5 rounded-lg bg-ulin-amber px-3 py-1.5 text-[11px] font-semibold text-[#FAF6F0] hover:bg-ulin-amber-hover transition-colors cursor-pointer">
                        <i class="fa-solid fa-circle-info"></i>
                        <span>Lihat Data Lengkap</span>
                    </button>
                    <button type="button"
                            data-sari-audit-fetch="{{ $cItem['entity_type'] }}:{{ $cItem['code'] }}"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-ulin-espresso dark:bg-ulin-amber/85 px-3 py-1.5 text-[11px] font-semibold text-[#FAF6F0] hover:bg-ulin-amber transition-colors cursor-pointer">
                        <i class="fa-solid fa-magnifying-glass-chart"></i>
                        <span>Pratinjau Audit Sari</span>
                    </button>
                    @if (! empty($cItem['attachment_url']))
                        <button type="button"
                                onclick="window.openUlinDocPreview?.('{{ $cItem['attachment_url'] }}', '{{ addslashes((string) ($cItem['attachment_name'] ?? 'Lampiran')) }}')"
                                class="inline-flex items-center gap-1.5 rounded-lg border border-ulin-border bg-ulin-cream px-3 py-1.5 text-[11px] font-semibold text-ulin-espresso hover:border-ulin-amber cursor-pointer">
                            <i class="fa-solid fa-paperclip text-ulin-amber"></i>
                            <span>Pratinjau Dokumen</span>
                        </button>
                    @endif
                    @if (! empty($cItem['edit_url']))
                        <a href="{{ $cItem['edit_url'] }}"
                           class="inline-flex items-center gap-1.5 rounded-lg border border-amber-400/70 bg-amber-500/10 px-3 py-1.5 text-[11px] font-semibold text-amber-800 dark:text-amber-200 hover:border-ulin-amber">
                            <i class="fa-solid fa-pen-to-square"></i>
                            <span>Perbaiki Pengajuan</span>
                        </a>
                    @endif
                    <a href="{{ $cItem['url'] }}"
                       class="inline-flex items-center gap-1.5 rounded-lg border border-ulin-border bg-ulin-card px-3 py-1.5 text-[11px] font-semibold text-ulin-espresso hover:border-ulin-amber">
                        <i class="fa-solid fa-arrow-up-right-from-square text-ulin-amber"></i>
                        <span>Buka Halaman Terkait</span>
                    </a>
                </div>
            </div>
        @empty
            <p class="py-8 text-center text-xs text-ulin-muted">Tidak ada pengajuan atau laporan aktif yang berstatus Perlu Dipertimbangkan.</p>
        @endforelse
    </div>
</div>

@once
    <div id="ulin-consideration-backdrop" class="hidden fixed inset-0 z-[9990] bg-black/50 backdrop-blur-xs"></div>
    <aside id="ulin-consideration-drawer"
           role="dialog"
           aria-modal="true"
           aria-hidden="true"
           aria-labelledby="cd-title"
           class="fixed inset-y-0 right-0 z-[9991] w-full max-w-2xl translate-x-full bg-ulin-card border-l border-ulin-border shadow-2xl transition-transform duration-200 flex flex-col">
        <div class="px-5 py-4 bg-[#2E1E16] dark:bg-[#140E0A] text-[#FAF6F0] flex items-center justify-between gap-3 border-b border-white/10 shrink-0">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span id="cd-code" class="font-mono text-xs font-bold text-[#D4AD7A]">-</span>
                    <span id="cd-kind" class="rounded-md bg-white/10 px-2 py-0.5 text-[10px] font-semibold text-[#FAF6F0]">-</span>
                    <span id="cd-status" class="rounded-md bg-[#9E5A28] px-2 py-0.5 text-[10px] font-bold text-[#FAF6F0]">-</span>
                </div>
                <h3 id="cd-title" class="font-editorial text-lg text-[#FAF6F0] mt-1 truncate">-</h3>
            </div>
            <button type="button" id="cd-close-btn" aria-label="Tutup detail antrean"
                    class="w-8 h-8 rounded-full hover:bg-white/15 flex items-center justify-center text-[#FAF6F0]/80 hover:text-[#FAF6F0] cursor-pointer shrink-0">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <div class="flex-1 overflow-y-auto p-5 space-y-4 text-xs">
            <div class="rounded-xl border border-orange-300/80 bg-orange-50/80 dark:border-orange-500/40 dark:bg-orange-500/15 p-3.5 space-y-1.5 text-orange-900 dark:text-orange-200">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="font-bold"><i class="fa-solid fa-robot mr-1"></i>Hasil Pemeriksaan AI Sari</span>
                    <div class="flex flex-wrap items-center gap-2">
                        <span id="cd-ai-reviewed-at" class="text-[11px] opacity-85">-</span>
                        <button type="button" id="cd-open-sari-audit-btn"
                                class="rounded-md bg-ulin-espresso dark:bg-ulin-amber px-2.5 py-1 text-[10px] font-bold text-[#FAF6F0] hover:bg-ulin-amber cursor-pointer">
                            <i class="fa-solid fa-magnifying-glass-chart mr-1"></i> Pratinjau Audit Sari
                        </button>
                    </div>
                </div>
                <p id="cd-ai-note" class="leading-relaxed">-</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="rounded-xl border border-ulin-border bg-ulin-cream/60 p-3">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-ulin-muted">Pemohon / Pelapor</p>
                    <p id="cd-actor" class="mt-0.5 font-bold text-ulin-espresso">-</p>
                    <p id="cd-actor-meta" class="text-[11px] text-ulin-muted mt-0.5">-</p>
                </div>
                <div class="rounded-xl border border-ulin-border bg-ulin-cream/60 p-3">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-ulin-muted">Waktu Pengajuan &amp; Target</p>
                    <p id="cd-created-at" class="mt-0.5 font-bold text-ulin-espresso">-</p>
                    <p id="cd-needed-at" class="text-[11px] text-ulin-muted mt-0.5">-</p>
                </div>
                <div class="rounded-xl border border-ulin-border bg-ulin-cream/60 p-3">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-ulin-muted">Kategori / Jenis &amp; Urgensi</p>
                    <p id="cd-category" class="mt-0.5 font-bold text-ulin-espresso">-</p>
                    <p id="cd-urgency" class="text-[11px] text-ulin-amber font-semibold mt-0.5">-</p>
                </div>
                <div class="rounded-xl border border-ulin-border bg-ulin-cream/60 p-3">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-ulin-muted">Unit Pelaksana &amp; Kebutuhan</p>
                    <p id="cd-unit" class="mt-0.5 font-bold text-ulin-espresso">-</p>
                    <p id="cd-qty" class="text-[11px] text-ulin-muted mt-0.5">-</p>
                </div>
            </div>

            <div class="rounded-xl border border-ulin-border bg-ulin-cream/60 p-3.5 space-y-1.5">
                <p class="text-[10px] font-bold uppercase tracking-wider text-ulin-muted">Konteks Insiden &amp; Lokasi Terdampak</p>
                <p id="cd-incident" class="font-semibold text-ulin-espresso">-</p>
                <p id="cd-location" class="text-[11px] text-ulin-muted"><i class="fa-solid fa-location-dot mr-1 text-ulin-amber"></i>-</p>
            </div>

            <div class="rounded-xl border border-ulin-border p-3.5 space-y-2">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-wider text-ulin-muted">Rincian Kebutuhan / Kronologi Kejadian</p>
                    <p id="cd-description" class="mt-1 text-ulin-espresso leading-relaxed whitespace-pre-line">-</p>
                </div>
                <div id="cd-reason-wrap" class="border-t border-ulin-border/70 pt-2">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-ulin-muted">Alasan Kebutuhan / Catatan</p>
                    <p id="cd-reason" class="mt-1 text-ulin-muted leading-relaxed whitespace-pre-line">-</p>
                </div>
            </div>

            <div id="cd-dynamic-wrap" class="hidden rounded-xl border border-ulin-border bg-ulin-cream/60 p-3.5 space-y-2">
                <p class="text-[10px] font-bold uppercase tracking-wider text-ulin-amber">Informasi Tambahan Kategori</p>
                <div id="cd-dynamic-grid" class="grid grid-cols-1 sm:grid-cols-2 gap-2.5"></div>
            </div>

            <div id="cd-attachment-wrap" class="hidden rounded-xl border border-ulin-border bg-ulin-cream/60 p-3.5 flex flex-wrap items-center justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-ulin-muted">Lampiran Bukti Pendukung</p>
                    <p id="cd-attachment-name" class="mt-0.5 font-semibold text-ulin-espresso truncate">-</p>
                </div>
                <button type="button" id="cd-attachment-btn"
                        class="rounded-lg bg-ulin-amber px-3 py-1.5 text-[11px] font-semibold text-[#FAF6F0] hover:bg-ulin-amber-hover cursor-pointer shrink-0">
                    <i class="fa-solid fa-eye mr-1"></i> Pratinjau Dokumen
                </button>
            </div>
        </div>

        <div class="px-5 py-3.5 border-t border-ulin-border bg-ulin-cream/60 flex flex-wrap items-center justify-between gap-2 shrink-0">
            <button type="button" id="cd-dismiss-btn"
                    class="rounded-xl border border-ulin-border bg-ulin-card px-4 py-2 text-xs font-semibold text-ulin-espresso hover:bg-ulin-sand cursor-pointer">
                Tutup
            </button>
            <div class="flex flex-wrap items-center gap-2">
                <a id="cd-edit-link" href="#"
                   class="hidden rounded-xl border border-amber-400/70 bg-amber-500/15 px-4 py-2 text-xs font-semibold text-amber-800 dark:text-amber-200 hover:border-ulin-amber">
                    <i class="fa-solid fa-pen-to-square mr-1"></i> Perbaiki di Pengajuan
                </a>
                <a id="cd-page-link" href="#"
                   class="rounded-xl bg-ulin-amber px-4 py-2 text-xs font-semibold text-[#FAF6F0] hover:bg-ulin-amber-hover">
                    <i class="fa-solid fa-arrow-up-right-from-square mr-1"></i> Buka Halaman Terkait
                </a>
            </div>
        </div>
    </aside>

    @push('scripts')
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const drawer = document.getElementById('ulin-consideration-drawer');
        const backdrop = document.getElementById('ulin-consideration-backdrop');
        if (!drawer || !backdrop) return;

        const closeDetail = () => {
            drawer.classList.add('translate-x-full');
            drawer.setAttribute('aria-hidden', 'true');
            backdrop.classList.add('hidden');
        };

        const openDetail = (item) => {
            if (!item || typeof item !== 'object') return;
            document.getElementById('cd-code').textContent = item.code || '-';
            document.getElementById('cd-kind').textContent = item.kind || '-';
            document.getElementById('cd-status').textContent = item.status_label || '-';
            document.getElementById('cd-title').textContent = item.title || '-';
            document.getElementById('cd-ai-reviewed-at').textContent = item.ai_reviewed_at && item.ai_reviewed_at !== '-' ? `Diperiksa: ${item.ai_reviewed_at}` : '';
            document.getElementById('cd-ai-note').textContent = item.note || '-';
            const cdAuditBtn = document.getElementById('cd-open-sari-audit-btn');
            if (cdAuditBtn) {
                cdAuditBtn.onclick = () => {
                    if (item.sari_audit) {
                        window.openUlinSariAuditPreview?.(item.sari_audit);
                    } else if (item.entity_type && item.code) {
                        window.fetchUlinSariAuditPreview?.(item.entity_type, item.code);
                    }
                };
            }

            document.getElementById('cd-actor').textContent = item.actor || '-';
            document.getElementById('cd-actor-meta').textContent = [item.actor_unit, item.actor_email].filter((v) => v && v !== '-').join(' · ') || '-';
            document.getElementById('cd-created-at').textContent = `Dibuat: ${item.created_at || '-'}`;
            document.getElementById('cd-needed-at').textContent = `Target / Kejadian: ${item.needed_at || '-'}`;
            document.getElementById('cd-category').textContent = item.category || '-';
            document.getElementById('cd-urgency').textContent = `Prioritas: ${item.urgency || '-'}`;
            document.getElementById('cd-unit').textContent = item.unit_name || '-';
            document.getElementById('cd-qty').textContent = `Jumlah / Cakupan: ${item.quantity || '-'}`;
            document.getElementById('cd-incident').textContent = item.incident_title || '-';
            document.getElementById('cd-location').innerHTML = `<i class="fa-solid fa-location-dot mr-1 text-ulin-amber"></i><span></span>`;
            document.getElementById('cd-location').querySelector('span').textContent = item.location || '-';
            document.getElementById('cd-description').textContent = item.description || '-';

            const reasonWrap = document.getElementById('cd-reason-wrap');
            const reasonEl = document.getElementById('cd-reason');
            if (item.reason && item.reason !== '-') {
                reasonEl.textContent = item.reason;
                reasonWrap?.classList.remove('hidden');
            } else {
                reasonWrap?.classList.add('hidden');
            }

            const dynWrap = document.getElementById('cd-dynamic-wrap');
            const dynGrid = document.getElementById('cd-dynamic-grid');
            const dynEntries = Object.entries(item.dynamic_fields || {});
            if (dynGrid && dynWrap) {
                dynGrid.innerHTML = '';
                if (dynEntries.length > 0) {
                    dynEntries.forEach(([k, v]) => {
                        const cell = document.createElement('div');
                        const lbl = document.createElement('p');
                        lbl.className = 'text-[10px] font-bold text-ulin-muted';
                        lbl.textContent = k;
                        const val = document.createElement('p');
                        val.className = 'font-semibold text-ulin-espresso';
                        val.textContent = String(v);
                        cell.append(lbl, val);
                        dynGrid.appendChild(cell);
                    });
                    dynWrap.classList.remove('hidden');
                } else {
                    dynWrap.classList.add('hidden');
                }
            }

            const attWrap = document.getElementById('cd-attachment-wrap');
            const attName = document.getElementById('cd-attachment-name');
            const attBtn = document.getElementById('cd-attachment-btn');
            if (item.attachment_url && attWrap && attName && attBtn) {
                attName.textContent = item.attachment_name || 'Lampiran Bukti';
                attBtn.onclick = () => window.openUlinDocPreview?.(item.attachment_url, item.attachment_name || 'Lampiran Bukti');
                attWrap.classList.remove('hidden');
            } else {
                attWrap?.classList.add('hidden');
            }

            const pageLink = document.getElementById('cd-page-link');
            if (pageLink) pageLink.href = item.url || '#';
            const editLink = document.getElementById('cd-edit-link');
            if (editLink) {
                if (item.edit_url) {
                    editLink.href = item.edit_url;
                    editLink.classList.remove('hidden');
                } else {
                    editLink.classList.add('hidden');
                }
            }

            drawer.classList.remove('translate-x-full');
            drawer.setAttribute('aria-hidden', 'false');
            backdrop.classList.remove('hidden');
        };

        document.addEventListener('click', (e) => {
            const trigger = e.target.closest('[data-consideration-detail]');
            if (!trigger) return;
            try {
                const payload = JSON.parse(trigger.getAttribute('data-consideration-detail') || '{}');
                openDetail(payload);
            } catch {
                // ignore malformed JSON
            }
        });

        document.getElementById('cd-close-btn')?.addEventListener('click', closeDetail);
        document.getElementById('cd-dismiss-btn')?.addEventListener('click', closeDetail);
        backdrop.addEventListener('click', closeDetail);
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && drawer.getAttribute('aria-hidden') === 'false') {
                closeDetail();
            }
        });
    });
    </script>
    @endpush
@endonce
