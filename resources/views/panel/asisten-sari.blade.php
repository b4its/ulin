@extends('layouts.panel')

@section('title', 'Asisten Chat & Pertimbangan AI Sari · ULin')
@section('header_kicker', 'ASISTEN & KECERDASAN BUATAN')
@section('header_title', 'Asisten Sari & Pertimbangan')
@section('header_subtitle', 'Berkomunikasi langsung dengan Asisten Sari, tinjau antrean Perlu Dipertimbangkan, dan kelola kebijakan pemeriksaan AI Sari.')

@section('content')
@php
    $activeTab = $tab ?? 'chat';
    $policyValue = $design['ai_review_default_status'] ?? 'PERLU_DIPERTIMBANGKAN';
    $policyLabel = $policyValue === 'PERLU_DIPERTIMBANGKAN'
        ? 'Perlu Dipertimbangkan (Default · Wajib Lolos Cek AI Sari)'
        : 'Longgar (Tandai Perlu Dipertimbangkan Jika Dokumen Tidak Sesuai)';
    $defaultGreeting = "Halo, {$user['name']} ({$user['role']})! Saya Sari yang akan memandu Anda di halaman Asisten ULin. Tanyakan tentang pengajuan, insiden aktif, tugas peran Anda, atau kelola pertimbangan AI Sari.";
@endphp

