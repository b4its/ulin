/**
 * Lightweight zero-dependency shadcn/ui Sonner notification engine for ULin.
 * GPU-composited stacked toasts, expand on hover, swipe-to-dismiss, rich colors,
 * semantic icons, and automatic humanization + A11y integration (zero React overhead).
 */

const MAX_VISIBLE_TOASTS = 3;
const DEDUP_WINDOW_MS = 600;

const ICON_SVG = {
    success: '<svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd"/></svg>',
    info: '<svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-7-4a1 1 0 1 1-2 0 1 1 0 0 1 2 0ZM9 9a.75.75 0 0 0 0 1.5h.253a.25.25 0 0 1 .244.304l-.459 2.066A1.75 1.75 0 0 0 10.747 15H11a.75.75 0 0 0 0-1.5h-.253a.25.25 0 0 1-.244-.304l.459-2.066A1.75 1.75 0 0 0 9.253 9H9Z" clip-rule="evenodd"/></svg>',
    warning: '<svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495ZM10 5a.75.75 0 0 1 .75.75v3.5a.75.75 0 0 1-1.5 0v-3.5A.75.75 0 0 1 10 5Zm0 9a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd"/></svg>',
    error: '<svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-8-5a.75.75 0 0 1 .75.75v4.5a.75.75 0 0 1-1.5 0v-4.5A.75.75 0 0 1 10 5Zm0 10a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd"/></svg>',
    loading: '<svg class="sonner-spinner" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M12 3a9 9 0 1 0 9 9" stroke-linecap="round"/></svg>',
    close: '<svg viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M5.28 4.22a.75.75 0 0 0-1.06 1.06L6.94 8l-2.72 2.72a.75.75 0 1 0 1.06 1.06L8 9.06l2.72 2.72a.75.75 0 1 0 1.06-1.06L9.06 8l2.72-2.72a.75.75 0 0 0-1.06-1.06L8 6.94 5.28 4.22Z"/></svg>',
};

/**
 * Convert residual technical developer phrasing into plain everyday Bahasa Indonesia.
 */
export function humanizeNotificationText(raw) {
    let txt = String(raw || '').replace(/\s+/g, ' ').trim();
    if (!txt) return '';

    const swaps = [
        [/\bclipboard\b/gi, 'memori salin'],
        [/\bpapan klip\b/gi, 'memori salin'],
        [/\bfile PNG\b/gi, 'gambar'],
        [/\b\(PNG\)\b/gi, '(gambar)'],
        [/\bJPG\/PNG\/WEBP\/PDF\b/gi, 'foto atau dokumen PDF'],
        [/\bJPG, PNG, WEBP atau Dokumen PDF\b/gi, 'foto atau dokumen PDF'],
        [/\bJPG, PNG, WEBP\b/gi, 'foto'],
        [/\bDraf\b/g, 'Catatan sementara'],
        [/\bdraf\b/g, 'catatan sementara'],
        [/\bTahap L1\b/gi, 'Tahap Pertama (Kepala Unit)'],
        [/\bTahap L2\b/gi, 'Tahap Kedua (Pimpinan)'],
        [/\bL1\b/g, 'Tahap Pertama'],
        [/\bL2\b/g, 'Tahap Kedua'],
        [/\bKredensial\b/g, 'Data akun'],
        [/\bkredensial\b/g, 'data akun'],
        [/\btoken\b/gi, 'kode verifikasi'],
        [/\bvalidasi\b/gi, 'pemeriksaan data'],
        [/\bserver\b/gi, 'layanan pusat'],
        [/\berror\b/gi, 'kendala'],
        [/\btimeout\b/gi, 'waktu tunggu habis'],
        [/\bitem\b/gi, 'pengajuan'],
        [/\btiket\b/gi, 'permohonan'],
        [/\bTiket\b/g, 'Permohonan'],
        [/\brole\b/gi, 'peran'],
        [/\buser demo\b/gi, 'akun contoh'],
        [/\buser\b/gi, 'pengguna'],
        [/\bUser\b/g, 'Pengguna'],
        [/\bbrowser\b/gi, 'perangkat Anda'],
        [/\bBrowser ini\b/g, 'Perangkat ini'],
        [/\bGPS\b/g, 'lokasi otomatis'],
        [/\bCSV\b/g, 'tabel laporan'],
        [/\bJSON\b/gi, 'data'],
        [/\bSwitch Access\b/gi, 'Navigasi Papan Ketik'],
        [/\bAlt\+U\b/gi, 'Alt + U'],
    ];

    for (const [pattern, replacement] of swaps) {
        txt = txt.replace(pattern, replacement);
    }

    return txt.replace(/\s{2,}/g, ' ').trim();
}

