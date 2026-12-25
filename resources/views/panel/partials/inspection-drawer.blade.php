{{-- Slide-Over Inspection Drawer (Right, 480-560px) --}}
<div id="ulin-drawer-backdrop" class="hidden fixed inset-0 z-[9970] bg-slate-900/40 backdrop-blur-[1px] transition-opacity"></div>
<aside id="ulin-inspection-drawer"
       aria-hidden="true"
       class="fixed inset-y-0 right-0 z-[9975] w-full sm:w-[520px] max-w-full translate-x-full bg-ulin-card  border-l border-ulin-border  shadow-2xl transition-transform duration-200 flex flex-col">
    {{-- Drawer Header --}}
    <div class="flex items-center justify-between gap-3 px-5 py-3.5 border-b border-ulin-border  bg-ulin-cream/80 ">
        <div class="min-w-0">
            <div class="flex items-center gap-2">
                <span id="drawer-ticket-code" class="font-mono text-xs font-bold tabular-nums text-ulin-espresso ">ULIN-...</span>
                <span id="drawer-urgency-badge" class="rounded px-1.5 py-0.5 text-[10px] font-bold uppercase"></span>
                <span id="drawer-escalated-badge" class="hidden rounded bg-rose-600 px-1.5 py-0.5 text-[10px] font-bold text-white">ESCALATED</span>
            </div>
            <h2 id="drawer-ticket-title" class="mt-1 truncate text-sm font-bold text-ulin-espresso ">Memuat tiket...</h2>
        </div>
        <button type="button" id="drawer-close-btn" class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-ulin-border bg-ulin-card text-ulin-muted hover:bg-ulin-sand/70  cursor-pointer" aria-label="Tutup panel">
            <i class="fa-solid fa-xmark text-sm"></i>
        </button>
    </div>

    {{-- 3 Tabs --}}
    <div class="flex border-b border-ulin-border  bg-ulin-card  px-5 text-xs font-semibold">
        <button type="button" data-drawer-tab="summary" class="drawer-tab-btn border-b-2 border-slate-900 dark:border-slate-100 text-ulin-espresso  py-2.5 px-3 cursor-pointer">
            <i class="fa-solid fa-sliders mr-1.5"></i>Ringkasan &amp; Aksi
        </button>
        <button type="button" data-drawer-tab="evidences" class="drawer-tab-btn border-b-2 border-transparent text-ulin-muted hover:text-ulin-espresso  py-2.5 px-3 cursor-pointer">
            <i class="fa-solid fa-paperclip mr-1.5"></i>Bukti &amp; Lampiran
        </button>
        <button type="button" data-drawer-tab="timeline" class="drawer-tab-btn border-b-2 border-transparent text-ulin-muted hover:text-ulin-espresso  py-2.5 px-3 cursor-pointer">
            <i class="fa-solid fa-timeline mr-1.5"></i>Linimasa Riwayat
        </button>
    </div>

    {{-- Drawer Body --}}
    <div id="drawer-skeleton" class="hidden flex-1 p-5 space-y-4 animate-pulse">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="h-16 rounded-lg bg-ulin-sand/70"></div>
            <div class="h-16 rounded-lg bg-ulin-sand/70"></div>
            <div class="h-16 rounded-lg bg-ulin-sand/70"></div>
            <div class="h-16 rounded-lg bg-ulin-sand/70"></div>
        </div>
        <div class="h-24 rounded-lg bg-ulin-sand/60"></div>
        <div class="h-20 rounded-lg bg-ulin-sand/60"></div>
    </div>

    <div id="drawer-body-content" class="flex-1 overflow-y-auto p-5 space-y-4 text-xs text-ulin-espresso">
        <div id="drawer-tab-summary" class="drawer-tab-panel space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="rounded-lg border border-ulin-border bg-ulin-cream/80 p-3 ">
                    <p class="text-[10px] uppercase tracking-wider text-ulin-muted">Status</p>
                    <p id="drawer-status-label" class="mt-0.5 font-bold text-ulin-espresso ">-</p>
                </div>
                <div class="rounded-lg border border-ulin-border bg-ulin-cream/80 p-3 ">
                    <p class="text-[10px] uppercase tracking-wider text-ulin-muted">Sisa Waktu Penanganan</p>
                    <p id="drawer-sla-label" class="mt-0.5 font-bold tabular-nums text-ulin-espresso ">-</p>
                </div>
                <div class="rounded-lg border border-ulin-border bg-ulin-cream/80 p-3 ">
                    <p class="text-[10px] uppercase tracking-wider text-ulin-muted">Unit &amp; Lokasi</p>
                    <p id="drawer-unit-loc" class="mt-0.5 font-semibold text-ulin-espresso ">-</p>
                </div>
                <div class="rounded-lg border border-ulin-border bg-ulin-cream/80 p-3 ">
                    <p class="text-[10px] uppercase tracking-wider text-ulin-muted">Pemohon / Penanggung Jawab</p>
                    <p id="drawer-pic" class="mt-0.5 font-semibold text-ulin-espresso ">-</p>
                </div>
            </div>

            <div class="rounded-lg border border-ulin-border p-3.5 ">
                <p class="text-[10px] font-bold uppercase tracking-wider text-ulin-muted">Deskripsi</p>
                <p id="drawer-description" class="mt-1 text-xs leading-relaxed text-ulin-espresso ">-</p>
            </div>

            <div id="drawer-incident-audit-box" class="rounded-lg border border-ulin-border bg-ulin-cream/60 p-3.5 space-y-1.5">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-ulin-amber"><i class="fa-solid fa-clipboard-check mr-1"></i> Audit Insiden / Kejadian</p>
                    <span id="drawer-incident-status" class="rounded px-1.5 py-0.5 text-[10px] font-bold bg-ulin-sand text-ulin-espresso">-</span>
                </div>
                <p id="drawer-incident-title" class="text-xs font-bold text-ulin-espresso">-</p>
                <p id="drawer-incident-meta" class="text-[11px] text-ulin-muted">-</p>
                <p id="drawer-incident-notes" class="text-[11px] text-ulin-espresso/85">-</p>
            </div>

            <div id="drawer-revision-banner" class="hidden rounded-lg border border-amber-300 bg-amber-50 p-3 text-amber-800 dark:border-amber-500/40 dark:bg-amber-500/10 dark:text-amber-200">
                <p class="font-bold"><i class="fa-solid fa-rotate-left mr-1"></i> Catatan Revisi:</p>
                <p id="drawer-revision-note" class="mt-0.5"></p>
            </div>

            <div id="drawer-consideration-banner" class="hidden rounded-lg border p-3 space-y-1.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p id="drawer-consideration-heading" class="font-bold"><i class="fa-solid fa-robot mr-1"></i> Pemeriksaan AI Sari</p>
                    <button type="button" id="drawer-open-sari-audit-btn"
                            class="inline-flex items-center gap-1 rounded-md bg-ulin-espresso dark:bg-ulin-amber px-2.5 py-1 text-[10px] font-bold text-[#FAF6F0] hover:bg-ulin-amber cursor-pointer">
                        <i class="fa-solid fa-magnifying-glass-chart"></i> Pratinjau Audit Sari
                    </button>
                </div>
                <p id="drawer-consideration-note" class="text-[11px] leading-relaxed"></p>
            </div>

            {{-- Inline Action Area --}}
            <div id="drawer-actions-box" class="space-y-3 border-t border-ulin-border pt-4 ">
                <textarea id="drawer-action-note" rows="2" placeholder="Catatan / alasan keputusan (wajib untuk Revisi, Tolak, Sanggah, atau Eskalasi Darurat)..."
                          class="w-full rounded-lg border border-ulin-border bg-ulin-cream/80 px-3 py-2 text-xs text-ulin-espresso focus:border-slate-400 focus:outline-none "></textarea>
                <div id="drawer-action-buttons" class="flex flex-wrap gap-2"></div>
            </div>

            <div class="pt-2 flex flex-wrap items-center gap-3 border-t border-ulin-border">
                <a id="drawer-full-link" href="#" class="inline-flex items-center gap-1.5 text-xs font-semibold text-ulin-amber hover:underline">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i> Buka Halaman Pemantauan
                </a>
                <a id="drawer-context-link" href="#" class="hidden inline-flex items-center gap-1.5 text-xs font-semibold text-ulin-espresso hover:text-ulin-amber hover:underline">
                    <i class="fa-solid fa-arrow-right"></i> <span id="drawer-context-label">Buka Halaman Terkait</span>
                </a>
            </div>
        </div>

        <div id="drawer-tab-evidences" class="drawer-tab-panel hidden space-y-3">
            <div id="drawer-attachment-box"></div>
            <div id="drawer-evidences-list" class="space-y-2.5" data-ulin-list="drawer-evidences" data-per-page="4"></div>
        </div>

        <div id="drawer-tab-timeline" class="drawer-tab-panel hidden space-y-3">
            <div id="drawer-timeline-list" class="space-y-3" data-ulin-list="drawer-timeline" data-per-page="4"></div>
        </div>
    </div>
