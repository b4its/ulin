{{-- Universal Slide-Right Transparent AI Sari Audit Preview Drawer --}}
<div id="ulin-sari-audit-backdrop" class="hidden fixed inset-0 z-[10004] bg-black/50 backdrop-blur-[1px] transition-opacity"></div>
<aside id="ulin-sari-audit-drawer"
       role="dialog"
       aria-modal="true"
       aria-hidden="true"
       aria-labelledby="sari-audit-title"
       class="fixed inset-y-0 right-0 z-[10005] w-full max-w-2xl translate-x-full bg-ulin-card border-l border-ulin-border shadow-2xl transition-transform duration-200 flex flex-col">
    <div class="px-5 py-4 bg-[#2E1E16] dark:bg-[#140E0A] text-[#FAF6F0] flex items-center justify-between gap-3 border-b border-white/10 shrink-0">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1 rounded-md bg-[#9E5A28] px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-[#FAF6F0]">
                    <i class="fa-solid fa-robot"></i> Transparansi Audit AI Sari
                </span>
                <span id="sari-audit-code" class="font-mono text-xs font-bold text-[#D4AD7A]">DRAF</span>
                <span id="sari-audit-kind" class="rounded-md bg-white/10 px-2 py-0.5 text-[10px] font-semibold text-[#FAF6F0]">Pemeriksaan Pengajuan</span>
            </div>
            <h3 id="sari-audit-title" class="font-editorial text-lg text-[#FAF6F0] mt-1 truncate">Pratinjau Hasil Pengecekan AI Sari</h3>
        </div>
        <button type="button" id="sari-audit-close-btn" aria-label="Tutup pratinjau audit AI Sari"
                class="w-8 h-8 rounded-full hover:bg-white/15 flex items-center justify-center text-[#FAF6F0]/80 hover:text-[#FAF6F0] cursor-pointer shrink-0">
            <i class="fa-solid fa-xmark text-sm"></i>
        </button>
    </div>

    <div id="sari-audit-loading" class="hidden flex-1 p-5 space-y-3 animate-pulse">
        <div class="h-24 rounded-xl bg-ulin-sand/70"></div>
        <div class="h-20 rounded-xl bg-ulin-sand/60"></div>
        <div class="h-44 rounded-xl bg-ulin-sand/60"></div>
        <div class="h-32 rounded-xl bg-ulin-sand/50"></div>
    </div>

    <div id="sari-audit-content" class="flex-1 overflow-y-auto p-5 space-y-4 text-xs">
        {{-- 1. Verdict & Confidence Card --}}
        <div id="sari-audit-verdict-box" class="rounded-xl border p-4 space-y-2.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span id="sari-audit-verdict-badge" class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold">-</span>
                <span id="sari-audit-time" class="text-[11px] opacity-85">-</span>
            </div>
            <p id="sari-audit-summary" class="font-semibold leading-relaxed text-xs sm:text-[13px]">-</p>
            <div class="pt-1 space-y-1">
                <div class="flex items-center justify-between text-[11px] opacity-90">
                    <span id="sari-audit-engine">Mesin Pemeriksa: AI Sari</span>
                    <span id="sari-audit-confidence-label" class="font-bold tabular-nums">Keyakinan: -%</span>
                </div>
                <div class="h-1.5 w-full rounded-full bg-black/10 dark:bg-white/10 overflow-hidden">
                    <div id="sari-audit-confidence-bar" class="h-full rounded-full bg-ulin-amber transition-all duration-300" style="width: 85%"></div>
                </div>
            </div>
        </div>

        {{-- 2. Suggested Urgency & Official Decision Status --}}
        <div class="rounded-xl border border-ulin-border bg-ulin-cream/65 p-3.5 space-y-2">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-[11px] font-bold uppercase tracking-wider text-ulin-amber">
                    <i class="fa-solid fa-gauge-high mr-1"></i> Saran Status / Prioritas Awal dari Sari
                </p>
                <span id="sari-audit-suggestion-state" class="rounded-md border border-ulin-border bg-ulin-card px-2 py-0.5 text-[10px] font-semibold text-ulin-espresso">
                    Menunggu Keputusan Operator Posko
                </span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <div class="rounded-lg border border-ulin-border bg-ulin-card px-3 py-2">
                    <p class="text-[10px] font-semibold text-ulin-muted">Saran Sementara AI Sari</p>
                    <p id="sari-audit-suggested-urg" class="mt-0.5 text-sm font-bold text-ulin-espresso">-</p>
                </div>
                <div class="rounded-lg border border-ulin-border bg-ulin-card px-3 py-2">
                    <p class="text-[10px] font-semibold text-ulin-muted">Penetapan Resmi Saat Ini</p>
                    <p id="sari-audit-official-urg" class="mt-0.5 text-sm font-bold text-ulin-espresso">-</p>
                </div>
            </div>
            <p id="sari-audit-urg-rationale" class="text-[11px] text-ulin-muted leading-relaxed">-</p>
        </div>

        {{-- 3. Claim vs Actual Visual/Document Detection --}}
        <div class="rounded-xl border border-ulin-border bg-ulin-card p-3.5 space-y-3">
            <p class="text-[11px] font-bold uppercase tracking-wider text-ulin-espresso">
                <i class="fa-solid fa-magnifying-glass-chart mr-1 text-ulin-amber"></i> Perbandingan Klaim Pengajuan vs Temuan Bukti
            </p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <div class="rounded-lg border border-ulin-border bg-ulin-cream/60 p-3 space-y-1">
                    <p class="text-[10px] font-bold uppercase text-ulin-muted">Klaim pada Formulir</p>
                    <p id="sari-audit-claim-meta" class="text-[11px] font-bold text-ulin-espresso">-</p>
                    <p id="sari-audit-claim-desc" class="text-[11px] text-ulin-muted leading-relaxed">-</p>
                </div>
                <div class="rounded-lg border border-ulin-border bg-ulin-cream/60 p-3 space-y-1">
                    <p class="text-[10px] font-bold uppercase text-ulin-amber">Apa yang Dilihat Sari pada Berkas</p>
                    <p id="sari-audit-detected-visual" class="text-[11px] font-semibold text-ulin-espresso leading-relaxed">-</p>
                </div>
            </div>
            <div class="rounded-lg border border-dashed border-ulin-border bg-ulin-cream/40 px-3 py-2">
                <p class="text-[10px] font-bold uppercase text-ulin-muted">Standar Bukti yang Diharapkan untuk Konteks Ini</p>
                <p id="sari-audit-expected-ev" class="mt-0.5 text-[11px] text-ulin-espresso leading-relaxed">-</p>
            </div>

            {{-- Inline Evidence Preview right inside Audit Modal --}}
            <div id="sari-audit-att-wrap" class="hidden pt-1 space-y-2 border-t border-ulin-border/70">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-[10px] font-bold uppercase text-ulin-muted">Berkas Bukti yang Diperiksa</p>
                        <p id="sari-audit-att-meta" class="text-[11px] font-semibold text-ulin-espresso truncate">-</p>
                    </div>
                    <button type="button" id="sari-audit-att-open-btn"
                            class="rounded-lg border border-ulin-border bg-ulin-cream hover:border-ulin-amber px-2.5 py-1 text-[11px] font-semibold text-ulin-espresso cursor-pointer shrink-0">
                        <i class="fa-solid fa-up-right-and-down-left-from-center mr-1 text-ulin-amber"></i> Buka Layar Penuh
                    </button>
                </div>
                <div id="sari-audit-att-inline" class="rounded-lg border border-ulin-border bg-ulin-cream/50 overflow-hidden"></div>
            </div>
        </div>

        {{-- 4. 4-Point Transparent Checklist --}}
        <div class="space-y-2">
            <p class="text-[11px] font-bold uppercase tracking-wider text-ulin-espresso">
                <i class="fa-solid fa-list-check mr-1 text-ulin-amber"></i> Rincian 4 Indikator Pemeriksaan Sari
            </p>
            <div id="sari-audit-checks-list" class="space-y-2"></div>
        </div>

        {{-- 5. Recommendations & Governance Transparency Notice --}}
        <div class="rounded-xl border border-ulin-border bg-ulin-cream/60 p-3.5 space-y-2">
            <p class="text-[11px] font-bold uppercase tracking-wider text-ulin-amber">
                <i class="fa-solid fa-lightbulb mr-1"></i> Saran &amp; Rekomendasi Tindak Lanjut Sari
            </p>
            <ul id="sari-audit-recommendations" class="list-disc pl-4 space-y-1 text-[11px] text-ulin-espresso leading-relaxed"></ul>
            <p class="pt-1.5 border-t border-ulin-border/60 text-[10px] text-ulin-muted leading-relaxed">
                <i class="fa-solid fa-shield-halved mr-1 text-ulin-amber"></i>
                <strong>Catatan Transparansi &amp; Akuntabilitas:</strong> Audit AI Sari membandingkan kesesuaian teks klaim dengan bukti visual/dokumen secara otomatis sebagai bahan pertimbangan awal. Penetapan status resmi, verifikasi lapangan, dan persetujuan akhir sepenuhnya berada pada kewenangan <strong>Operator Posko</strong> dan <strong>Pejabat Berwenang</strong>.
            </p>
        </div>
    </div>

    <div class="px-5 py-3.5 border-t border-ulin-border bg-ulin-cream/70 flex flex-wrap items-center justify-between gap-2 shrink-0">
        <button type="button" id="sari-audit-reaudit-btn"
                class="hidden inline-flex items-center gap-1.5 rounded-xl bg-ulin-espresso dark:bg-ulin-amber hover:bg-ulin-amber dark:hover:bg-ulin-amber-hover px-3.5 py-2 text-xs font-semibold text-[#FAF6F0] transition cursor-pointer">
            <i class="fa-solid fa-arrows-rotate" id="sari-audit-reaudit-icon"></i>
            <span id="sari-audit-reaudit-label">Periksa Ulang dengan AI Sari</span>
        </button>
        <button type="button" id="sari-audit-dismiss-btn"
                class="ml-auto rounded-xl border border-ulin-border bg-ulin-card hover:bg-ulin-sand px-4 py-2 text-xs font-semibold text-ulin-espresso cursor-pointer">
            Tutup Pratinjau
        </button>
    </div>
</aside>

<script>
(function () {
    if (typeof window.openUlinSariAuditPreview === 'function') return;

    const auditMemoryCache = new Map();
    let activeEntity = null;
    let didReauditMutate = false;

    const getEls = () => ({
        drawer: document.getElementById('ulin-sari-audit-drawer'),
        backdrop: document.getElementById('ulin-sari-audit-backdrop'),
        loading: document.getElementById('sari-audit-loading'),
        content: document.getElementById('sari-audit-content'),
        reauditBtn: document.getElementById('sari-audit-reaudit-btn'),
        reauditIcon: document.getElementById('sari-audit-reaudit-icon'),
        reauditLabel: document.getElementById('sari-audit-reaudit-label'),
    });

    const closeDrawer = () => {
        const { drawer, backdrop } = getEls();
        drawer?.classList.add('translate-x-full');
        drawer?.setAttribute('aria-hidden', 'true');
        backdrop?.classList.add('hidden');
        if (didReauditMutate) {
            didReauditMutate = false;
            window.location.reload();
        }
    };

    const showDrawerShell = (isLoading) => {
        const { drawer, backdrop, loading, content } = getEls();
        if (!drawer) return;
        loading?.classList.toggle('hidden', !isLoading);
        content?.classList.toggle('hidden', isLoading);
        drawer.classList.remove('translate-x-full');
        drawer.setAttribute('aria-hidden', 'false');
        backdrop?.classList.remove('hidden');
    };

    const renderAuditPayload = (audit, localBlobUrl = null) => {
        if (!audit || typeof audit !== 'object') return;
        const setText = (id, val) => {
            const el = document.getElementById(id);
            if (el) el.textContent = val || '-';
        };

        activeEntity = audit.entity_type && audit.code
            ? { entity_type: audit.entity_type, code: audit.code }
            : null;

        setText('sari-audit-code', audit.code || 'PRATINJAU LANGSUNG');
        setText('sari-audit-kind', audit.entity_kind_label || 'Pemeriksaan AI Sari');
        setText('sari-audit-title', audit.title || audit.claim_summary?.title || 'Pratinjau Hasil Pengecekan AI Sari');

        const isPass = String(audit.verdict || '').toUpperCase() === 'SESUAI' && !audit.needs_consideration;
        const verdictBox = document.getElementById('sari-audit-verdict-box');
        const verdictBadge = document.getElementById('sari-audit-verdict-badge');
        if (verdictBox) {
            verdictBox.className = isPass
                ? 'rounded-xl border border-emerald-300/80 bg-emerald-50/85 text-emerald-950 dark:border-emerald-500/40 dark:bg-emerald-500/15 dark:text-emerald-100 p-4 space-y-2.5'
                : 'rounded-xl border border-orange-300/85 bg-orange-50/85 text-orange-950 dark:border-orange-500/40 dark:bg-orange-500/15 dark:text-orange-100 p-4 space-y-2.5';
        }
        if (verdictBadge) {
            verdictBadge.className = isPass
                ? 'inline-flex items-center gap-1.5 rounded-full bg-emerald-700 text-white px-3 py-1 text-xs font-bold'
                : 'inline-flex items-center gap-1.5 rounded-full bg-orange-700 text-white px-3 py-1 text-xs font-bold';
            verdictBadge.innerHTML = isPass
                ? `<i class="fa-solid fa-circle-check"></i> <span>${audit.verdict_label || 'Lolos Pemeriksaan AI Sari'}</span>`
                : `<i class="fa-solid fa-triangle-exclamation"></i> <span>${audit.verdict_label || 'Perlu Dipertimbangkan'}</span>`;
        }

        setText('sari-audit-time', audit.reviewed_at ? `Diperiksa: ${audit.reviewed_at}` : 'Pemeriksaan Real-Time');
        setText('sari-audit-summary', audit.summary || '-');
        setText('sari-audit-engine', `Metode: ${audit.engine || 'AI Sari ULin'}`);

        const conf = Math.max(50, Math.min(100, Number(audit.confidence || 85)));
        setText('sari-audit-confidence-label', `Tingkat Keyakinan: ${conf}%`);
        const confBar = document.getElementById('sari-audit-confidence-bar');
        if (confBar) {
            confBar.style.width = `${conf}%`;
            confBar.className = `h-full rounded-full transition-all duration-300 ${isPass ? 'bg-emerald-600' : 'bg-orange-600'}`;
        }

        setText('sari-audit-suggestion-state', audit.suggestion_status_label || 'Saran Awal untuk Operator Posko');
        setText('sari-audit-suggested-urg', audit.suggested_urgency_label || audit.suggested_urgency || '-');
        setText('sari-audit-official-urg', audit.official_urgency_label || 'Ditetapkan oleh Operator Posko');
        setText('sari-audit-urg-rationale', audit.urgency_rationale || '-');

        const claim = audit.claim_summary || {};
        const claimMetaParts = [claim.incident, claim.category, claim.location].filter((x) => x && x !== '-');
        setText('sari-audit-claim-meta', claimMetaParts.join(' · ') || (audit.title || '-'));
        setText('sari-audit-claim-desc', claim.description_excerpt || '-');
        setText('sari-audit-detected-visual', audit.detected_visual || '-');
        setText('sari-audit-expected-ev', audit.expected_evidence || '-');

        // Attachment inline preview
        const attWrap = document.getElementById('sari-audit-att-wrap');
        const attMeta = document.getElementById('sari-audit-att-meta');
        const attInline = document.getElementById('sari-audit-att-inline');
        const attOpenBtn = document.getElementById('sari-audit-att-open-btn');
        const attInfo = audit.attachment_info || {};
        const previewUrl = localBlobUrl || audit.attachment_url || null;
        const attName = audit.attachment_name || attInfo.name || 'Lampiran Bukti';

        if (attWrap && attInline) {
            attInline.innerHTML = '';
            if (previewUrl) {
                const metaPieces = [
                    attName,
                    attInfo.dimensions || null,
                    attInfo.size_kb ? `${attInfo.size_kb} KB` : null,
                ].filter(Boolean);
                if (attMeta) attMeta.textContent = metaPieces.join(' · ');

                const isPdf = /\.pdf(\?|$)/i.test(attName + ' ' + previewUrl) || String(attInfo.mime || '').includes('pdf');
                if (isPdf) {
                    const frame = document.createElement('iframe');
                    frame.src = previewUrl;
                    frame.title = attName;
                    frame.className = 'w-full h-[220px] bg-white';
                    attInline.appendChild(frame);
                } else {
                    const img = document.createElement('img');
                    img.src = previewUrl;
                    img.alt = attName;
                    img.className = 'w-full max-h-[230px] object-contain bg-black/5 mx-auto cursor-pointer';
                    img.onclick = () => window.openUlinDocPreview?.(previewUrl, attName);
                    attInline.appendChild(img);
                }
                if (attOpenBtn) {
                    attOpenBtn.onclick = () => window.openUlinDocPreview?.(previewUrl, attName);
                    attOpenBtn.classList.remove('hidden');
                }
                attWrap.classList.remove('hidden');
            } else {
                attWrap.classList.add('hidden');
            }
        }

        // 4 Checks list
        const checksList = document.getElementById('sari-audit-checks-list');
        if (checksList) {
            checksList.innerHTML = '';
            (Array.isArray(audit.checks) ? audit.checks : []).forEach((chk) => {
                const st = String(chk.status || 'INFO').toUpperCase();
                const badgeCls = st === 'PASS'
                    ? 'bg-emerald-600/15 text-emerald-800 dark:text-emerald-200 border-emerald-400/50'
                    : (st === 'FAIL'
                        ? 'bg-rose-600/15 text-rose-800 dark:text-rose-200 border-rose-400/50'
                        : (st === 'WARN'
                            ? 'bg-orange-500/15 text-orange-800 dark:text-orange-200 border-orange-400/50'
                            : 'bg-sky-500/15 text-sky-800 dark:text-sky-200 border-sky-400/50'));
                const iconCls = st === 'PASS'
                    ? 'fa-circle-check text-emerald-600'
                    : (st === 'FAIL'
                        ? 'fa-circle-xmark text-rose-600'
                        : (st === 'WARN' ? 'fa-triangle-exclamation text-orange-600' : 'fa-circle-info text-sky-600'));

                const row = document.createElement('div');
                row.className = 'rounded-xl border border-ulin-border bg-ulin-card p-3 space-y-1';

                const top = document.createElement('div');
                top.className = 'flex flex-wrap items-center justify-between gap-2';
                const lbl = document.createElement('p');
                lbl.className = 'font-bold text-ulin-espresso flex items-center gap-1.5';
                lbl.innerHTML = `<i class="fa-solid ${iconCls}"></i><span></span>`;
                lbl.querySelector('span').textContent = chk.label || '-';

                const bdg = document.createElement('span');
                bdg.className = `rounded-md border px-2 py-0.5 text-[10px] font-bold ${badgeCls}`;
                bdg.textContent = chk.status_label || st;
                top.append(lbl, bdg);

                const det = document.createElement('p');
                det.className = 'text-[11px] text-ulin-muted leading-relaxed pl-5';
                det.textContent = chk.detail || '-';

                row.append(top, det);
                checksList.appendChild(row);
            });
        }

        // Recommendations
        const recList = document.getElementById('sari-audit-recommendations');
        if (recList) {
            recList.innerHTML = '';
            (Array.isArray(audit.recommendations) ? audit.recommendations : []).forEach((r) => {
                const li = document.createElement('li');
                li.textContent = String(r);
                recList.appendChild(li);
            });
        }

        const { reauditBtn } = getEls();
        if (reauditBtn) {
            reauditBtn.classList.toggle('hidden', !(audit.can_reaudit && activeEntity));
        }

        showDrawerShell(false);
    };

    window.openUlinSariAuditPreview = function (auditPayload, localBlobUrl = null) {
        if (!auditPayload) return;
        renderAuditPayload(auditPayload, localBlobUrl);
    };

    window.fetchUlinSariAuditPreview = async function (entityType, code, forceRefresh = false) {
        if (!entityType || !code) return;
        const key = `${entityType}:${String(code).toUpperCase()}`;
        if (!forceRefresh && auditMemoryCache.has(key)) {
            renderAuditPayload(auditMemoryCache.get(key));
            return;
        }

        showDrawerShell(true);
        try {
            const url = `/panel/api/sari/audit-preview?entity_type=${encodeURIComponent(entityType)}&code=${encodeURIComponent(code)}`;
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const data = await res.json().catch(() => ({}));
            if (res.ok && data.ok && data.audit) {
                auditMemoryCache.set(key, data.audit);
                renderAuditPayload(data.audit);
            } else {
                closeDrawer();
                window.ulinToast?.(data.message || 'Rincian pemeriksaan Sari belum dapat dibuka saat ini.');
            }
        } catch {
            closeDrawer();
            window.ulinToast?.('Tidak dapat membuka hasil pemeriksaan Sari. Silakan coba lagi.');
        }
    };

    document.addEventListener('DOMContentLoaded', () => {
        document.getElementById('sari-audit-close-btn')?.addEventListener('click', closeDrawer);
        document.getElementById('sari-audit-dismiss-btn')?.addEventListener('click', closeDrawer);
        document.getElementById('ulin-sari-audit-backdrop')?.addEventListener('click', closeDrawer);
        document.addEventListener('keydown', (e) => {
            const { drawer } = getEls();
            if (e.key === 'Escape' && drawer && !drawer.classList.contains('translate-x-full')) {
                closeDrawer();
            }
        });

        document.getElementById('sari-audit-reaudit-btn')?.addEventListener('click', async () => {
            if (!activeEntity) return;
            const { reauditBtn, reauditIcon, reauditLabel } = getEls();
            if (reauditBtn) reauditBtn.disabled = true;
            reauditIcon?.classList.add('fa-spin');
            if (reauditLabel) reauditLabel.textContent = 'Memeriksa Ulang...';

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            try {
                const res = await fetch('/panel/api/sari/reaudit', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify(activeEntity),
                });
                const data = await res.json().catch(() => ({}));
                if (res.ok && data.ok && data.audit) {
                    const key = `${activeEntity.entity_type}:${String(activeEntity.code).toUpperCase()}`;
                    auditMemoryCache.set(key, data.audit);
                    didReauditMutate = true;
                    renderAuditPayload(data.audit);
                    window.ulinToast?.(data.message || 'Pemeriksaan ulang oleh Sari selesai diperbarui.');
                } else {
                    window.ulinToast?.(data.message || 'Pemeriksaan ulang belum dapat dilakukan saat ini.');
                }
            } catch {
                window.ulinToast?.('Koneksi terganggu saat meminta pemeriksaan ulang. Silakan coba lagi.');
            } finally {
                if (reauditBtn) reauditBtn.disabled = false;
                reauditIcon?.classList.remove('fa-spin');
                if (reauditLabel) reauditLabel.textContent = 'Periksa Ulang dengan AI Sari';
            }
        });

        document.addEventListener('click', (e) => {
            const fetchTrigger = e.target.closest('[data-sari-audit-fetch]');
            if (fetchTrigger) {
                e.preventDefault();
                e.stopPropagation();
                const raw = String(fetchTrigger.getAttribute('data-sari-audit-fetch') || '');
                const [type, code] = raw.includes(':')
                    ? raw.split(':', 2)
                    : [fetchTrigger.getAttribute('data-entity-type'), fetchTrigger.getAttribute('data-entity-code')];
                if (type && code) {
                    window.fetchUlinSariAuditPreview(type, code);
                }
                return;
            }

            const jsonTrigger = e.target.closest('[data-sari-audit-json]');
            if (jsonTrigger) {
                e.preventDefault();
                e.stopPropagation();
                try {
                    const parsed = JSON.parse(jsonTrigger.getAttribute('data-sari-audit-json') || '{}');
                    window.openUlinSariAuditPreview(parsed);
                } catch {
                    // ignore invalid payload
                }
            }
        });
    });
})();
</script>