function inferSonnerType(text) {
    const low = text.toLowerCase();
    if (/(gagal|tidak dapat|tidak valid|ditolak|keliru|kendala|terlalu besar|maksimal|belum lengkap|wajib diisi|dibatalkan|dilarang|tidak ditemukan)/.test(low)) {
        return 'error';
    }
    if (/(perlu dipertimbangkan|perhatian|peringatan|izin lokasi|di luar wilayah|mendekati|sebentar|terkendala)/.test(low)) {
        return 'warning';
    }
    if (/(berhasil|disimpan|dikirim|selesai|aktif|dibuka|siap digunakan|diperbarui|disalin|ditandai sudah dibaca|terima kasih)/.test(low)) {
        return 'success';
    }
    return 'info';
}

const activeToasts = [];
let toastSeq = 0;
let lastMsgText = '';
let lastMsgAt = 0;
let layoutRaf = 0;
let isHovered = false;

function getContainer() {
    let el = document.getElementById('ulin-toast-container');
    if (el) return el;

    el = document.createElement('ol');
    el.id = 'ulin-toast-container';
    el.setAttribute('data-sonner-toaster', '');
    el.setAttribute('data-theme', document.documentElement.classList.contains('dark') ? 'dark' : 'light');
    el.setAttribute('data-rich-colors', 'true');
    el.setAttribute('data-position', 'top-right');
    el.setAttribute('data-expanded', 'false');
    el.setAttribute('role', 'region');
    el.setAttribute('aria-label', 'Notifikasi');
    el.setAttribute('aria-live', 'polite');
    el.tabIndex = -1;
    document.body?.appendChild(el);
    return el;
}

function syncToasterTheme() {
    const el = document.getElementById('ulin-toast-container');
    if (el) {
        el.setAttribute('data-theme', document.documentElement.classList.contains('dark') ? 'dark' : 'light');
    }
}

function scheduleLayout() {
    if (layoutRaf) return;
    layoutRaf = requestAnimationFrame(() => {
        layoutRaf = 0;
        const container = getContainer();
        if (!container) return;

        syncToasterTheme();
        container.setAttribute('data-expanded', isHovered ? 'true' : 'false');

        const count = activeToasts.length;
        let expandedOffset = 0;

        for (let i = 0; i < count; i++) {
            const item = activeToasts[i];
            const el = item.el;
            const visible = i < MAX_VISIBLE_TOASTS;
            el.setAttribute('data-index', String(i));
            el.setAttribute('data-front', i === 0 ? 'true' : 'false');
            el.setAttribute('data-visible', visible ? 'true' : 'false');

            const height = item.height || el.offsetHeight || 54;
            item.height = height;

            const collapsedOffset = i * 11;
            const scale = isHovered ? 1 : Math.max(0.86, 1 - i * 0.05);
            const offset = isHovered ? expandedOffset : collapsedOffset;

            el.style.setProperty('--index', String(i));
            el.style.setProperty('--offset', `${offset}px`);
            el.style.setProperty('--scale', String(scale));
            el.style.zIndex = String(100 - i);

            if (visible) {
                expandedOffset += height + 10;
            }
        }
    });
}

function removeToastRecord(record) {
    const idx = activeToasts.indexOf(record);
    if (idx === -1) return;
    if (record.timer) {
        clearTimeout(record.timer);
        record.timer = null;
    }
    record.el.setAttribute('data-removed', 'true');
    activeToasts.splice(idx, 1);
    scheduleLayout();
    setTimeout(() => {
        record.el.remove();
    }, 220);
}

function startToastTimer(record) {
    if (record.duration <= 0 || record.type === 'loading') return;
    if (record.timer) clearTimeout(record.timer);
    record.startedAt = performance.now();
    record.timer = setTimeout(() => removeToastRecord(record), record.remaining);
}