</aside>

{{-- Universal Right Slide-Over Document Preview Drawer (Image & PDF) --}}
<div id="ulin-doc-preview-backdrop" class="hidden fixed inset-0 z-[10010] bg-slate-900/50 backdrop-blur-[1px] transition-opacity"></div>
<aside id="ulin-doc-preview-modal"
       aria-hidden="true"
       class="fixed inset-y-0 right-0 z-[10015] w-full sm:w-[560px] max-w-full translate-x-full bg-ulin-card  border-l border-ulin-border  shadow-2xl transition-transform duration-200 flex flex-col">
    <div class="flex items-center justify-between gap-3 px-5 py-3.5 border-b border-ulin-border  bg-ulin-cream/80 ">
        <div class="min-w-0">
            <p class="text-[11px] font-bold uppercase tracking-wider text-ulin-amber">Pratinjau Dokumen</p>
            <h3 id="ulin-doc-preview-title" class="truncate text-sm font-bold text-ulin-espresso ">Pratinjau Dokumen</h3>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <a id="ulin-doc-preview-download" href="#" target="_blank" class="rounded-lg border border-ulin-border bg-ulin-card px-3 py-1.5 text-xs font-semibold text-ulin-espresso hover:bg-ulin-sand/70 ">
                <i class="fa-solid fa-download mr-1"></i> Unduh
            </a>
            <button type="button" id="ulin-doc-preview-close" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-ulin-border bg-ulin-card text-ulin-muted hover:bg-ulin-sand/70  cursor-pointer" aria-label="Tutup pratinjau">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>
    </div>
    <div id="ulin-doc-preview-body" class="flex-1 overflow-y-auto flex flex-col items-center justify-center bg-ulin-cream/80 dark:bg-ulin-charcoal p-4"></div>
