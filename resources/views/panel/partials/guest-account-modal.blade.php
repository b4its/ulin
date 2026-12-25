@php
    $card = session('guest_account_card');
@endphp
@if (is_array($card) && ! empty($card['email']) && ! empty($card['password']))
    <div id="guest-account-modal"
         role="dialog"
         aria-modal="true"
         aria-labelledby="guest-account-modal-title"
         class="fixed inset-0 z-[9998] flex items-center justify-center p-4 sm:p-6 bg-black/65 backdrop-blur-xs overflow-y-auto">
        <div class="w-full max-w-xl my-auto rounded-2xl border border-ulin-border bg-ulin-card shadow-2xl overflow-hidden flex flex-col max-h-[92vh]">
            {{-- Header --}}
            <div class="px-5 py-4 bg-[#2E1E16] dark:bg-[#140E0A] text-[#FAF6F0] flex items-center justify-between gap-3 border-b border-white/10 shrink-0">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-11 h-11 rounded-2xl bg-[#9E5A28] text-[#FAF6F0] text-sm font-bold flex items-center justify-center shrink-0 shadow-xs">
                        {{ $card['initials'] ?? 'PM' }}
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="rounded-full bg-emerald-500/20 border border-emerald-400/40 px-2 py-0.5 text-[10px] font-bold text-emerald-200">
                                <i class="fa-solid fa-circle-check mr-1"></i>Pengajuan Terkirim &amp; Akun Aktif
                            </span>
                            <span class="font-mono text-[11px] font-bold text-[#D4AD7A]">{{ $card['code'] ?? '-' }}</span>
                        </div>
                        <h2 id="guest-account-modal-title" class="font-editorial text-lg sm:text-xl text-[#FAF6F0] mt-1">
                            Simpan Kartu Akses Akun Anda
                        </h2>
                    </div>
                </div>
                <button type="button" id="guest-account-x-close" aria-label="Tutup informasi akun"
                        class="w-8 h-8 rounded-full hover:bg-white/15 flex items-center justify-center text-[#FAF6F0]/80 hover:text-[#FAF6F0] cursor-pointer shrink-0">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>

            {{-- Body --}}
            <div class="p-5 space-y-4 overflow-y-auto text-xs">
                <p class="text-ulin-muted leading-relaxed">
                    Karena Anda melapor tanpa akun terdaftar, sistem otomatis membuatkan akun <strong class="text-ulin-espresso">Pemohon</strong> agar Anda dapat memantau progres pengajuan, merespons pertanyaan Posko, dan mengonfirmasi penyelesaian bantuan kapan saja.
                </p>

                {{-- Credential Card Box --}}
                <div class="rounded-2xl border border-ulin-border bg-ulin-cream/70 p-4 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-ulin-border/70 pb-2.5">
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-wider text-ulin-muted">Pemegang Akun</p>
                            <p class="text-sm font-bold text-ulin-espresso">{{ $card['name'] }}</p>
                            <p class="text-[11px] text-ulin-amber font-semibold">{{ $card['role'] ?? 'Pemohon' }} · {{ $card['unit'] ?? 'Masyarakat / Pemohon Umum' }}</p>
                        </div>
                        <div class="text-left sm:text-right">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-ulin-muted">Dibuat Pada</p>
                            <p class="text-[11px] font-semibold text-ulin-espresso tabular-nums">{{ $card['created_at'] ?? '-' }}</p>
                        </div>
                    </div>

                    {{-- Email Row --}}
                    <div class="rounded-xl border border-ulin-border bg-ulin-card px-3.5 py-2.5 flex flex-wrap items-center justify-between gap-2">
                        <div class="min-w-0 flex-1">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-ulin-muted">Email Masuk Panel</p>
                            <p id="guest-card-email" class="font-mono text-xs sm:text-sm font-bold text-ulin-espresso break-all select-all">{{ $card['email'] }}</p>
                        </div>
                        <button type="button" data-copy-target="{{ $card['email'] }}" data-copy-label="Email"
                                class="guest-copy-field-btn inline-flex items-center gap-1.5 rounded-lg border border-ulin-border bg-ulin-cream px-2.5 py-1.5 text-[11px] font-semibold text-ulin-espresso hover:border-ulin-amber cursor-pointer shrink-0">
                            <i class="fa-regular fa-copy text-ulin-amber"></i>
                            <span>Salin Email</span>
                        </button>
                    </div>

                    {{-- Password Row --}}
                    <div class="rounded-xl border border-ulin-border bg-ulin-card px-3.5 py-2.5 flex flex-wrap items-center justify-between gap-2">
                        <div class="min-w-0 flex-1">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-ulin-muted">Kata Sandi Sementara</p>
                            <p id="guest-card-password"
                               data-plain="{{ $card['password'] }}"
                               data-masked="0"
                               class="font-mono text-xs sm:text-sm font-bold text-ulin-amber break-all select-all">{{ $card['password'] }}</p>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <button type="button" id="guest-card-toggle-pw"
                                    class="inline-flex items-center gap-1 rounded-lg border border-ulin-border bg-ulin-cream px-2.5 py-1.5 text-[11px] font-semibold text-ulin-espresso hover:border-ulin-amber cursor-pointer"
                                    aria-label="Sembunyikan atau tampilkan kata sandi">
                                <i class="fa-regular fa-eye-slash"></i>
                            </button>
                            <button type="button" data-copy-target="{{ $card['password'] }}" data-copy-label="Kata sandi"
                                    class="guest-copy-field-btn inline-flex items-center gap-1.5 rounded-lg border border-ulin-border bg-ulin-cream px-2.5 py-1.5 text-[11px] font-semibold text-ulin-espresso hover:border-ulin-amber cursor-pointer">
                                <i class="fa-regular fa-copy text-ulin-amber"></i>
                                <span>Salin Sandi</span>
                            </button>
                        </div>
                    </div>

                    {{-- Submission & Tracking Summary --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-0.5">
                        <div class="rounded-xl border border-ulin-border bg-ulin-card px-3 py-2 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-ulin-muted">{{ $card['submission_kind'] ?? 'Kode Pelacakan' }}</p>
                                <p class="font-mono text-xs font-bold text-ulin-espresso truncate">{{ $card['code'] ?? '-' }}</p>
                            </div>
                            <button type="button" data-copy-target="{{ $card['code'] ?? '' }}" data-copy-label="Kode"
                                    class="guest-copy-field-btn rounded-lg border border-ulin-border bg-ulin-cream px-2 py-1 text-[10px] font-semibold text-ulin-espresso hover:border-ulin-amber cursor-pointer shrink-0">
                                <i class="fa-regular fa-copy text-ulin-amber"></i>
                            </button>
                        </div>
                        <div class="rounded-xl border border-ulin-border bg-ulin-card px-3 py-2 min-w-0">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-ulin-muted">Portal Login ULin</p>
                            <p class="font-mono text-[11px] font-semibold text-ulin-espresso truncate">{{ $card['login_url'] }}</p>
                        </div>
                    </div>
                </div>

                {{-- Helpful Security Note --}}
                <div class="rounded-xl border border-amber-300/80 bg-amber-50/80 dark:border-amber-500/35 dark:bg-amber-500/10 px-3.5 py-2.5 text-[11px] text-amber-900 dark:text-amber-200 space-y-1">
                    <p class="font-bold"><i class="fa-solid fa-shield-halved mr-1"></i>Penting: Simpan Data Ini Sekarang</p>
                    <p>Kata sandi hanya ditampilkan satu kali di jendela ini. Unduh sebagai <strong>Gambar PNG</strong> atau <strong>Salin Teks</strong> agar Anda tetap bisa masuk kembali dari perangkat lain, atau perbarui kata sandi melalui menu <em>Edit Profil</em>.</p>
                </div>

                {{-- Download & Copy Action Bar --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <button type="button" id="guest-account-download-png"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-ulin-amber px-4 py-2.5 min-h-[44px] text-xs font-semibold text-[#FAF6F0] hover:bg-ulin-amber-hover transition-colors cursor-pointer">
                        <i class="fa-solid fa-file-arrow-down"></i>
                        <span id="guest-download-label">Unduh Kartu PNG</span>
                    </button>
                    <button type="button" id="guest-account-copy-all"
                            class="inline-flex items-center justify-center gap-2 rounded-xl border border-ulin-border bg-ulin-espresso dark:bg-ulin-sand px-4 py-2.5 min-h-[44px] text-xs font-semibold text-[#FAF6F0] dark:text-ulin-espresso hover:opacity-90 transition-opacity cursor-pointer">
                        <i class="fa-regular fa-copy"></i>
                        <span id="guest-copy-all-label">Salin Semua Info Akun</span>
                    </button>
                </div>
            </div>

            {{-- Footer --}}
            <div class="px-5 py-3.5 border-t border-ulin-border bg-ulin-cream/60 flex flex-wrap items-center justify-between gap-2.5 shrink-0">
                <a href="{{ $card['profil_url'] ?? route('panel.profil') }}"
                   class="inline-flex items-center gap-1.5 text-xs font-semibold text-ulin-amber hover:underline">
                    <i class="fa-solid fa-user-pen"></i>
                    <span>Atur Profil / Ganti Sandi</span>
                </a>
                <button type="button" id="guest-account-close"
                        class="rounded-xl border border-ulin-border bg-ulin-card px-4 py-2 text-xs font-semibold text-ulin-espresso hover:bg-ulin-sand cursor-pointer">
                    Saya Sudah Menyimpan · Lanjutkan
                </button>
            </div>
        </div>
    </div>

    <script>
    (function () {
        var modal = document.getElementById('guest-account-modal');
        if (!modal) return;
        var cardData = @json($card);
        var hasSaved = false;

        function copyText(text) {
            if (navigator.clipboard && navigator.clipboard.writeText) {
                return navigator.clipboard.writeText(text).catch(function () {
                    return fallbackCopy(text);
                });
            }
            return Promise.resolve(fallbackCopy(text));
        }

        function fallbackCopy(text) {
            var ta = document.createElement('textarea');
            ta.value = text;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.focus();
            ta.select();
            try { document.execCommand('copy'); } catch (e) {}
            document.body.removeChild(ta);
            return true;
        }

        // Toggle password mask
        var pwEl = document.getElementById('guest-card-password');
        var pwBtn = document.getElementById('guest-card-toggle-pw');
        pwBtn?.addEventListener('click', function () {
            if (!pwEl) return;
            var isMasked = pwEl.getAttribute('data-masked') === '1';
            var plain = pwEl.getAttribute('data-plain') || '';
            pwEl.textContent = isMasked ? plain : '•'.repeat(Math.max(8, plain.length));
            pwEl.setAttribute('data-masked', isMasked ? '0' : '1');
            pwBtn.innerHTML = isMasked ? '<i class="fa-regular fa-eye-slash"></i>' : '<i class="fa-regular fa-eye"></i>';
        });

        // Individual copy buttons
        modal.querySelectorAll('.guest-copy-field-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var val = btn.getAttribute('data-copy-target') || '';
                var lbl = btn.getAttribute('data-copy-label') || 'Teks';
                copyText(val).then(function () {
                    hasSaved = true;
                    window.ulinToast?.(lbl + ' berhasil disalin ke clipboard.');
                    var span = btn.querySelector('span');
                    if (span) {
                        var orig = span.textContent;
                        span.textContent = 'Tersalin!';
                        setTimeout(function () { span.textContent = orig; }, 1600);
                    }
                });
            });
        });

        // Copy full informative text block
        var copyAllBtn = document.getElementById('guest-account-copy-all');
        var copyAllLbl = document.getElementById('guest-copy-all-label');
        copyAllBtn?.addEventListener('click', function () {
            var fullText = [
                '=== KARTU INFORMASI AKUN ULin ===',
                'Nama           : ' + (cardData.name || '-'),
                'Peran          : ' + (cardData.role || 'Pemohon') + ' (' + (cardData.unit || 'Masyarakat') + ')',
                'Email Login    : ' + (cardData.email || '-'),
                'Kata Sandi     : ' + (cardData.password || '-'),
                'Jenis & Kode   : ' + (cardData.submission_kind || '-') + ' (' + (cardData.code || '-') + ')',
                'Judul Laporan  : ' + (cardData.submission_title || '-'),
                'Portal Login   : ' + (cardData.login_url || '-'),
                'Dibuat Pada    : ' + (cardData.created_at || '-'),
                '================================',
            ].join('\n');
            copyText(fullText).then(function () {
                hasSaved = true;
                if (copyAllLbl) {
                    copyAllLbl.textContent = 'Teks Info Tersalin!';
                    setTimeout(function () { copyAllLbl.textContent = 'Salin Semua Info Akun'; }, 2200);
                }
                window.ulinToast?.('Seluruh informasi akun & kode pelacakan disalin.');
            });
        });

        // Render and download crisp 1080x740 PNG credential card via HTML5 Canvas
        var dlBtn = document.getElementById('guest-account-download-png');
        var dlLbl = document.getElementById('guest-download-label');
        function wrapCanvasLines(ctx, text, maxWidth) {
            var words = String(text || '-').split(/\s+/);
            var lines = [];
            var line = '';
            for (var i = 0; i < words.length; i++) {
                var test = line ? (line + ' ' + words[i]) : words[i];
                if (ctx.measureText(test).width > maxWidth && line) {
                    lines.push(line);
                    line = words[i];
                } else {
                    line = test;
                }
            }
            if (line) lines.push(line);
            return lines.slice(0, 2);
        }

        dlBtn?.addEventListener('click', function () {
            var canvas = document.createElement('canvas');
            canvas.width = 1080;
            canvas.height = 760;
            var ctx = canvas.getContext('2d');
            if (!ctx) return;

            // Cream card background
            ctx.fillStyle = '#F7F3EE';
            ctx.fillRect(0, 0, canvas.width, canvas.height);

            // Outer border
            ctx.strokeStyle = '#D9CBBF';
            ctx.lineWidth = 4;
            ctx.strokeRect(20, 20, canvas.width - 40, canvas.height - 40);

            // Espresso header band
            ctx.fillStyle = '#2E1E16';
            ctx.fillRect(20, 20, canvas.width - 40, 155);

            // Amber top accent strip
            ctx.fillStyle = '#9E5A28';
            ctx.fillRect(20, 20, canvas.width - 40, 10);

            ctx.fillStyle = '#D4AD7A';
            ctx.font = 'bold 20px sans-serif';
            ctx.fillText('ULIN · UNIT LAYANAN INSIDEN & NOTIFIKASI KOTA SAMARINDA', 60, 74);

            ctx.fillStyle = '#FAF6F0';
            ctx.font = 'bold 38px serif';
            ctx.fillText('Kartu Akses Akun Pemohon', 60, 126);

            ctx.fillStyle = '#D4AD7A';
            ctx.font = 'bold 22px monospace';
            ctx.fillText(cardData.code || '-', 800, 124);

            // White inner panel
            ctx.fillStyle = '#FFFFFF';
            ctx.fillRect(52, 205, canvas.width - 104, 435);
            ctx.strokeStyle = '#E4D9CE';
            ctx.lineWidth = 2;
            ctx.strokeRect(52, 205, canvas.width - 104, 435);

            var rows = [
                { label: 'NAMA PEMOHON', value: (cardData.name || '-') + ' (' + (cardData.role || 'Pemohon') + ')', mono: false },
                { label: 'EMAIL LOGIN PANEL', value: cardData.email || '-', mono: true },
                { label: 'KATA SANDI SEMENTARA', value: cardData.password || '-', mono: true, accent: true },
                { label: 'PENGIRIMAN & JUDUL', value: '[' + (cardData.code || '-') + '] ' + (cardData.submission_title || '-'), mono: false },
                { label: 'PORTAL LOGIN ULIN', value: cardData.login_url || '-', mono: true },
            ];

            var y = 250;
            for (var r = 0; r < rows.length; r++) {
                var item = rows[r];
                ctx.fillStyle = '#6E5B4F';
                ctx.font = 'bold 16px sans-serif';
                ctx.fillText(item.label, 84, y);

                ctx.fillStyle = item.accent ? '#9E5A28' : '#2E1E16';
                ctx.font = item.mono ? 'bold 26px monospace' : 'bold 24px sans-serif';
                var lines = wrapCanvasLines(ctx, item.value, 900);
                for (var l = 0; l < lines.length; l++) {
                    ctx.fillText(lines[l], 84, y + 32 + (l * 28));
                }
                y += lines.length > 1 ? 102 : 80;
            }

            // Footer notice
            ctx.fillStyle = '#6E5B4F';
            ctx.font = '18px sans-serif';
            ctx.fillText('Dibuat: ' + (cardData.created_at || '-') + ' · Simpan kartu ini untuk masuk kembali atau lacak status pengajuan.', 54, 695);

            var link = document.createElement('a');
            link.download = 'kartu-akun-ulin-' + (cardData.code || 'pemohon').toLowerCase() + '.png';
            link.href = canvas.toDataURL('image/png');
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);

            hasSaved = true;
            if (dlLbl) {
                dlLbl.textContent = 'PNG Berhasil Diunduh!';
                setTimeout(function () { dlLbl.textContent = 'Unduh Kartu PNG'; }, 2200);
            }
            window.ulinToast?.('Kartu informasi akun (PNG) berhasil diunduh.');
        });

        function closeModal() {
            modal.classList.add('hidden');
            if (!hasSaved) {
                window.ulinToast?.('Email login Anda: ' + (cardData.email || '-') + '. Kata sandi dapat diperbarui di Edit Profil.');
            }
        }

        document.getElementById('guest-account-close')?.addEventListener('click', closeModal);
        document.getElementById('guest-account-x-close')?.addEventListener('click', closeModal);
        modal.addEventListener('click', function (e) {
            if (e.target === modal) closeModal();
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !modal.classList.contains('hidden')) closeModal();
        });
    })();
    </script>
@endif