function pauseAllTimers() {
    isHovered = true;
    const now = performance.now();
    for (const r of activeToasts) {
        if (r.timer) {
            clearTimeout(r.timer);
            r.timer = null;
            r.remaining = Math.max(400, r.remaining - (now - r.startedAt));
        }
    }
    scheduleLayout();
}

function resumeAllTimers() {
    isHovered = false;
    for (const r of activeToasts) {
        if (!r.timer && r.duration > 0 && r.type !== 'loading') {
            startToastTimer(r);
        }
    }
    scheduleLayout();
}

function bindContainerListeners(container) {
    if (container.dataset.sonnerBound === '1') return;
    container.dataset.sonnerBound = '1';
    container.addEventListener('mouseenter', pauseAllTimers, { passive: true });
    container.addEventListener('mouseleave', resumeAllTimers, { passive: true });
    container.addEventListener('focusin', pauseAllTimers, { passive: true });
    container.addEventListener('focusout', () => {
        if (!container.contains(document.activeElement)) {
            resumeAllTimers();
        }
    }, { passive: true });
}

function createSonnerToast(message, options = {}) {
    const cleanMsg = humanizeNotificationText(message);
    if (!cleanMsg) return null;

    const now = Date.now();
    if (!options.force && cleanMsg === lastMsgText && now - lastMsgAt < DEDUP_WINDOW_MS) {
        return activeToasts[0]?.id ?? null;
    }
    lastMsgText = cleanMsg;
    lastMsgAt = now;

    const container = getContainer();
    bindContainerListeners(container);

    const a11yTimeoutKey = `ulin-a11y-timeout:${window.ULIN_ACCOUNT_SCOPE || 'guest'}`;
    let customTimeout = 0;
    try {
        customTimeout = parseInt(localStorage.getItem(a11yTimeoutKey) || '0', 10);
    } catch { /* ignore */ }

    const baseDuration = typeof options.duration === 'number' ? options.duration : 4200;
    const effectiveDuration = options.type === 'loading'
        ? 0
        : (customTimeout > 0 ? Math.max(baseDuration, customTimeout) : baseDuration);

    const type = options.type || inferSonnerType(cleanMsg);
    const id = options.id || `sonner-${++toastSeq}`;
    const description = options.description ? humanizeNotificationText(options.description) : '';

    const li = document.createElement('li');
    li.setAttribute('data-sonner-toast', '');
    li.setAttribute('data-type', type);
    li.setAttribute('data-mounted', 'false');
    li.setAttribute('data-removed', 'false');
    li.setAttribute('data-swiping', 'false');
    li.setAttribute('role', type === 'error' ? 'alert' : 'status');
    li.setAttribute('aria-atomic', 'true');
    li.tabIndex = 0;

    if (ICON_SVG[type]) {
        const iconWrap = document.createElement('div');
        iconWrap.setAttribute('data-icon', '');
        iconWrap.innerHTML = ICON_SVG[type];
        li.appendChild(iconWrap);
    }

    const content = document.createElement('div');
    content.setAttribute('data-content', '');
    const titleEl = document.createElement('div');
    titleEl.setAttribute('data-title', '');
    titleEl.textContent = cleanMsg;
    content.appendChild(titleEl);

    if (description) {
        const descEl = document.createElement('div');
        descEl.setAttribute('data-description', '');
        descEl.textContent = description;
        content.appendChild(descEl);
    }
    li.appendChild(content);

    const record = {
        id,
        el: li,
        type,
        duration: effectiveDuration,
        remaining: effectiveDuration,
        startedAt: performance.now(),
        timer: null,
        height: 0,
    };

    if (options.action && typeof options.action.onClick === 'function' && options.action.label) {
        const actBtn = document.createElement('button');
        actBtn.type = 'button';
        actBtn.setAttribute('data-button', '');
        actBtn.textContent = String(options.action.label);
        actBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            options.action.onClick();
            removeToastRecord(record);
        });
        li.appendChild(actBtn);
    }

    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.setAttribute('data-close-button', '');
    closeBtn.setAttribute('aria-label', 'Tutup notifikasi');
    closeBtn.innerHTML = ICON_SVG.close;
    closeBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        removeToastRecord(record);
    });
    li.appendChild(closeBtn);

    // Swipe-to-dismiss pointer gesture (GPU X translation)
    let swipeStartX = null;
    li.addEventListener('pointerdown', (e) => {
        if (e.target instanceof HTMLElement && e.target.closest('button')) return;
        swipeStartX = e.clientX;
        li.setAttribute('data-swiping', 'true');
        li.setPointerCapture?.(e.pointerId);
    });
    li.addEventListener('pointermove', (e) => {
        if (swipeStartX === null) return;
        const deltaX = Math.max(-24, e.clientX - swipeStartX);
        li.style.setProperty('--swipe-x', `${deltaX}px`);
    });
    const finishSwipe = (e) => {
        if (swipeStartX === null) return;
        const deltaX = e.clientX - swipeStartX;
        swipeStartX = null;
        li.setAttribute('data-swiping', 'false');
        if (deltaX > 65) {
            removeToastRecord(record);
        } else {
            li.style.removeProperty('--swipe-x');
        }
    };
    li.addEventListener('pointerup', finishSwipe);
    li.addEventListener('pointercancel', finishSwipe);

    // A11y integration: Live Caption & Visual Flash
    const captionText = document.getElementById('ulin-live-caption-text');
    if (captionText && document.documentElement.classList.contains('a11y-live-caption')) {
        captionText.textContent = description ? `${cleanMsg} — ${description}` : cleanMsg;
    }
    if (document.documentElement.classList.contains('a11y-flash-notif')) {
        document.body.classList.remove('a11y-flash-active');
        void document.body.offsetWidth;
        document.body.classList.add('a11y-flash-active');
    }

    container.prepend(li);
    activeToasts.unshift(record);

    // Trim overflow beyond 5 DOM nodes to keep layout strictly O(1)
    while (activeToasts.length > 5) {
        const oldest = activeToasts.pop();
        if (oldest) {
            if (oldest.timer) clearTimeout(oldest.timer);
            oldest.el.remove();
        }
    }

    record.height = li.offsetHeight || 54;
    scheduleLayout();
    requestAnimationFrame(() => {
        li.setAttribute('data-mounted', 'true');
    });

    if (!isHovered) {
        startToastTimer(record);
    }

    return id;
}