</aside>

<script>
window.openUlinDocPreview = function (url, nameOrType, explicitKind = '') {
    const modal = document.getElementById('ulin-doc-preview-modal');
    const backdrop = document.getElementById('ulin-doc-preview-backdrop');
    const titleEl = document.getElementById('ulin-doc-preview-title');
    const bodyEl = document.getElementById('ulin-doc-preview-body');
    const dlEl = document.getElementById('ulin-doc-preview-download');
    if (!modal || !bodyEl) return;

    const label = nameOrType || url.split('/').pop() || 'Pratinjau Dokumen';
    const lower = (label + ' ' + url + ' ' + explicitKind).toLowerCase();
    const isText = /\.(txt|csv|json|log|md)(\?|$)/.test(lower) || explicitKind === 'text';
    const isImage = /\.(jpg|jpeg|png|webp|gif|bmp|svg)(\?|$)/.test(lower) || explicitKind === 'image';

    if (titleEl) titleEl.textContent = label;
    if (dlEl) {
        const sep = url.includes('?') ? '&' : '?';
        dlEl.href = url.startsWith('blob:') ? url : `${url}${sep}download=1`;
    }

    bodyEl.innerHTML = `
        <div id="ulin-doc-skeleton" class="w-full space-y-3 animate-pulse p-2">
            <div class="h-[60vh] w-full rounded-xl bg-ulin-sand/70"></div>
        </div>
    `;

    if (isText && !url.startsWith('blob:')) {
        fetch(url, { headers: { 'Accept': 'text/plain, application/json, text/csv, */*' } })
            .then((r) => r.text())
            .then((txt) => {
                document.getElementById('ulin-doc-skeleton')?.remove();
                const pre = document.createElement('pre');
                pre.className = 'w-full max-h-[82vh] overflow-auto rounded-lg border border-ulin-border bg-ulin-card p-3 font-mono text-xs text-ulin-espresso whitespace-pre-wrap';
                pre.textContent = txt.slice(0, 20000);
                bodyEl.appendChild(pre);
            })
            .catch(() => {
                document.getElementById('ulin-doc-skeleton')?.remove();
            });
    } else if (isImage) {
        const img = document.createElement('img');
        img.src = url;
        img.alt = label;
        img.className = 'hidden max-h-[82vh] max-w-full rounded-lg object-contain';
        img.addEventListener('load', () => {
            document.getElementById('ulin-doc-skeleton')?.remove();
            img.classList.remove('hidden');
        });
        img.addEventListener('error', () => {
            document.getElementById('ulin-doc-skeleton')?.remove();
            img.remove();
            const frame = document.createElement('iframe');
            frame.src = url;
            frame.className = 'h-full min-h-[75vh] w-full rounded-lg border border-ulin-border bg-ulin-card';
            bodyEl.appendChild(frame);
        });
        bodyEl.appendChild(img);
    } else {
        const frame = document.createElement('iframe');
        frame.src = url;
        frame.title = label;
        frame.className = 'hidden h-full min-h-[75vh] w-full rounded-lg border border-ulin-border bg-ulin-card';
        frame.addEventListener('load', () => {
            document.getElementById('ulin-doc-skeleton')?.remove();
            frame.classList.remove('hidden');
        });
        setTimeout(() => {
            document.getElementById('ulin-doc-skeleton')?.remove();
            frame.classList.remove('hidden');
        }, 1200);
        bodyEl.appendChild(frame);
    }

    modal.classList.remove('translate-x-full');
    modal.setAttribute('aria-hidden', 'false');
    backdrop?.classList.remove('hidden');
};

