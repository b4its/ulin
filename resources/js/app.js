import L from 'leaflet';

window.L = L;

/**
 * Top-right fade-in / fade-out toast notification helper.
 */
window.ulinToast = (message, duration = 4000) => {
    const container = document.getElementById('ulin-toast-container');
    if (!container || !message) return;

    const toast = document.createElement('div');
    toast.setAttribute('role', 'status');
    toast.className =
        'pointer-events-auto flex items-center gap-3 rounded-2xl border border-ulin-amber/40 bg-[#FAF6F0] dark:bg-[#221813] text-[#2E1E16] dark:text-[#F5EDE4] px-4 py-3 shadow-xl transition-all duration-300 opacity-0 translate-y-2 max-w-sm';

    toast.innerHTML = `
        <span class="w-2.5 h-2.5 rounded-full bg-ulin-amber shrink-0"></span>
        <span class="text-xs sm:text-sm font-medium flex-1"></span>
        <button type="button" class="text-xs opacity-60 hover:opacity-100 px-1 cursor-pointer" aria-label="Tutup notifikasi"><i class="fa-solid fa-xmark"></i></button>
    `;
    toast.querySelector('span:nth-child(2)').textContent = message;

    const dismiss = () => {
        toast.classList.add('opacity-0', '-translate-y-2');
        toast.classList.remove('opacity-100', 'translate-y-0');
        setTimeout(() => toast.remove(), 300);
    };

    toast.querySelector('button').addEventListener('click', dismiss);
    container.appendChild(toast);

    requestAnimationFrame(() => {
        toast.classList.remove('opacity-0', 'translate-y-2');
        toast.classList.add('opacity-100', 'translate-y-0');
    });

    setTimeout(dismiss, duration);
};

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

            const eyeOpen = button.querySelector('[data-eye-open]');
            const eyeClosed = button.querySelector('[data-eye-closed]');

            if (eyeOpen && eyeClosed) {
                eyeOpen.classList.toggle('hidden', isHidden);
                eyeClosed.classList.toggle('hidden', !isHidden);
            }
            button.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
        });
    });

    // 3. Flash toast from server session
    const flashEl = document.getElementById('ulin-flash-message');
    if (flashEl && flashEl.dataset.message) {
        window.ulinToast(flashEl.dataset.message);
    }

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
    const openA11yBtn = document.getElementById('peralatan-open-a11y');

    const chatPanel = document.getElementById('asisten-ulin-panel');
    const chatClose = document.getElementById('asisten-ulin-close');
    const chatForm = document.getElementById('asisten-ulin-form');
    const chatInput = document.getElementById('asisten-ulin-input');
    const chatMessages = document.getElementById('asisten-ulin-messages');

    const a11yPanel = document.getElementById('ulin-a11y-panel');
    const a11yClose = document.getElementById('ulin-a11y-close');

    const setMenuOpen = (open) => {
        toolsMenu?.classList.toggle('hidden', !open);
        toolsToggle?.setAttribute('aria-expanded', open ? 'true' : 'false');
        toolsChevron?.classList.toggle('rotate-180', open);
    };

    const setChatOpen = (open) => {
        chatPanel?.classList.toggle('hidden', !open);
        if (open) {
            a11yPanel?.classList.add('hidden');
            setMenuOpen(false);
            chatInput?.focus();
        }
    };

    const setA11yOpen = (open) => {
        a11yPanel?.classList.toggle('hidden', !open);
        if (open) {
            chatPanel?.classList.add('hidden');
            setMenuOpen(false);
        }
    };

    toolsToggle?.addEventListener('click', (e) => {
        e.stopPropagation();
        const menuHidden = toolsMenu?.classList.contains('hidden');
        if (!chatPanel?.classList.contains('hidden') || !a11yPanel?.classList.contains('hidden')) {
            setChatOpen(false);
            setA11yOpen(false);
        }
        setMenuOpen(Boolean(menuHidden));
    });

    openAsistenBtn?.addEventListener('click', () => setChatOpen(true));
    openA11yBtn?.addEventListener('click', () => setA11yOpen(true));
    chatClose?.addEventListener('click', () => setChatOpen(false));
    a11yClose?.addEventListener('click', () => setA11yOpen(false));

    document.addEventListener('click', (e) => {
        if (toolsRoot && !toolsRoot.contains(e.target)) {
            setMenuOpen(false);
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            setMenuOpen(false);
            setChatOpen(false);
            setA11yOpen(false);
        }
    });

    const appendChatMessage = (text, isUser = false) => {
        if (!chatMessages) return;
        const wrapper = document.createElement('div');
        wrapper.className = isUser ? 'flex justify-end' : 'flex items-start gap-2.5';

        const bubble = document.createElement('div');
        bubble.className = isUser
            ? 'max-w-[85%] rounded-2xl rounded-tr-sm bg-ulin-amber text-[#FAF6F0] px-3.5 py-2.5 shadow-xs'
            : 'max-w-[85%] rounded-2xl rounded-tl-sm bg-ulin-card border border-ulin-border px-3.5 py-2.5 text-ulin-espresso shadow-xs';
        bubble.textContent = text;

        wrapper.appendChild(bubble);
        chatMessages.appendChild(wrapper);
        chatMessages.scrollTop = chatMessages.scrollHeight;
    };

    const replyAsistenUlin = (query) => {
        const q = query.toLowerCase();
        if (q.includes('pengajuan')) {
            return 'Buka menu Pengajuan (/panel/pengajuan), lalu klik "Isi data contoh" atau isi kolom kebutuhan dan klik "Tinjau pengajuan".';
        }
        if (q.includes('lacak') || q.includes('ul-0151') || q.includes('rg-0151')) {
            return 'Status UL-0151 (Ruang aman berfilter udara): Menunggu keputusan pimpinan. Cek detailnya di menu Pelacakan Permohonan (/panel/pelacakan/UL-0151).';
        }
        if (q.includes('demo') || q.includes('akun') || q.includes('login')) {
            return 'Pada halaman Masuk (/panel/login), klik "Isi akun demo" untuk masuk sebagai Ibu Ratna (Pimpinan), atau ganti peran di menu Pengaturan.';
        }
        if (q.includes('peta') || q.includes('map') || q.includes('lokasi')) {
            return 'Peta respons interaktif menggunakan Leaflet OpenStreetMap tersedia di Dashboard dan menu Peta Respons (/panel/peta-respons).';
        }
        return 'Terima kasih! Anda dapat menelusuri Dashboard, Pengajuan, Persetujuan, Peta Respons, Tindak Lanjut, Pelacakan, atau Audit Trail melalui menu panel.';
    };

    const handleChatSend = (text) => {
        const trimmed = text.trim();
        if (!trimmed) return;
        appendChatMessage(trimmed, true);
        setTimeout(() => {
            appendChatMessage(replyAsistenUlin(trimmed), false);
        }, 220);
    };

    chatForm?.addEventListener('submit', (e) => {
        e.preventDefault();
        if (!chatInput) return;
        handleChatSend(chatInput.value);
        chatInput.value = '';
    });

    document.querySelectorAll('[data-asisten-prompt]').forEach((btn) => {
        btn.addEventListener('click', () => {
            handleChatSend(btn.getAttribute('data-asisten-prompt') || '');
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

    // 7. Real-time DB polling for role notifications (every 5 seconds)
    const notifList = document.getElementById('ulin-notif-list');
    const pollUrl = notifList?.getAttribute('data-poll-url');
    if (notifList && pollUrl) {
        const escapeHtml = (str) => {
            const div = document.createElement('div');
            div.textContent = str || '';
            return div.innerHTML;
        };

        const pollNotifications = async () => {
            try {
                const res = await fetch(pollUrl, { headers: { Accept: 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                const items = (data.notifications || []).slice(0, 5);

                document.querySelectorAll('[data-notif-badge]').forEach((badge) => {
                    badge.textContent = String(items.length);
                    badge.classList.toggle('hidden', items.length === 0);
                });

                if (items.length === 0) {
                    notifList.innerHTML = `<div class="px-4 py-6 text-center text-xs text-ulin-muted">Belum ada notifikasi baru.</div>`;
                    return;
                }

                notifList.innerHTML = items.map((n) => `
                    <div class="px-4 py-3 space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-xs font-semibold text-ulin-espresso">${escapeHtml(n.title)}</p>
                            <span data-notif-time="${n.timestamp}" class="text-[10px] text-ulin-muted whitespace-nowrap">${formatRelativeId(n.timestamp)}</span>
                        </div>
                        <p class="text-[11px] text-ulin-muted leading-snug">${escapeHtml(n.detail)}</p>
                    </div>
                `).join('');
            } catch {
                // Ignore transient network errors during background polling
            }
        };

        setInterval(pollNotifications, 5000);
    }

    // 8. Full Accessibility (A11y) Controls
    const a11yReset = document.getElementById('ulin-a11y-reset');
    const a11ySpeak = document.getElementById('ulin-a11y-speak');

    const a11yKey = 'ulin-a11y-prefs';
    const defaultA11y = { scale: null, contrast: false, spacing: false, focus: false, links: false, motion: false };
    let a11yPrefs = { ...defaultA11y };
    try {
        const stored = JSON.parse(localStorage.getItem(a11yKey) || '{}');
        a11yPrefs = { ...defaultA11y, ...stored };
    } catch {
        a11yPrefs = { ...defaultA11y };
    }

    const applyA11y = () => {
        const root = document.documentElement;
        root.classList.toggle('a11y-high-contrast', Boolean(a11yPrefs.contrast));
        root.classList.toggle('a11y-readable-spacing', Boolean(a11yPrefs.spacing));
        root.classList.toggle('a11y-focus-highlight', Boolean(a11yPrefs.focus));
        root.classList.toggle('a11y-underline-links', Boolean(a11yPrefs.links));
        root.classList.toggle('a11y-reduce-motion', Boolean(a11yPrefs.motion));

        if (a11yPrefs.scale) {
            root.style.fontSize = `${a11yPrefs.scale}%`;
        }

        document.querySelectorAll('[data-a11y-toggle]').forEach((btn) => {
            const key = btn.getAttribute('data-a11y-toggle');
            const active = Boolean(a11yPrefs[key]);
            btn.setAttribute('aria-pressed', active ? 'true' : 'false');
            btn.classList.toggle('border-ulin-amber', active);
            const badge = btn.querySelector('[data-a11y-state]');
            if (badge) {
                badge.textContent = active ? 'Aktif' : 'Mati';
                badge.classList.toggle('bg-ulin-amber', active);
                badge.classList.toggle('text-[#FAF6F0]', active);
                badge.classList.toggle('bg-ulin-sand', !active);
                badge.classList.toggle('text-ulin-muted', !active);
            }
        });

        document.querySelectorAll('[data-a11y-scale]').forEach((btn) => {
            const active = a11yPrefs.scale === btn.getAttribute('data-a11y-scale');
            btn.classList.toggle('border-ulin-amber', active);
            btn.classList.toggle('bg-ulin-amber', active);
            btn.classList.toggle('text-[#FAF6F0]', active);
        });
    };

    applyA11y();

    document.querySelectorAll('[data-a11y-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const key = btn.getAttribute('data-a11y-toggle');
            a11yPrefs[key] = !a11yPrefs[key];
            localStorage.setItem(a11yKey, JSON.stringify(a11yPrefs));
            applyA11y();
        });
    });

    document.querySelectorAll('[data-a11y-scale]').forEach((btn) => {
        btn.addEventListener('click', () => {
            a11yPrefs.scale = btn.getAttribute('data-a11y-scale');
            localStorage.setItem(a11yKey, JSON.stringify(a11yPrefs));
            applyA11y();
        });
    });

    a11yReset?.addEventListener('click', () => {
        a11yPrefs = { ...defaultA11y };
        localStorage.removeItem(a11yKey);
        document.documentElement.style.fontSize = '';
        applyA11y();
        window.ulinToast?.('Pengaturan aksesibilitas dikembalikan ke awal.');
    });

    a11ySpeak?.addEventListener('click', () => {
        if (!('speechSynthesis' in window)) {
            window.ulinToast?.('Browser Anda belum mendukung fitur pembaca layar.');
            return;
        }
        if (window.speechSynthesis.speaking) {
            window.speechSynthesis.cancel();
            a11ySpeak.querySelector('span').textContent = 'Bacakan Halaman';
            return;
        }
        const mainEl = document.getElementById('main-content');
        const heading = mainEl?.querySelector('h1')?.textContent?.trim() || document.title;
        const utterance = new SpeechSynthesisUtterance(heading);
        utterance.lang = 'id-ID';
        utterance.onend = () => {
            a11ySpeak.querySelector('span').textContent = 'Bacakan Halaman';
        };
        a11ySpeak.querySelector('span').textContent = 'Hentikan Bacaan';
        window.speechSynthesis.speak(utterance);
    });
});