<div class="space-y-5">
    {{-- Horizontal Tabs: Chat vs Pertimbangan --}}
    <div class="border-b border-ulin-border overflow-x-auto">
        <nav class="flex min-w-max items-center gap-1" aria-label="Tab Asisten Sari">
            @php
                $visibleTabs = [
                    'chat' => ['label' => 'Asisten Chat Sari', 'icon' => 'fa-comments'],
                ];
                if ($canViewConsideration ?? false) {
                    $visibleTabs['pertimbangan'] = [
                        'label' => 'Pertimbangan & Kebijakan AI Sari (' . ($considerationStats['total'] ?? 0) . ')',
                        'icon' => 'fa-scale-balanced',
                    ];
                }
            @endphp
            @foreach ($visibleTabs as $tKey => $tMeta)
                @php $isActive = $activeTab === $tKey; @endphp
                <a href="{{ route('panel.asisten-sari', ['tab' => $tKey]) }}"
                   class="inline-flex items-center gap-2 border-b-2 px-4 py-3 text-xs sm:text-sm font-semibold transition-colors whitespace-nowrap {{ $isActive ? 'border-ulin-amber text-ulin-amber bg-ulin-amber/5' : 'border-transparent text-ulin-muted hover:text-ulin-espresso hover:border-ulin-border' }}">
                    <i class="fa-solid {{ $tMeta['icon'] }}"></i>
                    <span>{{ $tMeta['label'] }}</span>
                </a>
            @endforeach
        </nav>
    </div>

    @if ($activeTab === 'pertimbangan' && ($canViewConsideration ?? false))
        {{-- TAB 2: PERTIMBANGAN & KEBIJAKAN PEMERIKSAAN AI SARI --}}
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-12 items-start">
            <div class="lg:col-span-5 rounded-2xl border border-ulin-border bg-ulin-card p-5 sm:p-6 space-y-5">
                <div>
                    <h2 class="font-editorial text-xl text-ulin-espresso flex items-center gap-2">
                        <i class="fa-solid fa-robot text-ulin-amber"></i> Kebijakan Pemeriksaan AI Sari
                    </h2>
                    <p class="text-xs text-ulin-muted mt-1">
                        Asisten AI Sari menilai kelengkapan isi, kesesuaian berkas/gambar saat unggah maupun simpan draf, serta menyarankan status awal sebelum Operator Posko menetapkan keputusan resmi.
                    </p>
                </div>

                @if ($canManagePolicy)
                    <form method="POST" action="{{ route('panel.asisten-sari.policy') }}" class="space-y-4 text-xs">
                        @csrf
                        <div>
                            <label for="asisten_ai_review_default_status" class="mb-1.5 block font-semibold text-ulin-espresso">Status Default Pengajuan &amp; Laporan</label>
                            <select id="asisten_ai_review_default_status" name="ai_review_default_status" data-searchable-select="Pilih kebijakan default AI Sari..."
                                    class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3.5 py-2.5 text-xs text-ulin-espresso">
                                <option value="PERLU_DIPERTIMBANGKAN" @selected($policyValue === 'PERLU_DIPERTIMBANGKAN')>
                                    Perlu Dipertimbangkan (Default · Wajib Lolos Cek AI Sari)
                                </option>
                                <option value="LOLOS_JIKA_TANPA_MASALAH" @selected($policyValue === 'LOLOS_JIKA_TANPA_MASALAH')>
                                    Longgar (Tandai Perlu Dipertimbangkan Jika Dokumen Tidak Sesuai)
                                </option>
                            </select>
                            <p class="mt-1.5 text-[11px] text-ulin-muted">Secara default, seluruh pengajuan/laporan tanpa verifikasi dokumen yang sesuai ditandai <strong>Perlu Dipertimbangkan</strong>.</p>
                        </div>

                        <button type="submit" class="rounded-full bg-ulin-amber px-5 py-2.5 text-xs font-semibold text-[#FAF6F0] hover:bg-ulin-amber-hover cursor-pointer">
                            Simpan Kebijakan AI Sari
                        </button>
                    </form>

                    <div class="border-t border-ulin-border pt-4 space-y-3">
                        <div>
                            <h3 class="text-xs font-bold uppercase tracking-wider text-rose-700 dark:text-rose-300">
                                <i class="fa-solid fa-ban mr-1"></i> Tolak Massal "Perlu Dipertimbangkan"
                            </h3>
                            <p class="text-[11px] text-ulin-muted mt-0.5">
                                Saat ini terdapat <strong>{{ $considerationStats['total'] ?? 0 }}</strong> item aktif ({{ $considerationStats['tickets'] ?? 0 }} permohonan layanan, {{ $considerationStats['reports'] ?? 0 }} laporan kejadian) yang bertanda <strong>Perlu Dipertimbangkan</strong>.
                            </p>
                        </div>

                        <form method="POST"
                              action="{{ route('panel.asisten-sari.reject-consideration') }}"
                              data-ulin-confirm-delete="Tolak seluruh {{ $considerationStats['total'] ?? 0 }} pengajuan dan laporan yang saat ini bertanda Perlu Dipertimbangkan?"
                              data-ulin-confirm-title="Konfirmasi Penolakan Massal"
                              data-ulin-confirm-btn="Ya, Tolak Semua"
                              class="space-y-3 text-xs">
                            @csrf
                            <div>
                                <label for="asisten_bulk_rejection_reason" class="mb-1 block font-semibold text-ulin-espresso">Alasan Penolakan Massal *</label>
                                <textarea id="asisten_bulk_rejection_reason" name="rejection_reason" required rows="2"
                                          placeholder="Alasan penolakan untuk pemohon..."
                                          class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2 text-xs text-ulin-espresso">Ditolak massal melalui halaman Asisten Sari karena berstatus Perlu Dipertimbangkan dan dokumen belum sesuai hasil pemeriksaan AI Sari.</textarea>
                            </div>
                            <button type="submit"
                                    @disabled(($considerationStats['total'] ?? 0) === 0)
                                    class="w-full inline-flex items-center justify-center gap-2 rounded-full bg-rose-700 hover:bg-rose-800 disabled:opacity-50 px-5 py-2.5 text-xs font-semibold text-white cursor-pointer">
                                <i class="fa-solid fa-circle-xmark"></i>
                                <span>Tolak Semua yang Perlu Pertimbangan ({{ $considerationStats['total'] ?? 0 }})</span>
                            </button>
                        </form>
                    </div>
                @else
                    <div class="rounded-xl border border-ulin-border bg-ulin-cream/65 p-4 text-xs space-y-2">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-ulin-amber">Kebijakan Aktif Saat Ini</p>
                        <p class="font-semibold text-ulin-espresso">{{ $policyLabel }}</p>
                        <p class="text-ulin-muted leading-relaxed">
                            Pengajuan atau laporan kejadian baru yang masih perlu tinjauan kelengkapan dokumen maupun isi uraian otomatis masuk daftar <strong>Perlu Dipertimbangkan</strong> agar ditinjau Operator Posko. Perubahan kebijakan dikelola oleh Admin Sistem.
                        </p>
                    </div>
                @endif
            </div>

            <div class="lg:col-span-7">
                @include('panel.partials.consideration-queue', [
                    'items' => $considerationItems ?? collect(),
                    'stats' => $considerationStats ?? ['tickets' => 0, 'reports' => 0, 'total' => 0],
                    'listId' => 'asisten-pertimbangan',
                    'heading' => 'Daftar Antrean "Perlu Dipertimbangkan"',
                    'subheading' => 'Daftar pengajuan dan laporan terkait peran Anda yang ditandai Perlu Dipertimbangkan oleh AI Sari. Klik "Lihat Data Lengkap" untuk melihat rinciannya.',
                ])
            </div>
        </div>
    @else
        {{-- TAB 1: ASISTEN CHAT SARI (DEDICATED PANEL WORKSPACE) --}}
        <div id="asisten-page-root" class="grid grid-cols-1 gap-5 xl:grid-cols-12 items-start">
            <div class="xl:col-span-8 rounded-2xl border border-ulin-border bg-ulin-card shadow-2xs overflow-hidden flex flex-col">
                <div class="bg-[#2E1E16] dark:bg-[#140E0A] text-[#FAF6F0] px-5 py-4 flex flex-wrap items-center justify-between gap-3 border-b border-white/10">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-xl bg-[#9E5A28] flex items-center justify-center shrink-0">
                            <img src="{{ asset('assets/logo/no_bg/logo_no_bckg.png') }}" alt="Asisten Sari" class="h-6 w-auto object-contain">
                        </div>
                        <div class="min-w-0">
                            <h2 class="text-sm sm:text-base font-bold text-[#FAF6F0] truncate">Asisten Chat Sari</h2>
                            <p class="text-[11px] text-[#D4AD7A] flex items-center gap-1.5 mt-0.5 truncate">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 shrink-0"></span>
                                <span>Sesi Aktif: {{ $user['name'] }} ({{ $user['role'] }})</span>
                            </p>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <button type="button" id="asisten-page-voice-toggle"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-white/15 bg-white/10 hover:bg-white/20 px-3 py-1.5 text-xs font-semibold text-[#FAF6F0] transition cursor-pointer">
                            <i class="fa-solid fa-volume-high text-[11px] text-[#D4AD7A]"></i>
                            <span>Suara Aktif</span>
                        </button>
                        <button type="button" id="asisten-page-stop-voice"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-white/15 bg-white/5 hover:bg-white/15 px-3 py-1.5 text-xs font-semibold text-[#FAF6F0] transition cursor-pointer">
                            <i class="fa-solid fa-stop text-[11px]"></i>
                            <span>Hentikan</span>
                        </button>
                        <button type="button" id="asisten-page-reset"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-white/15 bg-white/5 hover:bg-white/15 px-3 py-1.5 text-xs font-semibold text-[#FAF6F0] transition cursor-pointer">
                            <i class="fa-solid fa-rotate-right text-[11px]"></i>
                            <span>Reset Sesi</span>
                        </button>
                    </div>
                </div>

                <div id="asisten-page-messages"
                     data-default-greeting="{{ $defaultGreeting }}"
                     class="p-4 sm:p-5 space-y-3 h-[54dvh] min-h-[340px] max-h-[600px] overflow-y-auto bg-ulin-cream/55 text-xs sm:text-sm">
                    <div class="flex items-start gap-2.5">
                        <div class="max-w-[85%] rounded-2xl rounded-tl-sm bg-ulin-card border border-ulin-border px-4 py-3 text-ulin-espresso shadow-xs">
                            <p class="leading-relaxed">{{ $defaultGreeting }}</p>
                        </div>
                    </div>
                </div>

                <form id="asisten-page-form" class="p-3.5 sm:p-4 border-t border-ulin-border bg-ulin-card flex items-center gap-2.5">
                    <input id="asisten-page-input"
                           type="text"
                           autocomplete="off"
                           placeholder="Tanyakan Sari.."
                           class="flex-1 rounded-full border border-ulin-border bg-ulin-cream/70 px-4 py-2.5 text-xs sm:text-sm text-ulin-espresso placeholder:text-ulin-muted/70 focus:outline-none focus:ring-2 focus:ring-ulin-amber">
                    <button type="submit"
                            class="inline-flex items-center gap-2 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover px-5 py-2.5 text-xs sm:text-sm font-semibold text-[#FAF6F0] shrink-0 transition cursor-pointer">
                        <i class="fa-solid fa-paper-plane text-xs"></i>
                        <span class="hidden sm:inline">Kirim</span>
                    </button>
                </form>
            </div>

            <div class="xl:col-span-4 space-y-4">
                <div class="rounded-2xl border border-ulin-border bg-ulin-card p-5 space-y-3">
                    <p class="text-xs font-bold uppercase tracking-wider text-ulin-amber flex items-center gap-1.5">
                        <i class="fa-solid fa-bolt"></i>
                        <span>Pertanyaan Cepat Sari</span>
                    </p>
                    <p class="text-[11px] text-ulin-muted">Klik topik di bawah untuk langsung menanyakan atau memandu proses di ULin:</p>
                    <div class="space-y-2">
                        @foreach ([
                            'Cara buat pengajuan',
                            'Info insiden aktif',
                            'Tugas yang menunggu saya',
                            'Buka peta respons',
                            'Apa peran AI Sari dalam pemeriksaan pengajuan dan pertimbangan?',
                        ] as $qp)
                            <button type="button"
                                    data-asisten-page-prompt="{{ $qp }}"
                                    class="w-full text-left rounded-xl border border-ulin-border bg-ulin-cream/65 hover:border-ulin-amber hover:bg-ulin-sand/50 px-3.5 py-2.5 text-xs font-semibold text-ulin-espresso transition cursor-pointer">
                                {{ $qp }}
                            </button>
                        @endforeach
                    </div>
                </div>

                @if ($canViewConsideration ?? false)
                    <div class="rounded-2xl border border-ulin-border bg-ulin-card p-5 space-y-3 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <p class="font-bold uppercase tracking-wider text-ulin-espresso">Kebijakan &amp; Antrean Pertimbangan</p>
                            <span class="rounded-full bg-orange-500/15 px-2.5 py-0.5 text-[11px] font-bold text-orange-800 dark:text-orange-200 tabular-nums">
                                {{ $considerationStats['total'] ?? 0 }} Item
                            </span>
                        </div>
                        <p class="text-[11px] text-ulin-muted leading-relaxed">
                            Kebijakan aktif: <strong class="text-ulin-espresso">{{ $policyValue === 'PERLU_DIPERTIMBANGKAN' ? 'Perlu Dipertimbangkan (Default)' : 'Longgar (Sesuai Konteks)' }}</strong>.
                        </p>
                        <a href="{{ route('panel.asisten-sari', ['tab' => 'pertimbangan']) }}"
                           class="w-full inline-flex items-center justify-center gap-2 rounded-xl border border-ulin-amber/50 bg-ulin-amber/10 hover:bg-ulin-amber hover:text-[#FAF6F0] px-4 py-2 text-xs font-semibold text-ulin-amber transition">
                            <i class="fa-solid fa-scale-balanced"></i>
                            <span>Buka Tab Pertimbangan &amp; Kebijakan</span>
                        </a>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
@endsection