export function initSonner() {
    const toastFn = (message, opts = {}) => {
        const normalizedOpts = typeof opts === 'number' ? { duration: opts } : (opts || {});
        return createSonnerToast(message, normalizedOpts);
    };

    toastFn.success = (message, opts = {}) => createSonnerToast(message, { ...opts, type: 'success' });
    toastFn.info = (message, opts = {}) => createSonnerToast(message, { ...opts, type: 'info' });
    toastFn.warning = (message, opts = {}) => createSonnerToast(message, { ...opts, type: 'warning' });
    toastFn.error = (message, opts = {}) => createSonnerToast(message, { ...opts, type: 'error' });
    toastFn.loading = (message, opts = {}) => createSonnerToast(message, { ...opts, type: 'loading', duration: 0 });
    toastFn.dismiss = (id) => {
        if (!id) {
            [...activeToasts].forEach(removeToastRecord);
            return;
        }
        const match = activeToasts.find((t) => t.id === id);
        if (match) removeToastRecord(match);
    };

    window.toast = toastFn;
    window.ulinToast = (message, durationOrOpts = 4200) => {
        if (typeof durationOrOpts === 'number') {
            return createSonnerToast(message, { duration: durationOrOpts });
        }
        return createSonnerToast(message, durationOrOpts || {});
    };

    // Keep Sonner theme in sync immediately when light/dark class changes
    const observer = new MutationObserver(syncToasterTheme);
    observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });

    // Trigger flash notifications if DOM is already ready or once ready
    const triggerInitialFlashes = () => {
        const flashEl = document.getElementById('ulin-flash-message');
        if (flashEl?.dataset.message) {
            window.ulinToast(flashEl.dataset.message);
        }
        const errEl = document.getElementById('ulin-flash-error');
        if (errEl?.dataset.message) {
            window.toast.error(errEl.dataset.message);
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', triggerInitialFlashes, { once: true });
    } else {
        triggerInitialFlashes();
    }
}