document.addEventListener('DOMContentLoaded', () => {
    const docModal = document.getElementById('ulin-doc-preview-modal');
    const docBackdrop = document.getElementById('ulin-doc-preview-backdrop');
    const closeDoc = () => {
        docModal?.classList.add('translate-x-full');
        docModal?.setAttribute('aria-hidden', 'true');
        docBackdrop?.classList.add('hidden');
    };
    document.getElementById('ulin-doc-preview-close')?.addEventListener('click', closeDoc);
    docBackdrop?.addEventListener('click', closeDoc);
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && docModal && !docModal.classList.contains('translate-x-full')) closeDoc();
    });
});

(function () {
    const drawer = document.getElementById('ulin-inspection-drawer');
    const backdrop = document.getElementById('ulin-drawer-backdrop');
    const closeBtn = document.getElementById('drawer-close-btn');
    if (!drawer || !backdrop) return;

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const userRole = @json(\App\Support\UlinAuthService::canonicalRole($activeUser['role_key'] ?? 'requester'));

    function closeDrawer() {
        drawer.classList.add('translate-x-full');
        drawer.setAttribute('aria-hidden', 'true');
        backdrop.classList.add('hidden');
    }

    closeBtn?.addEventListener('click', closeDrawer);
    backdrop.addEventListener('click', closeDrawer);
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !drawer.classList.contains('translate-x-full')) closeDrawer();
    });

    document.querySelectorAll('.drawer-tab-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            const tab = btn.getAttribute('data-drawer-tab');
            document.querySelectorAll('.drawer-tab-btn').forEach((b) => {
                b.classList.remove('border-slate-900', 'dark:border-slate-100', 'text-ulin-espresso');
                b.classList.add('border-transparent', 'text-ulin-muted');
            });
            btn.classList.add('border-slate-900', 'dark:border-slate-100', 'text-ulin-espresso');
            btn.classList.remove('border-transparent', 'text-ulin-muted');
            document.querySelectorAll('.drawer-tab-panel').forEach((p) => p.classList.add('hidden'));
            const activePane = document.getElementById('drawer-tab-' + tab);
            activePane?.classList.remove('hidden');
            activePane?.querySelectorAll('[data-ulin-list]').forEach((listEl) => {
                listEl.dispatchEvent(new CustomEvent('ulin:list-refresh', { detail: { keepPage: true } }));
            });
        });
    });

    function showToast(msg, isError = false) {
        if (isError && window.toast?.error) {
            window.toast.error(msg);
            return;
        }
        if (!isError && window.toast?.success) {
            window.toast.success(msg);
            return;
        }
        window.ulinToast?.(msg);
    }

    async function postDrawerAction(url, payload) {
        const res = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify(payload),
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) {
            const errMsg = data.message || (data.errors ? Object.values(data.errors).flat().join(' ') : 'Permintaan belum dapat diproses. Silakan periksa kembali data Anda.');
            if (data.errors?.note) {
                const noteEl = document.getElementById('drawer-action-note');
                if (noteEl) {
                    const noteMsg = Array.isArray(data.errors.note) ? data.errors.note[0] : data.errors.note;
                    window.ulinFocusFieldError?.(noteEl, noteMsg, null, true);
                    return;
                }
            }
            showToast(errMsg, true);
            return;
        }
        showToast(data.message || 'Perubahan berhasil disimpan.');
        await window.openUlinDrawer(payload.ticket_code);
        document.dispatchEvent(new CustomEvent('ulin:ticket-updated', { detail: { ticket_code: payload.ticket_code, status: data.status } }));
    }

    window.openUlinDrawer = async function (ticketCode) {
        const sk = document.getElementById('drawer-skeleton');
        const bodyContent = document.getElementById('drawer-body-content');
        sk?.classList.remove('hidden');
        bodyContent?.classList.add('hidden');

        drawer.classList.remove('translate-x-full');
        drawer.setAttribute('aria-hidden', 'false');
        backdrop.classList.remove('hidden');

        const res = await fetch('/panel/api/tickets/' + encodeURIComponent(ticketCode), { headers: { 'Accept': 'application/json' } });
        if (!res.ok) {
            sk?.classList.add('hidden');
            bodyContent?.classList.remove('hidden');
            showToast('Gagal memuat detail tiket (HTTP ' + res.status + ').', true);
            closeDrawer();
            return;
        }
        const { ticket } = await res.json();
        sk?.classList.add('hidden');
        bodyContent?.classList.remove('hidden');

        document.getElementById('drawer-ticket-code').textContent = ticket.ticket_code;
        document.getElementById('drawer-ticket-title').textContent = ticket.title;
        const urgEl = document.getElementById('drawer-urgency-badge');
        urgEl.textContent = ticket.urgency_label || ticket.urgency_level;
        urgEl.className = 'rounded px-1.5 py-0.5 text-[10px] font-bold ' + (
            ticket.urgency_level === 'CRITICAL' ? 'border border-rose-300/70 bg-rose-500/15 text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/20 dark:text-rose-200' :
            ticket.urgency_level === 'HIGH' ? 'border border-amber-300/70 bg-amber-500/15 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/20 dark:text-amber-200' :
            ticket.urgency_level === 'MEDIUM' ? 'border border-sky-300/70 bg-sky-500/15 text-sky-800 dark:border-sky-500/30 dark:bg-sky-500/20 dark:text-sky-200' : 'bg-slate-200 text-slate-800 dark:bg-slate-700 dark:text-slate-100'
        );

        const escEl = document.getElementById('drawer-escalated-badge');
        escEl.textContent = 'Eskalasi Darurat';
        escEl.classList.toggle('hidden', !ticket.is_escalated);

        document.getElementById('drawer-status-label').textContent = ticket.status_label || '-';
        document.getElementById('drawer-sla-label').textContent = ticket.sla?.label || '-';
        document.getElementById('drawer-unit-loc').textContent = `${ticket.unit_name || '-'} · ${ticket.location}`;
        document.getElementById('drawer-pic').textContent = `${ticket.requester_name || '-'} / ${ticket.executor_name || ('Persetujuan Tahap ' + ticket.approval_step)}`;
        document.getElementById('drawer-description').textContent = ticket.description;
        if (ticket.incident_audit) {
            const incStatusKey = String(ticket.incident_audit.status || '').toUpperCase();
            const incStatusLabel = incStatusKey === 'ACTIVE'
                ? 'Siaga Aktif'
                : (incStatusKey === 'MONITORING' ? 'Dalam Pemantauan' : (incStatusKey === 'CLOSED' ? 'Selesai / Ditutup' : incStatusKey));
            const incStatusEl = document.getElementById('drawer-incident-status');
            if (incStatusEl) {
                incStatusEl.textContent = `${ticket.incident_audit.code} · ${incStatusLabel}`;
                incStatusEl.className = incStatusKey === 'ACTIVE'
                    ? 'rounded-md px-2 py-0.5 text-[10px] font-bold border border-rose-300/80 bg-rose-500/15 text-rose-800 dark:border-rose-500/35 dark:bg-rose-500/20 dark:text-rose-200'
                    : (incStatusKey === 'MONITORING'
                        ? 'rounded-md px-2 py-0.5 text-[10px] font-bold border border-amber-300/80 bg-amber-500/15 text-amber-800 dark:border-amber-500/35 dark:bg-amber-500/20 dark:text-amber-200'
                        : 'rounded-md px-2 py-0.5 text-[10px] font-bold border border-emerald-300/80 bg-emerald-500/15 text-emerald-800 dark:border-emerald-500/35 dark:bg-emerald-500/20 dark:text-emerald-200');
            }
            document.getElementById('drawer-incident-title').textContent = ticket.incident_audit.title || '-';
            document.getElementById('drawer-incident-meta').textContent = `${ticket.incident_audit.type} · Wilayah: ${ticket.incident_audit.area} · Verifikator: ${ticket.incident_audit.verified_by} (${ticket.incident_audit.verified_at})`;
            document.getElementById('drawer-incident-notes').textContent = ticket.incident_audit.notes || '-';
        }
        document.getElementById('drawer-full-link').href = '/panel/pelacakan/' + encodeURIComponent(ticket.ticket_code);
        const ctxLink = document.getElementById('drawer-context-link');
        const ctxLabel = document.getElementById('drawer-context-label');
        if (ctxLink && ctxLabel) {
            if (ticket.status === 'OPEN' && ['dispatcher', 'super_admin'].includes(userRole)) {
                ctxLink.href = '/panel/verifikasi-triase?tab=triase&kode=' + encodeURIComponent(ticket.ticket_code);
                ctxLabel.textContent = 'Buka di Triase Posko';
                ctxLink.classList.remove('hidden');
            } else if (['OPEN', 'IN_APPROVAL'].includes(ticket.status) && ['dispatcher', 'approver_l1', 'approver_l2', 'super_admin'].includes(userRole)) {
                ctxLink.href = '/panel/persetujuan?kode=' + encodeURIComponent(ticket.ticket_code);
                ctxLabel.textContent = 'Buka di Halaman Persetujuan';
                ctxLink.classList.remove('hidden');
            } else if (['QUEUED', 'IN_PROGRESS', 'VERIFICATION'].includes(ticket.status) && ['executor', 'approver_l2', 'super_admin'].includes(userRole)) {
                ctxLink.href = '/panel/tindak-lanjut?kode=' + encodeURIComponent(ticket.ticket_code);
                ctxLabel.textContent = 'Buka di Halaman Tindak Lanjut';
                ctxLink.classList.remove('hidden');
            } else {
                ctxLink.classList.add('hidden');
            }
        }

        const revBanner = document.getElementById('drawer-revision-banner');
        revBanner.classList.toggle('hidden', !ticket.needs_revision);
        document.getElementById('drawer-revision-note').textContent = ticket.revision_note || '';

        const consBanner = document.getElementById('drawer-consideration-banner');
        if (consBanner) {
            const isCons = Boolean(ticket.needs_consideration);
            consBanner.className = isCons
                ? 'rounded-lg border border-orange-300 bg-orange-50 p-3 text-orange-900 dark:border-orange-500/40 dark:bg-orange-500/15 dark:text-orange-200 space-y-1.5'
                : 'rounded-lg border border-emerald-300/80 bg-emerald-50/80 p-3 text-emerald-900 dark:border-emerald-500/40 dark:bg-emerald-500/15 dark:text-emerald-200 space-y-1.5';
            const headingEl = document.getElementById('drawer-consideration-heading');
            if (headingEl) {
                headingEl.innerHTML = `<i class="fa-solid fa-robot mr-1"></i> Pemeriksaan AI Sari · ${isCons ? 'Perlu Dipertimbangkan' : 'Lolos Pemeriksaan'}`;
            }
            const consNoteEl = document.getElementById('drawer-consideration-note');
            if (consNoteEl) {
                consNoteEl.textContent = ticket.ai_review_note || `Saran prioritas awal Sari: ${ticket.ai_suggested_urgency_label || ticket.urgency_label || '-'}.`;
            }
            const auditBtn = document.getElementById('drawer-open-sari-audit-btn');
            if (auditBtn) {
                auditBtn.onclick = () => {
                    if (ticket.sari_audit) {
                        window.openUlinSariAuditPreview?.(ticket.sari_audit);
                    } else {
                        window.fetchUlinSariAuditPreview?.('ticket', ticket.ticket_code);
                    }
                };
            }
        }

        // Action buttons based on status & canonical role
        const btnWrap = document.getElementById('drawer-action-buttons');
        btnWrap.innerHTML = '';
        const getNote = () => document.getElementById('drawer-action-note').value;
        const requireDrawerNote = (reasonMsg) => {
            const noteEl = document.getElementById('drawer-action-note');
            if (!noteEl || String(noteEl.value || '').trim() !== '') return true;
            window.ulinFocusFieldError?.(noteEl, reasonMsg, null, true);
            return false;
        };

        function addBtn(label, cls, onClick) {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = `inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold cursor-pointer ${cls}`;
            b.textContent = label;
            b.addEventListener('click', onClick);
            btnWrap.appendChild(b);
        }

        if (ticket.status === 'OPEN' && ['dispatcher', 'super_admin'].includes(userRole)) {
            addBtn('Teruskan Posko → Tahap 1', 'bg-ulin-amber text-white hover:bg-ulin-amber-hover', () =>
                postDrawerAction('{{ route('panel.persetujuan.triage') }}', {
                    ticket_code: ticket.ticket_code,
                    triage_action: 'APPROVE_TRIAGE',
                    urgency_level: ticket.urgency_level || 'HIGH',
                    assigned_unit_id: ticket.unit_id || 1,
                    note: getNote(),
                })
            );
            addBtn('Minta Revisi (Posko)', 'border border-amber-300/70 bg-amber-500/15 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/20 dark:text-amber-200 hover:bg-amber-600', () => {
                if (!requireDrawerNote('Catatan keputusan wajib diisi sebelum mengembalikan permohonan ke Pemohon.')) return;
                postDrawerAction('{{ route('panel.persetujuan.triage') }}', {
                    ticket_code: ticket.ticket_code,
                    triage_action: 'REQUEST_REVISION',
                    urgency_level: ticket.urgency_level || 'HIGH',
                    assigned_unit_id: ticket.unit_id || 1,
                    note: getNote(),
                });
            });
        }

        if (ticket.status === 'IN_APPROVAL' && (
            (ticket.approval_step === 1 && ['approver_l1', 'approver_l2', 'super_admin'].includes(userRole)) ||
            (ticket.approval_step === 2 && ['approver_l2', 'super_admin'].includes(userRole))
        )) {
            addBtn(`Setujui (Tahap ${ticket.approval_step})`, 'bg-emerald-600 text-white hover:bg-emerald-700', () =>
                postDrawerAction('{{ route('panel.persetujuan.decide') }}', { ticket_code: ticket.ticket_code, action: 'APPROVE', note: getNote() })
            );
            addBtn('Minta Revisi', 'border border-amber-300/70 bg-amber-500/15 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/20 dark:text-amber-200 hover:bg-amber-600', () => {
                if (!requireDrawerNote('Catatan keputusan wajib diisi sebelum meminta revisi permohonan.')) return;
                postDrawerAction('{{ route('panel.persetujuan.decide') }}', { ticket_code: ticket.ticket_code, action: 'REQUEST_REVISION', note: getNote() });
            });
            addBtn('Tolak', 'border border-rose-300/70 bg-rose-500/15 text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/20 dark:text-rose-200 hover:bg-rose-700', () => {
                if (!requireDrawerNote('Alasan penolakan wajib diisi sebelum menolak permohonan.')) return;
                postDrawerAction('{{ route('panel.persetujuan.decide') }}', { ticket_code: ticket.ticket_code, action: 'REJECT', note: getNote() });
            });
        }

        if (ticket.status === 'IN_APPROVAL' && ticket.is_escalated && ['approver_l2', 'super_admin'].includes(userRole)) {
            addBtn('Setujui via Eskalasi Darurat', 'bg-rose-700 text-white hover:bg-rose-800', () => {
                if (!requireDrawerNote('Alasan eskalasi darurat wajib diisi pada catatan keputusan.')) return;
                postDrawerAction('{{ route('panel.persetujuan.decide') }}', { ticket_code: ticket.ticket_code, action: 'ESCALATION_OVERRIDE', note: getNote() });
            });
        }

        if (ticket.status === 'QUEUED' && ['executor', 'approver_l2', 'super_admin'].includes(userRole)) {
            addBtn('Klaim & Kerjakan', 'border border-sky-300/70 bg-sky-500/15 text-sky-800 dark:border-sky-500/30 dark:bg-sky-500/20 dark:text-sky-200 hover:bg-blue-700', () =>
                postDrawerAction('{{ route('panel.tindak-lanjut.start') }}', { ticket_code: ticket.ticket_code, note: getNote() })
            );
        }

        // Supporting Attachment + Evidences Tab (Safe DOM rendering, zero innerHTML XSS)
        const attBox = document.getElementById('drawer-attachment-box');
        if (attBox) {
            attBox.innerHTML = '';
            if (ticket.supporting_attachment) {
                const attUrl = ticket.supporting_attachment;
                const attName = ticket.supporting_attachment_name || 'Lampiran Pendukung';
                const card = document.createElement('div');
                card.className = 'rounded-lg border border-ulin-border bg-ulin-cream/80 p-3';
                const heading = document.createElement('p');
                heading.className = 'text-[10px] font-bold uppercase tracking-wider text-ulin-muted';
                heading.textContent = 'Lampiran Kondisi Terdampak';
                const row = document.createElement('div');
                row.className = 'mt-1.5 flex items-center justify-between gap-2';
                const nameSpan = document.createElement('span');
                nameSpan.className = 'truncate font-semibold text-ulin-espresso';
                nameSpan.textContent = attName;
                const previewBtn = document.createElement('button');
                previewBtn.type = 'button';
                previewBtn.className = 'shrink-0 rounded-lg bg-ulin-amber px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-ulin-amber-hover cursor-pointer';
                previewBtn.innerHTML = '<i class="fa-solid fa-eye mr-1"></i> Pratinjau';
                previewBtn.addEventListener('click', () => window.openUlinDocPreview(attUrl, attName));
                row.append(nameSpan, previewBtn);
                card.append(heading, row);
                attBox.appendChild(card);
            }
        }

        const evWrap = document.getElementById('drawer-evidences-list');
        evWrap.innerHTML = '';
        if (!ticket.evidences || ticket.evidences.length === 0) {
            const emptyP = document.createElement('p');
            emptyP.className = 'text-ulin-muted';
            emptyP.textContent = 'Belum ada bukti penyelesaian.';
            evWrap.appendChild(emptyP);
        } else {
            ticket.evidences.forEach((e) => {
                const card = document.createElement('div');
                card.className = 'rounded-lg border border-ulin-border p-3 space-y-2';
                card.setAttribute('data-ulin-item', '');
                const topRow = document.createElement('div');
                topRow.className = 'flex items-center justify-between font-semibold';
                const fnSpan = document.createElement('span');
                fnSpan.className = 'truncate';
                fnSpan.textContent = `v${e.version || 1} · ${e.file_name || 'Bukti'}`;
                const dtSpan = document.createElement('span');
                dtSpan.className = 'text-[10px] text-ulin-muted shrink-0';
                dtSpan.textContent = e.created_at || '';
                topRow.append(fnSpan, dtSpan);

                const notesP = document.createElement('p');
                notesP.className = 'text-ulin-muted';
                notesP.textContent = e.notes || '';

                const btnRow = document.createElement('div');
                btnRow.className = 'flex items-center gap-2 pt-1';
                const prevBtn = document.createElement('button');
                prevBtn.type = 'button';
                prevBtn.className = 'inline-flex items-center gap-1 rounded-lg bg-ulin-amber px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-ulin-amber-hover cursor-pointer';
                prevBtn.innerHTML = '<i class="fa-solid fa-eye"></i> Pratinjau Dokumen';
                prevBtn.addEventListener('click', () => window.openUlinDocPreview(e.file_url, e.file_name));

                const tabLink = document.createElement('a');
                tabLink.href = e.file_url;
                tabLink.target = '_blank';
                tabLink.rel = 'noopener noreferrer';
                tabLink.className = 'inline-flex items-center gap-1 text-[11px] font-semibold text-blue-600 hover:underline';
                tabLink.innerHTML = '<i class="fa-solid fa-arrow-up-right-from-square"></i> Tab Baru';
                btnRow.append(prevBtn, tabLink);

                card.append(topRow, notesP, btnRow);
                evWrap.appendChild(card);
            });
        }
        window.ulinBindPagination?.(evWrap, { resetPage: true });

        // Timeline Tab (Safe DOM rendering)
        const tlWrap = document.getElementById('drawer-timeline-list');
        tlWrap.innerHTML = '';
        (ticket.logs || []).forEach((l) => {
            const item = document.createElement('div');
            item.className = 'border-l-2 border-ulin-border pl-3';
            item.setAttribute('data-ulin-item', '');
            const top = document.createElement('div');
            top.className = 'flex items-center justify-between text-[11px]';
            const actSpan = document.createElement('span');
            actSpan.className = 'font-bold text-ulin-espresso';
            actSpan.textContent = l.action || '-';
            const timeSpan = document.createElement('span');
            timeSpan.className = 'tabular-nums text-ulin-muted';
            timeSpan.textContent = l.created_at || '';
            top.append(actSpan, timeSpan);

            const badges = document.createElement('div');
            badges.className = 'mt-1 flex flex-wrap items-center gap-1.5 text-[11px] font-semibold';
            const fromB = document.createElement('span');
            fromB.className = 'rounded-md bg-orange-100 px-2 py-0.5 text-orange-700 dark:bg-orange-500/20 dark:text-orange-300';
            fromB.textContent = l.from_status || 'Baru';
            const arrowI = document.createElement('i');
            arrowI.className = 'fa-solid fa-arrow-right text-[10px] text-ulin-muted';
            const toB = document.createElement('span');
            toB.className = 'rounded-md bg-emerald-100 px-2 py-0.5 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300';
            toB.textContent = l.to_status || '-';
            badges.append(fromB, arrowI, toB);

            const noteP = document.createElement('p');
            noteP.className = 'mt-0.5 text-ulin-espresso';
            noteP.textContent = l.note || '-';
            const actorP = document.createElement('p');
            actorP.className = 'text-[10px] text-ulin-muted';
            actorP.textContent = `Oleh: ${l.actor || 'Sistem'}`;

            item.append(top, badges, noteP, actorP);
            tlWrap.appendChild(item);
        });
        window.ulinBindPagination?.(tlWrap, { resetPage: true });
    };
})();
</script>
