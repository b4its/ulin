import L from 'leaflet';
import { driver } from 'driver.js';
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png';
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';

delete L.Icon.Default.prototype._getIconUrl;
L.Icon.Default.mergeOptions({
    iconRetinaUrl: markerIcon2x,
    iconUrl: markerIcon,
    shadowUrl: markerShadow,
});

window.L = L;
import './ulin-maps';
import { initSonner } from './sonner';

initSonner();

/**
 * Apply & toggle single-icon light / dark theme button.
 */
const syncThemeIcon = (isDark) => {
    document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
        const icon = btn.querySelector('[data-theme-icon]');
        if (!icon) return;

        icon.classList.toggle('fa-sun', !isDark);
        icon.classList.toggle('fa-moon', isDark);
        btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
        btn.setAttribute('title', isDark ? 'Mode Gelap (Klik untuk Mode Terang)' : 'Mode Terang (Klik untuk Mode Gelap)');
    });
};

document.addEventListener('DOMContentLoaded', () => {
    // 1. Single-icon Theme Toggle
    syncThemeIcon(document.documentElement.classList.contains('dark'));

    document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const isDark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('ulin-theme', isDark ? 'dark' : 'light');
            syncThemeIcon(isDark);
        });
    });

    // 2. Password visibility toggles (eye open / eye closed)
    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const targetId = button.getAttribute('data-password-toggle');
            const input = document.getElementById(targetId);
            if (!input) return;

            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';

            const singleIcon = button.querySelector('[data-password-icon]');
            if (singleIcon) {
                singleIcon.classList.toggle('fa-eye', !isHidden);
                singleIcon.classList.toggle('fa-eye-slash', isHidden);
            }

            const eyeOpen = button.querySelector('[data-eye-open]');
            const eyeClosed = button.querySelector('[data-eye-closed]');

            if (eyeOpen && eyeClosed) {
                eyeOpen.classList.toggle('hidden', isHidden);
                eyeClosed.classList.toggle('hidden', !isHidden);
            }
            button.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
        });
    });

    // 3. Flash toast (Sonner handles initial server flash immediately on module init)

    // 4. Desktop sidebar collapse toggle
    const sidebar = document.getElementById('panel-sidebar');
    const collapseBtn = document.getElementById('desktop-sidebar-toggle');
    if (sidebar && collapseBtn) {
        if (localStorage.getItem('ulin-sidebar-collapsed') === 'true') {
            sidebar.classList.add('is-collapsed');
        }

        collapseBtn.addEventListener('click', () => {
            const collapsed = sidebar.classList.toggle('is-collapsed');
            localStorage.setItem('ulin-sidebar-collapsed', collapsed ? 'true' : 'false');
            setTimeout(() => {
                window.dispatchEvent(new Event('resize'));
            }, 220);
        });
    }

    // 5. Unified "Peralatan Ulin" launcher + Asisten Ulin & Aksesibilitas panels
    const toolsRoot = document.getElementById('peralatan-ulin-root');
    const toolsToggle = document.getElementById('peralatan-ulin-toggle');
    const toolsMenu = document.getElementById('peralatan-ulin-menu');
    const toolsChevron = document.getElementById('peralatan-ulin-chevron');
    const openAsistenBtn = document.getElementById('peralatan-open-asisten');
    const openPanduanBtn = document.getElementById('peralatan-open-panduan');
    const openA11yBtn = document.getElementById('peralatan-open-a11y');

    const chatPanel = document.getElementById('asisten-ulin-panel');
    const chatClose = document.getElementById('asisten-ulin-close');
    const chatExpand = document.getElementById('asisten-ulin-expand');
    const chatForm = document.getElementById('asisten-ulin-form');
    const chatInput = document.getElementById('asisten-ulin-input');
    const chatMessages = document.getElementById('asisten-ulin-messages');
    const pageChatMessages = document.getElementById('asisten-page-messages');
    const pageChatForm = document.getElementById('asisten-page-form');
    const pageChatInput = document.getElementById('asisten-page-input');

    const panduanPanel = document.getElementById('panduan-ulin-panel');
    const panduanClose = document.getElementById('ulin-panduan-close');
    const panduanExpand = document.getElementById('ulin-panduan-expand');
    const panduanBody = document.getElementById('ulin-panduan-body');

    const a11yPanel = document.getElementById('ulin-a11y-panel');
    const a11yClose = document.getElementById('ulin-a11y-close');
    const a11yExpand = document.getElementById('ulin-a11y-expand');
    const a11yBody = document.getElementById('ulin-a11y-body');

    const CHAT_MODAL_CLASSES = ['w-[calc(100vw-2.5rem)]', 'sm:w-[370px]', 'max-h-[84dvh]', 'rounded-3xl', 'border'];
    const PANDUAN_MODAL_CLASSES = ['w-[calc(100vw-2.5rem)]', 'sm:w-[440px]', 'max-h-[80dvh]', 'rounded-3xl', 'border'];
    const A11Y_MODAL_CLASSES = ['w-[calc(100vw-2rem)]', 'sm:w-[24.5rem]', 'max-h-[78dvh]', 'rounded-3xl', 'border'];
    const CHAT_SLIDE_PANEL_CLASSES = ['fixed', 'inset-y-0', 'right-0', 'z-[9995]', 'w-full', 'sm:w-[490px]', 'max-w-full', 'h-dvh', 'max-h-dvh', 'rounded-none', 'border-l'];

    const setPanelSlideMode = (panel, modeAttr, bodyEl, expandBtn, mode, modalClasses, modalBodyClasses = []) => {
        if (!panel) return;
        const current = panel.getAttribute(modeAttr) || 'modal';
        if (current === mode) return;

        panel.setAttribute(modeAttr, mode);
        const icon = expandBtn?.querySelector('i');

        if (mode === 'slide') {
            panel.classList.remove(...modalClasses);
            panel.classList.add(...CHAT_SLIDE_PANEL_CLASSES, 'translate-x-full');
            requestAnimationFrame(() => panel.classList.remove('translate-x-full'));
            if (modalBodyClasses.length) bodyEl?.classList.remove(...modalBodyClasses);
            bodyEl?.classList.add('flex-1');
            expandBtn?.setAttribute('title', 'Perkecil ke tampilan ringkas');
            if (icon) icon.className = 'fa-solid fa-down-left-and-up-right-to-center text-xs';
        } else {
            panel.classList.remove(...CHAT_SLIDE_PANEL_CLASSES, 'translate-x-full');
            panel.classList.add(...modalClasses);
            bodyEl?.classList.remove('flex-1');
            if (modalBodyClasses.length) bodyEl?.classList.add(...modalBodyClasses);
            expandBtn?.setAttribute('title', 'Layar penuh (Slide kanan)');
            if (icon) icon.className = 'fa-solid fa-up-right-and-down-left-from-center text-xs';
        }
    };

    const setChatMode = (mode) => setPanelSlideMode(chatPanel, 'data-chat-mode', chatMessages, chatExpand, mode, CHAT_MODAL_CLASSES, ['min-h-[120px]', 'max-h-[40dvh]']);
    const setPanduanMode = (mode) => setPanelSlideMode(panduanPanel, 'data-panel-mode', panduanBody, panduanExpand, mode, PANDUAN_MODAL_CLASSES);
    const setA11yMode = (mode) => setPanelSlideMode(a11yPanel, 'data-panel-mode', a11yBody, a11yExpand, mode, A11Y_MODAL_CLASSES);

    const setMenuOpen = (open) => {
        toolsMenu?.classList.toggle('hidden', !open);
        toolsToggle?.setAttribute('aria-expanded', open ? 'true' : 'false');
        toolsChevron?.classList.toggle('rotate-180', open);
    };

    const quickToggle = document.getElementById('asisten-quick-toggle');
    const quickMenu = document.getElementById('asisten-quick-menu');
    const quickClose = document.getElementById('asisten-quick-close');

    const positionQuickMenu = () => {
        if (!quickMenu || !chatPanel || quickMenu.classList.contains('hidden')) return;
        const panelRect = chatPanel.getBoundingClientRect();
        const toggleRect = quickToggle?.getBoundingClientRect();
        if (panelRect.left >= 276) {
            quickMenu.style.left = '';
            quickMenu.style.right = `${Math.max(12, window.innerWidth - panelRect.left + 12)}px`;
            const bottomOffset = toggleRect ? Math.max(16, window.innerHeight - toggleRect.bottom) : 72;
            quickMenu.style.bottom = `${bottomOffset}px`;
        } else {
            quickMenu.style.left = '16px';
            quickMenu.style.right = '16px';
            const bottomOffset = toggleRect ? Math.max(64, window.innerHeight - toggleRect.top + 8) : 96;
            quickMenu.style.bottom = `${bottomOffset}px`;
        }
    };

    const setQuickMenuOpen = (open) => {
        if (!quickMenu) return;
        quickMenu.classList.toggle('hidden', !open);
        quickToggle?.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open) {
            requestAnimationFrame(positionQuickMenu);
        }
    };

    const setChatOpen = (open) => {
        chatPanel?.classList.toggle('hidden', !open);
        if (open) {
            panduanPanel?.classList.add('hidden');
            a11yPanel?.classList.add('hidden');
            setMenuOpen(false);
            window.UlinAvatar?.mount();
            window.UlinAvatar?.setOpen(true);
            chatInput?.focus();
        } else {
            setQuickMenuOpen(false);
            window.UlinAvatar?.setOpen(false);
        }
    };

    quickToggle?.addEventListener('click', (e) => {
        e.stopPropagation();
        const isHidden = quickMenu?.classList.contains('hidden');
        setQuickMenuOpen(Boolean(isHidden));
    });
    quickClose?.addEventListener('click', (e) => {
        e.stopPropagation();
        setQuickMenuOpen(false);
    });
    window.addEventListener('resize', positionQuickMenu);

    const setPanduanOpen = (open) => {
        if (open) {
            closePracticeTour({ clearStorage: true, disableAutoIfFromBoot: false });
        }
        panduanPanel?.classList.toggle('hidden', !open);
        if (open) {
            setChatOpen(false);
            a11yPanel?.classList.add('hidden');
            setMenuOpen(false);
            syncPanduanAutoToggles();
        }
    };

    const setA11yOpen = (open) => {
        a11yPanel?.classList.toggle('hidden', !open);
        if (open) {
            chatPanel?.classList.add('hidden');
            panduanPanel?.classList.add('hidden');
            setMenuOpen(false);
        }
    };

    toolsToggle?.addEventListener('click', (e) => {
        e.stopPropagation();
        const menuHidden = toolsMenu?.classList.contains('hidden');
        if (!chatPanel?.classList.contains('hidden') || !panduanPanel?.classList.contains('hidden') || !a11yPanel?.classList.contains('hidden')) {
            setChatOpen(false);
            setPanduanOpen(false);
            setA11yOpen(false);
        }
        setMenuOpen(Boolean(menuHidden));
    });

    openAsistenBtn?.addEventListener('click', (e) => {
        e.stopPropagation();
        setChatOpen(true);
    });
    openPanduanBtn?.addEventListener('click', (e) => {
        e.stopPropagation();
        setPanduanOpen(true);
    });
    openA11yBtn?.addEventListener('click', (e) => {
        e.stopPropagation();
        setA11yOpen(true);
    });
    chatClose?.addEventListener('click', (e) => {
        e.stopPropagation();
        setChatOpen(false);
    });
    panduanClose?.addEventListener('click', (e) => {
        e.stopPropagation();
        setPanduanOpen(false);
    });
    a11yClose?.addEventListener('click', (e) => {
        e.stopPropagation();
        setA11yOpen(false);
    });

    panduanExpand?.addEventListener('click', () => {
        const current = panduanPanel?.getAttribute('data-panel-mode') || 'modal';
        setPanduanMode(current === 'slide' ? 'modal' : 'slide');
    });

    chatExpand?.addEventListener('click', () => {
        const current = chatPanel?.getAttribute('data-chat-mode') || 'modal';
        setChatMode(current === 'slide' ? 'modal' : 'slide');
        setTimeout(positionQuickMenu, 220);
    });

    // Resizable Character Stage Viewport (drag up/down)
    const avatarViewport = document.querySelector('#avatar-stage .avatar-stage-viewport');
    const avatarResizeHandle = document.getElementById('avatar-resize-handle');
    if (avatarViewport && avatarResizeHandle) {
        const savedAvatarHeight = localStorage.getItem('ulin-avatar-stage-height');
        if (savedAvatarHeight) {
            const parsedH = Math.max(88, Math.min(280, parseInt(savedAvatarHeight, 10) || 136));
            avatarViewport.style.setProperty('--avatar-stage-height', `${parsedH}px`);
        }

        let startY = 0;
        let startH = 0;
        let dragging = false;

        avatarResizeHandle.addEventListener('pointerdown', (e) => {
            dragging = true;
            startY = e.clientY;
            startH = avatarViewport.getBoundingClientRect().height;
            avatarViewport.classList.add('is-resizing');
            avatarResizeHandle.setPointerCapture?.(e.pointerId);
        });

        avatarResizeHandle.addEventListener('pointermove', (e) => {
            if (!dragging) return;
            const nextH = Math.max(88, Math.min(280, Math.round(startH + (e.clientY - startY))));
            avatarViewport.style.setProperty('--avatar-stage-height', `${nextH}px`);
        });

        const stopDrag = () => {
            if (!dragging) return;
            dragging = false;
            avatarViewport.classList.remove('is-resizing');
            const finalH = Math.round(avatarViewport.getBoundingClientRect().height);
            localStorage.setItem('ulin-avatar-stage-height', String(finalH));
        };

        avatarResizeHandle.addEventListener('pointerup', stopDrag);
        avatarResizeHandle.addEventListener('pointercancel', stopDrag);

        const stepAvatarHeight = (delta) => {
            const currentH = Math.round(avatarViewport.getBoundingClientRect().height) || 136;
            const nextH = Math.max(88, Math.min(280, currentH + delta));
            avatarViewport.style.setProperty('--avatar-stage-height', `${nextH}px`);
            localStorage.setItem('ulin-avatar-stage-height', String(nextH));
        };
        document.getElementById('btn-avatar-shrink')?.addEventListener('click', () => stepAvatarHeight(-28));
        document.getElementById('btn-avatar-grow')?.addEventListener('click', () => stepAvatarHeight(28));
    }

    a11yExpand?.addEventListener('click', () => {
        const current = a11yPanel?.getAttribute('data-panel-mode') || 'modal';
        setA11yMode(current === 'slide' ? 'modal' : 'slide');
    });

    chatInput?.addEventListener('input', () => {
        if (chatInput.value.trim().length > 0) {
            setChatMode('slide');
            window.UlinAvatar?.setState('listening');
        }
    });

    document.addEventListener('click', (e) => {
        if (toolsRoot && !toolsRoot.contains(e.target)) {
            setMenuOpen(false);
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            setMenuOpen(false);
            setChatOpen(false);
            setPanduanOpen(false);
            setA11yOpen(false);
            closePracticeTour({ disableAutoIfFromBoot: true, reason: 'escaped' });
        }
    });

    // 5b. Driver.js Interactive Practice Tour ("Praktekkan Langsung" + Per-Account/Role Auto-Start)
    const panduanPref = window.ULIN_PANDUAN_PREF || {
        isAuth: false,
        scopeKey: 'guest:tamu',
        roleKey: 'tamu',
        autoEnabled: true,
        shouldAutoRunPage: false,
    };
    const PRACTICE_STORAGE_KEY = `ulin_active_practice_tour:${panduanPref.scopeKey}`;
    const PANDUAN_AUTO_LS_KEY = `ulin_panduan_auto:${panduanPref.scopeKey}`;
    try {
        sessionStorage.removeItem('ulin_active_practice_tour');
    } catch { /* ignore */ }

    if (panduanPref.isAuth) {
        try {
            localStorage.setItem(PANDUAN_AUTO_LS_KEY, panduanPref.autoEnabled ? '1' : '0');
        } catch { /* ignore */ }
    }

    let panduanAutoEnabled = (() => {
        if (panduanPref.isAuth) return Boolean(panduanPref.autoEnabled);
        try {
            const saved = localStorage.getItem(PANDUAN_AUTO_LS_KEY);
            return saved === null ? true : saved !== '0';
        } catch {
            return true;
        }
    })();

    const syncPanduanAutoToggles = () => {
        const on = Boolean(panduanAutoEnabled);
        document.querySelectorAll('[data-panduan-auto-toggle]').forEach((btn) => {
            btn.setAttribute('aria-checked', on ? 'true' : 'false');
            btn.classList.toggle('border-emerald-500/70', on);
            btn.classList.toggle('bg-emerald-50/70', on);
            btn.classList.toggle('dark:bg-emerald-500/15', on);
            const dot = btn.querySelector('[data-panduan-auto-dot]');
            const lbl = btn.querySelector('[data-panduan-auto-label]');
            if (dot) {
                dot.classList.toggle('bg-emerald-600', on);
                dot.classList.toggle('bg-ulin-muted', !on);
            }
            if (lbl) {
                lbl.textContent = on ? 'Aktif' : 'Dimatikan';
            }
        });
    };

    const persistPanduanAutoEnabled = (enabled, reason = 'toggle') => {
        panduanAutoEnabled = Boolean(enabled);
        if (window.ULIN_PANDUAN_PREF) {
            window.ULIN_PANDUAN_PREF.autoEnabled = panduanAutoEnabled;
        }
        try {
            localStorage.setItem(PANDUAN_AUTO_LS_KEY, panduanAutoEnabled ? '1' : '0');
        } catch { /* ignore */ }
        syncPanduanAutoToggles();

        if (panduanPref.isAuth) {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            fetch('/panel/api/panduan-preferences', {
                method: 'POST',
                keepalive: true,
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    auto_enabled: panduanAutoEnabled,
                    dismissed_reason: reason,
                }),
            }).catch(() => { /* ignore network errors */ });
        }
    };

    let practiceTourState = null; // { sectionId, index, steps, fromAutoBoot }
    let activeDriver = null;
    let isNavigatingPracticePage = false;

    const closePracticeTour = (arg = true) => {
        const opts = typeof arg === 'object' && arg !== null ? arg : { clearStorage: arg };
        const clearStorage = opts.clearStorage !== false;
        const wasFromAutoBoot = Boolean(practiceTourState?.fromAutoBoot);

        if (clearStorage) {
            sessionStorage.removeItem(PRACTICE_STORAGE_KEY);
            practiceTourState = null;
        }
        if (activeDriver) {
            const inst = activeDriver;
            activeDriver = null;
            if (inst.isActive()) inst.destroy('programmatic');
        }
        if (opts.disableAutoIfFromBoot && wasFromAutoBoot) {
            persistPanduanAutoEnabled(false, opts.reason || 'skipped');
            window.ulinToast?.('Panduan otomatis dilewati. Aktifkan lagi kapan saja di Peralatan ULin → Panduan Penggunaan.');
        }
    };

    const skipAutoPanduan = (reason = 'skipped') => {
        persistPanduanAutoEnabled(false, reason);
        closePracticeTour({ clearStorage: true, disableAutoIfFromBoot: false });
        window.ulinToast?.('Panduan otomatis dilewati & dimatikan untuk akun ini. Aktifkan lagi kapan saja di Peralatan ULin → Panduan Penggunaan.');
    };

    const revealHiddenWizardPaneFor = (el) => {
        if (!(el instanceof HTMLElement)) return;
        const laporkanPane = el.closest('[data-laporkan-step-panel]');
        if (laporkanPane?.classList.contains('hidden')) {
            const stepNum = laporkanPane.getAttribute('data-laporkan-step-panel');
            document.querySelector(`[data-laporkan-step-btn="${stepNum}"]`)?.click();
        }
        const pengajuanPane = el.closest('[data-pengajuan-pane]');
        if (pengajuanPane?.classList.contains('hidden')) {
            const stepNum = pengajuanPane.getAttribute('data-pengajuan-pane');
            document.querySelector(`[data-pengajuan-step="${stepNum}"]`)?.click();
        }
        const detailPane = el.closest('[data-detail-pane]');
        if (detailPane?.classList.contains('hidden')) {
            const tabKey = detailPane.getAttribute('data-detail-pane');
            document.querySelector(`[data-detail-tab="${tabKey}"]`)?.click();
        }
    };

    const resolvePracticeElement = (step) => {
        if (!step?.selector) return undefined;
        const selectors = String(step.selector).split(',').map((s) => s.trim()).filter(Boolean);

        const toHighlightTarget = (raw) => {
            let target = raw;
            if (target.tagName === 'SELECT') {
                const ssWrap = target.closest('.ulin-searchable-select');
                if (ssWrap instanceof HTMLElement) target = ssWrap;
            } else if (target.tagName === 'INPUT' && target.getAttribute('type') === 'radio') {
                const labelCard = target.closest('label');
                if (labelCard instanceof HTMLElement) target = labelCard;
            }
            return target;
        };

        // Pass 1: prefer already-visible element
        for (const sel of selectors) {
            for (const raw of document.querySelectorAll(sel)) {
                if (!(raw instanceof HTMLElement)) continue;
                const target = toHighlightTarget(raw);
                const rect = target.getBoundingClientRect();
                if (rect.width > 0 && rect.height > 0) {
                    return target;
                }
            }
        }

        // Pass 2: reveal hidden wizard pane for matching element
        for (const sel of selectors) {
            for (const raw of document.querySelectorAll(sel)) {
                if (!(raw instanceof HTMLElement)) continue;
                revealHiddenWizardPaneFor(raw);
                const target = toHighlightTarget(raw);
                const rect = target.getBoundingClientRect();
                if (rect.width > 0 && rect.height > 0) {
                    return target;
                }
            }
        }
        return undefined;
    };

    const createSamplePracticeImageFile = (filename, caption) => {
        try {
            const canvas = document.createElement('canvas');
            canvas.width = 480;
            canvas.height = 280;
            const ctx = canvas.getContext('2d');
            if (ctx) {
                ctx.fillStyle = '#2E1E16';
                ctx.fillRect(0, 0, canvas.width, canvas.height);
                ctx.fillStyle = '#9E5A28';
                ctx.fillRect(24, 24, canvas.width - 48, 44);
                ctx.fillStyle = '#FAF6F0';
                ctx.font = 'bold 16px sans-serif';
                ctx.fillText('CONTOH PRAKTEK DOKUMEN ULIN', 38, 52);
                ctx.fillStyle = '#D4AD7A';
                ctx.font = 'bold 15px sans-serif';
                ctx.fillText(String(caption || 'Kota Samarinda · Kalimantan Timur').slice(0, 44), 28, 128);
                ctx.fillStyle = '#E4D9CE';
                ctx.font = '13px sans-serif';
                ctx.fillText('Dokumen simulasi otomatis untuk latihan penggunaan sistem.', 28, 162);
                ctx.fillText('Dapat diganti dengan foto/PDF asli kapan saja.', 28, 186);
                ctx.strokeStyle = '#D4AD7A';
                ctx.lineWidth = 2;
                ctx.strokeRect(16, 16, canvas.width - 32, canvas.height - 32);
            }
            const dataUrl = canvas.toDataURL('image/png');
            const bin = atob(dataUrl.split(',')[1] || '');
            const bytes = new Uint8Array(bin.length);
            for (let i = 0; i < bin.length; i++) bytes[i] = bin.charCodeAt(i);
            return new File([bytes], filename || 'contoh-praktek-ulin.png', { type: 'image/png' });
        } catch {
            return null;
        }
    };

    const applyPracticeSampleData = (step) => {
        const sample = step?.sample;
        if (!sample || typeof sample !== 'object') return;

        if (Array.isArray(sample.checks)) {
            sample.checks.forEach((chk) => {
                const el = chk?.sel ? document.querySelector(chk.sel) : null;
                if (el instanceof HTMLInputElement) {
                    el.checked = Boolean(chk.checked);
                    el.dispatchEvent(new Event('change', { bubbles: true }));
                }
            });
        }

        if (Array.isArray(sample.fields)) {
            sample.fields.forEach((item) => {
                const el = item?.sel ? document.querySelector(item.sel) : null;
                if (!(el instanceof HTMLInputElement || el instanceof HTMLTextAreaElement || el instanceof HTMLSelectElement)) return;
                if (item.onlyIfEmpty && String(el.value || '').trim() !== '') return;
                el.value = String(item.val ?? '');
                el.dispatchEvent(new Event('input', { bubbles: true }));
                el.dispatchEvent(new Event('change', { bubbles: true }));
            });
        }

        if (Array.isArray(sample.textUpdates)) {
            sample.textUpdates.forEach((upd) => {
                const el = upd?.sel ? document.querySelector(upd.sel) : null;
                if (el && upd.text !== undefined) {
                    el.textContent = String(upd.text);
                }
            });
        }

        if (sample.sampleFile?.sel) {
            const fileInput = document.querySelector(sample.sampleFile.sel);
            if (fileInput instanceof HTMLInputElement && fileInput.type === 'file' && (!fileInput.files || fileInput.files.length === 0)) {
                const fileObj = createSamplePracticeImageFile(sample.sampleFile.filename, sample.sampleFile.caption);
                if (fileObj && typeof DataTransfer !== 'undefined') {
                    const dt = new DataTransfer();
                    dt.items.add(fileObj);
                    fileInput.files = dt.files;
                    fileInput.dispatchEvent(new Event('change', { bubbles: true }));
                }
            }
        }
    };

    const preparePracticeContext = (step) => {
        setPanduanOpen(false);
        if (!step) return { redirected: false, waitMs: 0 };

        if (step.trigger === 'focus_laporkan_btn') {
            const triggerBtn = document.querySelector('[data-open-laporkan-modal]');
            if (!triggerBtn) {
                isNavigatingPracticePage = true;
                sessionStorage.setItem(PRACTICE_STORAGE_KEY, JSON.stringify(practiceTourState));
                window.location.href = step.url || '/';
                return { redirected: true, waitMs: 0 };
            }
            const drawer = document.getElementById('public-laporkan-modal');
            if (drawer && !drawer.classList.contains('translate-x-full')) {
                document.getElementById('public-laporkan-close')?.click();
                return { redirected: false, waitMs: 220 };
            }
            return { redirected: false, waitMs: 60 };
        }

        if (step.trigger === 'open_laporkan') {
            const triggerBtn = document.querySelector('[data-open-laporkan-modal]');
            if (!triggerBtn) {
                isNavigatingPracticePage = true;
                sessionStorage.setItem(PRACTICE_STORAGE_KEY, JSON.stringify(practiceTourState));
                window.location.href = step.url || '/';
                return { redirected: true, waitMs: 0 };
            }
            const drawer = document.getElementById('public-laporkan-modal');
            if (drawer && drawer.classList.contains('translate-x-full')) {
                triggerBtn.click();
                return { redirected: false, waitMs: 260 };
            }
            return { redirected: false, waitMs: 60 };
        }

        const ensureRouteMatch = (targetUrlString) => {
            if (!targetUrlString) return false;
            try {
                const targetUrl = new URL(targetUrlString, window.location.origin);
                const defaultTabForPath = {
                    '/panel/verifikasi-triase': 'semua',
                    '/panel/tindak-lanjut': 'tugas',
                    '/panel/pengaturan': 'tampilan',
                };
                const targetTab = targetUrl.searchParams.get('tab') || defaultTabForPath[targetUrl.pathname] || '';
                const currentTab = new URLSearchParams(window.location.search).get('tab') || defaultTabForPath[window.location.pathname] || '';
                const samePath = targetUrl.pathname === window.location.pathname;
                const sameTab = targetTab === currentTab;
                if (!samePath || !sameTab) {
                    isNavigatingPracticePage = true;
                    sessionStorage.setItem(PRACTICE_STORAGE_KEY, JSON.stringify(practiceTourState));
                    window.location.href = targetUrl.toString();
                    return true;
                }
            } catch { /* stay on current page */ }
            return false;
        };

        if (step.trigger === 'open_persetujuan_drawer') {
            if (ensureRouteMatch(step.url)) {
                return { redirected: true, waitMs: 0 };
            }
            const inspDrawer = document.getElementById('ulin-inspection-drawer');
            const firstRow = document.querySelector('[data-ticket-row]:not(.ulin-pg-hidden)');
            if (inspDrawer && inspDrawer.classList.contains('translate-x-full') && firstRow instanceof HTMLElement) {
                firstRow.click();
                return { redirected: false, waitMs: 420 };
            }
            return { redirected: false, waitMs: 80 };
        }

        if (step.trigger === 'open_audit_drawer') {
            if (ensureRouteMatch(step.url)) {
                return { redirected: true, waitMs: 0 };
            }
            const auditDrawer = document.getElementById('audit-detail-modal');
            const firstAuditBtn = document.querySelector('[data-audit-detail]');
            if (auditDrawer && auditDrawer.classList.contains('translate-x-full') && firstAuditBtn instanceof HTMLElement) {
                firstAuditBtn.click();
                return { redirected: false, waitMs: 280 };
            }
            return { redirected: false, waitMs: 80 };
        }

        if (step.trigger === 'open_first_pelacakan') {
            if (!/^\/panel\/pelacakan\/[^/]+/.test(window.location.pathname)) {
                if (window.location.pathname !== '/panel/pelacakan' && step.url) {
                    isNavigatingPracticePage = true;
                    sessionStorage.setItem(PRACTICE_STORAGE_KEY, JSON.stringify(practiceTourState));
                    window.location.href = step.url;
                    return { redirected: true, waitMs: 0 };
                }
                const firstDetailLink = document.querySelector('[data-ulin-list="pelacakan-grid"] a[href*="/pelacakan/"], a[href*="/pelacakan/"]');
                if (firstDetailLink instanceof HTMLAnchorElement && firstDetailLink.href) {
                    isNavigatingPracticePage = true;
                    sessionStorage.setItem(PRACTICE_STORAGE_KEY, JSON.stringify(practiceTourState));
                    window.location.href = firstDetailLink.href;
                    return { redirected: true, waitMs: 0 };
                }
            }
            if (step.detailTab) {
                document.querySelector(`[data-detail-tab="${step.detailTab}"]`)?.click();
                return { redirected: false, waitMs: 120 };
            }
            return { redirected: false, waitMs: 80 };
        }

        if (step.trigger === 'open_asisten') {
            const wasClosed = chatPanel?.classList.contains('hidden');
            setChatOpen(true);
            return { redirected: false, waitMs: wasClosed ? 220 : 60 };
        }

        if (step.trigger === 'open_a11y') {
            const wasClosed = a11yPanel?.classList.contains('hidden');
            setA11yOpen(true);
            return { redirected: false, waitMs: wasClosed ? 220 : 60 };
        }

        if (step.trigger === 'navigate' && step.url) {
            if (ensureRouteMatch(step.url)) {
                return { redirected: true, waitMs: 0 };
            }
            const inspDrawer = document.getElementById('ulin-inspection-drawer');
            if (inspDrawer && !inspDrawer.classList.contains('translate-x-full')) {
                document.getElementById('drawer-close-btn')?.click();
                return { redirected: false, waitMs: 220 };
            }
            const auditDrawer = document.getElementById('audit-detail-modal');
            if (auditDrawer && !auditDrawer.classList.contains('translate-x-full')) {
                document.getElementById('audit-modal-close')?.click();
                return { redirected: false, waitMs: 220 };
            }
        }

        return { redirected: false, waitMs: 60 };
    };

    const goToDriverStep = (targetIdx) => {
        if (!practiceTourState) return;
        const { steps } = practiceTourState;
        if (targetIdx < 0) return;

        if (targetIdx >= steps.length) {
            const completedAuto = Boolean(practiceTourState?.fromAutoBoot);
            if (completedAuto) {
                persistPanduanAutoEnabled(false, 'completed');
                window.ulinToast?.('Bagus! Semua panduan praktek peran Anda selesai dicoba. Aktifkan kembali kapan saja di Peralatan ULin → Panduan Penggunaan.');
            } else {
                window.ulinToast?.('Bagus! Semua langkah panduan pada bagian ini selesai dicoba.');
            }
            closePracticeTour({ clearStorage: true, disableAutoIfFromBoot: false });
            return;
        }

        practiceTourState.index = targetIdx;
        sessionStorage.setItem(PRACTICE_STORAGE_KEY, JSON.stringify(practiceTourState));

        const step = steps[targetIdx];
        const ctx = preparePracticeContext(step);
        if (ctx.redirected) return;

        setTimeout(() => {
            if (!practiceTourState) return;
            applyPracticeSampleData(step);
            const resolvedEl = resolvePracticeElement(step);
            if (!activeDriver) {
                activeDriver = buildDriverInstance(steps);
            }
            if (activeDriver.isActive()) {
                activeDriver.moveTo(targetIdx);
            } else {
                activeDriver.drive(targetIdx);
            }
            if (resolvedEl) {
                setTimeout(() => activeDriver?.refresh(), 160);
            }
        }, ctx.waitMs);
    };

    const buildDriverInstance = (steps) => {
        const driverSteps = steps.map((st, idx) => ({
            element: () => resolvePracticeElement(st),
            popover: {
                title: st.title || `Langkah ${idx + 1}`,
                description: st.hint || '',
                side: st.trigger === 'open_laporkan' || st.trigger === 'open_asisten' ? 'left' : 'bottom',
                align: 'start',
            },
            data: {
                badge: st.badge || `Mode Praktek · Langkah ${idx + 1}/${steps.length}`,
            },
        }));

        return driver({
            steps: driverSteps,
            animate: true,
            allowClose: true,
            allowPageInteraction: true,
            disableActiveInteraction: false,
            overlayColor: '#120C09',
            overlayOpacity: 0.45,
            stagePadding: 8,
            stageRadius: 12,
            popoverOffset: 14,
            popoverClass: 'ulin-driver-popover',
            showProgress: true,
            progressText: '{{current}} dari {{total}}',
            prevBtnText: '← Sebelumnya',
            nextBtnText: 'Selesai & Lanjut →',
            doneBtnText: 'Selesai Praktek ✓',
            closeBtnLabel: 'Tutup mode praktek',
            onPopoverRender: (popover, opts) => {
                const idx = opts.state?.activeIndex ?? 0;
                const badgeText = steps[idx]?.badge || `Mode Praktek · Langkah ${idx + 1}/${steps.length}`;
                let badgeEl = popover.wrapper.querySelector('.ulin-driver-badge');
                if (!badgeEl) {
                    badgeEl = document.createElement('div');
                    badgeEl.className = 'ulin-driver-badge';
                    popover.title.parentNode?.insertBefore(badgeEl, popover.title);
                }
                badgeEl.textContent = badgeText;

                const footerBtns = popover.footerButtons;
                if (footerBtns && !footerBtns.querySelector('[data-ulin-driver-skip]')) {
                    const skipBtn = document.createElement('button');
                    skipBtn.type = 'button';
                    skipBtn.setAttribute('data-ulin-driver-skip', '1');
                    skipBtn.className = 'driver-popover-close-btn ulin-driver-skip-btn';
                    skipBtn.textContent = 'Lewati';
                    skipBtn.title = 'Lewati dan matikan panduan otomatis';
                    const prevBtnEl = footerBtns.querySelector('.driver-popover-prev-btn');
                    if (prevBtnEl) {
                        footerBtns.insertBefore(skipBtn, prevBtnEl);
                    } else {
                        footerBtns.prepend(skipBtn);
                    }
                }
            },
            onNextClick: (_el, _step, opts) => {
                const idx = opts.state?.activeIndex ?? practiceTourState?.index ?? 0;
                const current = steps[idx];
                if (current?.key) window.ulinMarkPanduanStep?.(current.key, true);
                goToDriverStep(idx + 1);
            },
            onPrevClick: (_el, _step, opts) => {
                const idx = opts.state?.activeIndex ?? practiceTourState?.index ?? 0;
                if (idx > 0) goToDriverStep(idx - 1);
            },
            onDoneClick: (_el, _step, opts) => {
                const idx = opts.state?.activeIndex ?? practiceTourState?.index ?? 0;
                const current = steps[idx];
                if (current?.key) window.ulinMarkPanduanStep?.(current.key, true);
                goToDriverStep(steps.length);
            },
            onDestroyed: (_el, _step, opts) => {
                if (isNavigatingPracticePage) return;
                const reason = opts?.reason;
                const wasFromAutoBoot = Boolean(practiceTourState?.fromAutoBoot);
                sessionStorage.removeItem(PRACTICE_STORAGE_KEY);
                practiceTourState = null;
                activeDriver = null;
                if (wasFromAutoBoot && (reason === 'close' || reason === 'overlay' || reason === 'escape')) {
                    persistPanduanAutoEnabled(false, reason === 'close' ? 'skipped' : reason);
                    window.ulinToast?.('Panduan otomatis dilewati & dimatikan untuk akun ini. Aktifkan lagi kapan saja di Peralatan ULin → Panduan Penggunaan.');
                }
            },
        });
    };

    window.ulinStartPractice = (sectionId, stepIndex, steps, opts = {}) => {
        if (!Array.isArray(steps) || !steps.length) return;
        closePracticeTour({ clearStorage: true, disableAutoIfFromBoot: false });
        const startIdx = Math.max(0, Math.min(steps.length - 1, Number(stepIndex) || 0));
        practiceTourState = {
            sectionId,
            index: startIdx,
            steps,
            fromAutoBoot: Boolean(opts?.fromAutoBoot),
        };
        goToDriverStep(startIdx);
    };

    const getFullRoleTourSteps = () => {
        const scriptEl = document.getElementById('ulin-role-full-tour-data');
        if (!scriptEl) return [];
        try {
            const parsed = JSON.parse(scriptEl.textContent || '[]');
            return Array.isArray(parsed) ? parsed : [];
        } catch {
            return [];
        }
    };

    window.ulinStartAllRolePractice = (fromAutoBoot = false) => {
        const steps = getFullRoleTourSteps();
        if (!steps.length) return;
        window.ulinStartPractice('all_role', 0, steps, { fromAutoBoot });
    };

    document.querySelectorAll('[data-panduan-start-all]').forEach((btn) => {
        btn.addEventListener('click', () => window.ulinStartAllRolePractice(false));
    });

    document.querySelectorAll('[data-panduan-auto-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const next = !panduanAutoEnabled;
            persistPanduanAutoEnabled(next, next ? 'enabled' : 'disabled_menu');
            if (!next && practiceTourState?.fromAutoBoot) {
                closePracticeTour({ clearStorage: true, disableAutoIfFromBoot: false });
            }
            window.ulinToast?.(
                next
                    ? 'Panduan praktek otomatis diaktifkan kembali untuk akun & peran Anda.'
                    : 'Panduan praktek otomatis dimatikan. Anda masih bisa memulainya manual dari Peralatan ULin.'
            );
        });
    });

    syncPanduanAutoToggles();

    const bootPanduanPracticeOnLoad = () => {
        let resumed = false;
        try {
            const resumePractice = sessionStorage.getItem(PRACTICE_STORAGE_KEY);
            if (resumePractice) {
                const parsed = JSON.parse(resumePractice);
                if (parsed && Array.isArray(parsed.steps) && parsed.steps.length) {
                    resumed = true;
                    practiceTourState = parsed;
                    setTimeout(() => goToDriverStep(Number(parsed.index) || 0), 320);
                }
            }
        } catch {
            sessionStorage.removeItem(PRACTICE_STORAGE_KEY);
        }

        if (!resumed && panduanPref.shouldAutoRunPage && panduanAutoEnabled) {
            setTimeout(() => {
                if (!practiceTourState && panduanAutoEnabled) {
                    window.ulinStartAllRolePractice(true);
                }
            }, 380);
        }
    };

    const pageReadyEl = document.getElementById('ulin-page-ready');
    if (pageReadyEl && pageReadyEl.classList.contains('hidden')) {
        window.addEventListener('ulin:page-ready', bootPanduanPracticeOnLoad, { once: true });
    } else {
        bootPanduanPracticeOnLoad();
    }

    const chatAccountScope = (window.ULIN_ACCOUNT_SCOPE && String(window.ULIN_ACCOUNT_SCOPE).trim()) || 'guest';
    const CHAT_STORAGE_KEY = `ulin_chat_session:${chatAccountScope}`;
    const CHAT_RESUME_KEY = `ulin_asisten_resume:${chatAccountScope}`;
    try {
        sessionStorage.removeItem('ulin_asisten_resume');
    } catch { /* ignore */ }

    const chatHistory = [];
    const chatSessionTurns = [];
    let chatUserHasSentLocally = false;

    const persistLocalChatSession = () => {
        try {
            localStorage.setItem(CHAT_STORAGE_KEY, JSON.stringify(chatSessionTurns.slice(-40)));
        } catch {
            // ignore storage errors
        }
    };

    const renderSessionGreeting = (greetingText) => {
        [chatMessages, pageChatMessages].filter(Boolean).forEach((box) => {
            const msgText = greetingText || box.getAttribute('data-default-greeting') || 'Halo! Saya Sari yang akan memandu Anda.';
            box.innerHTML = '';
            const wrap = document.createElement('div');
            wrap.className = 'flex items-start gap-2.5';
            const bubble = document.createElement('div');
            bubble.className = 'max-w-[85%] rounded-2xl rounded-tl-sm bg-ulin-card border border-ulin-border px-3.5 py-2.5 text-ulin-espresso shadow-xs';
            const p = document.createElement('p');
            p.className = 'leading-relaxed';
            p.textContent = msgText;
            bubble.appendChild(p);
            wrap.appendChild(bubble);
            box.appendChild(wrap);
        });
    };

    const replayStoredTurns = (turns, greetingText) => {
        chatHistory.length = 0;
        chatSessionTurns.length = 0;
        renderSessionGreeting(greetingText);
        if (!Array.isArray(turns)) return;
        turns.forEach((turn) => {
            if (!turn?.content) return;
            const isUser = turn.role === 'user';
            const handle = appendChatMessage(turn.content, isUser);
            if (!isUser && handle) {
                handle.setPreviews?.(turn.previews || []);
                handle.setItems?.(turn.items || []);
                handle.setLinks?.(turn.links || []);
                handle.setActions?.(turn.actions || []);
            }
            chatHistory.push({ role: isUser ? 'user' : 'assistant', content: String(turn.content) });
            chatSessionTurns.push({
                role: isUser ? 'user' : 'assistant',
                content: String(turn.content),
                items: turn.items || [],
                links: turn.links || [],
                actions: turn.actions || [],
                previews: turn.previews || [],
            });
        });
        if (chatHistory.length > 10) chatHistory.splice(0, chatHistory.length - 10);
        persistLocalChatSession();
    };

    const escapeChatHtml = (str) =>
        String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');

    const isSafeChatUrl = (url) => {
        const clean = String(url ?? '').trim();
        if (!clean || /^javascript:/i.test(clean) || /^data:/i.test(clean) || /^vbscript:/i.test(clean)) {
            return false;
        }
        return /^(\/|https?:\/\/|#|blob:)/i.test(clean);
    };

    const ensureUniversalDocPreview = () => {
        if (typeof window.openUlinDocPreview === 'function') return window.openUlinDocPreview;

        window.openUlinDocPreview = (url, nameOrType, explicitKind = '') => {
            let backdrop = document.getElementById('ulin-chat-doc-backdrop');
            let modal = document.getElementById('ulin-chat-doc-modal');
            if (!modal) {
                backdrop = document.createElement('div');
                backdrop.id = 'ulin-chat-doc-backdrop';
                backdrop.className = 'hidden fixed inset-0 z-[10010] bg-slate-900/55 backdrop-blur-[1px]';

                modal = document.createElement('aside');
                modal.id = 'ulin-chat-doc-modal';
                modal.className = 'hidden fixed inset-y-0 right-0 z-[10015] w-full sm:w-[540px] max-w-full bg-ulin-card border-l border-ulin-border shadow-2xl flex flex-col';
                modal.innerHTML = `
                    <div class="flex items-center justify-between gap-3 px-5 py-3.5 border-b border-ulin-border bg-ulin-cream/80">
                        <div class="min-w-0">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-ulin-amber">Pratinjau Dokumen</p>
                            <h3 id="ulin-chat-doc-title" class="truncate text-sm font-bold text-ulin-espresso">Pratinjau</h3>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <a id="ulin-chat-doc-dl" href="#" target="_blank" class="rounded-lg border border-ulin-border bg-ulin-card px-3 py-1.5 text-xs font-semibold text-ulin-espresso hover:bg-ulin-sand/70">
                                <i class="fa-solid fa-download mr-1"></i> Unduh
                            </a>
                            <button type="button" id="ulin-chat-doc-close" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-ulin-border bg-ulin-card text-ulin-muted hover:bg-ulin-sand/70 cursor-pointer" aria-label="Tutup pratinjau">
                                <i class="fa-solid fa-xmark text-sm"></i>
                            </button>
                        </div>
                    </div>
                    <div id="ulin-chat-doc-body" class="flex-1 overflow-y-auto flex flex-col items-center justify-center bg-ulin-cream/80 p-4"></div>
                `;
                document.body.appendChild(backdrop);
                document.body.appendChild(modal);

                const closeSelf = () => {
                    modal.classList.add('hidden');
                    backdrop.classList.add('hidden');
                };
                modal.querySelector('#ulin-chat-doc-close')?.addEventListener('click', closeSelf);
                backdrop.addEventListener('click', closeSelf);
            }

            const titleEl = modal.querySelector('#ulin-chat-doc-title');
            const dlEl = modal.querySelector('#ulin-chat-doc-dl');
            const bodyEl = modal.querySelector('#ulin-chat-doc-body');
            const label = nameOrType || 'Pratinjau Dokumen';
            if (titleEl) titleEl.textContent = label;
            if (dlEl) dlEl.href = url;
            if (bodyEl) {
                bodyEl.innerHTML = '';
                const lower = `${label} ${url} ${explicitKind}`.toLowerCase();
                if (/\.(jpg|jpeg|png|webp|gif|svg)(\?|$)/.test(lower) || explicitKind === 'image') {
                    const img = document.createElement('img');
                    img.src = url;
                    img.alt = label;
                    img.className = 'max-h-[82vh] max-w-full rounded-lg object-contain';
                    bodyEl.appendChild(img);
                } else {
                    const frame = document.createElement('iframe');
                    frame.src = url;
                    frame.title = label;
                    frame.className = 'h-full min-h-[75vh] w-full rounded-lg border border-ulin-border bg-ulin-card';
                    bodyEl.appendChild(frame);
                }
            }
            backdrop?.classList.remove('hidden');
            modal?.classList.remove('hidden');
        };
        return window.openUlinDocPreview;
    };

    const sanitizeChatHtmlFragment = (rawHtml) => {
        const str = String(rawHtml ?? '');
        if (typeof DOMParser === 'undefined') {
            return escapeChatHtml(str);
        }
        const doc = new DOMParser().parseFromString(`<div>${str}</div>`, 'text/html');
        const root = doc.body?.firstElementChild;
        if (!root) return escapeChatHtml(str);

        const ALLOWED_TAGS = new Set([
            'div', 'p', 'br', 'hr', 'strong', 'b', 'em', 'i', 'u', 's', 'del',
            'small', 'mark', 'code', 'pre', 'h1', 'h2', 'h3', 'h4',
            'ul', 'ol', 'li', 'blockquote', 'table', 'thead', 'tbody', 'tr', 'th', 'td',
            'a', 'span',
        ]);
        const BLOCK_STRIP_TAGS = new Set(['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'textarea', 'select', 'button', 'svg', 'math']);

        const cleanNode = (node) => {
            if (node.nodeType === Node.TEXT_NODE) {
                return doc.createTextNode(node.textContent || '');
            }
            if (node.nodeType !== Node.ELEMENT_NODE) {
                return null;
            }
            const tag = node.tagName.toLowerCase();
            if (BLOCK_STRIP_TAGS.has(tag)) {
                return null;
            }
            if (!ALLOWED_TAGS.has(tag)) {
                const frag = doc.createDocumentFragment();
                Array.from(node.childNodes).forEach((child) => {
                    const cleanedChild = cleanNode(child);
                    if (cleanedChild) frag.appendChild(cleanedChild);
                });
                return frag;
            }

            const el = doc.createElement(tag);
            const cls = node.getAttribute('class') || '';
            if (cls && /^[a-zA-Z0-9\s\-:/_.\[\]]+$/.test(cls)) {
                el.setAttribute('class', cls);
            }

            if (tag === 'a') {
                const href = node.getAttribute('href') || '';
                if (isSafeChatUrl(href)) {
                    el.setAttribute('href', href);
                    if (href.startsWith('/')) {
                        el.setAttribute('data-chat-inline-link', '1');
                        el.setAttribute('data-link-label', (node.textContent || '').trim() || 'Halaman Tujuan');
                    } else {
                        el.setAttribute('target', '_blank');
                        el.setAttribute('rel', 'noopener noreferrer');
                    }
                    if (!el.getAttribute('class')) {
                        el.setAttribute('class', 'inline-flex items-center gap-1 font-semibold text-ulin-amber underline underline-offset-2 hover:text-ulin-amber-hover');
                    }
                }
            } else if (tag === 'table' && !el.getAttribute('class')) {
                el.setAttribute('class', 'w-full text-[11px] border-collapse my-1.5 rounded-xl border border-ulin-border overflow-hidden');
            } else if (tag === 'th' && !el.getAttribute('class')) {
                el.setAttribute('class', 'px-2.5 py-1.5 font-bold text-ulin-espresso bg-ulin-sand/85 border-b border-ulin-border text-left');
            } else if (tag === 'td' && !el.getAttribute('class')) {
                el.setAttribute('class', 'px-2.5 py-1.5 text-ulin-espresso/90 border-b border-ulin-border/50 align-top');
            } else if (tag === 'ul' && !el.getAttribute('class')) {
                el.setAttribute('class', 'list-disc pl-4 space-y-0.5 my-1');
            } else if (tag === 'ol' && !el.getAttribute('class')) {
                el.setAttribute('class', 'list-decimal pl-4 space-y-0.5 my-1');
            } else if (tag === 'blockquote' && !el.getAttribute('class')) {
                el.setAttribute('class', 'my-1.5 border-l-2 border-ulin-amber pl-3 text-[11px] text-ulin-muted italic space-y-0.5');
            } else if (tag === 'strong' || tag === 'b') {
                if (!el.getAttribute('class')) el.setAttribute('class', 'font-bold text-ulin-espresso');
            } else if (tag === 'code' && !el.getAttribute('class')) {
                el.setAttribute('class', 'rounded bg-ulin-sand px-1.5 py-0.5 font-mono text-[11px] text-ulin-espresso');
            }

            Array.from(node.childNodes).forEach((child) => {
                const cleanedChild = cleanNode(child);
                if (cleanedChild) el.appendChild(cleanedChild);
            });
            return el;
        };

        const outWrap = doc.createElement('div');
        Array.from(root.childNodes).forEach((child) => {
            const cleanedChild = cleanNode(child);
            if (cleanedChild) outWrap.appendChild(cleanedChild);
        });
        return outWrap.innerHTML;
    };

    const renderChatMarkdown = (md) => {
        const raw = String(md ?? '')
            // Strip complete or in-flight interactive UI directive blocks so raw JSON never flickers during SSE streaming
            .replace(/```ulin-ui[\s\S]*?(?:```|$)/gi, '');

        const blocks = [];
        const stashBlock = (htmlStr) => {
            const idx = blocks.length;
            blocks.push(htmlStr);
            return `@@ULIN_BLOCK_${idx}@@`;
        };

        let workText = raw.replace(/```([a-zA-Z0-9_-]*)\n?([\s\S]*?)```/g, (_, lang, code) => {
            const trimmedCode = code.trim();
            const langLabel = (lang || 'teks').toUpperCase();
            return stashBlock(
                `<div class="my-1.5 rounded-xl border border-ulin-border bg-ulin-cream/85 overflow-hidden">`
                + `<div class="flex items-center justify-between px-2.5 py-1 border-b border-ulin-border/70 bg-ulin-sand/70 text-[10px] font-bold text-ulin-muted">`
                + `<span>${escapeChatHtml(langLabel)}</span>`
                + `<button type="button" data-code-copy="1" data-copy-payload="${escapeChatHtml(trimmedCode)}" class="inline-flex items-center gap-1 hover:text-ulin-amber cursor-pointer"><i class="fa-regular fa-copy"></i> Salin</button>`
                + `</div>`
                + `<pre class="overflow-x-auto p-2.5 font-mono text-[11px] text-ulin-espresso leading-snug"><code>${escapeChatHtml(trimmedCode)}</code></pre>`
                + `</div>`
            );
        });

        // Stash safe multi-line HTML container blocks (<table..>...</table>, <ul..>...</ul>, <ol..>...</ol>, <div..>...</div>, <p..>...</p>, <blockquote..>...</blockquote>)
        workText = workText.replace(
            /(?:^|\n)[ \t]*(<(table|ul|ol|div|blockquote|pre|h[1-4]|p)(?:\s[^>]*)?>[\s\S]*?<\/\2>)(?=[ \t]*(?:\n|$))/gi,
            (_, htmlBlock) => `\n${stashBlock(`<div class="space-y-1">${sanitizeChatHtmlFragment(htmlBlock)}</div>`)}\n`
        );

        const withCodePlaceholders = workText;

        const inlineFormat = (line) => {
            const inlineTokens = [];
            const stashInline = (htmlStr) => {
                const idx = inlineTokens.length;
                inlineTokens.push(htmlStr);
                return `@@ULIN_INL_${idx}@@`;
            };

            let work = String(line ?? '')
                // Normalize explicit <br> / <br/> / escaped &lt;br&gt; into real line breaks
                .replace(/(?:<br\s*\/?>|&lt;br\s*\/?&gt;)/gi, () => stashInline('<br>'))
                // Support safe inline <a> links written directly in HTML
                .replace(/<a\b[^>]*href=(["'])([^"']+)\1[^>]*>([\s\S]*?)<\/a>/gi, (_, _q, href, label) => {
                    if (!isSafeChatUrl(href)) return escapeChatHtml(label);
                    const safeUrl = escapeChatHtml(href);
                    const safeLabel = escapeChatHtml(label.replace(/<[^>]+>/g, ''));
                    return stashInline(
                        `<a href="${safeUrl}" data-chat-inline-link="1" data-link-label="${safeLabel}" class="inline-flex items-center gap-1 font-semibold text-ulin-amber underline underline-offset-2 hover:text-ulin-amber-hover">${safeLabel}<i class="fa-solid fa-arrow-up-right-from-square text-[9px]"></i></a>`
                    );
                })
                // Stash safe inline semantic tags (<strong>, <b>, <em>, <i>, <u>, <s>, <del>, <small>, <mark>, <code>, <span>)
                .replace(/<span(?:\s+class=(["'])([a-zA-Z0-9\s\-:/_.\[\]]+)\1)?[^>]*>/gi, (_, _q, cls) =>
                    stashInline(cls ? `<span class="${escapeChatHtml(cls)}">` : '<span>')
                )
                .replace(/<\/span>/gi, () => stashInline('</span>'))
                .replace(/<(strong|b|em|i|u|s|del|small|mark|code)\b[^>]*>/gi, (_, tag) => {
                    const t = tag.toLowerCase();
                    if (t === 'strong' || t === 'b') return stashInline(`<${t} class="font-bold text-ulin-espresso">`);
                    if (t === 'code') return stashInline('<code class="rounded bg-ulin-sand px-1.5 py-0.5 font-mono text-[11px] text-ulin-espresso">');
                    return stashInline(`<${t}>`);
                })
                .replace(/<\/(strong|b|em|i|u|s|del|small|mark|code)>/gi, (_, tag) => stashInline(`</${tag.toLowerCase()}>`));

            // Markdown images ![alt](url)
            work = work.replace(/!\[([^\]]*)\]\(([^)\s]+)\)/g, (_, alt, rawUrl) => {
                if (!isSafeChatUrl(rawUrl)) return escapeChatHtml(alt || 'Gambar');
                const safeUrl = escapeChatHtml(rawUrl);
                const safeAlt = escapeChatHtml(alt || 'Pratinjau Gambar');
                return stashInline(
                    `<button type="button" data-chat-inline-preview="1" data-preview-url="${safeUrl}" data-preview-title="${safeAlt}" data-preview-kind="image" class="my-1 inline-flex flex-col items-start gap-1 rounded-xl border border-ulin-border bg-ulin-cream/60 p-1.5 hover:border-ulin-amber transition cursor-pointer">`
                    + `<img src="${safeUrl}" alt="${safeAlt}" class="max-h-32 max-w-full rounded-lg object-contain bg-ulin-card">`
                    + `<span class="text-[10px] font-semibold text-ulin-amber"><i class="fa-solid fa-magnifying-glass-plus mr-1"></i>${safeAlt}</span>`
                    + `</button>`
                );
            });

            // Markdown links [label](url)
            work = work.replace(/\[([^\]]+)\]\(([^)\s]+)\)/g, (_, label, rawUrl) => {
                if (!isSafeChatUrl(rawUrl)) return escapeChatHtml(label);
                const safeUrl = escapeChatHtml(rawUrl);
                const safeLabel = escapeChatHtml(label);
                if (rawUrl.includes('/panel/files/')) {
                    return stashInline(
                        `<button type="button" data-chat-inline-preview="1" data-preview-url="${safeUrl}" data-preview-title="${safeLabel}" class="inline-flex items-center gap-1 rounded-md border border-ulin-amber/40 bg-ulin-amber/10 px-2 py-0.5 text-[11px] font-semibold text-ulin-amber hover:bg-ulin-amber hover:text-[#FAF6F0] transition cursor-pointer"><i class="fa-solid fa-file-lines"></i>${safeLabel}</button>`
                    );
                }
                return stashInline(
                    `<a href="${safeUrl}" data-chat-inline-link="1" data-link-label="${safeLabel}" class="inline-flex items-center gap-1 font-semibold text-ulin-amber underline underline-offset-2 hover:text-ulin-amber-hover">${safeLabel}<i class="fa-solid fa-arrow-up-right-from-square text-[9px]"></i></a>`
                );
            });

            let formatted = escapeChatHtml(work)
                .replace(/`([^`]+)`/g, '<code class="rounded bg-ulin-sand px-1.5 py-0.5 font-mono text-[11px] text-ulin-espresso">$1</code>')
                .replace(/\*\*([^*]+)\*\*/g, '<strong class="font-bold text-ulin-espresso">$1</strong>')
                .replace(/__([^_]+)__/g, '<span class="underline underline-offset-2">$1</span>')
                .replace(/~~([^~]+)~~/g, '<del class="opacity-70">$1</del>')
                .replace(/\*([^*]+)\*/g, '<em>$1</em>');

            return formatted.replace(/@@ULIN_INL_(\d+)@@/g, (_, idx) => inlineTokens[Number(idx)] || '');
        };

        const parseTableRow = (rowLine) => {
            let trimmed = rowLine.trim();
            if (trimmed.startsWith('|')) trimmed = trimmed.slice(1);
            if (trimmed.endsWith('|')) trimmed = trimmed.slice(0, -1);
            return trimmed.split('|').map((c) => c.trim());
        };

        const isTableSeparator = (rowLine) => {
            const trimmed = rowLine.trim();
            if (!trimmed.includes('-')) return false;
            const cells = parseTableRow(trimmed);
            return cells.length > 0 && cells.every((c) => /^:?-{2,}:?$/.test(c));
        };

        const parseAlignments = (sepLine) =>
            parseTableRow(sepLine).map((c) => {
                if (c.startsWith(':') && c.endsWith(':')) return 'text-center';
                if (c.endsWith(':')) return 'text-right';
                return 'text-left';
            });

        const lines = withCodePlaceholders.split(/\r?\n/);
        const html = [];
        let listMode = null;

        const closeList = () => {
            if (listMode === 'ul') html.push('</ul>');
            if (listMode === 'ol') html.push('</ol>');
            listMode = null;
        };

        for (let i = 0; i < lines.length; i += 1) {
            const line = lines[i];
            const trimmed = line.trim();

            if (/^@@ULIN_BLOCK_(\d+)@@$/.test(trimmed)) {
                closeList();
                const idx = Number(trimmed.match(/\d+/)[0]);
                html.push(blocks[idx] || '');
                continue;
            }
            if (trimmed === '') {
                closeList();
                continue;
            }

            // GFM Markdown Table detection
            if (trimmed.includes('|') && i + 1 < lines.length && isTableSeparator(lines[i + 1])) {
                closeList();
                const headers = parseTableRow(trimmed);
                const aligns = parseAlignments(lines[i + 1]);
                const rows = [];
                let j = i + 2;
                while (j < lines.length && lines[j].trim().includes('|') && lines[j].trim() !== '') {
                    rows.push(parseTableRow(lines[j]));
                    j += 1;
                }
                i = j - 1;

                const theadHtml = headers
                    .map((h, colIdx) => `<th class="px-2.5 py-1.5 font-bold text-ulin-espresso whitespace-nowrap border-b border-ulin-border ${aligns[colIdx] || 'text-left'}">${inlineFormat(h)}</th>`)
                    .join('');
                const tbodyHtml = rows
                    .map((r, rIdx) => {
                        const rowBg = rIdx % 2 === 1 ? 'bg-ulin-sand/30' : 'bg-transparent';
                        const cellsHtml = headers
                            .map((_, colIdx) => `<td class="px-2.5 py-1.5 text-ulin-espresso/90 align-top ${aligns[colIdx] || 'text-left'}">${inlineFormat(r[colIdx] ?? '-')}</td>`)
                            .join('');
                        return `<tr class="${rowBg} border-b border-ulin-border/50 last:border-b-0">${cellsHtml}</tr>`;
                    })
                    .join('');

                html.push(
                    `<div class="my-1.5 overflow-x-auto rounded-xl border border-ulin-border bg-ulin-cream/55">`
                    + `<table class="w-full text-[11px] border-collapse">`
                    + `<thead class="bg-ulin-sand/85"><tr>${theadHtml}</tr></thead>`
                    + `<tbody>${tbodyHtml}</tbody>`
                    + `</table>`
                    + `</div>`
                );
                continue;
            }

            // Blockquote / Callout Alerts (> [!INFO], > [!TIP], > [!WARNING], > [!DANGER])
            if (trimmed.startsWith('>')) {
                closeList();
                const quoteLines = [];
                let j = i;
                while (j < lines.length && lines[j].trim().startsWith('>')) {
                    quoteLines.push(lines[j].trim().replace(/^>\s?/, ''));
                    j += 1;
                }
                i = j - 1;

                const first = quoteLines[0] || '';
                const calloutMatch = first.match(/^\[!(INFO|TIP|NOTE|WARNING|DANGER|CAUTION)\]\s*(.*)$/i);
                if (calloutMatch) {
                    const kind = calloutMatch[1].toUpperCase();
                    const rest = [calloutMatch[2], ...quoteLines.slice(1)].filter(Boolean);
                    const palette = {
                        INFO: { wrap: 'border-sky-400/50 bg-sky-500/10 text-ulin-espresso', badge: 'text-sky-700 dark:text-sky-300', icon: 'fa-circle-info', label: 'Informasi' },
                        NOTE: { wrap: 'border-ulin-amber/40 bg-ulin-sand/70 text-ulin-espresso', badge: 'text-ulin-amber', icon: 'fa-bookmark', label: 'Catatan' },
                        TIP: { wrap: 'border-emerald-500/45 bg-emerald-500/10 text-ulin-espresso', badge: 'text-emerald-700 dark:text-emerald-300', icon: 'fa-lightbulb', label: 'Tips Interaktif' },
                        WARNING: { wrap: 'border-amber-500/50 bg-amber-500/10 text-ulin-espresso', badge: 'text-amber-700 dark:text-amber-300', icon: 'fa-triangle-exclamation', label: 'Perhatian' },
                        CAUTION: { wrap: 'border-amber-500/50 bg-amber-500/10 text-ulin-espresso', badge: 'text-amber-700 dark:text-amber-300', icon: 'fa-triangle-exclamation', label: 'Perhatian' },
                        DANGER: { wrap: 'border-red-500/50 bg-red-500/10 text-ulin-espresso', badge: 'text-red-700 dark:text-red-300', icon: 'fa-circle-exclamation', label: 'Penting / Darurat' },
                    }[kind] || { wrap: 'border-ulin-border bg-ulin-sand/60 text-ulin-espresso', badge: 'text-ulin-amber', icon: 'fa-circle-info', label: kind };

                    html.push(
                        `<div class="my-1.5 rounded-xl border ${palette.wrap} px-3 py-2 text-[11px] space-y-1">`
                        + `<p class="font-bold flex items-center gap-1.5 ${palette.badge}"><i class="fa-solid ${palette.icon}"></i><span>${palette.label}</span></p>`
                        + `<div class="space-y-0.5 leading-relaxed">${rest.map((r) => `<p>${inlineFormat(r)}</p>`).join('')}</div>`
                        + `</div>`
                    );
                } else {
                    html.push(
                        `<blockquote class="my-1.5 border-l-2 border-ulin-amber pl-3 text-[11px] text-ulin-muted italic space-y-0.5">${quoteLines.map((q) => `<p>${inlineFormat(q)}</p>`).join('')}</blockquote>`
                    );
                }
                continue;
            }

            if (/^(-{3,}|\*{3,})$/.test(trimmed)) {
                closeList();
                html.push('<hr class="my-2 border-ulin-border/70">');
                continue;
            }

            const headingMatch = trimmed.match(/^(#{1,4})\s+(.+)$/);
            if (headingMatch) {
                closeList();
                const level = headingMatch[1].length;
                const sizeClass = level <= 2 ? 'text-xs sm:text-sm' : 'text-xs';
                html.push(`<p class="font-bold text-ulin-espresso ${sizeClass} pt-1">${inlineFormat(headingMatch[2])}</p>`);
                continue;
            }

            // Task list item - [x] or - [ ]
            const checkMatch = trimmed.match(/^[-*]\s+\[([ xX])\]\s+(.+)$/);
            if (checkMatch) {
                closeList();
                const done = checkMatch[1].toLowerCase() === 'x';
                const boxHtml = done
                    ? '<i class="fa-solid fa-square-check text-emerald-600 dark:text-emerald-400 shrink-0 mt-0.5"></i>'
                    : '<i class="fa-regular fa-square text-ulin-muted shrink-0 mt-0.5"></i>';
                html.push(`<div class="flex items-start gap-1.5 py-0.5 text-xs">${boxHtml}<span>${inlineFormat(checkMatch[2])}</span></div>`);
                continue;
            }

            const ulMatch = trimmed.match(/^[-*]\s+(.+)$/);
            if (ulMatch) {
                if (listMode !== 'ul') {
                    closeList();
                    listMode = 'ul';
                    html.push('<ul class="list-disc pl-4 space-y-0.5">');
                }
                html.push(`<li>${inlineFormat(ulMatch[1])}</li>`);
                continue;
            }

            const olMatch = trimmed.match(/^\d+\.\s+(.+)$/);
            if (olMatch) {
                if (listMode !== 'ol') {
                    closeList();
                    listMode = 'ol';
                    html.push('<ol class="list-decimal pl-4 space-y-0.5">');
                }
                html.push(`<li>${inlineFormat(olMatch[1])}</li>`);
                continue;
            }

            closeList();
            html.push(`<p>${inlineFormat(trimmed)}</p>`);
        }
        closeList();

        return html.join('') || `<p>${escapeChatHtml(raw)}</p>`;
    };
    window.ulinRenderChatHtml = renderChatMarkdown;

    const stripMarkdownForSpeech = (md) =>
        String(md ?? '')
            .replace(/```ulin-ui[\s\S]*?(?:```|$)/gi, ' ')
            .replace(/```[\s\S]*?```/g, ' ')
            .replace(/(?:<br\s*\/?>|&lt;br\s*\/?&gt;)/gi, '. ')
            .replace(/<[^>]+>/g, ' ')
            .replace(/!\[([^\]]*)\]\([^)]+\)/g, '$1')
            .replace(/\[([^\]]+)\]\([^)]+\)/g, '$1')
            .replace(/^\|?[\s:-]+\|[\s|:-]*$/gm, ' ')
            .replace(/\|/g, ' ')
            .replace(/^>\s*\[![A-Z]+\]\s*/gm, '')
            .replace(/^>\s*/gm, '')
            .replace(/`([^`]+)`/g, '$1')
            .replace(/\*\*([^*]+)\*\*/g, '$1')
            .replace(/\*([^*]+)\*/g, '$1')
            .replace(/~~([^~]+)~~/g, '$1')
            .replace(/^#{1,4}\s+/gm, '')
            .replace(/^\s*[-*]\s+(\[[ xX]\]\s+)?/gm, '');

    const copyTextToClipboard = async (value) => {
        if (navigator.clipboard?.writeText) {
            try {
                await navigator.clipboard.writeText(value);
                return true;
            } catch {
                // fallback below
            }
        }
        const ta = document.createElement('textarea');
        ta.value = value;
        ta.setAttribute('readonly', '');
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        let ok = false;
        try {
            ok = document.execCommand('copy');
        } catch {
            ok = false;
        }
        ta.remove();
        return ok;
    };

    const appendSingleChatMessage = (targetContainer, text, isUser = false, links = []) => {
        if (!targetContainer) return null;
        let rawText = String(text ?? '');
        const wrapper = document.createElement('div');
        wrapper.className = isUser ? 'flex justify-end' : 'flex items-start gap-2.5';

        const bubble = document.createElement('div');
        bubble.className = isUser
            ? 'max-w-[85%] rounded-2xl rounded-tr-sm bg-ulin-amber text-[#FAF6F0] px-3.5 py-2.5 shadow-xs space-y-2'
            : 'max-w-[85%] rounded-2xl rounded-tl-sm bg-ulin-card border border-ulin-border px-3.5 py-2.5 text-ulin-espresso shadow-xs space-y-2';

        const contentEl = document.createElement('div');
        if (isUser) {
            contentEl.className = 'whitespace-pre-line';
            contentEl.textContent = rawText;
        } else {
            contentEl.className = 'space-y-1.5 leading-relaxed';
            contentEl.innerHTML = renderChatMarkdown(rawText);
            contentEl.addEventListener('click', async (ev) => {
                const copyTarget = ev.target.closest('[data-code-copy]');
                if (copyTarget) {
                    const payload = copyTarget.getAttribute('data-copy-payload') || '';
                    const ok = await copyTextToClipboard(payload);
                    if (ok) {
                        copyTarget.innerHTML = '<i class="fa-solid fa-check text-emerald-600"></i> Tersalin';
                        setTimeout(() => {
                            copyTarget.innerHTML = '<i class="fa-regular fa-copy"></i> Salin';
                        }, 1500);
                    }
                    return;
                }
                const previewTarget = ev.target.closest('[data-chat-inline-preview]');
                if (previewTarget) {
                    const url = previewTarget.getAttribute('data-preview-url');
                    const title = previewTarget.getAttribute('data-preview-title') || 'Pratinjau Dokumen';
                    const kind = previewTarget.getAttribute('data-preview-kind') || '';
                    if (url && isSafeChatUrl(url)) {
                        ensureUniversalDocPreview()(url, title, kind);
                    }
                    return;
                }
                const linkTarget = ev.target.closest('[data-chat-inline-link]');
                if (linkTarget) {
                    const href = linkTarget.getAttribute('href') || '';
                    const lbl = linkTarget.getAttribute('data-link-label') || linkTarget.textContent || 'Halaman Tujuan';
                    if (href.startsWith('/')) {
                        ev.preventDefault();
                        showNavConfirmDropdown(href, lbl, null);
                    }
                }
            });
        }
        bubble.appendChild(contentEl);

        let copyBtn = null;
        if (!isUser) {
            const toolsRow = document.createElement('div');
            toolsRow.className = 'flex items-center justify-end gap-2 pt-1 border-t border-ulin-border/40';
            const speakBtn = document.createElement('button');
            speakBtn.type = 'button';
            speakBtn.setAttribute('data-asisten-speak-btn', '1');
            speakBtn.className = 'inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-[10px] font-semibold text-ulin-muted hover:text-ulin-amber hover:bg-ulin-sand/60 transition cursor-pointer';
            speakBtn.innerHTML = '<i class="fa-solid fa-volume-high"></i><span>Bacakan</span>';
            speakBtn.addEventListener('click', () => {
                const spoken = stripMarkdownForSpeech(rawText);
                if (!spoken) return;
                window.UlinAvatar?.unlockAudio?.();
                window.ulinUnlockTtsAudio?.();
                if (window.UlinAvatar?.speak) {
                    window.UlinAvatar.speak(spoken, { force: true });
                } else {
                    window.ulinSpeakText?.(spoken, null, { force: true, priority: true });
                }
            });
            toolsRow.appendChild(speakBtn);

            copyBtn = document.createElement('button');
            copyBtn.type = 'button';
            copyBtn.setAttribute('data-asisten-copy-btn', '1');
            copyBtn.className = 'inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-[10px] font-semibold text-ulin-muted hover:text-ulin-amber hover:bg-ulin-sand/60 transition cursor-pointer';
            copyBtn.innerHTML = '<i class="fa-regular fa-copy"></i><span>Salin</span>';
            copyBtn.addEventListener('click', async () => {
                const ok = await copyTextToClipboard(rawText);
                if (ok) {
                    copyBtn.innerHTML = '<i class="fa-solid fa-check text-emerald-600"></i><span class="text-emerald-700 dark:text-emerald-300">Tersalin</span>';
                    setTimeout(() => {
                        copyBtn.innerHTML = '<i class="fa-regular fa-copy"></i><span>Salin</span>';
                    }, 1800);
                }
            });
            toolsRow.appendChild(copyBtn);
            bubble.appendChild(toolsRow);
        }

        const showNavConfirmDropdown = (targetUrl, targetLabel, introText) => {
            bubble.querySelector('[data-chat-nav-confirm]')?.remove();
            const confirmBox = document.createElement('div');
            confirmBox.setAttribute('data-chat-nav-confirm', '1');
            confirmBox.className = 'rounded-xl border border-ulin-amber/40 bg-ulin-sand/70 p-2.5 space-y-2 text-[11px]';

            const qText = document.createElement('p');
            qText.className = 'font-semibold text-ulin-espresso';
            qText.textContent = `Apakah kamu ingin pindah ke halaman ini? (${targetLabel})`;
            confirmBox.appendChild(qText);

            const btnRow = document.createElement('div');
            btnRow.className = 'flex items-center justify-end gap-1.5';

            const cancelBtn = document.createElement('button');
            cancelBtn.type = 'button';
            cancelBtn.className = 'rounded-lg border border-ulin-border bg-ulin-card px-2.5 py-1 text-[11px] font-semibold text-ulin-espresso hover:bg-ulin-cream cursor-pointer';
            cancelBtn.textContent = 'Batal';
            cancelBtn.addEventListener('click', () => confirmBox.remove());

            const goBtn = document.createElement('button');
            goBtn.type = 'button';
            goBtn.className = 'rounded-lg bg-ulin-amber hover:bg-ulin-amber-hover px-3 py-1 text-[11px] font-semibold text-[#FAF6F0] cursor-pointer';
            goBtn.textContent = 'Ya, Pindah';
            goBtn.addEventListener('click', () => {
                try {
                    sessionStorage.setItem(CHAT_RESUME_KEY, JSON.stringify({
                        mode: chatPanel?.getAttribute('data-chat-mode') || 'slide',
                        history: chatSessionTurns.slice(-12),
                        intro: introText || `Anda sekarang berada di **${targetLabel}**.`,
                    }));
                } catch {
                    // ignore
                }
                window.location.href = targetUrl;
            });

            btnRow.appendChild(cancelBtn);
            btnRow.appendChild(goBtn);
            confirmBox.appendChild(btnRow);
            bubble.appendChild(confirmBox);
            targetContainer.scrollTop = targetContainer.scrollHeight;
        };

        const renderItems = (itemsList) => {
            bubble.querySelector('[data-chat-items]')?.remove();
            if (!Array.isArray(itemsList) || itemsList.length === 0) return;
            const listWrap = document.createElement('div');
            listWrap.setAttribute('data-chat-items', '1');
            listWrap.className = 'space-y-1.5 pt-1';

            itemsList.forEach((it) => {
                if (!it?.url) return;
                const cardBtn = document.createElement('button');
                cardBtn.type = 'button';
                cardBtn.setAttribute('data-asisten-item', it.code || '');
                cardBtn.className = 'w-full text-left rounded-xl border border-ulin-border bg-ulin-cream/70 hover:border-ulin-amber hover:bg-ulin-sand/60 px-3 py-2 transition cursor-pointer flex items-center justify-between gap-2';

                const infoDiv = document.createElement('div');
                infoDiv.className = 'min-w-0';
                const topLine = document.createElement('p');
                topLine.className = 'text-[11px] font-bold text-ulin-espresso truncate';
                topLine.textContent = `${it.code ? `${it.code} · ` : ''}${it.title || '-'}`;
                const subLine = document.createElement('p');
                subLine.className = 'text-[10px] text-ulin-muted truncate';
                subLine.textContent = it.subtitle || '';
                infoDiv.appendChild(topLine);
                infoDiv.appendChild(subLine);

                const arrow = document.createElement('i');
                arrow.className = 'fa-solid fa-chevron-right text-[10px] text-ulin-amber shrink-0';

                cardBtn.appendChild(infoDiv);
                cardBtn.appendChild(arrow);
                cardBtn.addEventListener('click', () => {
                    showNavConfirmDropdown(it.url, `${it.code || ''} ${it.title || ''}`.trim(), it.intro);
                });
                listWrap.appendChild(cardBtn);
            });

            bubble.appendChild(listWrap);
        };

        const renderLinks = (items) => {
            bubble.querySelector('[data-chat-links]')?.remove();
            if (!Array.isArray(items) || items.length === 0) return;
            const linksWrap = document.createElement('div');
            linksWrap.setAttribute('data-chat-links', '1');
            linksWrap.className = 'flex flex-wrap gap-1.5 pt-1';
            items.forEach((lnk) => {
                if (!lnk?.url) return;
                const a = document.createElement('a');
                a.href = lnk.url;
                a.className = 'inline-flex items-center gap-1 rounded-lg bg-ulin-amber/15 px-2.5 py-1 text-[11px] font-semibold text-ulin-amber hover:underline';
                a.textContent = lnk.label || 'Buka';
                a.addEventListener('click', (e) => {
                    e.preventDefault();
                    showNavConfirmDropdown(lnk.url, lnk.label || 'Halaman Tujuan', null);
                });
                linksWrap.appendChild(a);
            });
            bubble.appendChild(linksWrap);
        };

        const renderPreviews = (previewsList) => {
            bubble.querySelector('[data-chat-previews]')?.remove();
            if (!Array.isArray(previewsList) || previewsList.length === 0) return;

            const wrap = document.createElement('div');
            wrap.setAttribute('data-chat-previews', '1');
            wrap.className = 'space-y-2 pt-1';

            previewsList.forEach((pv) => {
                if (!pv?.type) return;

                if (pv.type === 'document' || pv.type === 'image') {
                    const card = document.createElement('div');
                    card.setAttribute('data-chat-preview-card', pv.type);
                    card.className = 'rounded-xl border border-ulin-border bg-ulin-cream/75 p-2.5 space-y-2';

                    const headRow = document.createElement('div');
                    headRow.className = 'flex items-start justify-between gap-2';

                    const leftInfo = document.createElement('div');
                    leftInfo.className = 'min-w-0 flex-1 flex items-start gap-2';
                    const isImage = pv.kind === 'image' || pv.type === 'image';
                    const isPdf = pv.kind === 'pdf' || String(pv.ext || '').toLowerCase() === 'pdf';
                    const iconWrap = document.createElement('span');
                    iconWrap.className = 'w-8 h-8 rounded-lg bg-ulin-amber/15 text-ulin-amber flex items-center justify-center shrink-0 mt-0.5';
                    iconWrap.innerHTML = isImage
                        ? '<i class="fa-regular fa-image text-sm"></i>'
                        : isPdf
                            ? '<i class="fa-solid fa-file-pdf text-sm text-red-600 dark:text-red-400"></i>'
                            : '<i class="fa-solid fa-file-lines text-sm"></i>';

                    const textMeta = document.createElement('div');
                    textMeta.className = 'min-w-0';
                    const titleP = document.createElement('p');
                    titleP.className = 'text-[11px] font-bold text-ulin-espresso truncate';
                    titleP.textContent = pv.title || 'Dokumen Lampiran';
                    const subP = document.createElement('p');
                    subP.className = 'text-[10px] text-ulin-muted truncate';
                    subP.textContent = [pv.badge, pv.ext, pv.subtitle].filter(Boolean).join(' · ');
                    textMeta.appendChild(titleP);
                    textMeta.appendChild(subP);
                    leftInfo.appendChild(iconWrap);
                    leftInfo.appendChild(textMeta);
                    headRow.appendChild(leftInfo);
                    card.appendChild(headRow);

                    const inlineHolder = document.createElement('div');
                    inlineHolder.className = 'hidden rounded-lg border border-ulin-border bg-ulin-card p-1.5 overflow-hidden';

                    if (isImage && pv.url && isSafeChatUrl(pv.url)) {
                        const imgThumb = document.createElement('img');
                        imgThumb.src = pv.url;
                        imgThumb.alt = pv.title || 'Pratinjau gambar';
                        imgThumb.loading = 'lazy';
                        imgThumb.className = 'w-full max-h-36 object-contain rounded-lg border border-ulin-border bg-ulin-card cursor-pointer';
                        imgThumb.addEventListener('click', () => {
                            ensureUniversalDocPreview()(pv.url, pv.title || 'Pratinjau Gambar', 'image');
                        });
                        card.appendChild(imgThumb);
                    } else {
                        card.appendChild(inlineHolder);
                    }

                    const btnRow = document.createElement('div');
                    btnRow.className = 'flex flex-wrap items-center gap-1.5';

                    if (pv.url && isSafeChatUrl(pv.url)) {
                        if (!isImage) {
                            const toggleInlineBtn = document.createElement('button');
                            toggleInlineBtn.type = 'button';
                            toggleInlineBtn.className = 'inline-flex items-center gap-1 rounded-lg border border-ulin-border bg-ulin-card hover:border-ulin-amber px-2 py-1 text-[10px] font-semibold text-ulin-espresso cursor-pointer';
                            toggleInlineBtn.innerHTML = '<i class="fa-regular fa-window-maximize text-ulin-amber"></i><span>Pratinjau Inline</span>';
                            toggleInlineBtn.addEventListener('click', () => {
                                const opening = inlineHolder.classList.contains('hidden');
                                if (opening && !inlineHolder.dataset.loaded) {
                                    inlineHolder.dataset.loaded = '1';
                                    const frame = document.createElement('iframe');
                                    frame.src = pv.url;
                                    frame.title = pv.title || 'Pratinjau';
                                    frame.className = 'w-full h-44 rounded bg-ulin-card';
                                    inlineHolder.appendChild(frame);
                                }
                                inlineHolder.classList.toggle('hidden', !opening);
                                toggleInlineBtn.innerHTML = opening
                                    ? '<i class="fa-regular fa-eye-slash text-ulin-amber"></i><span>Sembunyikan</span>'
                                    : '<i class="fa-regular fa-window-maximize text-ulin-amber"></i><span>Pratinjau Inline</span>';
                            });
                            btnRow.appendChild(toggleInlineBtn);
                        }

                        const fullBtn = document.createElement('button');
                        fullBtn.type = 'button';
                        fullBtn.setAttribute('data-chat-open-preview', '1');
                        fullBtn.className = 'inline-flex items-center gap-1 rounded-lg bg-ulin-amber hover:bg-ulin-amber-hover px-2.5 py-1 text-[10px] font-semibold text-[#FAF6F0] cursor-pointer';
                        fullBtn.innerHTML = '<i class="fa-solid fa-eye"></i><span>Pratinjau Penuh</span>';
                        fullBtn.addEventListener('click', () => {
                            ensureUniversalDocPreview()(pv.url, pv.title || 'Pratinjau Dokumen', pv.kind || '');
                        });
                        btnRow.appendChild(fullBtn);
                    }

                    const dlUrl = pv.download_url || pv.url;
                    if (dlUrl && isSafeChatUrl(dlUrl)) {
                        const dlLink = document.createElement('a');
                        dlLink.href = dlUrl;
                        dlLink.target = '_blank';
                        dlLink.className = 'inline-flex items-center gap-1 rounded-lg border border-ulin-border bg-ulin-card hover:border-ulin-amber px-2 py-1 text-[10px] font-semibold text-ulin-espresso';
                        dlLink.innerHTML = '<i class="fa-solid fa-download text-ulin-muted"></i><span>Unduh</span>';
                        btnRow.appendChild(dlLink);
                    }

                    card.appendChild(btnRow);
                    wrap.appendChild(card);
                    return;
                }

                if (pv.type === 'map' && pv.lat && pv.lng && window.UlinMaps) {
                    const mapBox = document.createElement('div');
                    mapBox.setAttribute('data-chat-preview-card', 'map');
                    mapBox.className = 'rounded-xl border border-ulin-border overflow-hidden bg-ulin-cream';
                    const mapHeader = document.createElement('div');
                    mapHeader.className = 'px-2.5 py-1.5 flex items-center justify-between gap-2 border-b border-ulin-border/60 bg-ulin-sand/50';
                    const titleSpan = document.createElement('p');
                    titleSpan.className = 'text-[10px] font-bold text-ulin-espresso truncate';
                    titleSpan.textContent = pv.location || pv.title || 'Titik Lokasi Samarinda';
                    const badgeSpan = document.createElement('span');
                    badgeSpan.className = 'rounded-full bg-ulin-amber/15 px-2 py-0.5 text-[9px] font-bold text-ulin-amber shrink-0';
                    badgeSpan.textContent = pv.severity || 'Samarinda';
                    mapHeader.appendChild(titleSpan);
                    mapHeader.appendChild(badgeSpan);

                    const mapDiv = document.createElement('div');
                    mapDiv.className = 'h-[135px] w-full';
                    mapBox.appendChild(mapHeader);
                    mapBox.appendChild(mapDiv);
                    wrap.appendChild(mapBox);
                    setTimeout(() => {
                        window.UlinMaps.renderStaticPinMap(mapDiv, parseFloat(pv.lat), parseFloat(pv.lng), null, 15);
                    }, 80);
                    return;
                }

                if (pv.type === 'entity') {
                    const entityCard = document.createElement('div');
                    entityCard.setAttribute('data-chat-preview-card', 'entity');
                    entityCard.className = 'rounded-xl border border-ulin-border bg-ulin-cream/65 p-2.5 space-y-2';

                    const top = document.createElement('div');
                    top.className = 'flex items-start justify-between gap-2';
                    const titleBox = document.createElement('div');
                    titleBox.className = 'min-w-0';
                    const codeLine = document.createElement('p');
                    codeLine.className = 'text-[10px] font-bold text-ulin-amber uppercase tracking-wide';
                    codeLine.textContent = [pv.code, pv.urgency].filter(Boolean).join(' · ');
                    const titleLine = document.createElement('p');
                    titleLine.className = 'text-xs font-bold text-ulin-espresso leading-snug';
                    titleLine.textContent = pv.title || '-';
                    titleBox.appendChild(codeLine);
                    titleBox.appendChild(titleLine);

                    const badgePill = document.createElement('span');
                    badgePill.className = 'rounded-full bg-ulin-sand border border-ulin-border px-2 py-0.5 text-[10px] font-bold text-ulin-espresso shrink-0';
                    badgePill.textContent = pv.badge || 'Aktif';
                    top.appendChild(titleBox);
                    top.appendChild(badgePill);
                    entityCard.appendChild(top);

                    if (Array.isArray(pv.fields) && pv.fields.length > 0) {
                        const grid = document.createElement('div');
                        grid.className = 'grid grid-cols-2 gap-1.5 pt-1 border-t border-ulin-border/50 text-[10px]';
                        pv.fields.forEach((f) => {
                            const cell = document.createElement('div');
                            cell.className = 'min-w-0';
                            const lbl = document.createElement('span');
                            lbl.className = 'block text-ulin-muted';
                            lbl.textContent = f.label || '-';
                            const val = document.createElement('span');
                            val.className = 'block font-semibold text-ulin-espresso truncate';
                            val.textContent = f.value || '-';
                            cell.appendChild(lbl);
                            cell.appendChild(val);
                            grid.appendChild(cell);
                        });
                        entityCard.appendChild(grid);
                    }

                    wrap.appendChild(entityCard);
                }
            });

            const actionsNode = bubble.querySelector('[data-chat-actions]');
            if (actionsNode) bubble.insertBefore(wrap, actionsNode);
            else bubble.appendChild(wrap);
        };

        const renderActions = (items) => {
            bubble.querySelector('[data-chat-actions]')?.remove();
            if (!Array.isArray(items) || items.length === 0) return;
            const actWrap = document.createElement('div');
            actWrap.setAttribute('data-chat-actions', '1');
            actWrap.className = 'flex flex-wrap gap-1.5 pt-1';
            items.forEach((act) => {
                if (!act?.label) return;
                const btn = document.createElement('button');
                btn.type = 'button';
                const isPreviewBtn = act.id === 'open_preview';
                btn.setAttribute('data-chat-action-id', String(act.id || 'button'));
                btn.className = isPreviewBtn
                    ? 'inline-flex items-center gap-1 rounded-full bg-ulin-amber/15 border border-ulin-amber/50 hover:bg-ulin-amber hover:text-[#FAF6F0] px-2.5 py-1 text-[11px] font-semibold text-ulin-amber transition cursor-pointer'
                    : 'inline-flex items-center gap-1 rounded-full border border-ulin-amber/40 bg-ulin-amber/10 hover:bg-ulin-amber hover:text-[#FAF6F0] px-2.5 py-1 text-[11px] font-semibold text-ulin-espresso transition cursor-pointer';

                const iconCls = isPreviewBtn ? 'fa-solid fa-eye text-[10px]' : (act.id === 'navigate_tool' ? 'fa-solid fa-arrow-up-right-from-square text-[10px]' : '');
                if (iconCls) {
                    const ic = document.createElement('i');
                    ic.className = iconCls;
                    btn.appendChild(ic);
                }
                const span = document.createElement('span');
                span.textContent = act.label;
                btn.appendChild(span);

                btn.addEventListener('click', async () => {
                    if (act.id === 'open_preview' && act.preview_url && isSafeChatUrl(act.preview_url)) {
                        ensureUniversalDocPreview()(act.preview_url, act.preview_title || act.label, act.preview_kind || '');
                        return;
                    }
                    if (act.id === 'prompt') {
                        const promptVal = act.prompt || act.value || act.label;
                        if (promptVal) {
                            handleChatSend(String(promptVal));
                        }
                        return;
                    }
                    if (act.id === 'copy_text' && act.text) {
                        const ok = await copyTextToClipboard(String(act.text));
                        if (ok) window.ulinToast?.('Teks berhasil disalin.');
                        return;
                    }
                    if (act.id === 'navigate_tool' && act.url) {
                        showNavConfirmDropdown(act.url, act.page_title || act.label, act.intro);
                        return;
                    }
                    actWrap.querySelectorAll('button').forEach((b) => { b.disabled = true; b.classList.add('opacity-50'); });
                    handleWizardAction(act);
                });
                actWrap.appendChild(btn);
            });
            bubble.appendChild(actWrap);
        };

        renderLinks(links);
        wrapper.appendChild(bubble);
        targetContainer.appendChild(wrapper);
        targetContainer.scrollTop = targetContainer.scrollHeight;

        return {
            setText(val) {
                rawText = String(val ?? '');
                if (isUser) {
                    contentEl.textContent = rawText;
                } else {
                    contentEl.innerHTML = renderChatMarkdown(rawText);
                }
                targetContainer.scrollTop = targetContainer.scrollHeight;
            },
            setLinks(items) {
                renderLinks(items);
                targetContainer.scrollTop = targetContainer.scrollHeight;
            },
            setActions(items) {
                renderActions(items);
                targetContainer.scrollTop = targetContainer.scrollHeight;
            },
            setItems(itemsList) {
                renderItems(itemsList);
                targetContainer.scrollTop = targetContainer.scrollHeight;
            },
            setPreviews(previewsList) {
                renderPreviews(previewsList);
                targetContainer.scrollTop = targetContainer.scrollHeight;
            },
            setMediaPreview({ lat, lng, file }) {
                bubble.querySelector('[data-chat-media-preview]')?.remove();
                const hasCoords = Boolean(lat && lng);
                if (!hasCoords && !file) return;

                const wrap = document.createElement('div');
                wrap.setAttribute('data-chat-media-preview', '1');
                wrap.className = 'space-y-2 pt-1';

                if (hasCoords && window.UlinMaps) {
                    const mapBox = document.createElement('div');
                    mapBox.className = 'rounded-xl border border-ulin-border overflow-hidden bg-ulin-cream';
                    const mapLabel = document.createElement('p');
                    mapLabel.className = 'px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-ulin-muted border-b border-ulin-border/60';
                    mapLabel.textContent = 'Pratinjau Titik Peta (Samarinda)';
                    const mapDiv = document.createElement('div');
                    mapDiv.className = 'h-[130px] w-full';
                    mapBox.appendChild(mapLabel);
                    mapBox.appendChild(mapDiv);
                    wrap.appendChild(mapBox);
                    setTimeout(() => {
                        window.UlinMaps.renderStaticPinMap(mapDiv, parseFloat(lat), parseFloat(lng), null, 15);
                    }, 80);
                }

                if (file) {
                    const fileBox = document.createElement('div');
                    fileBox.className = 'rounded-xl border border-ulin-border bg-ulin-cream p-2 space-y-1.5';
                    const fileLabel = document.createElement('p');
                    fileLabel.className = 'text-[10px] font-bold uppercase tracking-wider text-ulin-muted';
                    fileLabel.textContent = `Pratinjau Lampiran: ${file.name}`;
                    fileBox.appendChild(fileLabel);

                    const objUrl = URL.createObjectURL(file);
                    if (file.type?.startsWith('image/')) {
                        const img = document.createElement('img');
                        img.src = objUrl;
                        img.alt = file.name;
                        img.className = 'w-full max-h-40 object-contain rounded-lg border border-ulin-border bg-ulin-card';
                        fileBox.appendChild(img);
                    } else {
                        const pdfNote = document.createElement('div');
                        pdfNote.className = 'flex items-center justify-between gap-2 text-[11px] text-ulin-espresso';
                        pdfNote.innerHTML = `<span><i class="fa-solid fa-file-pdf text-red-600 mr-1.5"></i>${escapeChatHtml(file.name)}</span>`;
                        const openBtn = document.createElement('button');
                        openBtn.type = 'button';
                        openBtn.className = 'rounded-md border border-ulin-border bg-ulin-card px-2 py-0.5 text-[10px] font-semibold hover:border-ulin-amber cursor-pointer';
                        openBtn.textContent = 'Buka Pratinjau';
                        openBtn.addEventListener('click', () => window.openUlinDocPreview?.(objUrl, file.name));
                        pdfNote.appendChild(openBtn);
                        fileBox.appendChild(pdfNote);
                    }
                    wrap.appendChild(fileBox);
                }

                const actionsNode = bubble.querySelector('[data-chat-actions]');
                if (actionsNode) bubble.insertBefore(wrap, actionsNode);
                else bubble.appendChild(wrap);
                targetContainer.scrollTop = targetContainer.scrollHeight;
            },
        };
    };

    const appendChatMessage = (text, isUser = false, links = []) => {
        const containers = [chatMessages, pageChatMessages].filter(Boolean);
        if (containers.length === 0) return null;
        const handles = containers.map((el) => appendSingleChatMessage(el, text, isUser, links)).filter(Boolean);
        return {
            setText: (val) => handles.forEach((h) => h.setText(val)),
            setLinks: (items) => handles.forEach((h) => h.setLinks(items)),
            setActions: (items) => handles.forEach((h) => h.setActions(items)),
            setItems: (itemsList) => handles.forEach((h) => h.setItems(itemsList)),
            setPreviews: (previewsList) => handles.forEach((h) => h.setPreviews(previewsList)),
            setMediaPreview: (media) => handles.forEach((h) => h.setMediaPreview(media)),
        };
    };

    const chatMapWrap = document.getElementById('asisten-chat-map-wrap');
    const chatMapConfirmBtn = document.getElementById('asisten-chat-map-confirm');
    const chatMapClearBtn = document.getElementById('asisten-chat-map-clear');
    const chatLatInput = document.getElementById('asisten-chat-lat');
    const chatLngInput = document.getElementById('asisten-chat-lng');
    const chatLocInput = document.getElementById('asisten-chat-location-text');
    const chatSummaryPlace = document.getElementById('asisten-chat-summary-place');
    const chatUploadWrap = document.getElementById('asisten-chat-upload-wrap');
    const chatFileInput = document.getElementById('asisten-chat-file-input');
    const chatFileNameEl = document.getElementById('asisten-chat-file-name');
    const chatFilePreviewBtn = document.getElementById('asisten-chat-file-preview');
    const chatFileChangeBtn = document.getElementById('asisten-chat-file-change');
    const chatFileClearBtn = document.getElementById('asisten-chat-file-clear');
    const chatFilePreviewBox = document.getElementById('asisten-chat-file-preview-box');
    let chatPickerMapCtrl = null;
    let chatFileObjectUrl = null;
    let wizardMetaCache = null;

    const wizardState = {
        active: false,
        mode: null, // 'existing' | 'new'
        step: null,
        data: {},
    };

    const syncChatFileUi = () => {
        const file = wizardState.data.file || null;
        if (chatFileNameEl) {
            chatFileNameEl.textContent = file ? file.name : 'Belum ada file dipilih (maks 5MB)';
        }
        chatFilePreviewBtn?.classList.toggle('hidden', !file);
        chatFileChangeBtn?.classList.toggle('hidden', !file);
        chatFileClearBtn?.classList.toggle('hidden', !file);
        if (!file && chatFilePreviewBox) {
            chatFilePreviewBox.classList.add('hidden');
            chatFilePreviewBox.innerHTML = '';
        }
    };

    const clearChatFileSelection = () => {
        wizardState.data.file = null;
        if (chatFileInput) chatFileInput.value = '';
        if (chatFileObjectUrl) {
            URL.revokeObjectURL(chatFileObjectUrl);
            chatFileObjectUrl = null;
        }
        syncChatFileUi();
    };

    const setChatUploadActive = (enabled) => {
        if (!chatUploadWrap || !chatFileInput) return;
        chatUploadWrap.classList.toggle('hidden', !enabled);
        chatFileInput.disabled = !enabled;
        if (enabled) {
            syncChatFileUi();
        }
    };

    const syncChatMapClearBtn = () => {
        const hasCoords = Boolean(chatLatInput?.value && chatLngInput?.value);
        chatMapClearBtn?.classList.toggle('hidden', !hasCoords);
    };

    const clearChatMapSelection = () => {
        if (chatLatInput) chatLatInput.value = '';
        if (chatLngInput) chatLngInput.value = '';
        if (chatLocInput) chatLocInput.value = '';
        if (chatSummaryPlace) chatSummaryPlace.textContent = 'Klik peta atau gunakan GPS untuk menandai titik.';
        delete wizardState.data.lat;
        delete wizardState.data.lng;
        delete wizardState.data.affected_location;
        syncChatMapClearBtn();
    };

    const setChatMapActive = (enabled) => {
        if (!chatMapWrap) return;
        chatMapWrap.classList.toggle('hidden', !enabled);
        syncChatMapClearBtn();
        if (enabled && window.UlinMaps && !chatPickerMapCtrl) {
            window.UlinMaps.createPickerMap({
                mapId: 'asisten-chat-map',
                latId: 'asisten-chat-lat',
                lngId: 'asisten-chat-lng',
                locId: 'asisten-chat-location-text',
                summaryId: 'asisten-chat-summary-place',
                gpsBtnId: 'asisten-chat-gps-btn',
                searchInputId: 'asisten-chat-map-search',
                searchBtnId: 'asisten-chat-map-search-btn',
            }).then((ctrl) => {
                chatPickerMapCtrl = ctrl;
                setTimeout(() => ctrl?.invalidateSize(), 150);
            });
        } else if (enabled) {
            setTimeout(() => chatPickerMapCtrl?.invalidateSize(), 150);
        }
    };

    const resetWizard = () => {
        wizardState.active = false;
        wizardState.mode = null;
        wizardState.step = null;
        wizardState.data = {};
        clearChatFileSelection();
        clearChatMapSelection();
        setChatUploadActive(false);
        setChatMapActive(false);
    };

    chatFileInput?.addEventListener('change', () => {
        const file = chatFileInput.files?.[0];
        if (!file) return;
        if (chatFileObjectUrl) URL.revokeObjectURL(chatFileObjectUrl);
        chatFileObjectUrl = URL.createObjectURL(file);
        wizardState.data.file = file;
        syncChatFileUi();
    });

    chatFilePreviewBtn?.addEventListener('click', () => {
        const file = wizardState.data.file;
        if (!file || !chatFilePreviewBox) return;
        if (!chatFilePreviewBox.classList.contains('hidden')) {
            chatFilePreviewBox.classList.add('hidden');
            return;
        }
        const url = chatFileObjectUrl || URL.createObjectURL(file);
        chatFileObjectUrl = url;
        chatFilePreviewBox.innerHTML = '';
        if (file.type?.startsWith('image/')) {
            const img = document.createElement('img');
            img.src = url;
            img.alt = file.name;
            img.className = 'w-full max-h-40 object-contain rounded-lg';
            chatFilePreviewBox.appendChild(img);
        } else {
            const frame = document.createElement('iframe');
            frame.src = url;
            frame.title = file.name;
            frame.className = 'w-full h-40 rounded-lg bg-white';
            chatFilePreviewBox.appendChild(frame);
        }
        chatFilePreviewBox.classList.remove('hidden');
    });

    chatFileChangeBtn?.addEventListener('click', () => {
        chatFileInput?.click();
    });

    chatFileClearBtn?.addEventListener('click', () => {
        clearChatFileSelection();
    });

    document.getElementById('asisten-chat-map')?.addEventListener('click', () => {
        setTimeout(syncChatMapClearBtn, 120);
    });
    document.getElementById('asisten-chat-gps-btn')?.addEventListener('click', () => {
        setTimeout(syncChatMapClearBtn, 600);
    });
    document.getElementById('asisten-chat-map-search-btn')?.addEventListener('click', () => {
        setTimeout(syncChatMapClearBtn, 600);
    });

    chatMapClearBtn?.addEventListener('click', () => {
        clearChatMapSelection();
        window.ulinToast?.('Titik lokasi peta dihapus.');
    });

    chatMapConfirmBtn?.addEventListener('click', () => {
        if (!wizardState.active || wizardState.step !== 'location') return;
        const locVal = (chatLocInput?.value || chatSummaryPlace?.textContent || 'Kota Samarinda').trim();
        const latVal = chatLatInput?.value || '';
        const lngVal = chatLngInput?.value || '';
        if (!latVal || !lngVal) {
            window.ulinToast?.('Silakan pilih lokasi di peta, cari nama jalan, atau gunakan lokasi otomatis.');
            return;
        }
        wizardState.data.affected_location = locVal;
        wizardState.data.lat = latVal;
        wizardState.data.lng = lngVal;
        setChatMapActive(false);
        appendChatMessage(`Lokasi dipilih: ${locVal}`, true);
        if (wizardState.data.returnToConfirm) {
            delete wizardState.data.returnToConfirm;
            advanceWizardStep('confirm');
        } else {
            advanceWizardStep('attachment');
        }
    });

    const loadWizardMeta = async () => {
        if (wizardMetaCache) return wizardMetaCache;
        const res = await fetch('/panel/api/assistant/pengajuan-options', { headers: { 'Accept': 'application/json' } });
        if (!res.ok) throw new Error('Gagal memuat opsi pengajuan');
        wizardMetaCache = await res.json();
        return wizardMetaCache;
    };

    const advanceWizardStep = async (nextStep) => {
        wizardState.step = nextStep;
        setChatUploadActive(nextStep === 'attachment');
        setChatMapActive(nextStep === 'location');

        if (nextStep === 'choose_incident') {
            const meta = await loadWizardMeta();
            const incidents = meta.incidents || [];
            if (incidents.length === 0) {
                const b = appendChatMessage('Saat ini belum ada **Insiden Aktif** resmi. Anda dapat melaporkan kejadian baru agar diaudit oleh Posko.', false);
                b?.setActions([
                    { id: 'start_new_report', label: 'Laporkan Kejadian Baru' },
                    { id: 'cancel_wizard', label: 'Batal' },
                ]);
                return;
            }
            const b = appendChatMessage('**Langkah 1/5 — Pilih Insiden yang Sedang Terjadi:**\nSilakan pilih salah satu insiden aktif di bawah ini:', false);
            b?.setActions([
                ...incidents.slice(0, 5).map((inc) => ({
                    id: 'pick_incident',
                    value: inc.id,
                    label: `${inc.title} (${inc.severity})`,
                })),
                { id: 'cancel_wizard', label: 'Batalkan' },
            ]);
            return;
        }

        if (nextStep === 'choose_category') {
            const meta = await loadWizardMeta();
            const cats = meta.categories || [];
            const b = appendChatMessage('**Langkah 2/5 — Pilih Kategori Layanan:**\nPilih jenis layanan bantuan yang dibutuhkan:', false);
            b?.setActions([
                ...cats.map((c) => ({ id: 'pick_category', value: c.id, label: c.name })),
                { id: 'cancel_wizard', label: 'Batalkan' },
            ]);
            return;
        }

        if (nextStep === 'input_title') {
            const label = wizardState.mode === 'new'
                ? '**Langkah 1/5 — Judul Kejadian Baru:**\nKetikkan judul singkat kejadian yang terjadi (contoh: *Banjir di Jl. Antasari*).'
                : '**Langkah 3/4 — Judul & Kebutuhan Permohonan:**\nKetikkan judul singkat kebutuhan Anda (contoh: *Butuh 100 masker N95 dan ruang aman*).';
            const b = appendChatMessage(label, false);
            b?.setActions([{ id: 'cancel_wizard', label: 'Batalkan' }]);
            chatInput?.focus();
            return;
        }

        if (nextStep === 'choose_incident_type') {
            const meta = await loadWizardMeta();
            const types = meta.incident_types || ['Banjir / Genangan', 'Kebakaran / Asap', 'Lainnya'];
            const b = appendChatMessage('**Langkah 2/5 — Pilih Jenis Kejadian:**', false);
            b?.setActions([
                ...types.map((t) => ({ id: 'pick_incident_type', value: t, label: t })),
                { id: 'cancel_wizard', label: 'Batalkan' },
            ]);
            return;
        }

        if (nextStep === 'input_description') {
            const b = appendChatMessage('**Ceritakan Kronologi / Detail Kebutuhan:**\nKetikkan detail kondisi lapangan atau kebutuhan bantuan Anda di kolom pesan.', false);
            b?.setActions([{ id: 'cancel_wizard', label: 'Batalkan' }]);
            chatInput?.focus();
            return;
        }

        if (nextStep === 'location') {
            const b = appendChatMessage('**Tandai Lokasi & Koordinat Peta (Samarinda):**\nGunakan peta interaktif di bawah ini (klik peta, cari alamat, atau tekan **GPS**), lalu klik **Gunakan Lokasi Ini**.', false);
            b?.setActions([{ id: 'cancel_wizard', label: 'Batalkan' }]);
            return;
        }

        if (nextStep === 'attachment') {
            const b = appendChatMessage('**Unggah Bukti Pendukung (Opsional):**\nPanel unggah dokumen/foto bukti kini aktif di bawah. Pilih file (JPG/PNG/WEBP/PDF, maks 5MB) lalu klik **Lanjutkan**, atau klik **Lewati Lampiran**.', false);
            b?.setActions([
                { id: 'confirm_attachment', label: 'Lanjutkan ke Konfirmasi' },
                { id: 'skip_attachment', label: 'Lewati Lampiran' },
                { id: 'cancel_wizard', label: 'Batalkan' },
            ]);
            return;
        }

        if (nextStep === 'confirm') {
            const fileObj = wizardState.data.file || null;
            const fileSummary = fileObj ? fileObj.name : 'Tidak ada lampiran';
            const locSummary = wizardState.data.affected_location || 'Belum ditandai di peta';
            const summary = wizardState.mode === 'new'
                ? [
                    '**Ringkasan Laporan Kejadian Baru:**',
                    `- **Judul Kejadian:** ${wizardState.data.new_incident_title}`,
                    `- **Jenis Kejadian:** ${wizardState.data.new_incident_type}`,
                    `- **Lokasi Peta:** ${locSummary}`,
                    `- **Kronologi:** ${wizardState.data.new_incident_description}`,
                    `- **Bukti File:** ${fileSummary}`,
                ].join('\n')
                : [
                    '**Ringkasan Pengajuan Layanan Darurat:**',
                    `- **Insiden Aktif:** ${wizardState.data.incident_label}`,
                    `- **Kategori Layanan:** ${wizardState.data.category_label}`,
                    '- **Penetapan Urgensi:** Disarankan Asisten Sari & ditetapkan Operator Posko',
                    `- **Judul Kebutuhan:** ${wizardState.data.title}`,
                    `- **Lokasi Peta:** ${locSummary}`,
                    `- **Detail:** ${wizardState.data.description}`,
                    `- **Bukti File:** ${fileSummary}`,
                ].join('\n');

            const b = appendChatMessage(summary, false);
            b?.setActions([
                { id: 'submit_wizard', label: wizardState.mode === 'new' ? 'Kirim Laporan Kejadian' : 'Kirim Permohonan Sekarang' },
                { id: 'edit_location', label: 'Ganti Lokasi' },
                ...(wizardState.data.lat ? [{ id: 'clear_location', label: 'Hapus Lokasi' }] : []),
                { id: 'edit_attachment', label: fileObj ? 'Ganti / Pratinjau File' : 'Tambah File' },
                ...(fileObj ? [{ id: 'clear_attachment', label: 'Hapus File' }] : []),
                { id: 'cancel_wizard', label: 'Batalkan' },
            ]);
            b?.setMediaPreview({
                lat: wizardState.data.lat,
                lng: wizardState.data.lng,
                file: fileObj,
            });
        }
    };

    const submitWizard = async () => {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const fd = new FormData();
        fd.append('incident_mode', wizardState.mode);

        if (wizardState.mode === 'new') {
            fd.append('new_incident_title', wizardState.data.new_incident_title || '');
            fd.append('new_incident_type', wizardState.data.new_incident_type || 'Lainnya');
            fd.append('new_incident_location', wizardState.data.affected_location || 'Kota Samarinda');
            if (wizardState.data.lat) fd.append('new_incident_lat', wizardState.data.lat);
            if (wizardState.data.lng) fd.append('new_incident_lng', wizardState.data.lng);
            fd.append('new_incident_description', wizardState.data.new_incident_description || '');
        } else {
            fd.append('incident_id', String(wizardState.data.incident_id || ''));
            fd.append('service_category_id', String(wizardState.data.service_category_id || ''));
            fd.append('title', wizardState.data.title || '');
            fd.append('description', wizardState.data.description || '');
            fd.append('affected_location', wizardState.data.affected_location || 'Kota Samarinda');
            if (wizardState.data.lat) fd.append('lat', wizardState.data.lat);
            if (wizardState.data.lng) fd.append('lng', wizardState.data.lng);
        }

        const fileObj = wizardState.data.file || null;
        if (fileObj) {
            fd.append('attachment', fileObj);
        }

        const botBubble = appendChatMessage('Mengirim data pengajuan Anda...', false);
        try {
            const res = await fetch('/panel/api/assistant/submit-pengajuan', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: fd,
            });
            const json = await res.json();
            if (res.ok && json.ok) {
                const links = json.detail_url ? [{ label: `Lihat ${json.code}`, url: json.detail_url }] : [];
                const actions = Array.isArray(json.actions) ? json.actions : [];
                botBubble?.setText(json.message);
                if (links.length) {
                    botBubble?.setLinks(links);
                }
                if (actions.length) {
                    botBubble?.setActions(actions);
                }
                chatSessionTurns.push({ role: 'assistant', content: json.message, links, actions });
                persistLocalChatSession();
                window.UlinAvatar?.speak(stripMarkdownForSpeech(json.message));
                resetWizard();
                return;
            }
            botBubble?.setText(json.message || 'Gagal mengirim pengajuan. Pastikan semua data telah lengkap.');
        } catch {
            botBubble?.setText('Terjadi gangguan jaringan saat mengirim pengajuan.');
        }
    };

    const handleWizardAction = async (act) => {
        if (!act?.id) return;
        if (act.id === 'cancel_wizard') {
            resetWizard();
            appendChatMessage('Pengisian pengajuan melalui Asisten Chat dibatalkan. Ada lagi yang bisa saya bantu seputar ULin?', false);
            return;
        }
        if (act.id === 'guide_pengajuan') {
            const guide = [
                '**Panduan Step-by-Step Pengajuan ULin:**',
                '1. **Pilih Jenis Pelaporan:** Pilih **Insiden yang Sedang Terjadi** jika kejadian sudah terverifikasi Posko, atau **Laporkan Kejadian Baru** jika insiden belum terdaftar.',
                '2. **Isi Kebutuhan & Urgensi:** Pilih kategori layanan (Dispensasi, Logistik/Masker, Ruang Aman) dan jelaskan kondisi terdampak.',
                '3. **Tandai Lokasi Peta:** Pilih titik koordinat lokasi di Kota Samarinda menggunakan peta interaktif atau GPS.',
                '4. **Unggah Bukti Pendukung:** Lampirkan foto atau PDF kondisi lapangan (maks 5MB).',
                '5. **Kirim & Pantau:** Setelah dikirim, Anda akan mendapatkan kode tiket (`ULIN-YYYY-NNNN`) atau kode laporan (`REP-YYYY-NNNN`) untuk dipantau di menu Pelacakan.',
            ].join('\n');
            const b = appendChatMessage(guide, false);
            b?.setActions([
                { id: 'start_existing', label: 'Ajukan Sekarang (Insiden Aktif)' },
                { id: 'start_new_report', label: 'Laporkan Kejadian Baru' },
            ]);
            window.UlinAvatar?.speak(stripMarkdownForSpeech(guide));
            return;
        }
        if (act.id === 'start_existing') {
            resetWizard();
            wizardState.active = true;
            wizardState.mode = 'existing';
            appendChatMessage('Mulai pengajuan berdasarkan Insiden Aktif', true);
            await advanceWizardStep('choose_incident');
            return;
        }
        if (act.id === 'start_new_report') {
            resetWizard();
            wizardState.active = true;
            wizardState.mode = 'new';
            appendChatMessage('Mulai laporkan kejadian baru', true);
            await advanceWizardStep('input_title');
            return;
        }
        if (act.id === 'pick_incident') {
            wizardState.data.incident_id = act.value;
            wizardState.data.incident_label = act.label;
            appendChatMessage(act.label, true);
            await advanceWizardStep('choose_category');
            return;
        }
        if (act.id === 'pick_category') {
            wizardState.data.service_category_id = act.value;
            wizardState.data.category_label = act.label;
            appendChatMessage(act.label, true);
            await advanceWizardStep('input_title');
            return;
        }
        if (act.id === 'pick_incident_type') {
            wizardState.data.new_incident_type = act.value;
            appendChatMessage(act.value, true);
            await advanceWizardStep('input_description');
            return;
        }
        if (act.id === 'confirm_attachment') {
            const fileObj = wizardState.data.file || null;
            appendChatMessage(fileObj ? `Lampiran dipilih: ${fileObj.name}` : 'Lanjutkan tanpa lampiran', true);
            setChatUploadActive(false);
            await advanceWizardStep('confirm');
            return;
        }
        if (act.id === 'skip_attachment') {
            clearChatFileSelection();
            appendChatMessage('Lewati lampiran bukti', true);
            setChatUploadActive(false);
            await advanceWizardStep('confirm');
            return;
        }
        if (act.id === 'edit_location') {
            wizardState.data.returnToConfirm = true;
            await advanceWizardStep('location');
            return;
        }
        if (act.id === 'clear_location') {
            clearChatMapSelection();
            appendChatMessage('Lokasi peta dihapus.', true);
            await advanceWizardStep('confirm');
            return;
        }
        if (act.id === 'edit_attachment') {
            await advanceWizardStep('attachment');
            return;
        }
        if (act.id === 'clear_attachment') {
            clearChatFileSelection();
            appendChatMessage('Lampiran bukti dihapus.', true);
            await advanceWizardStep('confirm');
            return;
        }
        if (act.id === 'navigate_tool' && act.url) {
            try {
                sessionStorage.setItem(CHAT_RESUME_KEY, JSON.stringify({
                    mode: chatPanel?.getAttribute('data-chat-mode') || 'slide',
                    history: chatSessionTurns.slice(-12),
                    intro: act.intro || `Anda sekarang berada di halaman **${act.page_title || 'ULin'}**.`,
                }));
            } catch {
                // ignore storage errors
            }
            window.location.href = act.url;
            return;
        }
        if (act.id === 'workflow_action' && act.kind && act.code) {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            appendChatMessage(act.label || `Proses ${act.code}`, true);
            const botBubble = appendChatMessage(`Memproses ${act.code}...`, false);
            try {
                const res = await fetch('/panel/api/assistant/workflow-action', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({
                        kind: act.kind,
                        code: act.code,
                        note: act.note || '',
                    }),
                });
                const json = await res.json();
                if (res.ok && json.ok) {
                    botBubble?.setText(json.message || `${act.code} berhasil diperbarui.`);
                    chatSessionTurns.push({ role: 'user', content: act.label || `Proses ${act.code}` });
                    chatSessionTurns.push({ role: 'assistant', content: json.message || `${act.code} berhasil diperbarui.` });
                    persistLocalChatSession();
                    window.UlinAvatar?.speak(stripMarkdownForSpeech(json.message || 'Berhasil diperbarui.'));
                    window.ulinToast?.(json.message || 'Status berhasil diperbarui.');
                    document.dispatchEvent(new CustomEvent('ulin:ticket-updated', {
                        detail: { ticket_code: act.code, kind: act.kind, status: json.status || null },
                    }));
                } else {
                    botBubble?.setText(json.message || 'Tidak dapat memproses tindakan tersebut.');
                }
            } catch {
                botBubble?.setText('Terjadi kesalahan jaringan saat menyimpan pembaruan workflow.');
            }
            return;
        }
        if (act.id === 'open_sari_audit' && act.entity_type && act.code) {
            window.fetchUlinSariAuditPreview?.(act.entity_type, act.code);
            return;
        }
        if (act.id === 'submit_wizard') {
            await submitWizard();
        }
    };

    const buildCompactChatHistory = () =>
        chatHistory
            .slice(-8)
            .filter((t) => t && typeof t.content === 'string' && t.content.trim() !== '')
            .map((t) => ({
                role: t.role === 'assistant' ? 'assistant' : 'user',
                content: t.content.trim().slice(0, 1500),
            }));

    const replyAsistenUlin = async (query, botBubble, streamSpeechToken = null) => {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const cleanQuery = String(query ?? '').trim().slice(0, 3800);
        const compactHistory = buildCompactChatHistory();
        const payload = JSON.stringify({
            message: cleanQuery,
            history: compactHistory,
        });
        let streamHit422 = false;

        try {
            const res = await fetch('/panel/api/assistant/stream', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'text/event-stream',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: payload,
            });
            if (res.status === 401) {
                return {
                    reply: 'Silakan masuk ke panel ULin terlebih dahulu untuk memeriksa data tiket, insiden aktif, atau tugas Anda.',
                    links: [{ label: 'Masuk ke Panel', url: '/panel/login' }],
                };
            }
            if (res.status === 419) {
                return {
                    reply: 'Sesi halaman telah kedaluwarsa. Muat ulang halaman ini terlebih dahulu agar Asisten Sari dapat memproses pertanyaan Anda kembali.',
                    links: [{ label: 'Muat Ulang Halaman', url: window.location.pathname + window.location.search }],
                };
            }
            if (res.status === 422) {
                streamHit422 = true;
            }
            if (res.ok && res.body) {
                const reader = res.body.getReader();
                const decoder = new TextDecoder();
                let sseBuffer = '';
                let fullReply = '';
                let spokenPrefixLen = 0;
                let cleanedReply = null;
                let finalLinks = [];
                let finalActions = [];
                let finalItems = [];
                let finalPreviews = [];
                let finalTool = null;

                const flushIncrementalSpeech = () => {
                    if (streamSpeechToken === null || !window.UlinAvatar?.pushStreamSentence) return;
                    const fenceCount = (fullReply.match(/```/g) || []).length;
                    if (fenceCount % 2 === 1) return;
                    const tail = fullReply.slice(spokenPrefixLen);
                    const match = tail.match(/^([\s\S]{24,}?[.!?\n]+)\s+/);
                    if (match) {
                        const plainChunk = stripMarkdownForSpeech(match[1]).trim();
                        if (plainChunk.length >= 16) {
                            window.UlinAvatar.pushStreamSentence(plainChunk, streamSpeechToken);
                        }
                        spokenPrefixLen += match[0].length;
                    }
                };

                while (true) {
                    const { value, done } = await reader.read();
                    if (done) break;
                    sseBuffer += decoder.decode(value, { stream: true });
                    const lines = sseBuffer.split('\n');
                    sseBuffer = lines.pop() || '';
                    for (const rawLine of lines) {
                        const line = rawLine.trim();
                        if (!line.startsWith('data:')) continue;
                        const dataStr = line.slice(5).trim();
                        if (!dataStr) continue;
                        try {
                            const evt = JSON.parse(dataStr);
                            if (typeof evt.delta === 'string' && evt.delta.length > 0) {
                                fullReply += evt.delta;
                                botBubble?.setText(fullReply);
                                flushIncrementalSpeech();
                            }
                            if (evt.done) {
                                if (typeof evt.cleaned_reply === 'string' && evt.cleaned_reply.trim() !== '') {
                                    cleanedReply = evt.cleaned_reply;
                                }
                                if (Array.isArray(evt.links)) finalLinks = evt.links;
                                if (Array.isArray(evt.actions)) finalActions = evt.actions;
                                if (Array.isArray(evt.items)) finalItems = evt.items;
                                if (Array.isArray(evt.previews)) finalPreviews = evt.previews;
                                if (evt.tool) finalTool = evt.tool;
                            }
                        } catch {
                            // ignore malformed chunk
                        }
                    }
                }
                const resolvedReply = (cleanedReply || fullReply).trim();
                if (resolvedReply !== '') {
                    return {
                        reply: resolvedReply,
                        spoken_prefix_len: spokenPrefixLen,
                        unspoken_tail: fullReply.slice(spokenPrefixLen),
                        links: finalLinks,
                        actions: finalActions,
                        items: finalItems,
                        previews: finalPreviews,
                        tool: finalTool,
                    };
                }
            }
        } catch {
            // Fall through to JSON endpoint
        }

        const postJsonQuery = async (bodyStr) =>
            fetch('/panel/api/assistant', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: bodyStr,
            });

        try {
            let res = await postJsonQuery(
                streamHit422
                    ? JSON.stringify({ message: cleanQuery.slice(0, 1000), history: [] })
                    : payload,
            );
            if (res.status === 422) {
                res = await postJsonQuery(JSON.stringify({ message: cleanQuery.slice(0, 1000), history: [] }));
            }
            if (res.status === 401) {
                return {
                    reply: 'Silakan masuk ke panel ULin terlebih dahulu untuk memeriksa data tiket, insiden aktif, atau tugas Anda.',
                    links: [{ label: 'Masuk ke Panel', url: '/panel/login' }],
                };
            }
            if (res.status === 419) {
                return {
                    reply: 'Sesi halaman telah kedaluwarsa. Muat ulang halaman ini terlebih dahulu agar Asisten Sari dapat memproses pertanyaan Anda kembali.',
                    links: [{ label: 'Muat Ulang Halaman', url: window.location.pathname + window.location.search }],
                };
            }
            if (res.ok) {
                return await res.json();
            }
        } catch {
            // Fallback below
        }
        return {
            reply: 'Layanan Asisten ULin sedang mengalami gangguan koneksi sementara. Silakan coba kirim ulang atau gunakan menu Pelacakan / Pengajuan di sidebar.',
            links: [],
        };
    };

    const handleChatSend = async (text) => {
        const trimmed = text.trim();
        if (!trimmed) return;
        window.UlinAvatar?.unlockAudio?.();
        window.ulinUnlockTtsAudio?.();
        chatUserHasSentLocally = true;
        if (chatPanel && !chatPanel.classList.contains('hidden')) {
            setChatMode('slide');
        }
        appendChatMessage(trimmed, true);
        chatSessionTurns.push({ role: 'user', content: trimmed });
        persistLocalChatSession();

        if (wizardState.active) {
            if (wizardState.step === 'input_title') {
                if (wizardState.mode === 'new') {
                    wizardState.data.new_incident_title = trimmed;
                    await advanceWizardStep('choose_incident_type');
                } else {
                    wizardState.data.title = trimmed;
                    await advanceWizardStep('input_description');
                }
                persistLocalChatSession();
                return;
            }
            if (wizardState.step === 'input_description') {
                if (wizardState.mode === 'new') {
                    wizardState.data.new_incident_description = trimmed;
                } else {
                    wizardState.data.description = trimmed;
                }
                persistLocalChatSession();
                await advanceWizardStep('location');
                return;
            }
        }

        const botBubble = appendChatMessage('Sedang mengetik...', false);
        window.UlinAvatar?.setState('thinking');
        const streamSpeechToken = window.UlinAvatar?.beginStreamSpeech ? window.UlinAvatar.beginStreamSpeech() : null;
        const data = await replyAsistenUlin(trimmed, botBubble, streamSpeechToken);
        const replyText = data?.reply || '-';
        botBubble?.setText(replyText);
        botBubble?.setPreviews?.(data?.previews || []);
        botBubble?.setItems(data?.items || []);
        botBubble?.setLinks(data?.links || []);
        botBubble?.setActions(data?.actions || []);
        chatHistory.push({ role: 'user', content: trimmed });
        chatHistory.push({ role: 'assistant', content: replyText });
        if (chatHistory.length > 10) chatHistory.splice(0, chatHistory.length - 10);
        chatSessionTurns.push({
            role: 'assistant',
            content: replyText,
            items: data?.items || [],
            links: data?.links || [],
            actions: data?.actions || [],
            previews: data?.previews || [],
        });
        persistLocalChatSession();
        if (streamSpeechToken !== null && window.UlinAvatar?.finishStreamSpeech) {
            const tailText = (data?.spoken_prefix_len ?? 0) > 0
                ? stripMarkdownForSpeech(data?.unspoken_tail || '')
                : stripMarkdownForSpeech(replyText);
            window.UlinAvatar.finishStreamSpeech(tailText, streamSpeechToken);
        } else {
            window.UlinAvatar?.speak(stripMarkdownForSpeech(replyText));
        }

        if (data?.tool?.type === 'navigate' && data.tool.url) {
            try {
                sessionStorage.setItem(CHAT_RESUME_KEY, JSON.stringify({
                    mode: chatPanel?.getAttribute('data-chat-mode') || 'slide',
                    history: chatSessionTurns.slice(-12),
                    intro: data.tool.intro || `Anda sekarang berada di halaman **${data.tool.page_title || 'ULin'}**.`,
                }));
            } catch {
                // ignore storage errors
            }
            setTimeout(() => {
                window.location.href = data.tool.url;
            }, 350);
        }
    };

    // Hydrate per-user chat session (local cache immediately, then authoritative per-user DB session)
    let resumedIntroText = null;
    try {
        const resumeRaw = sessionStorage.getItem(CHAT_RESUME_KEY);
        if (resumeRaw && chatPanel) {
            sessionStorage.removeItem(CHAT_RESUME_KEY);
            const resumeData = JSON.parse(resumeRaw);
            setChatOpen(true);
            setChatMode(resumeData.mode || 'slide');
            if (Array.isArray(resumeData.history) && resumeData.history.length > 0) {
                replayStoredTurns(resumeData.history);
            }
            if (resumeData.intro) {
                resumedIntroText = resumeData.intro;
                appendChatMessage(resumeData.intro, false);
                chatHistory.push({ role: 'assistant', content: resumeData.intro });
                chatSessionTurns.push({ role: 'assistant', content: resumeData.intro });
                persistLocalChatSession();
                setTimeout(() => window.UlinAvatar?.speak(stripMarkdownForSpeech(resumeData.intro)), 400);
            }
        } else {
            const cachedRaw = localStorage.getItem(CHAT_STORAGE_KEY);
            if (cachedRaw) {
                const parsedTurns = JSON.parse(cachedRaw);
                if (Array.isArray(parsedTurns) && parsedTurns.length > 0) {
                    replayStoredTurns(parsedTurns);
                }
            }
        }
    } catch {
        // ignore storage errors
    }

    if (chatAccountScope !== 'guest' && (chatMessages || pageChatMessages)) {
        fetch('/panel/api/assistant/session', { headers: { 'Accept': 'application/json' } })
            .then((r) => (r.ok ? r.json() : null))
            .then((sessionData) => {
                if (!sessionData || chatUserHasSentLocally) return;
                const serverTurns = Array.isArray(sessionData.messages) ? sessionData.messages : [];
                replayStoredTurns(serverTurns, sessionData.greeting);
                if (resumedIntroText) {
                    appendChatMessage(resumedIntroText, false);
                    chatHistory.push({ role: 'assistant', content: resumedIntroText });
                    chatSessionTurns.push({ role: 'assistant', content: resumedIntroText });
                    persistLocalChatSession();
                }
            })
            .catch(() => { /* fallback to local per-user cache */ });
    }

    const resetSariSession = async () => {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        let nextGreeting = (pageChatMessages || chatMessages)?.getAttribute('data-default-greeting') || '';
        if (chatAccountScope !== 'guest') {
            try {
                const res = await fetch('/panel/api/assistant/session', {
                    method: 'DELETE',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                });
                if (res.ok) {
                    const data = await res.json();
                    if (data?.greeting) nextGreeting = data.greeting;
                }
            } catch { /* ignore */ }
        }
        try {
            localStorage.removeItem(CHAT_STORAGE_KEY);
            sessionStorage.removeItem(CHAT_RESUME_KEY);
        } catch { /* ignore */ }
        chatUserHasSentLocally = false;
        replayStoredTurns([], nextGreeting);
        window.ulinToast?.('Percakapan baru dengan Asisten Sari sudah dimulai.');
    };

    document.getElementById('asisten-ulin-reset')?.addEventListener('click', resetSariSession);
    document.getElementById('asisten-page-reset')?.addEventListener('click', resetSariSession);

    const pageVoiceBtn = document.getElementById('asisten-page-voice-toggle');
    const syncPageVoiceBtn = () => {
        if (!pageVoiceBtn || !window.UlinAvatar) return;
        const on = Boolean(window.UlinAvatar.isVoiceEnabled?.());
        const span = pageVoiceBtn.querySelector('span');
        if (span) span.textContent = on ? 'Suara Aktif' : 'Suara Mati';
        pageVoiceBtn.setAttribute('aria-pressed', on ? 'true' : 'false');
    };
    if (pageVoiceBtn) {
        syncPageVoiceBtn();
        window.addEventListener('ulin:avatar-voice-change', syncPageVoiceBtn);
        pageVoiceBtn.addEventListener('click', () => {
            window.UlinAvatar?.unlockAudio?.();
            window.UlinAvatar?.toggleVoice?.();
            syncPageVoiceBtn();
        });
    }
    document.getElementById('asisten-page-stop-voice')?.addEventListener('click', () => {
        window.ulinStopTts?.();
    });

    chatForm?.addEventListener('submit', (e) => {
        e.preventDefault();
        if (!chatInput) return;
        handleChatSend(chatInput.value);
        chatInput.value = '';
    });

    pageChatForm?.addEventListener('submit', (e) => {
        e.preventDefault();
        if (!pageChatInput) return;
        handleChatSend(pageChatInput.value);
        pageChatInput.value = '';
    });

    document.querySelectorAll('[data-asisten-page-prompt]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const txt = String(btn.getAttribute('data-asisten-page-prompt') || '').trim();
            if (!txt) return;
            if (pageChatInput) pageChatInput.value = '';
            handleChatSend(txt);
        });
    });

    let quickTypingTimer = null;
    const typeAndSubmitPrompt = (promptText) => {
        const text = String(promptText || '').trim();
        if (!text) return;
        setQuickMenuOpen(false);
        if (quickTypingTimer) {
            clearInterval(quickTypingTimer);
            quickTypingTimer = null;
        }
        if (!chatInput) {
            handleChatSend(text);
            return;
        }
        chatInput.focus();
        chatInput.value = '';
        let idx = 0;
        quickTypingTimer = setInterval(() => {
            idx += 1;
            chatInput.value = text.slice(0, idx);
            if (idx >= text.length) {
                clearInterval(quickTypingTimer);
                quickTypingTimer = null;
                setTimeout(() => {
                    chatInput.value = '';
                    handleChatSend(text);
                }, 120);
            }
        }, 16);
    };

    document.querySelectorAll('[data-asisten-prompt]').forEach((btn) => {
        btn.addEventListener('click', () => {
            typeAndSubmitPrompt(btn.getAttribute('data-asisten-prompt') || '');
        });
    });

    // 6. Real-time relative notification timestamps (max 2 weeks)
    const formatRelativeId = (unixSec) => {
        const diff = Math.max(1, Math.floor(Date.now() / 1000) - unixSec);
        if (diff < 60) return `${diff} detik yang lalu`;
        if (diff < 3600) return `${Math.floor(diff / 60)} menit yang lalu`;
        if (diff < 86400) return `${Math.floor(diff / 3600)} jam yang lalu`;
        const days = Math.min(14, Math.floor(diff / 86400));
        return `${days} hari yang lalu`;
    };

    const refreshNotifTimes = () => {
        document.querySelectorAll('[data-notif-time]').forEach((el) => {
            const ts = parseInt(el.getAttribute('data-notif-time') || '0', 10);
            if (ts > 0) {
                el.textContent = formatRelativeId(ts);
            }
        });
    };

    if (document.querySelector('[data-notif-time]') || document.getElementById('ulin-notif-list')) {
        refreshNotifTimes();
        setInterval(refreshNotifTimes, 5000);
    }

    // 7. Optimized DB polling for personal notifications (pauses when browser tab is hidden)
    const notifList = document.getElementById('ulin-notif-list');
    const pollUrl = notifList?.getAttribute('data-poll-url');
    if (notifList && pollUrl) {
        const pollNotifications = async () => {
            if (document.hidden) return;
            try {
                const res = await fetch(pollUrl, { headers: { Accept: 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                const items = (data.notifications || []).slice(0, 5);
                const unread = Number(data.unread_count ?? items.filter((n) => !n.is_read).length);

                document.querySelectorAll('[data-notif-badge]').forEach((badge) => {
                    badge.textContent = String(unread);
                    badge.classList.toggle('hidden', unread === 0);
                });

                notifList.innerHTML = '';
                if (items.length === 0) {
                    const empty = document.createElement('div');
                    empty.className = 'px-4 py-8 text-center text-xs text-ulin-muted';
                    empty.textContent = 'Belum ada notifikasi baru.';
                    notifList.appendChild(empty);
                    return;
                }

                items.forEach((n) => {
                    const row = document.createElement('a');
                    row.href = n.action_url || '/panel/notifikasi/riwayat';
                    row.className = `block px-3.5 py-3 space-y-1 rounded-lg hover:bg-ulin-sand/50 transition-colors ${!n.is_read ? 'bg-ulin-amber/5 border-l-2 border-ulin-amber' : ''}`;

                    const top = document.createElement('div');
                    top.className = 'flex items-center justify-between gap-2';
                    const titleP = document.createElement('p');
                    titleP.className = 'text-xs font-bold text-ulin-espresso';
                    titleP.textContent = n.title || '';
                    const timeSpan = document.createElement('span');
                    timeSpan.setAttribute('data-notif-time', String(n.timestamp || ''));
                    timeSpan.className = 'text-[10px] tabular-nums text-ulin-muted whitespace-nowrap';
                    timeSpan.textContent = formatRelativeId(Number(n.timestamp || 0));
                    top.append(titleP, timeSpan);

                    const detailP = document.createElement('p');
                    detailP.className = 'text-xs text-ulin-muted leading-relaxed';
                    detailP.textContent = n.detail || '';

                    row.append(top, detailP);
                    notifList.appendChild(row);
                });
            } catch {
                // Ignore transient network errors during background polling
            }
        };

        setInterval(pollNotifications, 15000);
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) pollNotifications();
        });
    }

    // 8. Full 4-Category Accessibility (A11y) Controls — Per-Account Synced, GPU-Composited & Zero-Bug
    const a11yReset = document.getElementById('ulin-a11y-reset');
    const a11ySpeak = document.getElementById('ulin-a11y-speak');
    const a11ySpeakIcon = document.getElementById('ulin-a11y-speak-icon');
    const a11yActiveBadge = document.getElementById('ulin-a11y-active-badge');
    const menuA11yCount = document.getElementById('peralatan-menu-a11y-count');
    const triggerA11yPill = document.getElementById('peralatan-a11y-pill');
    const assistiveBar = document.getElementById('ulin-assistive-touch');
    const assistiveDragBtn = document.getElementById('ulin-assistive-drag');
    const captionBar = document.getElementById('ulin-live-caption-bar');
    const captionText = document.getElementById('ulin-live-caption-text');
    const captionClearBtn = document.getElementById('ulin-live-caption-clear');
    const voiceBar = document.getElementById('ulin-voice-access-bar');
    const voiceMicBtn = document.getElementById('ulin-voice-mic-btn');
    const voiceMicIcon = document.getElementById('ulin-voice-mic-icon');
    const voiceStatusEl = document.getElementById('ulin-voice-status');
    const voiceCloseBtn = document.getElementById('ulin-voice-close-btn');
    const voiceCmdForm = document.getElementById('ulin-voice-cmd-form');
    const voiceCmdInput = document.getElementById('ulin-voice-cmd-input');
    const audioMonoIndicator = document.getElementById('ulin-audio-mono-indicator');
    const audioMonoWaves = document.getElementById('ulin-audio-mono-waves');
    const audioMonoLabel = document.getElementById('ulin-audio-mono-label');

    const accountScope = (window.ULIN_ACCOUNT_SCOPE && String(window.ULIN_ACCOUNT_SCOPE).trim()) || 'guest';
    const isAuthenticatedScope = accountScope.startsWith('user_');
    const a11yKey = `ulin-a11y-prefs:${accountScope}`;
    const a11yTimeoutStorageKey = `ulin-a11y-timeout:${accountScope}`;

    const A11Y_BOOL_KEYS = [
        'tts_enabled',
        'select_speak',
        'contrast',
        'invert',
        'colorblind',
        'extradim',
        'cursor_guide',
        'live_caption',
        'flash_notif',
        'audio_mono',
        'assistive_touch',
        'voice_access',
        'focus',
        'quick_tap',
        'guided_access',
        'spacing',
        'motion',
    ];

    const defaultA11y = {
        scale: '100',
        timeout: '4000',
        tts_rate: '1.0',
        tts_enabled: false,
        select_speak: false,
        contrast: false,
        invert: false,
        colorblind: false,
        extradim: false,
        cursor_guide: false,
        live_caption: false,
        flash_notif: false,
        audio_mono: false,
        assistive_touch: false,
        voice_access: false,
        focus: false,
        quick_tap: false,
        guided_access: false,
        spacing: false,
        motion: false,
        assist_x: null,
        assist_y: null,
    };

    const normalizeA11yPrefs = (raw) => {
        const merged = { ...defaultA11y, ...(raw || {}) };
        merged.scale = ['100', '115', '130', '150'].includes(String(merged.scale || '')) ? String(merged.scale) : '100';
        merged.timeout = ['4000', '10000', '30000'].includes(String(merged.timeout || '')) ? String(merged.timeout) : '4000';
        merged.tts_rate = ['0.85', '1.0', '1.25'].includes(String(merged.tts_rate || '')) ? String(merged.tts_rate) : '1.0';
        A11Y_BOOL_KEYS.forEach((k) => {
            merged[k] = Boolean(merged[k]);
        });
        merged.assist_x = Number.isFinite(Number(merged.assist_x)) && merged.assist_x !== null ? Math.max(0, Math.round(Number(merged.assist_x))) : null;
        merged.assist_y = Number.isFinite(Number(merged.assist_y)) && merged.assist_y !== null ? Math.max(0, Math.round(Number(merged.assist_y))) : null;
        return merged;
    };

    let a11yPrefs = { ...defaultA11y };
    try {
        const serverPrefs = (window.ULIN_USER_A11Y_PREFS && typeof window.ULIN_USER_A11Y_PREFS === 'object')
            ? window.ULIN_USER_A11Y_PREFS
            : {};
        const localRaw = localStorage.getItem(a11yKey);
        const stored = localRaw ? JSON.parse(localRaw) : {};
        a11yPrefs = normalizeA11yPrefs({ ...serverPrefs, ...stored });
        if (!localRaw && Object.keys(serverPrefs).length > 0) {
            localStorage.setItem(a11yKey, JSON.stringify(a11yPrefs));
        }
    } catch {
        a11yPrefs = { ...defaultA11y };
    }

    let a11ySyncTimer = null;
    const syncA11yToServer = (isReset = false) => {
        if (!isAuthenticatedScope) return;
        if (a11ySyncTimer) {
            clearTimeout(a11ySyncTimer);
            a11ySyncTimer = null;
        }
        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const runSync = () => {
            fetch('/panel/api/a11y-preferences', {
                method: isReset ? 'DELETE' : 'POST',
                keepalive: true,
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    ...(csrf ? { 'X-CSRF-TOKEN': csrf } : {}),
                },
                body: isReset ? undefined : JSON.stringify({ preferences: a11yPrefs }),
            }).catch(() => {});
        };
        if (isReset) {
            runSync();
        } else {
            a11ySyncTimer = setTimeout(runSync, 350);
        }
    };

    const saveA11yPrefs = () => {
        a11yPrefs = normalizeA11yPrefs(a11yPrefs);
        try {
            localStorage.setItem(a11yKey, JSON.stringify(a11yPrefs));
            localStorage.setItem(a11yTimeoutStorageKey, String(a11yPrefs.timeout));
        } catch { /* ignore storage quota errors */ }
        syncA11yToServer(false);
    };

    let cachedVoices = ('speechSynthesis' in window) ? (window.speechSynthesis.getVoices?.() || []) : [];
    if ('speechSynthesis' in window) {
        window.speechSynthesis.addEventListener?.('voiceschanged', () => {
            cachedVoices = window.speechSynthesis.getVoices?.() || [];
        });
    }

    let activeTtsAudio = null;
    let activeTtsAudioUrl = null;
    let activeTtsAbort = null;
    let activeAudioSettle = null;
    let activeUtterances = [];
    let chromeKeepAliveTimer = null;
    let focusTtsTimer = null;
    let isPageReading = false;
    let isPriorityTts = false;
    let ttsGenId = 0;
    let synthCancelledAt = 0;
    let lastSpokenText = '';
    let lastSpokenAt = 0;

    // Client-side in-memory LRU cache for instant 0ms replay of repeated TTS labels/chunks
    const ttsClientBlobCache = new Map();
    const MAX_TTS_BLOB_CACHE = 48;

    // Web Audio API Mono Downmix & Safe Amplifier graph (lazily attached only when audio_mono is enabled)
    let ttsAudioCtx = null;
    let ttsMediaSource = null;
    let ttsMonoGain = null;
    let ttsCompressor = null;
    let ttsPassthroughGain = null;
    let ttsMonoGraphMode = null;

    const SILENT_WAV_URI = 'data:audio/wav;base64,UklGRigAAABXQVZFZm10IBIAAAABAAEARKwAAIhYAQACABAAAABkYXRhAgAAAAEA';
    const sharedTtsAudio = typeof Audio !== 'undefined' ? new Audio() : null;
    let sharedTtsAudioUnlocked = false;
    if (sharedTtsAudio) {
        sharedTtsAudio.preload = 'auto';
    }

    const setAudioMonoSpeakingState = (speaking) => {
        if (!audioMonoIndicator) return;
        if (audioMonoWaves) {
            audioMonoWaves.classList.toggle('opacity-100', Boolean(speaking));
            audioMonoWaves.classList.toggle('opacity-45', !speaking);
        }
        if (audioMonoLabel) {
            audioMonoLabel.textContent = speaking
                ? 'Mono + Amplifier · Sedang Berbicara'
                : 'Mono + Amplifier Siaga';
        }
    };

    const syncWebAudioMonoGraph = () => {
        if (!sharedTtsAudio) return;
        const wantMono = Boolean(a11yPrefs.audio_mono);
        if (!wantMono && !ttsAudioCtx) return;

        const AudioCtx = window.AudioContext || window.webkitAudioContext;
        if (!AudioCtx) return;

        try {
            if (!ttsAudioCtx) {
                ttsAudioCtx = new AudioCtx();
                ttsMediaSource = ttsAudioCtx.createMediaElementSource(sharedTtsAudio);

                ttsMonoGain = ttsAudioCtx.createGain();
                ttsMonoGain.channelCount = 1;
                ttsMonoGain.channelCountMode = 'explicit';
                ttsMonoGain.channelInterpretation = 'speakers';
                ttsMonoGain.gain.value = 1.38;

                ttsCompressor = ttsAudioCtx.createDynamicsCompressor();
                ttsCompressor.threshold.value = -16;
                ttsCompressor.knee.value = 18;
                ttsCompressor.ratio.value = 4;
                ttsCompressor.attack.value = 0.003;
                ttsCompressor.release.value = 0.2;

                ttsPassthroughGain = ttsAudioCtx.createGain();
                ttsPassthroughGain.gain.value = 1.0;
            }

            if (ttsAudioCtx.state === 'suspended') {
                ttsAudioCtx.resume().catch(() => {});
            }

            const targetMode = wantMono ? 'mono' : 'stereo';
            if (ttsMonoGraphMode === targetMode) return;

            try { ttsMediaSource.disconnect(); } catch { /* ignore */ }
            try { ttsMonoGain.disconnect(); } catch { /* ignore */ }
            try { ttsCompressor.disconnect(); } catch { /* ignore */ }
            try { ttsPassthroughGain.disconnect(); } catch { /* ignore */ }

            if (wantMono) {
                ttsMediaSource.connect(ttsMonoGain);
                ttsMonoGain.connect(ttsCompressor);
                ttsCompressor.connect(ttsAudioCtx.destination);
            } else {
                ttsMediaSource.connect(ttsPassthroughGain);
                ttsPassthroughGain.connect(ttsAudioCtx.destination);
            }
            ttsMonoGraphMode = targetMode;
        } catch {
            // Leave native audio playback untouched if Web Audio graph is unavailable
        }
    };

    const unlockSharedTtsAudio = () => {
        if (!sharedTtsAudio) return;
        try {
            if (!sharedTtsAudioUnlocked && !activeTtsAudio) {
                sharedTtsAudioUnlocked = true;
                sharedTtsAudio.src = SILENT_WAV_URI;
                sharedTtsAudio.muted = true;
                const p = sharedTtsAudio.play();
                if (p && typeof p.then === 'function') {
                    p.then(() => {
                        if (!activeTtsAudio) {
                            sharedTtsAudio.pause();
                            sharedTtsAudio.currentTime = 0;
                            sharedTtsAudio.muted = false;
                        }
                    }).catch(() => {
                        sharedTtsAudioUnlocked = false;
                    });
                }
            }
            if (ttsAudioCtx && ttsAudioCtx.state === 'suspended') {
                ttsAudioCtx.resume().catch(() => {});
            }
        } catch { /* ignore */ }
    };
    window.ulinUnlockTtsAudio = unlockSharedTtsAudio;
    document.addEventListener('pointerdown', unlockSharedTtsAudio, { once: true, passive: true });
    document.addEventListener('keydown', unlockSharedTtsAudio, { once: true, passive: true });

    const splitTtsChunks = (text, maxChars = 400, firstMaxChars = 0) => {
        const clean = String(text || '').replace(/\s+/g, ' ').trim();
        if (!clean) return [];
        const firstLimit = firstMaxChars > 0 ? firstMaxChars : maxChars;
        if (clean.length <= firstLimit) return [clean];

        const sentences = clean.split(/(?<=[.!?;\n,])\s+/);
        const chunks = [];
        let current = '';

        const currentLimit = () => (chunks.length === 0 ? firstLimit : maxChars);

        for (const rawSentence of sentences) {
            const sentence = rawSentence.trim();
            if (!sentence) continue;

            const limit = currentLimit();
            if (sentence.length > limit) {
                if (current) {
                    chunks.push(current);
                    current = '';
                }
                const words = sentence.split(/\s+/);
                let part = '';
                for (const word of words) {
                    const wLimit = currentLimit();
                    const candidate = part ? `${part} ${word}` : word;
                    if (candidate.length <= wLimit) {
                        part = candidate;
                    } else {
                        if (part) chunks.push(part);
                        part = word.length > currentLimit() ? word.slice(0, currentLimit()) : word;
                    }
                }
                if (part) current = part;
                continue;
            }

            const candidate = current ? `${current} ${sentence}` : sentence;
            if (candidate.length <= currentLimit()) {
                current = candidate;
            } else {
                if (current) chunks.push(current);
                current = sentence;
            }
        }
        if (current) chunks.push(current);
        return chunks;
    };
    window.ulinSplitTtsChunks = splitTtsChunks;

    const stopChromeKeepAlive = () => {
        if (chromeKeepAliveTimer) {
            clearInterval(chromeKeepAliveTimer);
            chromeKeepAliveTimer = null;
        }
    };

    const startChromeKeepAlive = () => {
        stopChromeKeepAlive();
        if (!('speechSynthesis' in window)) return;
        chromeKeepAliveTimer = setInterval(() => {
            try {
                if (window.speechSynthesis.speaking && !window.speechSynthesis.paused) {
                    window.speechSynthesis.pause();
                    window.speechSynthesis.resume();
                } else if (!window.speechSynthesis.speaking) {
                    stopChromeKeepAlive();
                }
            } catch { /* ignore */ }
        }, 9000);
    };

    const syncSpeakButton = (reading) => {
        isPageReading = Boolean(reading);
        if (a11ySpeak) {
            const labelSpan = a11ySpeak.querySelector('span');
            if (labelSpan) {
                labelSpan.textContent = isPageReading ? 'Hentikan Bacaan Halaman' : 'Pembaca Layar (Bacakan Halaman)';
            }
            a11ySpeak.setAttribute('aria-pressed', isPageReading ? 'true' : 'false');
            a11ySpeak.classList.toggle('ring-2', isPageReading);
            a11ySpeak.classList.toggle('ring-amber-400', isPageReading);
        }
        if (a11ySpeakIcon) {
            a11ySpeakIcon.className = isPageReading ? 'fa-solid fa-stop' : 'fa-solid fa-volume-high';
        }
        const assistSpeakIcon = assistiveBar?.querySelector('[data-assist-action="speak"] i');
        if (assistSpeakIcon) {
            assistSpeakIcon.className = isPageReading ? 'fa-solid fa-stop text-xs text-amber-300' : 'fa-solid fa-volume-high text-xs';
        }
    };

    window.ulinSetPriorityTts = (active) => {
        isPriorityTts = Boolean(active);
    };

    const stopAllTts = (opts = {}) => {
        ttsGenId += 1;
        isPriorityTts = false;
        if (focusTtsTimer) {
            clearTimeout(focusTtsTimer);
            focusTtsTimer = null;
        }
        stopChromeKeepAlive();
        if (activeTtsAbort) {
            try { activeTtsAbort.abort(); } catch { /* ignore */ }
            activeTtsAbort = null;
        }
        if (activeAudioSettle) {
            const settleNow = activeAudioSettle;
            activeAudioSettle = null;
            settleNow(false);
        }
        if (activeTtsAudio) {
            try {
                activeTtsAudio.pause();
                activeTtsAudio.currentTime = 0;
                activeTtsAudio.removeAttribute('src');
            } catch { /* ignore */ }
            activeTtsAudio = null;
        }
        if (activeTtsAudioUrl) {
            try { URL.revokeObjectURL(activeTtsAudioUrl); } catch { /* ignore */ }
            activeTtsAudioUrl = null;
        }
        activeUtterances = [];
        if ('speechSynthesis' in window) {
            try {
                if (window.speechSynthesis.speaking || window.speechSynthesis.pending || window.speechSynthesis.paused) {
                    window.speechSynthesis.cancel();
                    synthCancelledAt = Date.now();
                }
            } catch { /* ignore */ }
        }
        if (!opts?.keepAvatar) {
            window.UlinAvatar?.stopSpeech?.({ skipGlobalStop: true });
        }
        setAudioMonoSpeakingState(false);
        syncSpeakButton(false);
    };
    window.ulinStopTts = stopAllTts;

    const pickBrowserVoice = (utt, cfg) => {
        const voices = window.speechSynthesis.getVoices?.() || cachedVoices;
        if (!voices.length) return;
        if (cfg.speakerName) {
            const exactVoice = voices.find((v) => v.name === cfg.speakerName);
            if (exactVoice) {
                utt.voice = exactVoice;
                utt.lang = exactVoice.lang || utt.lang;
                return;
            }
        }
        const langPrefix = (utt.lang || 'id').split('-')[0].toLowerCase();
        const matching = voices.filter((v) => (v.lang || '').toLowerCase().startsWith(langPrefix) || (langPrefix === 'id' && (v.lang || '').toLowerCase().startsWith('ms')));
        const pool = matching.length ? matching : voices;
        const isMale = cfg.gender === 'male';
        const picked = pool.find((v) => {
            const n = (v.name || '').toLowerCase();
            return isMale
                ? (n.includes('male') || n.includes('ardi') || n.includes('andika') || n.includes('david') || n.includes('guy') || n.includes('man'))
                : (n.includes('female') || n.includes('gadis') || n.includes('damayanti') || n.includes('siti') || n.includes('aria') || n.includes('zira') || n.includes('jenny') || n.includes('woman'));
        }) || (matching.length ? matching[0] : null);
        if (picked) utt.voice = picked;
    };

    const speakBrowserFallback = (text, cfg, onDone = null, expectedGen = ttsGenId, onStarted = null) => {
        const chunks = splitTtsChunks(text, 180);
        if (!chunks.length || !('speechSynthesis' in window)) {
            onDone?.();
            return;
        }

        let idx = 0;
        let startedNotified = false;

        const speakNextChunk = () => {
            if (expectedGen !== ttsGenId) return;
            if (idx >= chunks.length) {
                stopChromeKeepAlive();
                activeUtterances = [];
                onDone?.();
                return;
            }

            const sinceCancel = Date.now() - synthCancelledAt;
            if (sinceCancel < 75) {
                setTimeout(() => {
                    if (expectedGen === ttsGenId) speakNextChunk();
                }, 75 - sinceCancel);
                return;
            }

            const chunkText = chunks[idx++];
            if (captionText && a11yPrefs.live_caption) {
                captionText.textContent = chunkText;
            }
            const utt = new SpeechSynthesisUtterance(chunkText);
            utt.lang = cfg.lang || 'id-ID';
            utt.pitch = Number(cfg.pitch || 1.0);
            utt.rate = Math.max(0.55, Math.min(1.8, Number(cfg.effectiveRate || cfg.rate || 1.0)));
            utt.volume = a11yPrefs.audio_mono ? 1.0 : 0.95;
            pickBrowserVoice(utt, cfg);

            activeUtterances.push(utt);
            let settled = false;
            let hasStarted = false;
            const queuedAt = Date.now();
            const settle = () => {
                if (settled) return;
                settled = true;
                activeUtterances = activeUtterances.filter((u) => u !== utt);
                if (expectedGen === ttsGenId) speakNextChunk();
            };

            const maxWaitMs = Math.max(12000, chunkText.length * 165);
            const stallCheck = setInterval(() => {
                if (expectedGen !== ttsGenId) {
                    clearInterval(stallCheck);
                    return;
                }
                const elapsed = Date.now() - queuedAt;
                if ((hasStarted || elapsed > 3000) && !window.speechSynthesis.speaking && !window.speechSynthesis.pending) {
                    clearInterval(stallCheck);
                    clearTimeout(hardTimer);
                    settle();
                }
            }, 900);
            const hardTimer = setTimeout(() => {
                clearInterval(stallCheck);
                settle();
            }, maxWaitMs);

            utt.onstart = () => {
                hasStarted = true;
                setAudioMonoSpeakingState(true);
                if (!startedNotified && expectedGen === ttsGenId) {
                    startedNotified = true;
                    onStarted?.();
                }
            };
            utt.onend = () => {
                clearInterval(stallCheck);
                clearTimeout(hardTimer);
                settle();
            };
            utt.onerror = () => {
                clearInterval(stallCheck);
                clearTimeout(hardTimer);
                settle();
            };

            startChromeKeepAlive();
            try {
                if (window.speechSynthesis.paused) {
                    window.speechSynthesis.resume();
                }
                window.speechSynthesis.speak(utt);
            } catch {
                clearInterval(stallCheck);
                clearTimeout(hardTimer);
                settle();
            }
        };

        speakNextChunk();
    };

    const fetchTtsAudioBlob = async (chunk, cfg, parentSignal) => {
        const rateNum = Math.max(0.5, Math.min(2.0, Number(cfg.effectiveRate || cfg.userRate || cfg.rate || 1.0)));
        const cacheKey = `${cfg.profile || 'ramah_jelas'}|${cfg.speaker || 'sari_wanita_id'}|${rateNum.toFixed(2)}|${chunk}`;
        if (ttsClientBlobCache.has(cacheKey)) {
            const hit = ttsClientBlobCache.get(cacheKey);
            ttsClientBlobCache.delete(cacheKey);
            ttsClientBlobCache.set(cacheKey, hit);
            return hit;
        }

        const pageCsrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const timeoutCtrl = new AbortController();
        const abortFromParent = () => timeoutCtrl.abort();
        parentSignal?.addEventListener('abort', abortFromParent, { once: true });
        const timer = setTimeout(() => timeoutCtrl.abort(), 14000);
        try {
            const res = await fetch('/panel/api/tts', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'audio/mpeg, application/json',
                    ...(pageCsrf ? { 'X-CSRF-TOKEN': pageCsrf } : {}),
                },
                body: JSON.stringify({
                    text: chunk,
                    profile: cfg.profile || 'ramah_jelas',
                    speaker: cfg.speaker || 'sari_wanita_id',
                    rate: rateNum,
                }),
                signal: timeoutCtrl.signal,
            });
            if (!res.ok) return null;
            const ctype = (res.headers.get('content-type') || '').toLowerCase();
            if (!ctype.startsWith('audio/')) return null;
            const blob = await res.blob();
            if (!blob || blob.size <= 256) return null;

            if (ttsClientBlobCache.size >= MAX_TTS_BLOB_CACHE) {
                const oldestKey = ttsClientBlobCache.keys().next().value;
                if (oldestKey !== undefined) ttsClientBlobCache.delete(oldestKey);
            }
            ttsClientBlobCache.set(cacheKey, blob);
            return blob;
        } finally {
            clearTimeout(timer);
            parentSignal?.removeEventListener('abort', abortFromParent);
        }
    };

    const speakText = (text, customCfg = null, options = {}) => {
        const cleanText = String(text || '').replace(/\s+/g, ' ').trim();
        if (!cleanText) return;

        const now = Date.now();
        if (!options.force && cleanText === lastSpokenText && now - lastSpokenAt < 350) {
            return;
        }
        lastSpokenText = cleanText;
        lastSpokenAt = now;

        const baseCfg = customCfg || window.ULIN_TTS_CONFIG || { profile: 'ramah_jelas', speaker: 'sari_wanita_id', lang: 'id-ID', pitch: 1.0, rate: 1.0, gender: 'female' };
        const personalRate = customCfg && customCfg.userRate !== undefined ? 1.0 : Number(a11yPrefs.tts_rate || 1.0);
        const cfg = {
            ...baseCfg,
            effectiveRate: Math.max(0.55, Math.min(1.8, Number(baseCfg.userRate || baseCfg.rate || 1.0) * personalRate)),
        };

        stopAllTts();
        unlockSharedTtsAudio();
        syncWebAudioMonoGraph();
        const myGen = ttsGenId;

        const readingPage = Boolean(options.pageReading);
        isPriorityTts = Boolean(readingPage || options.priority || customCfg || typeof options.onEnd === 'function');
        if (readingPage) {
            syncSpeakButton(true);
        }

        const onDone = () => {
            if (myGen !== ttsGenId) return;
            isPriorityTts = false;
            setAudioMonoSpeakingState(false);
            if (readingPage) syncSpeakButton(false);
            if (typeof options.onEnd === 'function') options.onEnd();
        };
        const onStart = () => {
            if (myGen !== ttsGenId) return;
            setAudioMonoSpeakingState(true);
            if (typeof options.onStart === 'function') options.onStart();
        };

        if (captionText && a11yPrefs.live_caption) {
            captionText.textContent = cleanText;
        }

        if (!cfg.speakerName && sharedTtsAudio) {
            const chunks = splitTtsChunks(cleanText.slice(0, 2400), 280, 95);
            const ctrl = new AbortController();
            activeTtsAbort = ctrl;

            (async () => {
                let startedOnce = false;
                const prefetchMap = new Map();
                const schedulePrefetch = (index) => {
                    if (index < chunks.length && !prefetchMap.has(index)) {
                        prefetchMap.set(index, fetchTtsAudioBlob(chunks[index], cfg, ctrl.signal).catch(() => null));
                    }
                };
                schedulePrefetch(0);
                schedulePrefetch(1);

                for (let i = 0; i < chunks.length; i++) {
                    if (myGen !== ttsGenId) return;
                    schedulePrefetch(i + 1);
                    schedulePrefetch(i + 2);

                    const blob = await prefetchMap.get(i);
                    prefetchMap.delete(i);
                    if (myGen !== ttsGenId) return;

                    if (!blob) {
                        const remaining = chunks.slice(i).join(' ');
                        speakBrowserFallback(remaining, cfg, onDone, myGen, startedOnce ? null : onStart);
                        return;
                    }

                    if (captionText && a11yPrefs.live_caption && chunks.length > 1) {
                        captionText.textContent = chunks[i];
                    }

                    const played = await new Promise((resolve) => {
                        if (myGen !== ttsGenId) {
                            resolve(false);
                            return;
                        }
                        const blobUrl = URL.createObjectURL(blob);
                        activeTtsAudioUrl = blobUrl;
                        const audio = sharedTtsAudio;
                        activeTtsAudio = audio;

                        let chunkSettled = false;
                        let startedChunk = false;
                        let maxTimer = null;
                        let startupTimer = null;

                        const finishChunk = (ok) => {
                            if (chunkSettled) return;
                            chunkSettled = true;
                            if (maxTimer) clearTimeout(maxTimer);
                            if (startupTimer) clearTimeout(startupTimer);
                            audio.removeEventListener('loadedmetadata', handleMeta);
                            audio.removeEventListener('playing', handlePlaying);
                            audio.removeEventListener('ended', handleEnded);
                            audio.removeEventListener('error', handleError);
                            if (activeAudioSettle === finishChunk) activeAudioSettle = null;
                            if (activeTtsAudio === audio) activeTtsAudio = null;
                            if (activeTtsAudioUrl === blobUrl) {
                                try { URL.revokeObjectURL(blobUrl); } catch { /* ignore */ }
                                activeTtsAudioUrl = null;
                            }
                            resolve(ok);
                        };

                        const scheduleMax = (ms) => {
                            if (maxTimer) clearTimeout(maxTimer);
                            maxTimer = setTimeout(() => finishChunk(true), ms);
                        };

                        const handleMeta = () => {
                            if (Number.isFinite(audio.duration) && audio.duration > 0) {
                                scheduleMax(Math.ceil(audio.duration * 1000) + 4500);
                            }
                        };
                        const handlePlaying = () => {
                            startedChunk = true;
                            if (startupTimer) {
                                clearTimeout(startupTimer);
                                startupTimer = null;
                            }
                            setAudioMonoSpeakingState(true);
                            if (!startedOnce && myGen === ttsGenId) {
                                startedOnce = true;
                                onStart();
                            }
                        };
                        const handleEnded = () => finishChunk(true);
                        const handleError = () => finishChunk(false);

                        activeAudioSettle = finishChunk;
                        audio.addEventListener('loadedmetadata', handleMeta);
                        audio.addEventListener('playing', handlePlaying);
                        audio.addEventListener('ended', handleEnded, { once: true });
                        audio.addEventListener('error', handleError, { once: true });

                        scheduleMax(Math.max(22000, chunks[i].length * 240));
                        startupTimer = setTimeout(() => {
                            if (!startedChunk && myGen === ttsGenId) {
                                finishChunk(false);
                            }
                        }, 4500);

                        audio.muted = false;
                        audio.volume = 1.0;
                        audio.src = blobUrl;
                        audio.play().catch(() => finishChunk(false));
                    });

                    if (myGen !== ttsGenId) return;
                    if (!played) {
                        const remaining = chunks.slice(i).join(' ');
                        speakBrowserFallback(remaining, cfg, onDone, myGen, startedOnce ? null : onStart);
                        return;
                    }
                }

                onDone();
            })();
            return;
        }

        speakBrowserFallback(cleanText, cfg, onDone, myGen, onStart);
    };
    window.ulinSpeakText = speakText;

    // 60fps GPU Cursor Guide listener (attached ONLY when cursor_guide is active => 0% idle overhead)
    let cursorGuideListening = false;
    let cursorGuideRaf = 0;
    let pendingGuideY = -120;

    const flushCursorGuideY = () => {
        cursorGuideRaf = 0;
        document.documentElement.style.setProperty('--a11y-guide-y', `${Math.max(0, pendingGuideY - 19)}px`);
    };

    const handleCursorGuidePointer = (e) => {
        pendingGuideY = e.clientY;
        if (!cursorGuideRaf) {
            cursorGuideRaf = requestAnimationFrame(flushCursorGuideY);
        }
    };

    const handleCursorGuideFocus = (e) => {
        if (!(e.target instanceof HTMLElement)) return;
        const rect = e.target.getBoundingClientRect();
        if (rect.height > 0 && rect.top >= 0 && rect.top <= window.innerHeight) {
            pendingGuideY = Math.round(rect.top + Math.min(rect.height / 2, 24));
            if (!cursorGuideRaf) {
                cursorGuideRaf = requestAnimationFrame(flushCursorGuideY);
            }
        }
    };

    const syncCursorGuideListener = (enabled) => {
        if (enabled && !cursorGuideListening) {
            cursorGuideListening = true;
            window.addEventListener('pointermove', handleCursorGuidePointer, { passive: true });
            document.addEventListener('focusin', handleCursorGuideFocus, { passive: true });
        } else if (!enabled && cursorGuideListening) {
            cursorGuideListening = false;
            window.removeEventListener('pointermove', handleCursorGuidePointer);
            document.removeEventListener('focusin', handleCursorGuideFocus);
            if (cursorGuideRaf) {
                cancelAnimationFrame(cursorGuideRaf);
                cursorGuideRaf = 0;
            }
            document.documentElement.style.setProperty('--a11y-guide-y', '-120px');
        }
    };

    // Voice Access (Web Speech API + text command fallback)
    const SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition || null;
    let voiceRecognition = null;
    let voiceMicPaused = false;

    const updateVoiceUiState = (statusMsg, listening = false) => {
        if (voiceStatusEl && statusMsg) {
            voiceStatusEl.textContent = statusMsg;
        }
        if (voiceMicBtn) {
            voiceMicBtn.classList.toggle('bg-emerald-600', listening);
            voiceMicBtn.classList.toggle('animate-pulse', listening);
            voiceMicBtn.classList.toggle('bg-[#9E5A28]', !listening);
        }
        if (voiceMicIcon) {
            voiceMicIcon.className = listening ? 'fa-solid fa-microphone-lines text-[11px]' : 'fa-solid fa-microphone-slash text-[11px]';
        }
    };

    const executeVoiceCommand = (rawInput) => {
        const cmd = String(rawInput || '').toLowerCase().replace(/[^\p{L}\p{N}\s]/gu, ' ').replace(/\s+/g, ' ').trim();
        if (!cmd) return false;

        const notifyCmd = (msg) => {
            updateVoiceUiState(`Perintah dijalankan: "${rawInput.trim()}"`, Boolean(voiceRecognition && !voiceMicPaused));
            window.ulinToast?.(msg);
        };

        if (/\b(berhenti|stop|diam|hening)\b/.test(cmd)) {
            stopAllTts();
            notifyCmd('Pembacaan suara dihentikan.');
            return true;
        }
        if (/\b(bacakan|baca halaman|pembaca layar)\b/.test(cmd)) {
            notifyCmd('Membacakan ringkasan halaman.');
            a11ySpeak?.click();
            return true;
        }
        if (/\b(atas|ke atas|gulir atas)\b/.test(cmd)) {
            window.scrollTo({ top: 0, behavior: a11yPrefs.motion ? 'auto' : 'smooth' });
            notifyCmd('Menggulir ke bagian atas halaman.');
            return true;
        }
        if (/\b(bawah|ke bawah|gulir bawah)\b/.test(cmd)) {
            window.scrollTo({ top: document.body.scrollHeight, behavior: a11yPrefs.motion ? 'auto' : 'smooth' });
            notifyCmd('Menggulir ke bagian bawah halaman.');
            return true;
        }
        if (/\b(kembali|mundur|sebelumnya)\b/.test(cmd)) {
            notifyCmd('Kembali ke halaman sebelumnya.');
            window.history.back();
            return true;
        }
        if (/\b(mode gelap|tema gelap|gelap)\b/.test(cmd)) {
            document.documentElement.classList.add('dark');
            localStorage.setItem('ulin-theme', 'dark');
            syncThemeIcon(true);
            notifyCmd('Mode Gelap diaktifkan.');
            return true;
        }
        if (/\b(mode terang|tema terang|terang)\b/.test(cmd)) {
            document.documentElement.classList.remove('dark');
            localStorage.setItem('ulin-theme', 'light');
            syncThemeIcon(false);
            notifyCmd('Mode Terang diaktifkan.');
            return true;
        }
        if (/\b(kontras)\b/.test(cmd)) {
            a11yPrefs.contrast = !a11yPrefs.contrast;
            saveA11yPrefs();
            applyA11y();
            notifyCmd(`Teks Kontras Tinggi ${a11yPrefs.contrast ? 'diaktifkan' : 'dimatikan'}.`);
            return true;
        }
        if (/\b(asisten|chat sari|buka sari)\b/.test(cmd)) {
            setChatOpen(true);
            notifyCmd('Membuka Asisten Sari.');
            return true;
        }
        if (/\b(panduan|tutorial)\b/.test(cmd)) {
            setPanduanOpen(true);
            notifyCmd('Membuka Panduan Sistem.');
            return true;
        }
        if (/\b(aksesibilitas)\b/.test(cmd)) {
            setA11yOpen(true);
            notifyCmd('Membuka panel Aksesibilitas.');
            return true;
        }
        if (/\b(tutup)\b/.test(cmd)) {
            setMenuOpen(false);
            setChatOpen(false);
            setPanduanOpen(false);
            setA11yOpen(false);
            notifyCmd('Menutup panel mengambang.');
            return true;
        }

        const navRoutes = [
            { pattern: /\b(dashboard|dasbor)\b/, url: isAuthenticatedScope ? '/panel/dashboard' : '/' },
            { pattern: /\b(beranda|halaman utama)\b/, url: '/' },
            { pattern: /\b(pengajuan|ajukan|laporkan)\b/, url: isAuthenticatedScope ? '/panel/pengajuan' : '/darurat' },
            { pattern: /\b(pelacakan|lacak)\b/, url: '/panel/pelacakan' },
            { pattern: /\b(verifikasi|triase)\b/, url: '/panel/verifikasi-triase' },
            { pattern: /\b(persetujuan)\b/, url: '/panel/persetujuan' },
            { pattern: /\b(tindak lanjut|kanban)\b/, url: '/panel/tindak-lanjut' },
            { pattern: /\b(peta|map)\b/, url: '/panel/peta-respons' },
            { pattern: /\b(audit)\b/, url: '/panel/audit-trail' },
            { pattern: /\b(laporan)\b/, url: '/panel/laporan' },
            { pattern: /\b(notifikasi)\b/, url: '/panel/notifikasi/riwayat' },
            { pattern: /\b(pengaturan)\b/, url: '/panel/pengaturan' },
            { pattern: /\b(profil)\b/, url: '/panel/profil' },
            { pattern: /\b(login|masuk)\b/, url: '/panel/login' },
        ];

        for (const item of navRoutes) {
            if (item.pattern.test(cmd)) {
                if (item.url === '/darurat') {
                    const laporkanBtn = document.querySelector('[data-open-laporkan]');
                    if (laporkanBtn instanceof HTMLElement) {
                        laporkanBtn.click();
                        notifyCmd('Membuka formulir Laporkan.');
                        return true;
                    }
                }
                notifyCmd(`Menavigasi ke ${item.url}...`);
                window.location.href = item.url;
                return true;
            }
        }

        updateVoiceUiState(`Perintah "${rawInput.trim()}" belum dikenali. Coba: Dashboard, Pengajuan, Pelacakan, Peta, Bacakan, Atas, Bawah.`, Boolean(voiceRecognition && !voiceMicPaused));
        return false;
    };

    const stopVoiceAccessEngine = () => {
        if (voiceRecognition) {
            const rec = voiceRecognition;
            voiceRecognition = null;
            rec.onend = null;
            rec.onerror = null;
            rec.onresult = null;
            try { rec.stop(); } catch { /* ignore */ }
        }
        updateVoiceUiState('Mikrofon dijeda. Ketik perintah atau klik ikon mikrofon.', false);
    };

    const startVoiceAccessEngine = () => {
        if (!a11yPrefs.voice_access) return;
        if (!SpeechRec) {
            updateVoiceUiState('Browser ini tidak mendukung mikrofon Web Speech. Gunakan kotak perintah cepat di bawah.', false);
            return;
        }
        if (voiceRecognition || voiceMicPaused) return;

        try {
            const rec = new SpeechRec();
            rec.lang = 'id-ID';
            rec.continuous = true;
            rec.interimResults = false;
            rec.maxAlternatives = 1;

            rec.onstart = () => {
                updateVoiceUiState('Mendengarkan perintah suara bahasa Indonesia...', true);
            };
            rec.onresult = (event) => {
                const last = event.results?.[event.results.length - 1];
                const transcript = last?.[0]?.transcript?.trim() || '';
                if (transcript) {
                    executeVoiceCommand(transcript);
                }
            };
            rec.onerror = (ev) => {
                if (ev.error === 'not-allowed' || ev.error === 'service-not-allowed') {
                    voiceMicPaused = true;
                    voiceRecognition = null;
                    updateVoiceUiState('Izin mikrofon ditolak browser. Gunakan kotak perintah cepat di bawah.', false);
                }
            };
            rec.onend = () => {
                voiceRecognition = null;
                if (a11yPrefs.voice_access && !voiceMicPaused && document.visibilityState === 'visible') {
                    setTimeout(() => {
                        if (a11yPrefs.voice_access && !voiceMicPaused) startVoiceAccessEngine();
                    }, 450);
                } else {
                    updateVoiceUiState('Mikrofon siaga. Klik ikon mikrofon untuk mulai bicara.', false);
                }
            };

            voiceRecognition = rec;
            rec.start();
        } catch {
            voiceRecognition = null;
            updateVoiceUiState('Gunakan kotak perintah cepat di bawah untuk navigasi.', false);
        }
    };

    voiceMicBtn?.addEventListener('click', () => {
        if (!SpeechRec) {
            voiceCmdInput?.focus();
            return;
        }
        if (voiceRecognition) {
            voiceMicPaused = true;
            stopVoiceAccessEngine();
        } else {
            voiceMicPaused = false;
            startVoiceAccessEngine();
        }
    });

    voiceCloseBtn?.addEventListener('click', () => {
        a11yPrefs.voice_access = false;
        voiceMicPaused = false;
        stopVoiceAccessEngine();
        saveA11yPrefs();
        applyA11y();
    });

    voiceCmdForm?.addEventListener('submit', (e) => {
        e.preventDefault();
        const val = voiceCmdInput?.value?.trim() || '';
        if (!val) return;
        if (executeVoiceCommand(val) && voiceCmdInput) {
            voiceCmdInput.value = '';
        }
    });

    captionClearBtn?.addEventListener('click', () => {
        if (captionText) {
            captionText.textContent = 'Teks otomatis aktif · Siap menampilkan transkripsi suara & pesan sistem secara utuh.';
        }
    });

    // Position & Draggable AssistiveTouch Bar (docked cleanly in flex stack by default; detaches to fixed when custom-dragged)
    const applyAssistivePosition = () => {
        if (!assistiveBar || assistiveBar.classList.contains('hidden')) return;
        if (a11yPrefs.assist_x === null || a11yPrefs.assist_y === null) {
            assistiveBar.style.position = '';
            assistiveBar.style.left = '';
            assistiveBar.style.top = '';
            assistiveBar.style.bottom = '';
            return;
        }
        const rect = assistiveBar.getBoundingClientRect();
        const w = rect.width || 240;
        const h = rect.height || 48;
        const clampedX = Math.max(8, Math.min(window.innerWidth - w - 8, a11yPrefs.assist_x));
        const clampedY = Math.max(8, Math.min(window.innerHeight - h - 8, a11yPrefs.assist_y));
        assistiveBar.style.position = 'fixed';
        assistiveBar.style.bottom = 'auto';
        assistiveBar.style.left = `${clampedX}px`;
        assistiveBar.style.top = `${clampedY}px`;
    };

    if (assistiveBar && assistiveDragBtn) {
        let draggingAssist = false;
        let startPtrX = 0;
        let startPtrY = 0;
        let startBarX = 0;
        let startBarY = 0;

        assistiveDragBtn.addEventListener('pointerdown', (e) => {
            draggingAssist = true;
            const rect = assistiveBar.getBoundingClientRect();
            startPtrX = e.clientX;
            startPtrY = e.clientY;
            startBarX = rect.left;
            startBarY = rect.top;
            assistiveDragBtn.setPointerCapture?.(e.pointerId);
            e.preventDefault();
        });

        assistiveDragBtn.addEventListener('pointermove', (e) => {
            if (!draggingAssist) return;
            const rect = assistiveBar.getBoundingClientRect();
            const nextX = Math.max(8, Math.min(window.innerWidth - rect.width - 8, Math.round(startBarX + (e.clientX - startPtrX))));
            const nextY = Math.max(8, Math.min(window.innerHeight - rect.height - 8, Math.round(startBarY + (e.clientY - startPtrY))));
            assistiveBar.style.position = 'fixed';
            assistiveBar.style.bottom = 'auto';
            assistiveBar.style.left = `${nextX}px`;
            assistiveBar.style.top = `${nextY}px`;
            a11yPrefs.assist_x = nextX;
            a11yPrefs.assist_y = nextY;
        });

        const endAssistDrag = () => {
            if (!draggingAssist) return;
            draggingAssist = false;
            saveA11yPrefs();
        };
        assistiveDragBtn.addEventListener('pointerup', endAssistDrag);
        assistiveDragBtn.addEventListener('pointercancel', endAssistDrag);
        window.addEventListener('resize', applyAssistivePosition, { passive: true });
    }

    const computeActiveA11yCount = () => {
        let count = 0;
        A11Y_BOOL_KEYS.forEach((k) => {
            if (a11yPrefs[k]) count += 1;
        });
        if (a11yPrefs.scale && a11yPrefs.scale !== '100') count += 1;
        if (a11yPrefs.timeout && a11yPrefs.timeout !== '4000') count += 1;
        if (a11yPrefs.tts_rate && a11yPrefs.tts_rate !== '1.0') count += 1;
        return count;
    };

    const applyA11y = () => {
        a11yPrefs = normalizeA11yPrefs(a11yPrefs);
        const root = document.documentElement;
        root.classList.toggle('a11y-high-contrast', Boolean(a11yPrefs.contrast));
        root.classList.toggle('a11y-invert', Boolean(a11yPrefs.invert));
        root.classList.toggle('a11y-colorblind', Boolean(a11yPrefs.colorblind));
        root.classList.toggle('a11y-extra-dim', Boolean(a11yPrefs.extradim));
        root.classList.toggle('a11y-cursor-guide', Boolean(a11yPrefs.cursor_guide));
        root.classList.toggle('a11y-readable-spacing', Boolean(a11yPrefs.spacing));
        root.classList.toggle('a11y-focus-highlight', Boolean(a11yPrefs.focus));
        root.classList.toggle('a11y-reduce-motion', Boolean(a11yPrefs.motion));
        root.classList.toggle('a11y-guided-access', Boolean(a11yPrefs.guided_access));
        root.classList.toggle('a11y-live-caption', Boolean(a11yPrefs.live_caption));
        root.classList.toggle('a11y-flash-notif', Boolean(a11yPrefs.flash_notif));
        root.classList.toggle('a11y-audio-mono', Boolean(a11yPrefs.audio_mono));
        root.classList.toggle('a11y-tts-active', Boolean(a11yPrefs.tts_enabled));

        syncCursorGuideListener(Boolean(a11yPrefs.cursor_guide));
        if (ttsAudioCtx) {
            syncWebAudioMonoGraph();
        }

        assistiveBar?.classList.toggle('hidden', !a11yPrefs.assistive_touch);
        if (a11yPrefs.assistive_touch) {
            requestAnimationFrame(applyAssistivePosition);
        }

        captionBar?.classList.toggle('hidden', !a11yPrefs.live_caption);

        if (audioMonoIndicator) {
            audioMonoIndicator.classList.toggle('hidden', !a11yPrefs.audio_mono);
            audioMonoIndicator.classList.toggle('inline-flex', Boolean(a11yPrefs.audio_mono));
        }

        if (voiceBar) {
            voiceBar.classList.toggle('hidden', !a11yPrefs.voice_access);
            if (a11yPrefs.voice_access) {
                startVoiceAccessEngine();
            } else {
                stopVoiceAccessEngine();
            }
        }

        root.style.fontSize = a11yPrefs.scale && a11yPrefs.scale !== '100' ? `${a11yPrefs.scale}%` : '';
        try {
            localStorage.setItem(a11yTimeoutStorageKey, String(a11yPrefs.timeout || '4000'));
        } catch { /* ignore */ }

        const activeCount = computeActiveA11yCount();
        if (a11yActiveBadge) {
            a11yActiveBadge.textContent = `${activeCount} Aktif`;
            a11yActiveBadge.classList.toggle('hidden', activeCount === 0);
        }
        if (menuA11yCount) {
            menuA11yCount.textContent = String(activeCount);
            menuA11yCount.classList.toggle('hidden', activeCount === 0);
        }
        if (triggerA11yPill) {
            triggerA11yPill.textContent = String(activeCount);
            triggerA11yPill.classList.toggle('hidden', activeCount === 0);
        }

        document.querySelectorAll('[data-a11y-toggle]').forEach((btn) => {
            const key = btn.getAttribute('data-a11y-toggle');
            const active = Boolean(a11yPrefs[key]);
            btn.setAttribute('aria-pressed', active ? 'true' : 'false');
            btn.classList.toggle('border-ulin-amber', active);
            btn.classList.toggle('ring-1', active);
            btn.classList.toggle('ring-ulin-amber/40', active);
            const badge = btn.querySelector('[data-a11y-state]');
            if (badge) {
                badge.textContent = active ? 'Aktif' : 'Mati';
                badge.classList.toggle('bg-ulin-amber', active);
                badge.classList.toggle('text-[#FAF6F0]', active);
                badge.classList.toggle('bg-ulin-sand', !active);
                badge.classList.toggle('text-ulin-muted', !active);
            }
        });

        const syncPillChoiceGroup = (selector, attr, currentVal) => {
            document.querySelectorAll(selector).forEach((btn) => {
                const active = String(currentVal) === btn.getAttribute(attr);
                btn.setAttribute('aria-pressed', active ? 'true' : 'false');
                btn.classList.toggle('border-ulin-amber', active);
                btn.classList.toggle('bg-ulin-amber', active);
                btn.classList.toggle('text-[#FAF6F0]', active);
                btn.classList.toggle('border-ulin-border', !active);
                btn.classList.toggle('bg-ulin-cream/60', !active);
                btn.classList.toggle('text-ulin-espresso', !active);
            });
        };

        syncPillChoiceGroup('[data-a11y-scale]', 'data-a11y-scale', a11yPrefs.scale || '100');
        syncPillChoiceGroup('[data-a11y-tts-rate]', 'data-a11y-tts-rate', a11yPrefs.tts_rate || '1.0');
        syncPillChoiceGroup('[data-a11y-timeout]', 'data-a11y-timeout', a11yPrefs.timeout || '4000');
    };

    applyA11y();

    // Category Tabs (Visual / Audio / Fisik / Fokus) + Keyboard Arrow Navigation
    const a11yTabs = Array.from(document.querySelectorAll('[data-a11y-tab]'));
    const activateA11yTab = (target, focusTab = false) => {
        a11yTabs.forEach((t) => {
            const active = t.getAttribute('data-a11y-tab') === target;
            t.setAttribute('aria-selected', active ? 'true' : 'false');
            t.classList.toggle('bg-ulin-amber', active);
            t.classList.toggle('text-[#FAF6F0]', active);
            t.classList.toggle('text-ulin-espresso', !active);
            if (active && focusTab) t.focus();
        });
        document.querySelectorAll('[data-a11y-pane]').forEach((pane) => {
            pane.classList.toggle('hidden', pane.getAttribute('data-a11y-pane') !== target);
        });
    };

    a11yTabs.forEach((tab, idx) => {
        tab.addEventListener('click', () => {
            activateA11yTab(tab.getAttribute('data-a11y-tab'));
        });
        tab.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') {
                e.preventDefault();
                const nextIdx = (idx + (e.key === 'ArrowRight' ? 1 : -1) + a11yTabs.length) % a11yTabs.length;
                activateA11yTab(a11yTabs[nextIdx].getAttribute('data-a11y-tab'), true);
            }
        });
    });

    document.querySelectorAll('[data-a11y-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const key = btn.getAttribute('data-a11y-toggle');
            if (!key) return;
            a11yPrefs[key] = !a11yPrefs[key];
            if (key === 'voice_access') {
                voiceMicPaused = false;
            }
            saveA11yPrefs();
            applyA11y();
            if (key === 'tts_enabled' && !a11yPrefs.tts_enabled) {
                stopAllTts();
            } else if (key === 'tts_enabled' && a11yPrefs.tts_enabled) {
                speakText('Suara otomatis halaman aktif.', null, { force: true });
            } else if (key === 'focus' && a11yPrefs.focus) {
                window.ulinToast?.('Navigasi papan ketik aktif. Tekan Tab atau Alt + N untuk berpindah.');
            }
        });
    });

    document.querySelectorAll('[data-a11y-scale]').forEach((btn) => {
        btn.addEventListener('click', () => {
            a11yPrefs.scale = btn.getAttribute('data-a11y-scale') || '100';
            saveA11yPrefs();
            applyA11y();
        });
    });

    document.querySelectorAll('[data-a11y-tts-rate]').forEach((btn) => {
        btn.addEventListener('click', () => {
            a11yPrefs.tts_rate = btn.getAttribute('data-a11y-tts-rate') || '1.0';
            saveA11yPrefs();
            applyA11y();
        });
    });

    document.querySelectorAll('[data-a11y-timeout]').forEach((btn) => {
        btn.addEventListener('click', () => {
            a11yPrefs.timeout = btn.getAttribute('data-a11y-timeout') || '4000';
            saveA11yPrefs();
            applyA11y();
        });
    });

    // Clean Select-to-Speak (strictly tied to select_speak toggle, works on desktop & mobile touch, even inside linked cards)
    let lastSpokenSelection = '';
    const handleSelectionSpeak = (e) => {
        if (!a11yPrefs.select_speak) return;
        const target = e?.target;
        if (target instanceof HTMLElement && target.closest('#peralatan-ulin-root, #ulin-assistive-touch, #ulin-voice-access-bar, input, textarea, select')) {
            return;
        }
        setTimeout(() => {
            if (!a11yPrefs.select_speak) return;
            const sel = window.getSelection?.();
            if (!sel || sel.isCollapsed) {
                lastSpokenSelection = '';
                return;
            }
            const selected = sel.toString().replace(/\s+/g, ' ').trim();
            if (selected.length > 2 && selected !== lastSpokenSelection) {
                lastSpokenSelection = selected;
                speakText(selected.slice(0, 1600), null, { force: true });
            }
        }, 45);
    };
    document.addEventListener('mouseup', handleSelectionSpeak, { passive: true });
    document.addEventListener('touchend', handleSelectionSpeak, { passive: true });

    const extractInteractiveLabel = (el) => {
        const aria = el.getAttribute('aria-label');
        if (aria) return aria;

        if (el instanceof HTMLSelectElement) {
            const fieldLabel = el.id ? document.querySelector(`label[for="${CSS.escape(el.id)}"]`)?.textContent : '';
            const selectedText = el.selectedOptions?.[0]?.textContent || '';
            return [fieldLabel, selectedText].filter(Boolean).join(': ');
        }

        if (el instanceof HTMLInputElement || el instanceof HTMLTextAreaElement) {
            const fieldLabel = el.id ? document.querySelector(`label[for="${CSS.escape(el.id)}"]`)?.textContent : '';
            return fieldLabel || el.placeholder || el.value || '';
        }

        return el.getAttribute('title') || el.textContent || '';
    };

    // Auto Text-to-Speech on interactive elements when tts_enabled is active (debounced & cancelled on fast Tab)
    document.addEventListener('focusin', (e) => {
        if (!a11yPrefs.tts_enabled) return;
        if (isPriorityTts || isPageReading || window.UlinAvatar?.getState?.() === 'speaking') return;
        const target = e.target;
        if (!(target instanceof HTMLElement)) return;
        if (target.closest('#peralatan-ulin-root, #ulin-assistive-touch, #ulin-voice-access-bar')) return;
        if (!target.matches('a, button, input, select, textarea, summary, [role="button"], [role="menuitem"], [role="tab"], [tabindex]')) return;

        const label = extractInteractiveLabel(target).replace(/\s+/g, ' ').trim();
        if (label && label.length > 1 && label.length < 200) {
            if (focusTtsTimer) clearTimeout(focusTtsTimer);
            focusTtsTimer = setTimeout(() => {
                focusTtsTimer = null;
                if (document.activeElement === target && a11yPrefs.tts_enabled && !isPageReading) {
                    speakText(label);
                }
            }, 170);
        }
    });

    document.addEventListener('focusout', () => {
        if (focusTtsTimer) {
            clearTimeout(focusTtsTimer);
            focusTtsTimer = null;
        }
    }, { passive: true });

    // Click-to-read content blocks when Suara Otomatis Halaman (tts_enabled) is active
    document.addEventListener('click', (e) => {
        if (!a11yPrefs.tts_enabled || isPageReading) return;
        const target = e.target;
        if (!(target instanceof HTMLElement)) return;
        if (target.closest('a, button, input, select, textarea, label, summary, [role="button"], [role="tab"], [role="menuitem"], #peralatan-ulin-root, #ulin-assistive-touch, #ulin-voice-access-bar')) {
            return;
        }
        const sel = window.getSelection?.();
        if (sel && !sel.isCollapsed && sel.toString().trim().length > 2) return;

        const block = target.closest('h1, h2, h3, h4, p, li, td, th, blockquote');
        if (block instanceof HTMLElement && block.closest('#main-content')) {
            const text = (block.textContent || '').replace(/\s+/g, ' ').trim();
            if (text.length >= 4 && text.length <= 600) {
                speakText(text);
            }
        }
    });

    const stepSwitchAccessFocus = (dir = 1) => {
        const focusables = Array.from(
            document.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), summary, [tabindex]:not([tabindex="-1"])')
        ).filter((el) => {
            if (!(el instanceof HTMLElement)) return false;
            if (el.closest('#ulin-assistive-touch, .hidden, [aria-hidden="true"]')) return false;
            const st = window.getComputedStyle(el);
            return st.display !== 'none' && st.visibility !== 'hidden' && (el.offsetWidth > 0 || el.offsetHeight > 0);
        });
        if (!focusables.length) return;
        if (!a11yPrefs.focus) {
            a11yPrefs.focus = true;
            saveA11yPrefs();
            applyA11y();
        }
        const currentIdx = focusables.indexOf(document.activeElement);
        const nextIdx = currentIdx === -1 ? 0 : (currentIdx + dir + focusables.length) % focusables.length;
        const nextEl = focusables[nextIdx];
        nextEl.focus({ preventScroll: true });
        nextEl.scrollIntoView({ block: 'center', behavior: a11yPrefs.motion ? 'auto' : 'smooth' });
    };

    // AssistiveTouch quick actions
    document.querySelectorAll('[data-assist-action]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const act = btn.getAttribute('data-assist-action');
            const behavior = a11yPrefs.motion ? 'auto' : 'smooth';
            if (act === 'top') window.scrollTo({ top: 0, behavior });
            else if (act === 'bottom') window.scrollTo({ top: document.body.scrollHeight, behavior });
            else if (act === 'next-focus') stepSwitchAccessFocus(1);
            else if (act === 'back') window.history.back();
            else if (act === 'home') window.location.href = assistiveBar?.getAttribute('data-home-url') || '/';
            else if (act === 'speak') a11ySpeak?.click();
            else if (act === 'a11y') {
                const isHidden = a11yPanel?.classList.contains('hidden');
                setA11yOpen(Boolean(isHidden));
            }
        });
    });

    // Quick Tap shortcut: Alt + U (cross-OS via e.code === 'KeyU') & Switch Access shortcut: Alt + N
    document.addEventListener('keydown', (e) => {
        if (a11yPrefs.focus && e.altKey && (e.code === 'KeyN' || e.key?.toLowerCase() === 'n')) {
            e.preventDefault();
            stepSwitchAccessFocus(e.shiftKey ? -1 : 1);
            return;
        }
        if (a11yPrefs.quick_tap && e.altKey && (e.code === 'KeyU' || e.key?.toLowerCase() === 'u')) {
            e.preventDefault();
            const anyOpen = !a11yPanel?.classList.contains('hidden') || !toolsMenu?.classList.contains('hidden');
            if (anyOpen) {
                setA11yOpen(false);
                setMenuOpen(false);
            } else {
                setA11yOpen(true);
            }
        }
    });

    let lastBgTapAt = 0;
    let lastBgTapX = 0;
    let lastBgTapY = 0;
    document.addEventListener('pointerup', (e) => {
        if (!a11yPrefs.quick_tap) return;
        if (e.button && e.button !== 0) return;
        const target = e.target;
        if (!(target instanceof HTMLElement)) return;
        if (target.closest('a, button, input, select, textarea, label, summary, [role="button"], [role="tab"], [role="menuitem"], #peralatan-ulin-root, #ulin-assistive-touch, #ulin-voice-access-bar, .leaflet-container, .gm-style')) {
            lastBgTapAt = 0;
            return;
        }
        const now = Date.now();
        const dist = Math.hypot(e.clientX - lastBgTapX, e.clientY - lastBgTapY);
        if (now - lastBgTapAt <= 320 && dist <= 32) {
            lastBgTapAt = 0;
            const isHidden = a11yPanel?.classList.contains('hidden');
            setA11yOpen(Boolean(isHidden));
        } else {
            lastBgTapAt = now;
            lastBgTapX = e.clientX;
            lastBgTapY = e.clientY;
        }
    }, { passive: true });

    a11yReset?.addEventListener('click', () => {
        stopAllTts();
        voiceMicPaused = false;
        stopVoiceAccessEngine();
        a11yPrefs = { ...defaultA11y };
        try {
            localStorage.removeItem(a11yKey);
            localStorage.removeItem(a11yTimeoutStorageKey);
        } catch { /* ignore */ }
        syncA11yToServer(true);
        document.documentElement.style.fontSize = '';
        if (assistiveBar) {
            assistiveBar.style.position = '';
            assistiveBar.style.left = '';
            assistiveBar.style.top = '';
            assistiveBar.style.bottom = '';
        }
        applyA11y();
        window.ulinToast?.('Pengaturan alat bantu dikembalikan ke setelan awal.');
    });

    const isElementVisiblyRendered = (el) => {
        if (!(el instanceof HTMLElement)) return false;
        if (el.closest('.hidden, [aria-hidden="true"], #peralatan-ulin-root, #ulin-assistive-touch, #ulin-voice-access-bar, #ulin-live-caption-bar, #ulin-audio-mono-indicator, #ulin-boot-skeleton, #ulin-page-skeleton, nav, aside, script, style, template, noscript')) {
            return false;
        }
        const st = window.getComputedStyle(el);
        if (st.display === 'none' || st.visibility === 'hidden' || st.opacity === '0') {
            return false;
        }
        return el.offsetWidth > 0 || el.offsetHeight > 0 || el.getClientRects().length > 0;
    };

    const buildReadablePageSummary = () => {
        const mainEl = document.getElementById('main-content') || document.body;
        const segments = [];
        const seen = new Set();

        const pushSegment = (raw) => {
            const clean = String(raw || '').replace(/\s+/g, ' ').trim();
            if (clean.length < 4 || seen.has(clean.toLowerCase())) return;
            seen.add(clean.toLowerCase());
            segments.push(clean);
        };

        const visibleH1 = Array.from(mainEl.querySelectorAll('h1')).find(isElementVisiblyRendered);
        pushSegment(visibleH1 ? visibleH1.textContent : document.title);

        const incidentBar = document.getElementById('persistent-incident-bar');
        if (incidentBar && isElementVisiblyRendered(incidentBar)) {
            pushSegment(incidentBar.textContent);
        }

        const candidates = Array.from(mainEl.querySelectorAll('h2, h3, p, [role="alert"], [data-ulin-item] h3'));
        for (const el of candidates) {
            if (segments.length >= 14) break;
            if (!isElementVisiblyRendered(el)) continue;
            const txt = (el.textContent || '').replace(/\s+/g, ' ').trim();
            if (txt.length >= 8 && txt.length <= 360) {
                pushSegment(txt);
            }
        }

        return segments.join('. ').slice(0, 2200);
    };

    a11ySpeak?.addEventListener('click', () => {
        if (isPageReading) {
            stopAllTts();
            return;
        }

        const summary = buildReadablePageSummary();
        if (!summary) {
            window.ulinToast?.('Tidak ada teks utama yang dapat dibacakan pada halaman ini.');
            return;
        }

        speakText(summary, null, { force: true, pageReading: true, priority: true });
    });

    // 7. Universal Search + Width-Aware Non-Wrapping Pagination (> 4 records) + Clickable Report Cards
    document.addEventListener('click', (e) => {
        const target = e.target;
        if (!(target instanceof HTMLElement)) return;
        const card = target.closest('[data-card-href]');
        if (!card) return;
        if (target.closest('a, button, input, select, textarea, [data-sari-audit-fetch], [data-sari-audit-payload]')) {
            return;
        }
        const dest = card.getAttribute('data-card-href');
        if (dest) window.location.href = dest;
    });

    const bindUlinPagination = (container, { resetPage = false } = {}) => {
        if (!(container instanceof HTMLElement)) return;
        const listId = container.getAttribute('data-ulin-list');
        if (!listId) return;

        const perPage = Math.max(1, Number(container.getAttribute('data-per-page') || 4));
        const searchInput = Array.from(document.querySelectorAll('[data-ulin-search]')).find((el) =>
            (el.getAttribute('data-ulin-search') || '')
                .split(',')
                .map((s) => s.trim())
                .includes(listId)
        );
        let pagerEl = document.querySelector(`[data-ulin-pager="${listId}"]`);

        if (!pagerEl) {
            pagerEl = document.createElement('div');
            pagerEl.setAttribute('data-ulin-pager', listId);
            pagerEl.className = 'ulin-pagination-bar mt-5 mb-1.5 w-full rounded-xl border border-ulin-border/80 bg-ulin-cream/65 px-3.5 py-3 sm:px-5 sm:py-3.5 text-xs shadow-2xs';
            if (container.classList.contains('sm:hidden')) {
                pagerEl.classList.add('sm:hidden');
            }

            let anchor = container;
            if (container.tagName === 'TBODY') {
                const table = container.closest('table');
                const scrollWrap = table?.parentElement;
                anchor = (scrollWrap && scrollWrap.className.includes('overflow-x-auto')) ? scrollWrap : (table || container);
            }
            anchor.insertAdjacentElement('afterend', pagerEl);
        }

        if (!container._ulinPagerState) {
            container._ulinPagerState = { currentPage: 1, lastMode: null, bound: false };
        }
        const state = container._ulinPagerState;
        if (resetPage) state.currentPage = 1;

        const resolveLayoutMode = () => {
            const w = pagerEl.clientWidth || container.clientWidth || window.innerWidth;
            if (w >= 540) return 'wide';
            if (w >= 340) return 'compact';
            return 'ultra';
        };

        const buildPageNumbers = (totalPages, current, ultraCompact = false) => {
            const maxDirect = ultraCompact ? 3 : 5;
            if (totalPages <= maxDirect) {
                return Array.from({ length: totalPages }, (_, i) => i + 1);
            }
            const pages = [1];
            const radius = ultraCompact ? 0 : 1;
            const start = Math.max(2, current - radius);
            const end = Math.min(totalPages - 1, current + radius);
            if (start > 2) pages.push('…');
            for (let p = start; p <= end; p++) pages.push(p);
            if (end < totalPages - 1) pages.push('…');
            pages.push(totalPages);
            return pages;
        };

        const render = () => {
            const items = Array.from(container.querySelectorAll('[data-ulin-item]'));
            const q = (searchInput?.value || '').trim().toLowerCase();

            const matched = items.filter((el) => {
                if (el.getAttribute('data-ulin-filtered-out') === '1') return false;
                if (!q) return true;
                return (el.textContent || '').toLowerCase().includes(q);
            });

            const total = matched.length;
            const totalPages = Math.max(1, Math.ceil(total / perPage));
            if (state.currentPage > totalPages) state.currentPage = totalPages;
            if (state.currentPage < 1) state.currentPage = 1;

            const start = (state.currentPage - 1) * perPage;
            const end = start + perPage;

            items.forEach((el) => el.classList.add('ulin-pg-hidden'));
            matched.slice(start, end).forEach((el) => el.classList.remove('ulin-pg-hidden'));

            if (total <= perPage) {
                pagerEl.classList.add('hidden');
                pagerEl.innerHTML = '';
                return;
            }

            pagerEl.classList.remove('hidden');
            const showFrom = start + 1;
            const showTo = Math.min(end, total);
            const mode = resolveLayoutMode();
            const wide = mode === 'wide';
            const ultraCompact = mode === 'ultra';
            state.lastMode = mode;

            pagerEl.innerHTML = '';
            if (wide) {
                pagerEl.className = 'ulin-pagination-bar mt-5 mb-1.5 w-full rounded-xl border border-ulin-border/80 bg-ulin-cream/65 px-4 py-3 sm:px-5 sm:py-3.5 flex flex-row items-center justify-between gap-4 text-xs shadow-2xs';
            } else if (ultraCompact) {
                pagerEl.className = 'ulin-pagination-bar mt-4 mb-1 w-full rounded-xl border border-ulin-border/80 bg-ulin-card/90 px-2.5 py-2.5 flex flex-col items-stretch gap-2 text-xs shadow-2xs';
            } else {
                pagerEl.className = 'ulin-pagination-bar mt-5 mb-1.5 w-full rounded-xl border border-ulin-border/80 bg-ulin-cream/65 px-3.5 py-3 flex flex-col items-stretch gap-2.5 text-xs shadow-2xs';
            }
            if (container.classList.contains('sm:hidden')) {
                pagerEl.classList.add('sm:hidden');
            }

            const metaRow = document.createElement('div');
            metaRow.className = wide
                ? 'text-ulin-muted tabular-nums whitespace-nowrap shrink-0'
                : 'flex items-center justify-between gap-2 text-[11px] text-ulin-muted tabular-nums';

            const info = document.createElement('span');
            info.textContent = ultraCompact
                ? `${showFrom}–${showTo} dari ${total} data`
                : `Menampilkan ${showFrom}–${showTo} dari ${total} data`;
            metaRow.appendChild(info);

            if (!wide) {
                const pageStat = document.createElement('span');
                pageStat.className = 'font-semibold text-ulin-espresso/80 whitespace-nowrap';
                pageStat.textContent = ultraCompact ? `${state.currentPage}/${totalPages}` : `Hal. ${state.currentPage} / ${totalPages}`;
                metaRow.appendChild(pageStat);
            }

            const controls = document.createElement('div');
            controls.className = wide
                ? 'flex items-center justify-end gap-1.5 flex-nowrap shrink-0'
                : 'flex flex-wrap items-center justify-between gap-1.5 w-full';

            const pageStrip = document.createElement('div');
            pageStrip.className = 'flex items-center justify-center gap-1 flex-wrap';

            const makeBtn = (label, page, disabled, active, isNav = false, ariaLabel = null) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.textContent = label;
                if (ariaLabel) {
                    btn.setAttribute('aria-label', ariaLabel);
                    btn.setAttribute('title', ariaLabel);
                }
                btn.disabled = disabled;
                const padCls = ultraCompact
                    ? (isNav ? 'min-w-[26px] h-7 px-2 text-[11px] font-semibold' : 'min-w-[26px] h-7 px-1.5 text-[11px]')
                    : (isNav ? 'h-8 px-3 text-[11px] font-medium' : 'min-w-[30px] h-8 px-2.5 text-[11px]');
                btn.className = active
                    ? `${padCls} inline-flex items-center justify-center rounded-lg bg-ulin-amber text-[#FAF6F0] font-bold whitespace-nowrap shrink-0 cursor-pointer transition-colors`
                    : disabled
                        ? `${padCls} inline-flex items-center justify-center rounded-lg border border-ulin-border/60 text-ulin-muted/45 whitespace-nowrap shrink-0 cursor-not-allowed`
                        : `${padCls} inline-flex items-center justify-center rounded-lg border border-ulin-border bg-ulin-card text-ulin-espresso hover:border-ulin-amber whitespace-nowrap shrink-0 cursor-pointer transition-colors`;
                if (!disabled) {
                    btn.addEventListener('click', () => {
                        state.currentPage = page;
                        render();
                    });
                }
                return btn;
            };

            const prevLabel = ultraCompact ? '‹' : '‹ Sebelumnya';
            const nextLabel = ultraCompact ? '›' : 'Berikutnya ›';
            controls.appendChild(makeBtn(prevLabel, state.currentPage - 1, state.currentPage <= 1, false, true, 'Halaman sebelumnya'));

            for (const p of buildPageNumbers(totalPages, state.currentPage, ultraCompact)) {
                if (p === '…') {
                    const dots = document.createElement('span');
                    dots.className = 'px-1 text-ulin-muted select-none';
                    dots.textContent = '…';
                    pageStrip.appendChild(dots);
                } else {
                    pageStrip.appendChild(makeBtn(String(p), p, false, p === state.currentPage, false, `Halaman ${p}`));
                }
            }

            controls.appendChild(pageStrip);
            controls.appendChild(makeBtn(nextLabel, state.currentPage + 1, state.currentPage >= totalPages, false, true, 'Halaman berikutnya'));

            pagerEl.appendChild(metaRow);
            pagerEl.appendChild(controls);
        };

        container._ulinRenderPagination = render;

        if (!state.bound) {
            state.bound = true;
            if (typeof ResizeObserver !== 'undefined') {
                new ResizeObserver(() => {
                    if (!pagerEl.classList.contains('hidden') && resolveLayoutMode() !== state.lastMode) {
                        render();
                    }
                }).observe(pagerEl);
            }

            searchInput?.addEventListener('input', () => {
                state.currentPage = 1;
                render();
            });

            container.addEventListener('ulin:list-refresh', (e) => {
                if (!e?.detail?.keepPage) {
                    state.currentPage = 1;
                }
                render();
            });
        }

        render();
    };

    window.ulinBindPagination = bindUlinPagination;

    document.querySelectorAll('[data-ulin-list]').forEach((container) => {
        bindUlinPagination(container);
    });

    // 8. Universal Searchable <select> Enhancer (all selects unless [data-no-search])
    const enhanceSearchableSelect = (select) => {
        if (select.dataset.ulinSearchReady === '1' || select.multiple) return;
        if (select.hasAttribute('data-no-search') || select.options.length === 0) return;

        select.dataset.ulinSearchReady = '1';
        const placeholder = select.getAttribute('data-searchable-select') || 'Cari pilihan...';

        const wrapper = document.createElement('div');
        wrapper.className = 'relative ulin-searchable-select ' + (select.classList.contains('w-full') ? 'w-full' : 'inline-block min-w-[140px]');

        select.parentNode?.insertBefore(wrapper, select);
        wrapper.appendChild(select);
        select.classList.add('sr-only', 'pointer-events-none');
        select.setAttribute('tabindex', '-1');
        select.setAttribute('aria-hidden', 'true');

        const toggleBtn = document.createElement('button');
        toggleBtn.type = 'button';
        toggleBtn.setAttribute('aria-haspopup', 'listbox');
        toggleBtn.setAttribute('aria-expanded', 'false');
        toggleBtn.className =
            'w-full flex items-center justify-between gap-2 rounded-xl border border-ulin-border bg-ulin-card px-3 py-2 text-xs sm:text-[13px] text-ulin-espresso text-left transition-colors hover:border-orange-500 focus:border-orange-500 focus:outline-none focus:ring-2 focus:ring-orange-500/35 aria-expanded:border-orange-500 cursor-pointer disabled:opacity-50 disabled:pointer-events-none';

        const labelSpan = document.createElement('span');
        labelSpan.className = 'flex items-center gap-2 min-w-0 flex-1';

        const caretIcon = document.createElement('i');
        caretIcon.className = 'fa-solid fa-chevron-down text-[10px] text-ulin-muted shrink-0 transition-transform duration-150';

        toggleBtn.appendChild(labelSpan);
        toggleBtn.appendChild(caretIcon);
        wrapper.appendChild(toggleBtn);

        const menu = document.createElement('div');
        menu.className =
            'hidden fixed z-[9995] rounded-xl border border-ulin-border bg-ulin-card text-ulin-espresso shadow-2xl overflow-hidden';
        menu.setAttribute('role', 'listbox');

        const searchWrap = document.createElement('div');
        searchWrap.className = 'p-2 border-b border-ulin-border bg-ulin-cream/75 relative';

        const searchIcon = document.createElement('i');
        searchIcon.className = 'fa-solid fa-magnifying-glass absolute left-4.5 top-1/2 -translate-y-1/2 text-[10px] text-ulin-muted pointer-events-none';

        const searchInput = document.createElement('input');
        searchInput.type = 'text';
        searchInput.placeholder = placeholder;
        searchInput.autocomplete = 'off';
        searchInput.className =
            'w-full rounded-lg border border-ulin-border bg-ulin-card pl-7 pr-14 py-1.5 text-xs text-ulin-espresso placeholder:text-ulin-muted/70 focus:outline-none focus:ring-2 focus:ring-ulin-amber';

        const countBadge = document.createElement('span');
        countBadge.className = 'absolute right-4.5 top-1/2 -translate-y-1/2 text-[10px] font-semibold text-ulin-muted tabular-nums pointer-events-none';

        searchWrap.appendChild(searchIcon);
        searchWrap.appendChild(searchInput);
        searchWrap.appendChild(countBadge);

        const listBox = document.createElement('div');
        listBox.className = 'max-h-52 overflow-y-auto p-1.5 space-y-0.5';

        menu.appendChild(searchWrap);
        menu.appendChild(listBox);
        document.body.appendChild(menu);

        let isOpen = false;

        const renderBentoContent = (container, opt) => {
            container.innerHTML = '';
            const bentoLabel = opt?.dataset?.bentoLabel;
            if (bentoLabel) {
                const titleEl = document.createElement('span');
                titleEl.className = 'truncate';
                titleEl.textContent = opt.dataset.bentoTitle || opt.textContent.trim();
                const badgeEl = document.createElement('span');
                badgeEl.className = `shrink-0 rounded-md px-2 py-0.5 text-[10px] font-bold whitespace-nowrap ${opt.dataset.bentoClass || 'border border-ulin-border bg-ulin-sand text-ulin-espresso'}`;
                badgeEl.textContent = bentoLabel;
                container.appendChild(titleEl);
                container.appendChild(badgeEl);
            } else {
                const titleEl = document.createElement('span');
                titleEl.className = 'truncate';
                titleEl.textContent = opt ? opt.textContent.trim() : 'Pilih...';
                container.appendChild(titleEl);
            }
        };

        const syncLabel = () => {
            const selected = select.selectedOptions?.[0] || select.options?.[select.selectedIndex];
            renderBentoContent(labelSpan, selected);
            toggleBtn.disabled = select.disabled;
        };

        const positionMenu = () => {
            const rect = toggleBtn.getBoundingClientRect();
            const menuWidth = Math.max(rect.width, 220);
            const left = Math.min(rect.left, Math.max(8, window.innerWidth - menuWidth - 8));
            const spaceBelow = window.innerHeight - rect.bottom - 12;
            const spaceAbove = rect.top - 12;
            const openUp = spaceBelow < 220 && spaceAbove > spaceBelow;

            menu.style.width = `${menuWidth}px`;
            menu.style.left = `${left}px`;
            if (openUp) {
                menu.style.top = 'auto';
                menu.style.bottom = `${window.innerHeight - rect.top + 6}px`;
            } else {
                menu.style.bottom = 'auto';
                menu.style.top = `${rect.bottom + 6}px`;
            }
        };

        const renderOptions = () => {
            const q = searchInput.value.trim().toLowerCase();
            listBox.innerHTML = '';
            let matchCount = 0;

            const appendOptionBtn = (opt, container) => {
                const text = (opt.textContent || '').trim();
                const val = (opt.value || '').toLowerCase();
                if (q && !text.toLowerCase().includes(q) && !val.includes(q)) return false;

                matchCount++;
                const isSelected = opt.selected || opt.value === select.value;
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.setAttribute('role', 'option');
                btn.setAttribute('aria-selected', isSelected ? 'true' : 'false');
                btn.disabled = opt.disabled;
                btn.className = `w-full flex items-center justify-between gap-2 rounded-lg px-2.5 py-2 text-left text-xs transition-colors cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed ${
                    isSelected
                        ? 'bg-ulin-amber/15 text-ulin-amber font-semibold'
                        : 'text-ulin-espresso hover:bg-ulin-sand/70'
                }`;

                const txtWrap = document.createElement('span');
                txtWrap.className = 'flex items-center gap-2 min-w-0 flex-1';
                renderBentoContent(txtWrap, opt);
                btn.appendChild(txtWrap);

                if (isSelected) {
                    const chk = document.createElement('i');
                    chk.className = 'fa-solid fa-check text-[11px] text-ulin-amber shrink-0';
                    btn.appendChild(chk);
                }

                btn.addEventListener('click', () => {
                    if (opt.disabled) return;
                    select.value = opt.value;
                    syncLabel();
                    closeMenu();
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                    toggleBtn.focus();
                });

                container.appendChild(btn);
                return true;
            };

            const directChildren = Array.from(select.children);
            directChildren.forEach((child) => {
                if (child.tagName === 'OPTGROUP') {
                    const grpOptions = Array.from(child.querySelectorAll('option'));
                    const grpWrap = document.createElement('div');
                    const grpLabel = document.createElement('p');
                    grpLabel.className = 'px-2.5 pt-2 pb-1 text-[10px] font-bold uppercase tracking-wider text-ulin-muted';
                    grpLabel.textContent = child.getAttribute('label') || '';
                    grpWrap.appendChild(grpLabel);

                    let grpHasMatch = false;
                    grpOptions.forEach((opt) => {
                        if (appendOptionBtn(opt, grpWrap)) grpHasMatch = true;
                    });
                    if (grpHasMatch) listBox.appendChild(grpWrap);
                } else if (child.tagName === 'OPTION') {
                    appendOptionBtn(child, listBox);
                }
            });

            if (matchCount === 0) {
                const empty = document.createElement('p');
                empty.className = 'px-3 py-4 text-center text-xs text-ulin-muted';
                empty.textContent = 'Pilihan tidak ditemukan.';
                listBox.appendChild(empty);
            }

            countBadge.textContent = q ? `${matchCount} cocok` : '';
        };

        const openMenu = () => {
            if (select.disabled) return;
            document.querySelectorAll('.ulin-searchable-select').forEach((el) => {
                if (el !== wrapper) el._ulinClose?.();
            });
            isOpen = true;
            searchInput.value = '';
            renderOptions();
            positionMenu();
            menu.classList.remove('hidden');
            toggleBtn.setAttribute('aria-expanded', 'true');
            caretIcon.classList.add('rotate-180');
            requestAnimationFrame(() => searchInput.focus());
        };

        const closeMenu = () => {
            if (!isOpen) return;
            isOpen = false;
            menu.classList.add('hidden');
            toggleBtn.setAttribute('aria-expanded', 'false');
            caretIcon.classList.remove('rotate-180');
        };

        wrapper._ulinClose = closeMenu;

        toggleBtn.addEventListener('click', () => {
            if (isOpen) closeMenu();
            else openMenu();
        });

        select.addEventListener('focus', () => toggleBtn.focus());
        select.addEventListener('change', syncLabel);
        searchInput.addEventListener('input', renderOptions);

        document.addEventListener('click', (e) => {
            if (isOpen && !wrapper.contains(e.target) && !menu.contains(e.target)) {
                closeMenu();
            }
        });

        document.addEventListener('keydown', (e) => {
            if (isOpen && e.key === 'Escape') {
                closeMenu();
                toggleBtn.focus();
            }
        });

        window.addEventListener('resize', () => {
            if (isOpen) positionMenu();
        }, { passive: true });

        window.addEventListener('scroll', () => {
            if (isOpen) positionMenu();
        }, { passive: true, capture: true });

        const observer = new MutationObserver(() => {
            syncLabel();
            if (isOpen) renderOptions();
        });
        observer.observe(select, { childList: true, subtree: true, attributes: true, attributeFilter: ['disabled'] });

        syncLabel();
    };

    document.querySelectorAll('select').forEach(enhanceSearchableSelect);

    // 9. Global Center Delete Confirmation Modal ([data-ulin-confirm-delete])
    const delModal = document.getElementById('ulin-delete-confirm-modal');
    const delTitle = document.getElementById('ulin-delete-confirm-title');
    const delMsg = document.getElementById('ulin-delete-confirm-message');
    const delCancel = document.getElementById('ulin-delete-confirm-cancel');
    const delSubmit = document.getElementById('ulin-delete-confirm-submit');
    let pendingDeleteForm = null;

    const closeDeleteModal = () => {
        if (!delModal) return;
        delModal.classList.add('hidden');
        delModal.classList.remove('flex');
        pendingDeleteForm = null;
    };

    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) return;
        const msg = form.getAttribute('data-ulin-confirm-delete');
        if (!msg || form.dataset.ulinDeleteConfirmed === '1') return;
        e.preventDefault();
        pendingDeleteForm = form;
        if (delTitle) delTitle.textContent = form.getAttribute('data-ulin-confirm-title') || 'Konfirmasi Hapus Data';
        if (delMsg) delMsg.textContent = msg;
        if (delSubmit) delSubmit.textContent = form.getAttribute('data-ulin-confirm-btn') || 'Ya, Hapus';
        if (delModal) {
            delModal.classList.remove('hidden');
            delModal.classList.add('flex');
        }
    });

    delCancel?.addEventListener('click', closeDeleteModal);
    delModal?.addEventListener('click', (e) => {
        if (e.target === delModal) closeDeleteModal();
    });
    delSubmit?.addEventListener('click', () => {
        if (!pendingDeleteForm) return;
        const target = pendingDeleteForm;
        target.dataset.ulinDeleteConfirmed = '1';
        closeDeleteModal();
        target.submit();
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && delModal && !delModal.classList.contains('hidden')) {
            closeDeleteModal();
        }
    });

    // 10. Universal Full-Text Hover Tooltip for Truncated / Clipped Elements
    const fullTip = document.createElement('div');
    fullTip.id = 'ulin-fulltext-tooltip';
    fullTip.setAttribute('role', 'tooltip');
    fullTip.className =
        'fixed z-[10050] pointer-events-none hidden max-w-sm rounded-xl border border-[#D4AD7A]/40 bg-[#2E1E16] dark:bg-[#140E0A] px-3.5 py-2.5 text-xs font-normal leading-relaxed text-[#FAF6F0] shadow-2xl whitespace-pre-wrap break-words opacity-0 transition-opacity duration-150';
    document.body.appendChild(fullTip);

    let activeTipTarget = null;

    const hideFullTip = () => {
        activeTipTarget = null;
        fullTip.classList.remove('opacity-100');
        fullTip.classList.add('opacity-0', 'hidden');
    };

    const findTruncatedTarget = (node) => {
        let cur = node instanceof Element ? node : node?.parentElement;
        let depth = 0;
        while (cur && cur !== document.body && depth < 6) {
            const tag = cur.tagName;
            if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || tag === 'OPTION' || tag === 'SVG') {
                return null;
            }
            if (cur.closest('#ulin-fulltext-tooltip, .leaflet-container, .avatar-stage')) {
                return null;
            }

            const cls = cur.classList;
            const hasClamp = cls.contains('truncate') || Array.from(cls).some((c) => c.startsWith('line-clamp-'));
            const explicitText = cur.getAttribute('data-full-text');
            const isClippedX = cur.scrollWidth > cur.clientWidth + 2;
            const isClippedY = cur.scrollHeight > cur.clientHeight + 2;

            if (explicitText) {
                return { el: cur, text: explicitText.trim() };
            }

            if (hasClamp && (isClippedX || isClippedY)) {
                const txt = (cur.textContent || '').replace(/\s+/g, ' ').trim();
                if (txt.length > 0) return { el: cur, text: txt };
            }

            if ((isClippedX || isClippedY) && cur.children.length <= 2) {
                const cs = window.getComputedStyle(cur);
                if (cs.textOverflow === 'ellipsis' || cs.overflow === 'hidden' || cs.overflowX === 'hidden') {
                    const txt = (cur.textContent || '').replace(/\s+/g, ' ').trim();
                    if (txt.length > 12) return { el: cur, text: txt };
                }
            }

            cur = cur.parentElement;
            depth++;
        }
        return null;
    };

    const positionFullTip = (targetEl) => {
        const rect = targetEl.getBoundingClientRect();
        fullTip.classList.remove('hidden');
        const tipRect = fullTip.getBoundingClientRect();
        const pad = 10;

        let left = rect.left;
        if (left + tipRect.width > window.innerWidth - pad) {
            left = Math.max(pad, window.innerWidth - tipRect.width - pad);
        }
        left = Math.max(pad, left);

        let top = rect.bottom + 8;
        if (top + tipRect.height > window.innerHeight - pad && rect.top - tipRect.height - 8 >= pad) {
            top = rect.top - tipRect.height - 8;
        }

        fullTip.style.left = `${Math.round(left)}px`;
        fullTip.style.top = `${Math.round(top)}px`;
        fullTip.classList.remove('opacity-0');
        fullTip.classList.add('opacity-100');
    };

    document.addEventListener('mouseover', (e) => {
        const hit = findTruncatedTarget(e.target);
        if (!hit || !hit.text) {
            if (activeTipTarget) hideFullTip();
            return;
        }
        if (activeTipTarget === hit.el) return;
        activeTipTarget = hit.el;
        fullTip.textContent = hit.text;
        positionFullTip(hit.el);
    });

    document.addEventListener('mouseout', (e) => {
        if (!activeTipTarget) return;
        const related = e.relatedTarget;
        if (related instanceof Node && activeTipTarget.contains(related)) return;
        hideFullTip();
    });

    window.addEventListener('scroll', hideFullTip, { passive: true, capture: true });
    document.addEventListener('mousedown', hideFullTip, { passive: true });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') hideFullTip();
    });

    // Global Form Incomplete Guard, Field Locator & Auto-Focus/Redirect System
    const stripFieldLabel = (raw) => String(raw || '').replace(/\*+/g, '').replace(/\s+/g, ' ').trim();

    const getFieldLabel = (form, el) => {
        if (!el) return 'Kolom Isian';
        const attrLabel = el.getAttribute('data-field-label') || el.getAttribute('aria-label');
        if (attrLabel) return stripFieldLabel(attrLabel);

        const id = el.getAttribute('id');
        if (id) {
            const explicitLbl = form?.querySelector(`label[for="${CSS.escape(id)}"]`) || document.querySelector(`label[for="${CSS.escape(id)}"]`);
            if (explicitLbl) return stripFieldLabel(explicitLbl.textContent);
        }

        const wrapLbl = el.closest('label');
        if (wrapLbl) {
            const clone = wrapLbl.cloneNode(true);
            clone.querySelectorAll('input, select, textarea').forEach((c) => c.remove());
            const txt = stripFieldLabel(clone.textContent);
            if (txt) return txt;
        }

        const block = el.closest('div');
        const siblingLbl = block?.querySelector(':scope > label, :scope > .block, :scope > div > label');
        if (siblingLbl) {
            const txt = stripFieldLabel(siblingLbl.textContent);
            if (txt) return txt;
        }

        if (el.getAttribute('placeholder')) return stripFieldLabel(el.getAttribute('placeholder'));
        return el.getAttribute('name') || 'Kolom Wajib';
    };

    const getFieldSectionLabel = (el) => {
        const pPane = el?.closest('[data-pengajuan-pane]');
        if (pPane) {
            const n = pPane.getAttribute('data-pengajuan-pane');
            const names = { '1': '1. Informasi Insiden', '2': '2. Kebutuhan Layanan', '3': '3. Lampiran & Konfirmasi' };
            return names[n] || `Langkah ${n}`;
        }
        const lPane = el?.closest('[data-laporkan-step-panel]');
        if (lPane) {
            const n = lPane.getAttribute('data-laporkan-step-panel');
            const names = { '1': '1. Informasi Insiden', '2': '2. Kebutuhan Layanan', '3': '3. Lokasi & Lampiran' };
            return names[n] || `Bagian ${n}`;
        }
        const aside = el?.closest('aside');
        if (aside) {
            const h = aside.querySelector('h2, h3');
            if (h) return stripFieldLabel(h.textContent);
        }
        return '';
    };

    const resolveFieldControl = (scope, nameKey) => {
        if (!scope || !nameKey) return null;
        const candidates = [nameKey, `${nameKey}[]`];
        if (nameKey.includes('.')) {
            const parts = nameKey.split('.');
            candidates.push(`${parts[0]}[${parts.slice(1).join('][')}]`);
        }
        const groupMatch = scope.querySelector(`[data-ulin-required-group="${CSS.escape(nameKey)}"]`);
        if (groupMatch) return groupMatch;
        for (const cand of candidates) {
            try {
                const found = scope.querySelector(`[name="${CSS.escape(cand)}"]`);
                if (found) return found;
            } catch {
                // ignore invalid selector
            }
        }
        return null;
    };

    const revealFieldContainer = (el) => {
        if (!el) return;
        // 1. Laporkan public modal drawer on landing page
        const publicModal = el.closest('#public-laporkan-modal');
        if (publicModal && (publicModal.classList.contains('hidden') || publicModal.classList.contains('translate-x-full'))) {
            document.querySelector('[data-open-laporkan-modal]')?.click();
        }
        // 2. Multi-step Laporkan form panels
        const laporkanPane = el.closest('[data-laporkan-step-panel]');
        if (laporkanPane) {
            const stepNum = Number(laporkanPane.getAttribute('data-laporkan-step-panel'));
            if (stepNum) window.__ulinLaporkanGoStep?.(stepNum);
        }
        // 3. Multi-step Pengajuan wizard panes
        const pengajuanPane = el.closest('[data-pengajuan-pane]');
        if (pengajuanPane) {
            const stepNum = Number(pengajuanPane.getAttribute('data-pengajuan-pane'));
            if (stepNum) window.__ulinPengajuanGoStep?.(stepNum);
        }
        // 4. Ticket detail tabs (Ringkasan / Riwayat / Persetujuan / Lampiran / Komunikasi)
        const detailPane = el.closest('[data-detail-pane]');
        if (detailPane && detailPane.classList.contains('hidden')) {
            const tabKey = detailPane.getAttribute('data-detail-pane');
            if (tabKey) document.querySelector(`.detail-tab-btn[data-detail-tab="${CSS.escape(tabKey)}"]`)?.click();
        }
        // 5. Inspection drawer tabs (Ringkasan / Riwayat / Lampiran)
        const drawerTabPanel = el.closest('.drawer-tab-panel');
        if (drawerTabPanel && drawerTabPanel.classList.contains('hidden') && drawerTabPanel.id?.startsWith('drawer-tab-')) {
            const dTab = drawerTabPanel.id.replace('drawer-tab-', '');
            document.querySelector(`.drawer-tab-btn[data-drawer-tab="${CSS.escape(dTab)}"]`)?.click();
        }
        // 6. Collapsed <details> accordion
        const detailsEl = el.closest('details');
        if (detailsEl && !detailsEl.open) {
            detailsEl.open = true;
        }
        // 7. Hidden slide-over drawer + its companion backdrop
        const aside = el.closest('aside[role="dialog"]');
        if (aside && (aside.classList.contains('hidden') || aside.classList.contains('translate-x-full'))) {
            aside.classList.remove('hidden', 'translate-x-full');
            aside.setAttribute('aria-hidden', 'false');
            const bdId = aside.id === 'ulin-inspection-drawer'
                ? 'ulin-drawer-backdrop'
                : aside.id.replace(/-(drawer|modal)$/, '-backdrop');
            document.getElementById(bdId)?.classList.remove('hidden');
        }
    };

    const clearFormErrors = (form) => {
        if (!form) return;
        form.querySelectorAll('[data-ulin-field-error]').forEach((node) => node.remove());
        form.querySelectorAll('[aria-invalid="true"]').forEach((node) => {
            node.removeAttribute('aria-invalid');
            node.classList.remove('border-rose-500', 'ring-2', 'ring-rose-500/35');
        });
    };

    const focusFieldError = (el, customMessage = null, form = null, shouldClear = true) => {
        if (!el) return;
        const ownerForm = form || el.closest('form');
        if (shouldClear && ownerForm) clearFormErrors(ownerForm);

        revealFieldContainer(el);

        const fieldLabel = getFieldLabel(ownerForm, el);
        const sectionLabel = getFieldSectionLabel(el);
        const reason = customMessage || `Kolom "${fieldLabel}" wajib dilengkapi sebelum mengirim data.`;
        const fullBannerMsg = sectionLabel ? `Bagian ${sectionLabel}: ${reason}` : reason;

        const ssWrap = el.closest('.ulin-searchable-select');
        const srFileLabel = (el.type === 'file' && (el.classList.contains('sr-only') || el.offsetParent === null))
            ? el.closest('label')
            : null;
        const visualTarget = ssWrap?.querySelector('button[aria-haspopup="listbox"]') || srFileLabel || el;
        visualTarget.setAttribute('aria-invalid', 'true');
        visualTarget.classList.add('border-rose-500', 'ring-2', 'ring-rose-500/35');

        const insertAnchor = ssWrap || srFileLabel || (el.parentElement?.classList.contains('relative') ? el.parentElement : el);
        const errP = document.createElement('p');
        errP.setAttribute('data-ulin-field-error', '1');
        errP.className = 'mt-1.5 text-[11px] font-semibold text-[#B42318] dark:text-rose-300 flex items-start gap-1.5';
        errP.innerHTML = `<i class="fa-solid fa-circle-exclamation mt-0.5 shrink-0"></i><span></span>`;
        errP.querySelector('span').textContent = fullBannerMsg;
        insertAnchor?.insertAdjacentElement('afterend', errP);

        const clearThisError = () => {
            visualTarget.removeAttribute('aria-invalid');
            visualTarget.classList.remove('border-rose-500', 'ring-2', 'ring-rose-500/35');
            errP.remove();
        };
        el.addEventListener('input', clearThisError, { once: true });
        el.addEventListener('change', clearThisError, { once: true });

        setTimeout(() => {
            const scrollEl = visualTarget.offsetParent ? visualTarget : (insertAnchor?.parentElement || visualTarget);
            scrollEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
            if (el.hasAttribute('readonly') && (el.id === 'pengajuan-location-input' || el.id === 'new-incident-location-input' || el.id === 'darurat-location' || el.id === 'darurat-new-location')) {
                const mapSearch = el.closest('[data-pengajuan-pane], [data-laporkan-step-panel]')?.querySelector('input[id*="map-search"]');
                (mapSearch || visualTarget)?.focus({ preventScroll: true });
            } else if (typeof visualTarget.focus === 'function') {
                visualTarget.focus({ preventScroll: true });
            }
        }, 90);

        if (shouldClear) {
            window.ulinToast?.(fullBannerMsg);
        }
    };

    const isControlInsideInactiveMode = (form, el) => {
        if (el.closest('[data-ulin-conditional-hidden="1"]')) return true;
        const modeChecked = form?.querySelector('input[name="incident_mode"]:checked')?.value;
        if (!modeChecked) return false;
        if (modeChecked === 'existing' && (el.closest('#pengajuan-new-incident-fields') || el.closest('#darurat-new-wrap'))) {
            return true;
        }
        if (modeChecked === 'new' && (
            el.closest('#pengajuan-existing-incident-wrap')
            || el.closest('#darurat-existing-step1')
            || el.closest('[data-pengajuan-pane="2"]')
            || el.closest('[data-pengajuan-pane="3"]')
            || el.closest('[data-laporkan-step-panel="2"]')
            || el.closest('[data-laporkan-step-panel="3"]')
        )) {
            return true;
        }
        return false;
    };

    const validateFormFields = (form, scopeEl = null, submitter = null) => {
        if (!form) return { valid: true };
        const scope = scopeEl || form;

        // Check submitter-specific conditional requirement (e.g. REQUEST_REOPEN requiring note)
        const reqFieldName = submitter?.getAttribute?.('data-requires-field');
        if (reqFieldName) {
            const targetCtrl = resolveFieldControl(form, reqFieldName);
            if (targetCtrl && !targetCtrl.disabled && String(targetCtrl.value ?? '').trim() === '') {
                const customMsg = submitter.getAttribute('data-requires-message')
                    || `Kolom "${getFieldLabel(form, targetCtrl)}" wajib diisi untuk tindakan ini.`;
                focusFieldError(targetCtrl, customMsg, form);
                return { valid: false, field: targetCtrl, message: customMsg };
            }
        }

        // Check required checkbox/radio groups (e.g. target_roles[])
        const reqGroups = scope.querySelectorAll('[data-ulin-required-group]');
        for (const grp of reqGroups) {
            if (isControlInsideInactiveMode(form, grp)) continue;
            const checkedCount = grp.querySelectorAll('input[type="checkbox"]:checked, input[type="radio"]:checked').length;
            if (checkedCount === 0) {
                const msg = grp.getAttribute('data-group-message') || 'Pilih minimal satu opsi yang tersedia.';
                focusFieldError(grp, msg, form);
                return { valid: false, field: grp, message: msg };
            }
        }

        const controls = scope.querySelectorAll('input, select, textarea');

        for (const el of controls) {
            if (el.disabled || el.type === 'hidden' || el.type === 'submit' || el.type === 'button') continue;
            if (!el.hasAttribute('required') && !el.hasAttribute('data-ulin-required')) continue;
            if (isControlInsideInactiveMode(form, el)) continue;

            const label = getFieldLabel(form, el);
            if (el.type === 'checkbox') {
                if (!el.checked) {
                    const msg = `Centang pernyataan "${label}" terlebih dahulu.`;
                    focusFieldError(el, msg, form);
                    return { valid: false, field: el, message: msg };
                }
                continue;
            }
            if (el.type === 'radio') {
                const group = form.querySelectorAll(`input[type="radio"][name="${CSS.escape(el.name)}"]`);
                if (!Array.from(group).some((r) => r.checked)) {
                    const msg = `Pilih salah satu opsi "${label}".`;
                    focusFieldError(el, msg, form);
                    return { valid: false, field: el, message: msg };
                }
                continue;
            }
            if (el.type === 'file') {
                if (!el.files || el.files.length === 0) {
                    const msg = `File "${label}" wajib diunggah terlebih dahulu.`;
                    focusFieldError(el, msg, form);
                    return { valid: false, field: el, message: msg };
                }
                continue;
            }

            const val = String(el.value ?? '').trim();
            if (val === '') {
                const msg = el.hasAttribute('readonly')
                    ? `"${label}" belum dipilih. Silakan tandai titik pada peta terlebih dahulu.`
                    : `Kolom "${label}" belum diisi.`;
                focusFieldError(el, msg, form);
                return { valid: false, field: el, message: msg };
            }

            if (!el.checkValidity()) {
                const msg = `${label}: ${el.validationMessage || 'Format isian belum valid.'}`;
                focusFieldError(el, msg, form);
                return { valid: false, field: el, message: msg };
            }
        }

        return { valid: true };
    };

    window.ulinFocusFieldError = focusFieldError;
    window.ulinValidateFormFields = validateFormFields;

    // Disable browser silent native validation tooltips across POST/PUT/PATCH forms
    // and enforce visible incomplete-field detection + direct scroll/focus before any submit.
    document.querySelectorAll('form').forEach((frm) => {
        const method = (frm.getAttribute('method') || 'GET').toUpperCase();
        if (method === 'GET' || frm.id === 'asisten-ulin-form' || frm.hasAttribute('data-skip-global-validation')) return;
        frm.noValidate = true;
    });

    const PENDING_DRAWER_KEY = 'ulin_pending_drawer_form';

    document.addEventListener('submit', (e) => {
        const frm = e.target;
        if (!(frm instanceof HTMLFormElement)) return;
        const method = (frm.getAttribute('method') || 'GET').toUpperCase();
        if (method === 'GET' || frm.id === 'asisten-ulin-form' || frm.hasAttribute('data-skip-global-validation')) return;

        // Avoid blocking delete/action mini forms that only hold CSRF + _method unless submitter requires field
        const editableCount = frm.querySelectorAll('input[required], select[required], textarea[required], [data-ulin-required], [data-ulin-required-group]').length;
        const hasSubmitterReq = Boolean(e.submitter?.getAttribute?.('data-requires-field'));
        if (editableCount > 0 || hasSubmitterReq) {
            const check = validateFormFields(frm, null, e.submitter || null);
            if (!check.valid) {
                e.preventDefault();
                e.stopImmediatePropagation();
                return;
            }
        }

        // Persist slide-over drawer action & non-sensitive values so backend validation errors can reopen & highlight cleanly
        const ownerAside = frm.closest('aside[role="dialog"]');
        if (ownerAside && ownerAside.id) {
            try {
                const values = {};
                frm.querySelectorAll('input, select, textarea').forEach((inp) => {
                    const nm = inp.getAttribute('name');
                    if (!nm || nm === '_token' || inp.type === 'file' || inp.type === 'password') return;
                    if (inp.type === 'checkbox' || inp.type === 'radio') {
                        if (inp.checked) values[nm] = inp.value;
                    } else {
                        values[nm] = inp.value;
                    }
                });
                sessionStorage.setItem(PENDING_DRAWER_KEY, JSON.stringify({
                    asideId: ownerAside.id,
                    action: frm.getAttribute('action') || '',
                    methodField: frm.querySelector('input[name="_method"]:not(:disabled)')?.value || '',
                    values,
                    url: window.location.pathname,
                }));
            } catch {
                // ignore storage failure
            }
        }
    }, true);

    // Handle clickable error summary links in top validation banner
    document.addEventListener('click', (e) => {
        const jumpBtn = e.target.closest('[data-ulin-jump-error]');
        if (!jumpBtn) return;
        const key = jumpBtn.getAttribute('data-ulin-jump-error');
        const targetField = resolveFieldControl(document, key);
        if (targetField) {
            focusFieldError(targetField, jumpBtn.textContent?.trim(), targetField.closest('form'), false);
        }
    });

    // Hydrate server-side Laravel validation errors -> reopen pending drawer if applicable, highlight all & auto-redirect focus to the first incomplete field
    const serverErrEl = document.getElementById('ulin-server-validation-errors');
    if (serverErrEl) {
        try {
            const rawDrawer = sessionStorage.getItem(PENDING_DRAWER_KEY);
            sessionStorage.removeItem(PENDING_DRAWER_KEY);
            if (rawDrawer) {
                const drInfo = JSON.parse(rawDrawer);
                if (drInfo?.asideId && drInfo.url === window.location.pathname) {
                    const asideEl = document.getElementById(drInfo.asideId);
                    const drForm = asideEl?.querySelector('form');
                    if (drForm) {
                        if (drInfo.action) drForm.setAttribute('action', drInfo.action);
                        const mField = drForm.querySelector('input[name="_method"]');
                        if (mField && drInfo.methodField) {
                            mField.disabled = false;
                            mField.value = drInfo.methodField;
                        }
                        Object.entries(drInfo.values || {}).forEach(([k, v]) => {
                            const ctrl = resolveFieldControl(drForm, k);
                            if (ctrl && ctrl.type !== 'checkbox' && ctrl.type !== 'radio') {
                                ctrl.value = v;
                            }
                        });
                    }
                    if (asideEl) revealFieldContainer(drForm || asideEl);
                }
            }
        } catch {
            // ignore
        }

        try {
            const payload = JSON.parse(serverErrEl.textContent || '{}');
            const keys = Array.isArray(payload.keys) ? payload.keys : [];
            const messages = payload.messages || {};
            let focusedFirst = false;
            keys.forEach((k) => {
                const ctrl = resolveFieldControl(document, k);
                if (!ctrl) return;
                const msgText = Array.isArray(messages[k]) ? messages[k][0] : (messages[k] || null);
                if (!focusedFirst) {
                    focusedFirst = true;
                    focusFieldError(ctrl, msgText, ctrl.closest('form'), true);
                } else {
                    const ssBtn = ctrl.closest('.ulin-searchable-select')?.querySelector('button[aria-haspopup="listbox"]') || ctrl;
                    ssBtn.setAttribute('aria-invalid', 'true');
                    ssBtn.classList.add('border-rose-500', 'ring-2', 'ring-rose-500/35');
                }
            });
        } catch {
            // ignore JSON parse issues
        }
    } else {
        try { sessionStorage.removeItem(PENDING_DRAWER_KEY); } catch {}
    }

    // Immediate double-submit lock + visual progress indicator for valid form submissions
    const lockedButtons = [];
    document.addEventListener('submit', (e) => {
        if (e.defaultPrevented) return;
        const frm = e.target;
        if (!(frm instanceof HTMLFormElement)) return;
        const method = (frm.getAttribute('method') || 'GET').toUpperCase();
        if (method === 'GET' || frm.id === 'asisten-ulin-form' || frm.hasAttribute('data-skip-loading-indicator')) return;
        if (frm.dataset.ulinSubmitting === '1') {
            e.preventDefault();
            return;
        }
        frm.dataset.ulinSubmitting = '1';

        const btn = e.submitter && e.submitter instanceof HTMLElement
            ? e.submitter
            : frm.querySelector('button[type="submit"], input[type="submit"]');
        if (btn && btn.tagName === 'BUTTON') {
            if (!btn.dataset.ulinOrigHtml) btn.dataset.ulinOrigHtml = btn.innerHTML;
            // Defer disabling until next tick so browser still serializes button's name/value in POST body
            setTimeout(() => {
                btn.disabled = true;
                btn.classList.add('opacity-80', 'cursor-wait');
                btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1.5"></i>Memproses...';
            }, 0);
            lockedButtons.push({ frm, btn });
        }
    });

    window.addEventListener('pageshow', () => {
        lockedButtons.forEach(({ frm, btn }) => {
            delete frm.dataset.ulinSubmitting;
            btn.disabled = false;
            btn.classList.remove('opacity-80', 'cursor-wait');
            if (btn.dataset.ulinOrigHtml) btn.innerHTML = btn.dataset.ulinOrigHtml;
        });
    });

    // Guarantee boot skeleton is cleared once JS bundle initializes cleanly
    window.__ulinRevealBoot?.();
});
