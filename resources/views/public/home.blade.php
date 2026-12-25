@extends('layouts.public')

@section('title', 'ULin · Unit Layanan Insiden dan Notifikasi')

@section('content')
@php
    $isAuthenticated = \App\Support\UlinAuthService::activeUser() !== null;
@endphp
<div class="relative bg-ulin-cream">
    {{-- Sticky / Following Top Navigation --}}
    <header class="sticky top-0 z-50 backdrop-blur-md bg-ulin-cream/90 border-b border-ulin-border/75 transition-colors">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10 py-3.5 sm:py-4 flex items-center justify-between gap-2 sm:gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2 sm:gap-3 shrink-0">
                <img src="{{ asset('assets/logo/no_bg/primary_warna_no_bg.png') }}" alt="Logo Ulin" class="h-8 sm:h-10 w-auto object-contain dark:hidden">
                <span class="hidden dark:inline-flex items-center gap-2">
                    <img src="{{ asset('assets/logo/no_bg/logo_no_bckg.png') }}" alt="Logo Ulin" class="h-7 sm:h-8 w-auto object-contain">
                    <span class="font-editorial text-xl sm:text-2xl text-ulin-espresso">Ulin</span>
                </span>
            </a>

            <nav class="hidden md:flex items-center gap-7 text-sm font-medium text-ulin-espresso/85">
                <a href="#beranda" class="text-ulin-espresso border-b-2 border-ulin-amber pb-1">Beranda</a>
                <a href="#fitur" class="hover:text-ulin-amber transition-colors">Fitur</a>
                <a href="#alur-kerja" class="hover:text-ulin-amber transition-colors">Alur Kerja</a>
                <a href="#panduan" class="hover:text-ulin-amber transition-colors">Panduan</a>
                <a href="#tentang" class="hover:text-ulin-amber transition-colors">Tentang</a>
                <a href="#faq" class="hover:text-ulin-amber transition-colors">FAQ</a>
            </nav>

            <div class="flex items-center gap-1.5 sm:gap-2.5 shrink-0">
                <x-theme-toggle />
                <button type="button" data-open-laporkan-modal class="inline-flex items-center gap-1.5 px-3 py-2 sm:px-4 sm:py-2.5 rounded-full border border-orange-500/70 bg-orange-500/10 hover:bg-orange-500 text-orange-600 dark:text-orange-400 hover:text-[#FAF6F0] text-xs sm:text-sm font-semibold transition-colors shadow-xs cursor-pointer">
                    <i class="fa-solid fa-bullhorn text-[11px] sm:text-xs"></i>
                    <span>Laporkan</span>
                </button>
                @if ($isAuthenticated)
                    <a href="{{ route('panel.dashboard') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 sm:px-5 sm:py-2.5 rounded-full bg-[#2E1E16] dark:bg-ulin-amber text-[#FAF6F0] text-xs sm:text-sm font-semibold hover:opacity-90 transition-opacity shadow-sm">
                        <span>Panel</span>
                        <i class="fa-solid fa-arrow-right text-[11px] sm:text-xs"></i>
                    </a>
                @else
                    <a href="{{ route('panel.login') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 sm:px-5 sm:py-2.5 rounded-full bg-[#2E1E16] dark:bg-ulin-amber text-[#FAF6F0] text-xs sm:text-sm font-semibold hover:opacity-90 transition-opacity shadow-sm">
                        <span>Masuk</span>
                        <i class="fa-solid fa-arrow-right text-[11px] sm:text-xs"></i>
                    </a>
                @endif
            </div>
        </div>
    </header>

    {{-- Hero Section --}}
    <section id="beranda" class="relative overflow-hidden">
        {{-- Decorative warm geometric arcs --}}
        <div class="pointer-events-none absolute -top-24 right-0 w-[520px] h-[520px] rounded-full bg-ulin-amber/15 blur-2xl"></div>
        <div class="pointer-events-none absolute top-32 -right-24 w-[420px] h-[420px] rounded-full border-[36px] border-ulin-amber/20"></div>

        <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-10 pt-8 pb-14 sm:pt-12 sm:pb-16 lg:pt-16 lg:pb-24">
            <div class="grid lg:grid-cols-12 gap-12 items-center">
                {{-- Left Editorial Copy --}}
                <div class="lg:col-span-5 space-y-6">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-ulin-sand border border-ulin-border text-xs font-medium text-ulin-espresso">
                        <span class="w-2 h-2 rounded-full bg-ulin-amber"></span>
                        <span>ULin · Unit Layanan Insiden dan Notifikasi</span>
                    </div>

                    <h1 class="font-editorial text-4xl sm:text-5xl lg:text-6xl leading-[1.05] tracking-tight text-ulin-espresso">
                        Siaga Saat<br>
                        <span class="italic text-ulin-amber">Dibutuhkan.</span>
                    </h1>

                    <p class="text-base sm:text-lg text-ulin-muted leading-relaxed max-w-md">
                        Ulin membantu masyarakat dan organisasi melaporkan bencana atau insiden darurat, mengelola permohonan bantuan, serta melacak setiap respons secara transparan saat situasi genting.
                    </p>

                    <div class="flex flex-wrap items-center gap-4 pt-2">
                        <button type="button" data-open-laporkan-modal class="inline-flex items-center gap-2.5 px-6 py-3.5 rounded-full border-2 border-orange-500 bg-orange-500/10 hover:bg-orange-500 text-orange-600 dark:text-orange-400 hover:text-[#FAF6F0] text-sm font-semibold transition-colors shadow-sm cursor-pointer">
                            <i class="fa-solid fa-bullhorn text-xs"></i>
                            <span>Laporkan</span>
                        </button>

                        <a href="{{ $isAuthenticated ? route('panel.dashboard') : route('panel.login') }}" class="inline-flex items-center gap-2.5 px-6 py-3.5 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-[#FAF6F0] text-sm font-semibold transition-colors shadow-md">
                            <span>{{ $isAuthenticated ? 'Buka Panel' : 'Jelajahi Platform' }}</span>
                            <i class="fa-solid fa-arrow-right text-xs"></i>
                        </a>

                        <button type="button" data-open-cara-kerja class="inline-flex items-center gap-3 text-sm font-semibold text-ulin-espresso hover:text-ulin-amber transition-colors group cursor-pointer">
                            <span>Cara Kerja</span>
                            <span class="w-9 h-9 rounded-full border border-ulin-espresso/30 group-hover:border-ulin-amber group-hover:bg-ulin-amber/10 flex items-center justify-center transition-colors">
                                <i class="fa-solid fa-play text-[11px] ml-0.5"></i>
                            </span>
                        </button>
                    </div>
                </div>

                {{-- Right Interactive Dashboard Preview Card --}}
                <div class="lg:col-span-7 min-w-0">
                    <div class="relative rounded-3xl bg-ulin-card border border-ulin-border shadow-2xl overflow-hidden lg:transform lg:-rotate-1 hover:rotate-0 transition-transform duration-300">
                        <div class="grid grid-cols-12 sm:min-h-[360px]">
                            {{-- Mini Sidebar (uses light white symbol on dark espresso) --}}
                            <div class="hidden sm:flex sm:col-span-3 bg-[#2E1E16] text-[#F6EFE6] p-4 flex-col justify-between">
                                <div>
                                    <div class="flex items-center gap-2 mb-5">
                                        <img src="{{ asset('assets/logo/no_bg/logo_no_bckg.png') }}" alt="Ulin" class="h-5 w-auto">
                                        <span class="text-xs font-bold tracking-tight">Ulin</span>
                                    </div>
                                    <div class="space-y-1.5 text-[11px]">
                                        <div class="px-2.5 py-1.5 rounded-full bg-[#9E5A28] text-[#FAF6F0] font-medium">Dashboard</div>
                                        <div class="px-2.5 py-1.5 text-[#F6EFE6]/75">Pengajuan</div>
                                        <div class="px-2.5 py-1.5 text-[#F6EFE6]/75">Persetujuan</div>
                                        <div class="px-2.5 py-1.5 text-[#F6EFE6]/75">Peta Respons</div>
                                        <div class="px-2.5 py-1.5 text-[#F6EFE6]/75">Tindak Lanjut</div>
                                        <div class="px-2.5 py-1.5 text-[#F6EFE6]/75">Pengaturan</div>
                                    </div>
                                </div>
                            </div>

                            {{-- Mini Dashboard Body --}}
                            <div class="col-span-12 sm:col-span-9 min-w-0 p-4 sm:p-5 bg-ulin-cream/70 space-y-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="px-3 py-1.5 rounded-full bg-ulin-sand/80 text-[11px] text-ulin-muted min-w-0 flex-1 max-w-[200px] truncate">
                                        Cari permohonan darurat...
                                    </div>
                                    <div class="flex items-center gap-1.5 text-[11px] font-medium text-ulin-espresso shrink-0">
                                        <span class="w-2 h-2 rounded-full bg-ulin-amber"></span>
                                        <span>Siaga Aktif</span>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                    <div class="rounded-xl bg-ulin-card border border-ulin-border p-3 min-w-0">
                                        <div class="text-lg font-bold text-ulin-espresso">12</div>
                                        <div class="text-[11px] text-ulin-muted">Permohonan Mendesak</div>
                                    </div>
                                    <div class="rounded-xl bg-ulin-card border border-ulin-border p-3 min-w-0">
                                        <div class="text-lg font-bold text-ulin-espresso">48</div>
                                        <div class="text-[11px] text-ulin-muted">Total Pengajuan</div>
                                    </div>
                                    <div class="rounded-xl bg-ulin-card border border-ulin-border p-3 min-w-0">
                                        <div class="text-lg font-bold text-ulin-amber">94%</div>
                                        <div class="text-[11px] text-ulin-muted">Tingkat Penyelesaian</div>
                                    </div>
                                </div>

                                <div class="grid sm:grid-cols-12 gap-3">
                                    <div class="sm:col-span-7 rounded-xl bg-[#2E1E16] p-3.5 text-[#F6EFE6] relative overflow-hidden min-h-[160px] flex flex-col justify-between">
                                        <div class="flex items-center justify-between">
                                            <span class="text-[10px] px-2 py-0.5 rounded-full border border-white/20">Peta Respons Indonesia</span>
                                            <span class="w-2.5 h-2.5 rounded-full bg-[#9E5A28] ring-4 ring-[#9E5A28]/35"></span>
                                        </div>
                                        <div class="rounded-lg bg-[#1E140E]/90 border border-white/10 p-2.5 mt-4">
                                            <p class="text-[11px] font-semibold">Kebutuhan Mendesak</p>
                                            <p class="text-[10px] text-[#D4AD7A]">{{ $featuredRequest['title'] }} · {{ $featuredRequest['location'] }}</p>
                                        </div>
                                    </div>

                                    <div class="sm:col-span-5 rounded-xl bg-ulin-card border border-ulin-border p-3 space-y-2.5">
                                        <p class="text-[11px] font-semibold text-ulin-espresso">Alur Persetujuan</p>
                                        <div class="space-y-2 text-[10px]">
                                            <div class="flex items-start gap-2">
                                                <span class="w-2 h-2 mt-1 rounded-full bg-ulin-amber shrink-0"></span>
                                                <div>
                                                    <p class="font-semibold text-ulin-espresso">Pengajuan Masuk</p>
                                                    <p class="text-ulin-muted">08.30 · Unit Sarana</p>
                                                </div>
                                            </div>
                                            <div class="flex items-start gap-2">
                                                <span class="w-2 h-2 mt-1 rounded-full bg-ulin-amber shrink-0"></span>
                                                <div>
                                                    <p class="font-semibold text-ulin-espresso">Verifikasi Unit</p>
                                                    <p class="text-ulin-muted">09.05 · Rina Mahendra</p>
                                                </div>
                                            </div>
                                            <div class="flex items-start gap-2">
                                                <span class="w-2 h-2 mt-1 rounded-full border border-ulin-amber shrink-0"></span>
                                                <div>
                                                    <p class="font-semibold text-ulin-espresso">Persetujuan Pimpinan</p>
                                                    <p class="text-ulin-muted">Menunggu keputusan</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Bottom Highlights & 4 Peran Pengguna --}}
            <div id="fitur" class="mt-16 pt-10 border-t border-ulin-border grid lg:grid-cols-12 gap-10 items-center scroll-mt-24">
                <div class="lg:col-span-7 grid sm:grid-cols-3 gap-6">
                    <div class="space-y-2.5">
                        <div class="w-9 h-9 rounded-full border border-ulin-amber/50 flex items-center justify-center text-ulin-amber">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg>
                        </div>
                        <h3 class="text-sm font-bold text-ulin-espresso">Smart Request Routing</h3>
                        <p class="text-xs text-ulin-muted leading-relaxed">Permohonan diarahkan otomatis ke unit verifikasi dan pimpinan yang tepat.</p>
                    </div>

                    <div class="space-y-2.5">
                        <div class="w-9 h-9 rounded-full border border-ulin-amber/50 flex items-center justify-center text-ulin-amber">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 3l7 4v5c0 5-3.5 8-7 9-3.5-1-7-4-7-9V7l7-4z"/></svg>
                        </div>
                        <h3 class="text-sm font-bold text-ulin-espresso">Pelacakan Transparan</h3>
                        <p class="text-xs text-ulin-muted leading-relaxed">Pantau status persetujuan, tindak lanjut, dan bukti pemenuhan sampai selesai.</p>
                    </div>

                    <div class="space-y-2.5">
                        <div class="w-9 h-9 rounded-full border border-ulin-amber/50 flex items-center justify-center text-ulin-amber">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6 19v-6m6 6V5m6 14v-9"/></svg>
                        </div>
                        <h3 class="text-sm font-bold text-ulin-espresso">Keputusan Berbasis Data</h3>
                        <p class="text-xs text-ulin-muted leading-relaxed">Ambil keputusan cepat dari peta respons Leaflet dan riwayat audit yang tercatat.</p>
                    </div>
                </div>

                <div class="lg:col-span-5 lg:pl-8 lg:border-l lg:border-ulin-border">
                    <p class="text-sm font-semibold text-ulin-espresso mb-3">Satu alur untuk seluruh organisasi</p>
                    <div class="flex items-center gap-3">
                        <span class="font-editorial text-5xl text-ulin-espresso">4</span>
                        <div class="flex items-center -space-x-2">
                            <span class="w-10 h-10 rounded-full bg-[#2E1E16] text-[#FAF6F0] text-xs font-semibold flex items-center justify-center ring-2 ring-ulin-cream" title="Pemohon">Pm</span>
                            <span class="w-10 h-10 rounded-full bg-ulin-amber text-[#FAF6F0] text-xs font-semibold flex items-center justify-center ring-2 ring-ulin-cream" title="Verifikator">Vr</span>
                            <span class="w-10 h-10 rounded-full bg-ulin-gold text-[#2E1E16] text-xs font-semibold flex items-center justify-center ring-2 ring-ulin-cream" title="Pimpinan">Pp</span>
                            <span class="w-10 h-10 rounded-full bg-ulin-sand-deep text-ulin-espresso text-xs font-semibold flex items-center justify-center ring-2 ring-ulin-cream" title="Petugas Lapangan">Pt</span>
                        </div>
                    </div>
                    <p class="text-sm text-ulin-muted mt-2">Peran pengguna terhubung dalam satu riwayat audit.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- Alur Kerja 4 Tahap --}}
    <section id="alur-kerja" class="py-16 px-6 sm:px-10 bg-ulin-card border-t border-ulin-border scroll-mt-20">
        <div class="max-w-7xl mx-auto space-y-10">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                <div class="max-w-2xl space-y-2">
                    <p class="text-xs uppercase tracking-widest text-ulin-amber font-semibold">Alur Kerja Terstruktur</p>
                    <h2 class="font-editorial text-3xl sm:text-4xl text-ulin-espresso">Dari laporan darurat hingga bukti pemenuhan.</h2>
                    <p class="text-sm text-ulin-muted leading-relaxed">
                        Setiap permohonan melewati tahapan jelas di Kota Samarinda yang dapat dipantau secara langsung oleh pemohon, operator posko, kepala unit, pimpinan, dan petugas lapangan.
                    </p>
                </div>
                <button type="button" data-open-cara-kerja
                        class="shrink-0 inline-flex items-center gap-2.5 rounded-full border border-ulin-amber/50 bg-ulin-amber/10 px-4 py-2.5 text-xs font-semibold text-ulin-amber hover:bg-ulin-amber hover:text-[#FAF6F0] transition-colors cursor-pointer">
                    <i class="fa-solid fa-play text-[10px]"></i>
                    <span>Simulasi Cara Kerja ULin di Samarinda</span>
                </button>
            </div>

            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-5">
                @foreach ([
                    ['step' => '01', 'title' => 'Pengajuan Unit', 'desc' => 'Unit terdampak mengisi judul, lokasi, prioritas, batas waktu, dan rincian kebutuhan darurat.', 'route' => route('panel.pengajuan')],
                    ['step' => '02', 'title' => 'Verifikasi & Tingkat 1', 'desc' => 'Verifikator memeriksa kelengkapan berkas dan Kepala Unit memastikan kesiapan stok serta ruang.', 'route' => route('panel.persetujuan', ['tahap' => 'verifikasi'])],
                    ['step' => '03', 'title' => 'Keputusan & Peta', 'desc' => 'Pimpinan memantau sebaran titik kritis di peta Leaflet lalu menyetujui, meminta revisi, atau menolak.', 'route' => route('panel.peta')],
                    ['step' => '04', 'title' => 'Tindak Lanjut & Audit', 'desc' => 'Petugas lapangan mengunggah bukti dokumentasi dan seluruh aktivitas tersimpan permanen di Audit Trail.', 'route' => route('panel.tindak-lanjut')],
                ] as $item)
                    <a href="{{ $item['route'] }}" class="group rounded-2xl bg-ulin-cream border border-ulin-border p-6 flex flex-col justify-between gap-4 hover:border-ulin-amber transition-colors">
                        <div class="space-y-3">
                            <span class="inline-block px-3 py-1 rounded-full bg-ulin-sand text-xs font-bold text-ulin-amber">{{ $item['step'] }}</span>
                            <h3 class="font-editorial text-2xl text-ulin-espresso group-hover:text-ulin-amber transition-colors">{{ $item['title'] }}</h3>
                            <p class="text-xs sm:text-sm text-ulin-muted leading-relaxed">{{ $item['desc'] }}</p>
                        </div>
                        <span class="text-xs font-semibold text-ulin-espresso group-hover:text-ulin-amber">Buka modul →</span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Statistik Kesiapsiagaan --}}
    <section class="py-14 px-6 sm:px-10 bg-ulin-cream border-t border-ulin-border">
        <div class="max-w-7xl mx-auto grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            @foreach ([
                ['num' => '126+', 'label' => 'Permohonan tertangani dalam skenario siaga'],
                ['num' => '< 15m', 'label' => 'Rata-rata waktu verifikasi awal unit'],
                ['num' => '94%', 'label' => 'Tingkat penyelesaian tepat sebelum tenggat'],
                ['num' => '100%', 'label' => 'Aktivitas tercatat pada Audit Trail'],
            ] as $stat)
                <div class="rounded-2xl bg-ulin-card border border-ulin-border p-6 space-y-1.5">
                    <div class="font-editorial text-4xl text-ulin-amber">{{ $stat['num'] }}</div>
                    <p class="text-xs sm:text-sm text-ulin-muted leading-snug">{{ $stat['label'] }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- SDGs Alignment Section --}}
    <section class="py-14 px-6 sm:px-10 bg-ulin-card border-t border-ulin-border">
        <div class="max-w-7xl mx-auto space-y-8">
            <div class="max-w-2xl space-y-2">
                <p class="text-xs uppercase tracking-widest text-ulin-amber font-semibold">Selaras dengan SDGs</p>
                <h2 class="font-editorial text-3xl sm:text-4xl text-ulin-espresso">Ketahanan institusi berkelanjutan.</h2>
                <p class="text-sm text-ulin-muted leading-relaxed">
                    ULin mendukung pencapaian Tujuan Pembangunan Berkelanjutan (SDGs) melalui tata kelola layanan darurat yang cepat, terukur, dan transparan.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach ([
                    ['sdg' => 'SDG 4', 'title' => 'Pendidikan Berkualitas', 'desc' => 'Menjamin keberlangsungan belajar dengan dispensasi dan ruang aman saat kondisi darurat kampus.'],
                    ['sdg' => 'SDG 11', 'title' => 'Ketahanan Komunitas', 'desc' => 'Memperkuat kesiapsiagaan unit sarana, kesehatan, dan penghuni lingkungan institusi.'],
                    ['sdg' => 'SDG 13', 'title' => 'Aksi Iklim', 'desc' => 'Merespons dampak kabut asap, banjir, dan bencana iklim dengan koordinasi logistik terarah.'],
                    ['sdg' => 'SDG 16', 'title' => 'Tata Kelola Transparan', 'desc' => 'Setiap permohonan memiliki penanggung jawab jelas, persetujuan berjenjang, dan jejak audit.'],
                ] as $goal)
                    <div class="rounded-2xl bg-ulin-cream border border-ulin-border p-5 space-y-2">
                        <span class="inline-block px-2.5 py-0.5 rounded-full bg-ulin-amber/15 text-ulin-amber text-[11px] font-bold">{{ $goal['sdg'] }}</span>
                        <h3 class="font-editorial text-xl text-ulin-espresso">{{ $goal['title'] }}</h3>
                        <p class="text-xs text-ulin-muted leading-relaxed">{{ $goal['desc'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Panduan & Tutorial Penggunaan Sistem Step by Step --}}
    <section id="panduan" class="py-16 px-6 sm:px-10 bg-ulin-cream border-t border-ulin-border scroll-mt-20">
        <div class="max-w-7xl mx-auto">
            @include('partials.panduan-sistem', ['inPanel' => false])
        </div>
    </section>

    {{-- Tentang & Interactive FAQ Accordion --}}
    <section id="tentang" class="bg-ulin-card border-t border-ulin-border py-16 px-6 sm:px-10 scroll-mt-20">
        <div class="max-w-7xl mx-auto grid lg:grid-cols-12 gap-12">
            <div class="lg:col-span-5 space-y-4">
                <p class="text-xs uppercase tracking-widest text-ulin-amber font-semibold">Tentang Ulin</p>
                <h2 class="font-editorial text-3xl sm:text-4xl text-ulin-espresso">Ketangguhan sistem di saat genting.</h2>
                <p class="text-sm text-ulin-muted leading-relaxed">
                    Terinspirasi dari kekuatan kayu ulin khas Kalimantan, sistem ini dirancang untuk menjaga alur koordinasi darurat tetap kokoh: mulai dari pengajuan unit, verifikasi kelengkapan, persetujuan berjenjang, pemetaan lokasi dengan Leaflet, hingga dokumentasi bukti lapangan.
                </p>
                <div class="pt-2">
                    <a href="{{ route('panel.pelacakan') }}" class="inline-flex items-center gap-2 text-xs font-semibold text-ulin-amber hover:underline">
                        Coba Pelacakan Permohonan UL-0151 →
                    </a>
                </div>
            </div>

            <div id="faq" class="lg:col-span-7 space-y-4 scroll-mt-20">
                <p class="text-xs uppercase tracking-widest text-ulin-amber font-semibold">FAQ</p>
                <div class="space-y-3" id="faq-accordion">
                    @foreach ([
                        [
                            'q' => 'Bagaimana cara mencoba demo alur persetujuan?',
                            'a' => 'Klik tombol Get Started atau Masuk ke Panel, lalu pilih "Isi akun demo" pada halaman Login. Anda juga dapat berganti peran (Pimpinan, Pemohon, Verifikator, Kepala Unit, Petugas) di menu Pengaturan.',
                        ],
                        [
                            'q' => 'Apakah setiap perubahan status tercatat?',
                            'a' => 'Ya, seluruh pengajuan, verifikasi, keputusan pimpinan, dan unggahan bukti pemenuhan tercatat otomatis pada tabel Audit Trail lengkap dengan waktu WIB dan nama petugas.',
                        ],
                        [
                            'q' => 'Bagaimana pemetaan lokasi darurat bekerja?',
                            'a' => 'Ulin menggunakan Leaflet dengan peta OpenStreetMap gratis tanpa batas API key, menampilkan pin prioritas lokasi beserta sisa waktu penanganan.',
                        ],
                        [
                            'q' => 'Apakah tampilan mendukung mode gelap (Dark Mode)?',
                            'a' => 'Ya, tersedia tombol pengalih tema Terang/Gelap di header publik maupun panel yang secara otomatis menyesuaikan warna antarmuka dan varian logo Ulin.',
                        ],
                    ] as $idx => $faq)
                        <div class="rounded-2xl bg-ulin-cream border border-ulin-border overflow-hidden">
                            <button type="button"
                                    data-faq-toggle="faq-body-{{ $idx }}"
                                    class="w-full px-5 py-4 text-left flex items-center justify-between gap-4 text-sm font-semibold text-ulin-espresso hover:text-ulin-amber transition-colors cursor-pointer">
                                <span>{{ $faq['q'] }}</span>
                                <span data-faq-icon class="text-lg leading-none text-ulin-amber">{{ $idx === 0 ? '−' : '+' }}</span>
                            </button>
                            <div id="faq-body-{{ $idx }}" class="px-5 pb-4 text-xs sm:text-sm text-ulin-muted leading-relaxed {{ $idx === 0 ? '' : 'hidden' }}">
                                {{ $faq['a'] }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- CTA Banner --}}
    <section class="py-16 px-6 sm:px-10 bg-ulin-cream border-t border-ulin-border">
        <div class="max-w-7xl mx-auto rounded-3xl bg-gradient-to-r from-[#2E1E16] via-[#3E2A20] to-[#9E5A28] text-[#FAF6F0] p-8 sm:p-12 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6 shadow-lg">
            <div class="space-y-2 max-w-xl">
                <p class="text-xs uppercase tracking-[0.2em] text-[#D4AD7A] font-semibold">Mulai Sekarang</p>
                <h2 class="font-editorial text-3xl sm:text-4xl">Siap mengaktifkan tata kelola darurat yang lebih tangguh?</h2>
                <p class="text-sm text-[#F6EFE6]/80">Jelajahi seluruh alur pengajuan, persetujuan, peta respons, dan audit trail Ulin sekarang.</p>
            </div>
            <div class="flex flex-wrap items-center gap-3 shrink-0">
                <a href="{{ $isAuthenticated ? route('panel.dashboard') : route('panel.login') }}" class="px-6 py-3 rounded-full bg-[#FAF6F0] text-[#2E1E16] text-sm font-semibold hover:bg-[#EAE0D2] transition-colors">
                    {{ $isAuthenticated ? 'Buka Panel →' : 'Masuk ke Panel →' }}
                </a>
                <a href="{{ route('panel.peta') }}" class="px-6 py-3 rounded-full border border-white/30 text-[#FAF6F0] text-sm font-semibold hover:bg-white/10 transition-colors">
                    Lihat Peta Respons
                </a>
            </div>
        </div>
    </section>

    {{-- Complete Footer --}}
    <footer class="bg-[#2E1E16] dark:bg-[#120C09] text-[#F6EFE6] border-t border-white/10">
        <div class="max-w-7xl mx-auto px-6 sm:px-10 py-12 grid sm:grid-cols-2 lg:grid-cols-12 gap-10">
            <div class="lg:col-span-5 space-y-4">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('assets/logo/no_bg/logo_no_bckg.png') }}" alt="Logo Ulin" class="h-9 w-auto object-contain">
                    <span class="font-editorial text-2xl text-[#FAF6F0]">Ulin</span>
                </div>
                <p class="text-xs sm:text-sm text-[#F6EFE6]/75 leading-relaxed max-w-sm">
                    <strong>ULin: Unit Layanan Insiden dan Notifikasi</strong> — platform tata kelola darurat organisasi untuk pengajuan cepat, persetujuan berjenjang, pemetaan respons spasial, dan rekam jejak audit yang akuntabel.
                </p>
            </div>

            <div class="lg:col-span-3 space-y-3">
                <h3 class="text-xs uppercase tracking-widest text-[#D4AD7A] font-semibold">Navigasi</h3>
                <ul class="space-y-2 text-xs sm:text-sm text-[#F6EFE6]/80">
                    <li><a href="#beranda" class="hover:text-[#D4AD7A] transition-colors">Beranda</a></li>
                    <li><a href="#fitur" class="hover:text-[#D4AD7A] transition-colors">Fitur Utama</a></li>
                    <li><a href="#alur-kerja" class="hover:text-[#D4AD7A] transition-colors">Alur Kerja</a></li>
                    <li><a href="#panduan" class="hover:text-[#D4AD7A] transition-colors">Panduan &amp; Tutorial</a></li>
                    <li><a href="#tentang" class="hover:text-[#D4AD7A] transition-colors">Tentang &amp; FAQ</a></li>
                </ul>
            </div>

            <div class="lg:col-span-4 space-y-3">
                <h3 class="text-xs uppercase tracking-widest text-[#D4AD7A] font-semibold">Akses Panel</h3>
                <ul class="space-y-2 text-xs sm:text-sm text-[#F6EFE6]/80">
                    <li><a href="{{ route('panel.dashboard') }}" class="hover:text-[#D4AD7A] transition-colors">Dashboard Pimpinan</a></li>
                    <li><a href="{{ route('panel.pengajuan') }}" class="hover:text-[#D4AD7A] transition-colors">Buat Pengajuan Darurat</a></li>
                    <li><a href="{{ route('panel.pelacakan') }}" class="hover:text-[#D4AD7A] transition-colors">Pelacakan Permohonan</a></li>
                    @php $footerUser = \App\Support\UlinAuthService::activeUser(); @endphp
                    @if (! $footerUser || \App\Support\UlinAuthService::canAccess($footerUser['role_key'], 'audit'))
                        <li><a href="{{ route('panel.audit-trail') }}" class="hover:text-[#D4AD7A] transition-colors">Audit Trail</a></li>
                    @endif
                </ul>
            </div>
        </div>

        <div class="border-t border-white/10">
            <div class="max-w-7xl mx-auto px-6 sm:px-10 py-5 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-[#F6EFE6]/65">
                <p>&copy; {{ date('Y') }} ULin · Unit Layanan Insiden dan Notifikasi.</p>
                <p>Dibangun dengan Tailwind CSS &amp; Leaflet OpenStreetMap.</p>
            </div>
        </div>
    </footer>
</div>

{{-- Interactive Popup Modal: Cara Kerja ULin di Samarinda (Fixed Responsive Frame + Safe Scroll) --}}
<div id="cara-kerja-modal"
     role="dialog"
     aria-modal="true"
     aria-labelledby="cara-kerja-modal-title"
     class="hidden fixed inset-0 z-[9998] items-center justify-center p-2.5 sm:p-6 bg-black/70 backdrop-blur-sm opacity-0 transition-opacity duration-300 ease-out overflow-hidden">
    <div id="cara-kerja-modal-panel"
         class="ck-modal-fixed w-full min-w-0 flex flex-col rounded-2xl sm:rounded-3xl border border-ulin-border bg-ulin-card shadow-2xl overflow-hidden transform scale-95 opacity-0 transition-all duration-300 ease-out">
        <div class="px-3.5 sm:px-5 py-3 sm:py-4 bg-[#2E1E16] dark:bg-[#140E0A] text-[#FAF6F0] flex items-center justify-between gap-2 border-b border-white/10 shrink-0 min-w-0">
            <div class="flex items-center gap-2 sm:gap-3 min-w-0 flex-1">
                <span class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-ulin-amber/20 border border-[#D4AD7A]/40 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-play text-xs text-[#D4AD7A]"></i>
                </span>
                <div class="min-w-0 flex-1">
                    <h2 id="cara-kerja-modal-title" class="font-editorial text-sm sm:text-xl text-[#FAF6F0] leading-tight">Cara Kerja ULin di Samarinda</h2>
                    <p class="text-[10px] sm:text-[11px] text-[#D4AD7A] truncate">Satu penanggung jawab utama, koordinasi tercatat · 8 skenario Samarinda.</p>
                </div>
            </div>
            <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
                <span id="ck-live-pill" class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-2.5 sm:px-3 py-1 text-[10px] sm:text-[11px] font-semibold text-[#FAF6F0]">
                    <span class="w-1.5 h-1.5 sm:w-2 sm:h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span id="ck-live-text" class="hidden sm:inline">Sedang Diputar</span>
                    <span class="sm:hidden">Live</span>
                </span>
                <button type="button" id="close-cara-kerja-modal" aria-label="Tutup simulasi cara kerja"
                        class="w-8 h-8 rounded-full hover:bg-white/15 flex items-center justify-center text-[#FAF6F0]/80 hover:text-[#FAF6F0] transition-colors cursor-pointer shrink-0">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>
        </div>

        <div class="ck-modal-body flex-1 min-h-0 min-w-0 overflow-y-auto overscroll-contain p-3 sm:p-5 space-y-3 sm:space-y-4">
            {{-- Scenario Selector Tabs (Wrapped Responsive Pills - Zero Edge Clipping) --}}
            <div id="ck-scenario-tabs" role="tablist" aria-label="Pilih skenario Samarinda" class="w-full min-w-0 flex flex-wrap items-center justify-start gap-1.5 pb-0.5"></div>

            {{-- Cartoon / Illustrated WebP Player --}}
            <div id="ck-cartoon-player" class="cartoon-player w-full min-w-0">
                <div id="ck-cartoon-bars" class="cartoon-bars"></div>
                <div id="ck-cartoon-viewport" class="cartoon-viewport"></div>
                <div id="ck-cartoon-subtitle" class="cartoon-subtitle">-</div>
                <div class="flex flex-wrap items-center justify-between gap-2 px-2.5 sm:px-3 py-2 sm:py-2.5 bg-ulin-card border-t border-ulin-border">
                    <div class="flex items-center gap-1.5 shrink-0">
                        <button type="button" id="ck-prev-btn" aria-label="Langkah sebelumnya"
                                class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-ulin-border bg-ulin-cream text-ulin-espresso hover:border-ulin-amber cursor-pointer">
                            <i class="fa-solid fa-backward-step text-[11px]"></i>
                        </button>
                        <button type="button" id="ck-play-btn"
                                class="inline-flex items-center gap-1.5 rounded-lg bg-ulin-amber hover:bg-ulin-amber-hover px-3 py-1.5 text-xs font-semibold text-[#FAF6F0] cursor-pointer">
                            <i id="ck-play-icon" class="fa-solid fa-pause text-[11px]"></i>
                            <span id="ck-play-label">Jeda</span>
                        </button>
                        <button type="button" id="ck-next-btn" aria-label="Langkah berikutnya"
                                class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-ulin-border bg-ulin-cream text-ulin-espresso hover:border-ulin-amber cursor-pointer">
                            <i class="fa-solid fa-forward-step text-[11px]"></i>
                        </button>
                    </div>
                    <div id="ck-chapters" class="flex flex-wrap items-center gap-1 sm:gap-1.5 min-w-0"></div>
                </div>
            </div>

            {{-- Interactive Flow Tracker + Scenario Context Box --}}
            <div class="grid lg:grid-cols-12 gap-3.5 sm:gap-4 items-stretch min-w-0">
                <div class="lg:col-span-7 min-w-0 rounded-2xl border border-ulin-border bg-ulin-cream/70 p-3 sm:p-4 flex flex-col justify-between gap-3">
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2 text-[11px] font-semibold text-ulin-muted">
                            <span class="truncate">Progres Alur Layanan</span>
                            <span id="ck-flow-pct" class="font-mono tabular-nums text-ulin-amber font-bold shrink-0">20%</span>
                        </div>
                        <div class="h-2 rounded-full bg-ulin-sand overflow-hidden">
                            <div id="ck-flow-fill" class="h-full rounded-full bg-ulin-amber transition-all duration-300" style="width: 20%"></div>
                        </div>
                    </div>
                    <div id="ck-flow-nodes" class="grid grid-cols-5 gap-1 sm:gap-1.5 min-w-0"></div>
                    <p class="text-[10px] sm:text-[11px] text-ulin-muted text-center">Klik tahap atau adegan di atas untuk melompat langsung ke langkah terkait.</p>
                </div>

                <div class="lg:col-span-5 min-w-0 rounded-2xl bg-[#2E1E16] dark:bg-[#140E0A] text-[#FAF6F0] p-3.5 sm:p-4 flex flex-col justify-between gap-3">
                    <div class="space-y-1.5 min-w-0">
                        <span id="ck-case-badge" class="inline-block max-w-full truncate rounded-md bg-white/15 px-2 py-0.5 text-[10px] font-bold text-[#EFE3C8]">-</span>
                        <h3 id="ck-case-title" class="font-editorial text-base sm:text-lg text-[#FAF6F0] break-words">-</h3>
                        <p id="ck-case-desc" class="text-xs text-[#FAF6F0]/80 leading-relaxed break-words">-</p>
                        <p id="ck-case-meta" class="text-[11px] text-[#D4AD7A] font-medium pt-1 break-words">-</p>
                    </div>
                    <a href="{{ $isAuthenticated ? route('panel.pengajuan') : route('panel.login') }}"
                       class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-ulin-amber hover:bg-ulin-amber-hover px-4 py-2.5 text-xs font-semibold text-[#FAF6F0] transition-colors">
                        <span>{{ $isAuthenticated ? 'Coba Ajukan di Panel' : 'Masuk & Coba Platform' }}</span>
                        <i class="fa-solid fa-arrow-right text-[11px]"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Right Slide-Over Drawer: Laporkan & Pengajuan Darurat (Sama seperti halaman Pengajuan) --}}
<div id="public-laporkan-backdrop" class="{{ $errors->any() ? '' : 'hidden' }} fixed inset-0 z-[9994] bg-black/50 backdrop-blur-[1px]"></div>
<aside id="public-laporkan-modal"
       role="dialog"
       aria-modal="true"
       aria-labelledby="public-laporkan-modal-title"
       class="{{ $errors->any() ? '' : 'translate-x-full' }} fixed inset-y-0 right-0 z-[9995] w-full max-w-xl bg-ulin-card border-l border-ulin-border shadow-2xl transition-transform duration-200 flex flex-col">
    <div class="px-5 py-4 bg-[#2E1E16] dark:bg-[#140E0A] text-[#FAF6F0] flex items-center justify-between gap-3 shrink-0">
        <div>
            <p class="text-[10px] uppercase tracking-widest text-[#D4AD7A] font-semibold">Layanan Publik Cepat · Kota Samarinda</p>
            <h2 id="public-laporkan-modal-title" class="font-editorial text-xl">Laporkan Kejadian &amp; Ajukan Bantuan</h2>
        </div>
        <button type="button" id="public-laporkan-close"
                class="w-9 h-9 rounded-full hover:bg-white/15 flex items-center justify-center text-[#FAF6F0] cursor-pointer"
                aria-label="Tutup panel laporkan">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>

    <div class="flex-1 min-h-0 overflow-y-auto p-4 sm:p-6">
        @include('public.partials.laporkan-form')
    </div>
</aside>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('[data-faq-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-faq-toggle');
            const body = document.getElementById(targetId);
            const icon = btn.querySelector('[data-faq-icon]');
            if (!body) return;

            const isHidden = body.classList.toggle('hidden');
            if (icon) {
                icon.textContent = isHidden ? '+' : '−';
            }
        });
    });

    // Interactive "Cara Kerja ULin di Samarinda" Fade Modal & Auto-Play WebP Player
    (() => {
        const modal = document.getElementById('cara-kerja-modal');
        const panel = document.getElementById('cara-kerja-modal-panel');
        if (!modal || !panel) return;

        const WF_ICONS = {
            check: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>',
            camera: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>',
            signal: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="7" y="2" width="10" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>',
            drop: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/></svg>',
            med: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="4"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>',
            doc: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="13" y2="17"/></svg>',
            warn: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>',
        };

        const FLOW_LABELS = ['Ajukan', 'Verifikasi', 'Unit Kerja', 'Bukti', 'Selesai'];
        const SCENE_TO_STEP = [0, 2, 3, 4];

        const esc = (s) => {
            const d = document.createElement('div');
            d.textContent = String(s ?? '');
            return d.innerHTML;
        };

        const renderFx = (fx) => {
            switch (fx) {
                case 'smoke': return '<span class="wf-smoke s1"></span><span class="wf-smoke s2"></span><span class="wf-smoke s3"></span><span class="wf-signal r1"></span><span class="wf-signal r2"></span>';
                case 'rain': return '<span class="wf-rain-drop d1"></span><span class="wf-rain-drop d2"></span><span class="wf-rain-drop d3"></span><span class="wf-rain-drop d4"></span><span class="wf-rain-drop d5"></span><span class="wf-rain-drop d6"></span><span class="wf-water-glint"></span><span class="wf-signal r1"></span><span class="wf-signal r2"></span>';
                case 'wind': return '<span class="wf-wind-line w1"></span><span class="wf-wind-line w2"></span><span class="wf-wind-line w3"></span><span class="wf-wind-line w4"></span><span class="wf-leaf l1"></span><span class="wf-leaf l2"></span><span class="wf-leaf l3"></span>';
                case 'drought': return '<span class="wf-heat-glow"></span><span class="wf-signal r1"></span><span class="wf-signal r2"></span>';
                case 'landslide': return '<span class="wf-dust-mote m1"></span><span class="wf-dust-mote m2"></span><span class="wf-dust-mote m3"></span><span class="wf-signal r1"></span><span class="wf-signal r2"></span>';
                case 'quake': return '<span class="wf-seismic q1"></span><span class="wf-seismic q2"></span><span class="wf-signal r1"></span><span class="wf-signal r2"></span>';
                case 'revise': return '<span class="wf-scan-line wf-scan-amber"></span><span class="wf-sparkle sp1"></span>';
                case 'verify': return '<span class="wf-scan-line"></span><span class="wf-sparkle sp1"></span><span class="wf-sparkle sp2"></span>';
                case 'evidence': return '<span class="wf-viewfinder"><i class="vf-c tl"></i><i class="vf-c tr"></i><i class="vf-c bl"></i><i class="vf-c br"></i></span><span class="wf-camera-flash"></span>';
                case 'evacuate':
                case 'clear': return '<span class="wf-viewfinder"><i class="vf-c tl"></i><i class="vf-c tr"></i><i class="vf-c bl"></i><i class="vf-c br"></i></span><span class="wf-camera-flash"></span><span class="wf-siren-glow"></span>';
                case 'done': return '<span class="wf-done-glow"></span><span class="wf-done-halo"></span><span class="wf-sparkle sp1"></span><span class="wf-sparkle sp2"></span>';
                default: return '';
            }
        };

        const renderScene = (cfg) => {
            const tone = cfg.calloutTone || 'cream';
            const kb = cfg.kb || 'in';
            const iconSvg = cfg.icon ? (WF_ICONS[cfg.icon] || '') : '';
            const hasSub = Boolean(cfg.subline);
            return `
                <div class="wf-scene wf-fx-${esc(cfg.fx)} wf-kb-${esc(kb)}" role="img" aria-label="${esc(cfg.alt)}">
                    <img class="wf-scene-img" src="${esc(cfg.img)}" alt="${esc(cfg.alt)}" width="960" height="432" loading="eager" decoding="async">
                    <div class="wf-scene-tint" aria-hidden="true"></div>
                    <div class="wf-fx-layer" aria-hidden="true">${renderFx(cfg.fx)}</div>
                    <div class="wf-callout pos-${esc(cfg.calloutPos)} tone-${esc(tone)}${hasSub ? '' : ' is-single'}">
                        ${iconSvg ? `<span class="wf-callout-icon" aria-hidden="true">${iconSvg}</span>` : ''}
                        <span class="wf-callout-text">
                            <strong class="wf-callout-head">${esc(cfg.headline)}</strong>
                            ${hasSub ? `<span class="wf-callout-sub">${esc(cfg.subline)}</span>` : ''}
                        </span>
                    </div>
                </div>
            `;
        };

        const CASES = [
            {
                tab: 'Kabut Asap · ULIN-0151',
                badge: 'Kritis · Batas Waktu 4 Jam',
                title: 'Ruang Aman Berfilter Udara',
                desc: 'Warga melaporkan kabut asap di Gedung Rektorat, sistem menetapkan 1 Penanggung Jawab Utama (BPBD Kota Samarinda) dengan koordinasi Dinas Kesehatan dan Dinas Perhubungan.',
                meta: 'Wilayah: Gedung Rektorat · Koordinasi: Dinas Kesehatan & Dinas Perhubungan Samarinda',
                scenes: [
                    { label: '1. Lapor', subtitle: 'Kabut Asap (1/4): Udara pekat di Gedung Rektorat, warga ajukan ruang aman berfilter udara.', img: '/images/workflow-scenes/asap-1.webp?v=1', alt: 'Warga memakai masker melaporkan kabut asap di sekitar Gedung Rektorat melalui ponsel', fx: 'smoke', kb: 'in', calloutPos: 'right', calloutTone: 'cream', icon: 'signal', headline: 'Butuh ruang aman filter udara' },
                    { label: '2. Verifikasi', subtitle: 'Kabut Asap (2/4): Operator Posko & Kepala Unit memeriksa kelengkapan serta stok filter.', img: '/images/workflow-scenes/asap-2.webp?v=1', alt: 'Verifikator ULin memeriksa kelengkapan laporan dan stok filter udara di posko', fx: 'verify', kb: 'pan', calloutPos: 'right', calloutTone: 'verified', icon: 'check', headline: 'Penanggung Jawab: BPBD Samarinda', subline: 'Stok filter udara tersedia' },
                    { label: '3. Bukti', subtitle: 'Kabut Asap (3/4): Petugas menyiapkan ruang B-201 & B-203 lalu mengunggah foto bukti.', img: '/images/workflow-scenes/asap-3.webp?v=1', alt: 'Petugas menyiapkan unit penyaring udara dan memotret bukti verifikasi', fx: 'evidence', kb: 'in', calloutPos: 'top-right', calloutTone: 'cream', icon: 'camera', headline: 'Unggah Bukti' },
                    { label: '4. Selesai', subtitle: 'Kabut Asap (4/4): Pemohon mengonfirmasi bukti, permohonan resmi selesai tercatat.', img: '/images/workflow-scenes/asap-4.webp?v=1', alt: 'Warga dan petugas tersenyum lega di ruang aman berfilter udara yang siap digunakan', fx: 'done', kb: 'out', calloutPos: 'top-center', calloutTone: 'verified', icon: 'check', headline: 'Ruang Aman Siap' },
                ],
            },
            {
                tab: 'Banjir Sungai Pinang',
                badge: 'Gerbang Verifikasi',
                title: 'Evakuasi Lansia Banjir',
                desc: 'Warga melaporkan genangan tinggi di Kel. Sungai Pinang, BPBD dan Pemadam Kebakaran Kota Samarinda berkoordinasi mengevakuasi kelompok rentan.',
                meta: 'Wilayah: Kel. Sungai Pinang · Koordinasi: Pemadam Kebakaran & Dinas Kesehatan Samarinda',
                scenes: [
                    { label: '1. Lapor', subtitle: 'Banjir (1/4): Warga melaporkan genangan tinggi melalui ponsel.', img: '/images/workflow-scenes/banjir-1.webp?v=1', alt: 'Warga di teras rumah panggung Samarinda melaporkan banjir melalui ponsel saat hujan', fx: 'rain', kb: 'in', calloutPos: 'top-right', calloutTone: 'cream', icon: 'signal', headline: 'Lapor banjir' },
                    { label: '2. Verifikasi', subtitle: 'Banjir (2/4): Prioritas Kritis ditetapkan dengan batas waktu layanan 4 jam.', img: '/images/workflow-scenes/banjir-2.webp?v=1', alt: 'Operator ULin meninjau peta banjir dan memberangkatkan tim evakuasi', fx: 'verify', kb: 'pan', calloutPos: 'right', calloutTone: 'verified', icon: 'check', headline: 'Prioritas Kritis', subline: 'Tim diberangkatkan' },
                    { label: '3. Evakuasi', subtitle: 'Banjir (3/4): Mobil BPBD tiba dan petugas mengambil foto bukti evakuasi.', img: '/images/workflow-scenes/banjir-3.webp?v=1', alt: 'Kendaraan tanggap darurat tiba di lokasi banjir dan petugas mengambil foto bukti', fx: 'evacuate', kb: 'pan', calloutPos: 'top-right', calloutTone: 'cream', icon: 'camera', headline: 'Foto Bukti' },
                    { label: '4. Selesai', subtitle: 'Banjir (4/4): Warga aman di posko, bukti lolos verifikasi penyelesaian.', img: '/images/workflow-scenes/banjir-4.webp?v=1', alt: 'Warga lansia dan keluarga aman di tempat perlindungan bersama petugas penyelamat', fx: 'done', kb: 'out', calloutPos: 'top-center', calloutTone: 'verified', icon: 'check', headline: 'Terverifikasi' },
                ],
            },
            {
                tab: 'Pohon Tumbang Palaran',
                badge: 'Koordinasi Dinas PUPR',
                title: 'Buka Akses Jalan Utama',
                desc: 'Dinas Pekerjaan Umum Samarinda membersihkan pohon tumbang dibantu Dinas Perhubungan dan Pemadam Kebakaran, lalu mengunggah foto bukti bersih.',
                meta: 'Wilayah: Kel. Palaran · Koordinasi: Dinas Perhubungan & Pemadam Kebakaran Samarinda',
                scenes: [
                    { label: '1. Lapor', subtitle: 'Pohon Tumbang (1/4): Angin kencang menutup jalur menuju Puskesmas Palaran.', img: '/images/workflow-scenes/pohon-1.webp?v=1', alt: 'Pohon besar tumbang melintang menutup jalan di Palaran saat angin kencang', fx: 'wind', kb: 'in', calloutPos: 'top-right', calloutTone: 'cream', icon: 'signal', headline: 'Jalan tertutup pohon' },
                    { label: '2. Verifikasi', subtitle: 'Pohon Tumbang (2/4): Tim Sarana Dinas Pekerjaan Umum ditugaskan sebagai penanggung jawab utama.', img: '/images/workflow-scenes/pohon-2.webp?v=1', alt: 'Petugas posko memeriksa peta jalan dan menugaskan tim penanganan', fx: 'verify', kb: 'pan', calloutPos: 'right', calloutTone: 'verified', icon: 'check', headline: 'Tim Lapangan Ditugaskan', subline: 'Akses segera dibuka' },
                    { label: '3. Bersihkan', subtitle: 'Pohon Tumbang (3/4): Truk utilitas membersihkan puing dan mengunggah foto bukti bersih.', img: '/images/workflow-scenes/pohon-3.webp?v=1', alt: 'Petugas membersihkan dahan pohon tumbang serta mengambil foto bukti bersih', fx: 'clear', kb: 'pan', calloutPos: 'top-right', calloutTone: 'cream', icon: 'camera', headline: 'Bukti Bersih' },
                    { label: '4. Selesai', subtitle: 'Pohon Tumbang (4/4): Jalan kembali lancar, permohonan resmi ditutup.', img: '/images/workflow-scenes/pohon-4.webp?v=1', alt: 'Jalan aspal kembali bersih dan lalu lintas lancar di lingkungan Palaran', fx: 'done', kb: 'out', calloutPos: 'top-center', calloutTone: 'verified', icon: 'check', headline: 'Jalan Bersih & Lancar' },
                ],
            },
            {
                tab: 'Krisis Air Sungai Kunjang',
                badge: 'Logistik · PDAM Tirta Kencana',
                title: 'Distribusi Air Bersih Darurat',
                desc: 'Warga Kel. Sungai Kunjang melaporkan kekurangan air bersih, PDAM Tirta Kencana Samarinda menyalurkan 12 jerigen air dengan dukungan BPBD.',
                meta: 'Wilayah: Kel. Sungai Kunjang · Penanggung Jawab: PDAM Tirta Kencana Samarinda',
                scenes: [
                    { label: '1. Lapor', subtitle: 'Krisis Air (1/4): Warga di Sungai Kunjang melaporkan kekurangan air bersih.', img: '/images/workflow-scenes/air-1.webp?v=1', alt: 'Warga di samping jerigen kosong melaporkan krisis air bersih melalui ponsel', fx: 'drought', kb: 'in', calloutPos: 'top-right', calloutTone: 'cream', icon: 'drop', headline: 'Butuh pasokan air bersih' },
                    { label: '2. Verifikasi', subtitle: 'Krisis Air (2/4): Kepala Unit & Operator memeriksa stok depo PDAM Tirta Kencana.', img: '/images/workflow-scenes/air-2.webp?v=1', alt: 'Petugas posko memeriksa stok air bersih di monitor', fx: 'verify', kb: 'pan', calloutPos: 'right', calloutTone: 'verified', icon: 'check', headline: 'PDAM Tirta Kencana', subline: '12 jerigen siap dikirim' },
                    { label: '3. Distribusi', subtitle: 'Krisis Air (3/4): Truk tangki tiba dan petugas mendokumentasikan serah terima.', img: '/images/workflow-scenes/air-3.webp?v=1', alt: 'Truk tangki air bersih menyalurkan jerigen dan petugas mengambil foto bukti', fx: 'evidence', kb: 'pan', calloutPos: 'top-right', calloutTone: 'cream', icon: 'camera', headline: 'Foto Serah Terima' },
                    { label: '4. Selesai', subtitle: 'Krisis Air (4/4): Pasokan air diterima warga, bukti lolos verifikasi.', img: '/images/workflow-scenes/air-4.webp?v=1', alt: 'Keluarga warga tersenyum lega menerima jerigen air bersih dari petugas', fx: 'done', kb: 'out', calloutPos: 'top-center', calloutTone: 'verified', icon: 'check', headline: 'Air Bersih Tersalurkan' },
                ],
            },
            {
                tab: 'Tanah Longsor Loa Janan',
                badge: 'Pengalihan · Dinas Perhubungan',
                title: 'Pengamanan Jalur Longsor',
                desc: 'Dinas Perhubungan Samarinda mengamankan dan mengalihkan arus lalu lintas sementara bersama Dinas Pekerjaan Umum serta BPBD di jalur bukit Loa Janan Ilir.',
                meta: 'Wilayah: Kel. Loa Janan Ilir · Penanggung Jawab: Dinas Perhubungan Samarinda',
                scenes: [
                    { label: '1. Lapor', subtitle: 'Tanah Longsor (1/4): Material lereng menutup sebagian badan jalan Loa Janan Ilir.', img: '/images/workflow-scenes/longsor-1.webp?v=1', alt: 'Warga memotret dan melaporkan longsor di tepi jalan perbukitan Loa Janan', fx: 'landslide', kb: 'in', calloutPos: 'top-right', calloutTone: 'cream', icon: 'signal', headline: 'Longsor tutup tepi jalan' },
                    { label: '2. Verifikasi', subtitle: 'Tanah Longsor (2/4): Dinas Perhubungan menetapkan rute pengalihan jalur.', img: '/images/workflow-scenes/longsor-2.webp?v=1', alt: 'Petugas meninjau peta rute pengalihan lalu lintas melalui monitor dan radio', fx: 'verify', kb: 'pan', calloutPos: 'right', calloutTone: 'verified', icon: 'check', headline: 'Dinas Perhubungan Samarinda', subline: 'Jalur segera dialihkan' },
                    { label: '3. Tangani', subtitle: 'Tanah Longsor (3/4): Petugas memasang rambu pengaman dan membersihkan tanah.', img: '/images/workflow-scenes/longsor-3.webp?v=1', alt: 'Petugas mengatur lalu lintas sementara alat berat membersihkan tanah longsor', fx: 'clear', kb: 'pan', calloutPos: 'top-right', calloutTone: 'cream', icon: 'camera', headline: 'Bukti Pengamanan' },
                    { label: '4. Selesai', subtitle: 'Tanah Longsor (4/4): Lereng dipagari aman dan jalan kembali dilalui lancar.', img: '/images/workflow-scenes/longsor-4.webp?v=1', alt: 'Jalan perbukitan kembali bersih dengan pagar pengaman lereng yang rapi', fx: 'done', kb: 'out', calloutPos: 'top-center', calloutTone: 'verified', icon: 'check', headline: 'Akses Aman Terkendali' },
                ],
            },
            {
                tab: 'Gempa Bumi Samarinda Ulu',
                badge: 'Evakuasi · Pemadam Kebakaran',
                title: 'Evakuasi & Tenda Darurat',
                desc: 'Pasca guncangan gempa di Samarinda Ulu, Pemadam Kebakaran memimpin evakuasi ke titik kumpul aman bersama BPBD dan Dinas Kesehatan.',
                meta: 'Wilayah: Kel. Samarinda Ulu · Koordinasi: BPBD & Dinas Kesehatan Samarinda',
                scenes: [
                    { label: '1. Lapor', subtitle: 'Gempa Bumi (1/4): Warga keluar gedung menuju halaman terbuka dan melapor lewat ponsel.', img: '/images/workflow-scenes/gempa-1.webp?v=1', alt: 'Warga mengevakuasi diri dari gedung ke halaman terbuka sambil menelepon petugas', fx: 'quake', kb: 'in', calloutPos: 'right', calloutTone: 'cream', icon: 'signal', headline: 'Butuh evakuasi & tenda' },
                    { label: '2. Verifikasi', subtitle: 'Gempa Bumi (2/4): Posko memverifikasi denah bangunan dan memberangkatkan regu penyelamat.', img: '/images/workflow-scenes/gempa-2.webp?v=1', alt: 'Petugas posko memeriksa denah evakuasi bangunan dan menghubungi regu penyelamat', fx: 'verify', kb: 'pan', calloutPos: 'right', calloutTone: 'verified', icon: 'check', headline: 'Pemadam Kebakaran Samarinda', subline: 'Tim penyelamat meluncur' },
                    { label: '3. Evakuasi', subtitle: 'Gempa Bumi (3/4): Regu penyelamat mendampingi lansia ke tenda dan memotret titik kumpul.', img: '/images/workflow-scenes/gempa-3.webp?v=1', alt: 'Regu pemadam dan penyelamat mendampingi lansia menuju tenda darurat', fx: 'evacuate', kb: 'pan', calloutPos: 'top-right', calloutTone: 'cream', icon: 'camera', headline: 'Foto Titik Kumpul' },
                    { label: '4. Selesai', subtitle: 'Gempa Bumi (4/4): Seluruh warga aman di tenda pengungsian, bukti terverifikasi.', img: '/images/workflow-scenes/gempa-4.webp?v=1', alt: 'Warga dan lansia duduk aman di area tenda pengungsian taman bersama petugas', fx: 'done', kb: 'out', calloutPos: 'top-center', calloutTone: 'verified', icon: 'check', headline: 'Warga Aman di Tenda' },
                ],
            },
            {
                tab: 'Logistik Klinik · ULIN-0153',
                badge: 'Medis · Dinas Kesehatan',
                title: 'Filter Udara & Masker Klinik',
                desc: 'Dinas Kesehatan Samarinda menyalurkan filter udara berkinerja tinggi dan perlengkapan medis untuk melindungi ibu hamil, balita, dan lansia di klinik.',
                meta: 'Wilayah: Kel. Samarinda Ulu · Penanggung Jawab: Dinas Kesehatan Samarinda',
                scenes: [
                    { label: '1. Lapor', subtitle: 'Logistik Klinik (1/4): Perawat mengajukan filter udara untuk ruang tunggu pasien rentan.', img: '/images/workflow-scenes/klinik-1.webp?v=1', alt: 'Perawat klinik bersama ibu hamil dan anak mengajukan kebutuhan filter udara', fx: 'smoke', kb: 'in', calloutPos: 'right', calloutTone: 'cream', icon: 'med', headline: 'Butuh filter & masker klinik' },
                    { label: '2. Verifikasi', subtitle: 'Logistik Klinik (2/4): Kepala Unit Kesehatan memeriksa stok medis dan menyetujui.', img: '/images/workflow-scenes/klinik-2.webp?v=1', alt: 'Petugas Dinas Kesehatan memeriksa stok logistik medis di komputer', fx: 'verify', kb: 'pan', calloutPos: 'right', calloutTone: 'verified', icon: 'check', headline: 'Dinas Kesehatan Samarinda', subline: 'Stok medis disetujui' },
                    { label: '3. Kirim', subtitle: 'Logistik Klinik (3/4): Mobil logistik mengantar perlengkapan dan merekam bukti terima.', img: '/images/workflow-scenes/klinik-3.webp?v=1', alt: 'Petugas kesehatan menurunkan kotak medis dan filter udara di depan klinik', fx: 'evidence', kb: 'pan', calloutPos: 'top-left', calloutTone: 'cream', icon: 'camera', headline: 'Bukti Penerimaan' },
                    { label: '4. Selesai', subtitle: 'Logistik Klinik (4/4): Ruang tunggu bersih dan klinik siap melayani kelompok rentan.', img: '/images/workflow-scenes/klinik-4.webp?v=1', alt: 'Ibu hamil, anak, perawat, dan petugas tersenyum di ruang klinik berudara bersih', fx: 'done', kb: 'out', calloutPos: 'top-center', calloutTone: 'verified', icon: 'check', headline: 'Klinik Siaga Melayani' },
                ],
            },
            {
                tab: 'Surat Dispensasi · ULIN-0148',
                badge: 'Alur Revisi Data',
                title: 'Surat Keterangan Dispensasi',
                desc: 'Contoh alur Perlu Revisi tanpa ulang pengajuan: warga mengajukan surat dispensasi kabut asap, melengkapi data lokasi, hingga surat resmi terbit.',
                meta: 'Wilayah: Kel. Samarinda Ulu · Penanggung Jawab: BPBD & Dinas Kesehatan Samarinda',
                scenes: [
                    { label: '1. Lapor', subtitle: 'Surat Dispensasi (1/4): Warga mengajukan surat keterangan terdampak kabut asap.', img: '/images/workflow-scenes/surat-1.webp?v=1', alt: 'Orang tua bersama anak sekolah mengajukan permohonan surat dispensasi dari rumah', fx: 'smoke', kb: 'in', calloutPos: 'right', calloutTone: 'cream', icon: 'doc', headline: 'Ajukan surat dispensasi' },
                    { label: '2. Revisi', subtitle: 'Surat Dispensasi (2/4): Kepala Unit meminta pelengkapan data lokasi dan tujuan surat.', img: '/images/workflow-scenes/surat-2.webp?v=1', alt: 'Petugas meminta perbaikan kelengkapan data alamat pada permohonan surat', fx: 'revise', kb: 'pan', calloutPos: 'top-right', calloutTone: 'cream', icon: 'warn', headline: 'Perlu Revisi Data', subline: 'Lengkapi data lokasi & tujuan' },
                    { label: '3. Lengkapi', subtitle: 'Surat Dispensasi (3/4): Warga mengirim ulang data revisi pada tiket yang sama.', img: '/images/workflow-scenes/surat-3.webp?v=1', alt: 'Warga mengirim ulang data alamat lengkap untuk diverifikasi posko', fx: 'verify', kb: 'in', calloutPos: 'right', calloutTone: 'verified', icon: 'check', headline: 'Data Terverifikasi' },
                    { label: '4. Terbit', subtitle: 'Surat Dispensasi (4/4): Surat resmi terbit dan permohonan selesai tercatat.', img: '/images/workflow-scenes/surat-4.webp?v=1', alt: 'Orang tua dan anak tersenyum menerima surat dispensasi resmi bersegel hijau', fx: 'done', kb: 'out', calloutPos: 'top-center', calloutTone: 'verified', icon: 'check', headline: 'Surat Resmi Terbit' },
                ],
            },
        ];

        let caseIdx = 0;
        let sceneIdx = 0;
        let playing = true;
        let timer = null;
        let isOpen = false;

        const tabsEl = document.getElementById('ck-scenario-tabs');
        const playerEl = document.getElementById('ck-cartoon-player');
        const barsEl = document.getElementById('ck-cartoon-bars');
        const vpEl = document.getElementById('ck-cartoon-viewport');
        const subEl = document.getElementById('ck-cartoon-subtitle');
        const chaptersEl = document.getElementById('ck-chapters');
        const flowNodesEl = document.getElementById('ck-flow-nodes');
        const flowFillEl = document.getElementById('ck-flow-fill');
        const flowPctEl = document.getElementById('ck-flow-pct');
        const badgeEl = document.getElementById('ck-case-badge');
        const titleEl = document.getElementById('ck-case-title');
        const descEl = document.getElementById('ck-case-desc');
        const metaEl = document.getElementById('ck-case-meta');
        const playBtn = document.getElementById('ck-play-btn');
        const playIcon = document.getElementById('ck-play-icon');
        const playLabel = document.getElementById('ck-play-label');
        const liveText = document.getElementById('ck-live-text');

        const preloadNext = (scenes, idx) => {
            const next = scenes[(idx + 1) % scenes.length];
            if (next?.img) {
                const im = new Image();
                im.src = next.img;
            }
        };

        const stopLoop = () => {
            if (timer) {
                clearInterval(timer);
                timer = null;
            }
        };

        const startLoop = () => {
            stopLoop();
            if (!isOpen || !playing) return;
            timer = setInterval(() => {
                const c = CASES[caseIdx] || CASES[0];
                sceneIdx = (sceneIdx + 1) % c.scenes.length;
                renderPlayer();
            }, 3600);
        };

        const renderTabs = () => {
            if (!tabsEl) return;
            tabsEl.innerHTML = CASES.map((c, idx) => {
                const active = idx === caseIdx;
                return `<button type="button" role="tab" aria-selected="${active}" data-ck-case="${idx}"
                    class="rounded-full px-2.5 sm:px-3 py-1 sm:py-1.5 text-[10px] sm:text-xs font-semibold transition-colors cursor-pointer ${active ? 'bg-ulin-amber text-[#FAF6F0] shadow-2xs' : 'border border-ulin-border bg-ulin-cream text-ulin-espresso hover:border-ulin-amber'}">${esc(c.tab)}</button>`;
            }).join('');
            tabsEl.querySelectorAll('[data-ck-case]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    caseIdx = Number(btn.getAttribute('data-ck-case')) || 0;
                    sceneIdx = 0;
                    playing = true;
                    renderTabs();
                    renderPlayer();
                    startLoop();
                });
            });
            const activeTab = tabsEl.querySelector(`[data-ck-case="${caseIdx}"]`);
            if (activeTab && typeof activeTab.scrollIntoView === 'function') {
                activeTab.scrollIntoView({ behavior: 'smooth', inline: 'nearest', block: 'nearest' });
            }
        };

        const renderPlayer = () => {
            const c = CASES[caseIdx] || CASES[0];
            const scenes = c.scenes;
            const sc = scenes[sceneIdx] || scenes[0];
            preloadNext(scenes, sceneIdx);

            const activeStep = SCENE_TO_STEP[sceneIdx] ?? 0;
            const pct = Math.round(((activeStep + 1) / FLOW_LABELS.length) * 100);

            playerEl?.classList.toggle('is-paused', !playing);
            if (vpEl) vpEl.innerHTML = renderScene(sc);
            if (subEl) subEl.textContent = sc.subtitle;
            if (badgeEl) badgeEl.textContent = c.badge;
            if (titleEl) titleEl.textContent = c.title;
            if (descEl) descEl.textContent = c.desc;
            if (metaEl) metaEl.textContent = c.meta;

            if (playIcon) playIcon.className = playing ? 'fa-solid fa-pause text-[11px]' : 'fa-solid fa-play text-[11px]';
            if (playLabel) playLabel.textContent = playing ? 'Jeda' : 'Putar';
            if (liveText) liveText.textContent = playing ? 'Sedang Diputar' : 'Dijeda';

            if (flowFillEl) flowFillEl.style.width = `${pct}%`;
            if (flowPctEl) flowPctEl.textContent = `${pct}%`;

            if (barsEl) {
                barsEl.innerHTML = scenes.map((_, i) => {
                    const cls = i < sceneIdx ? 'done' : (i === sceneIdx && playing ? 'active' : '');
                    return `<button type="button" class="cartoon-bar ${cls}" data-ck-scene="${i}" aria-label="Adegan ${i + 1}"><span></span></button>`;
                }).join('');
                barsEl.querySelectorAll('[data-ck-scene]').forEach((b) => {
                    b.addEventListener('click', () => {
                        sceneIdx = Number(b.getAttribute('data-ck-scene')) || 0;
                        renderPlayer();
                        startLoop();
                    });
                });
            }

            if (chaptersEl) {
                chaptersEl.innerHTML = scenes.map((item, i) => {
                    const active = i === sceneIdx;
                    return `<button type="button" data-ck-scene="${i}"
                        class="rounded-full px-2.5 py-1 text-[11px] font-semibold transition-colors cursor-pointer ${active ? 'bg-[#2E1E16] dark:bg-ulin-amber text-[#FAF6F0]' : 'border border-ulin-border bg-ulin-cream text-ulin-espresso hover:border-ulin-amber'}">${esc(item.label)}</button>`;
                }).join('');
                chaptersEl.querySelectorAll('[data-ck-scene]').forEach((b) => {
                    b.addEventListener('click', () => {
                        sceneIdx = Number(b.getAttribute('data-ck-scene')) || 0;
                        renderPlayer();
                        startLoop();
                    });
                });
            }

            if (flowNodesEl) {
                flowNodesEl.innerHTML = FLOW_LABELS.map((lbl, i) => {
                    const done = i < activeStep;
                    const now = i === activeStep;
                    const stepToScene = Math.max(0, Math.min(3, i === 0 ? 0 : i - 1));
                    return `<button type="button" data-ck-flow="${stepToScene}" class="min-w-0 flex flex-col items-center gap-1 text-center cursor-pointer group">
                        <span class="w-6 h-6 rounded-full text-[10px] font-bold flex items-center justify-center transition-all ${done ? 'bg-emerald-600 text-white' : (now ? 'bg-ulin-amber text-[#FAF6F0] ring-2 ring-ulin-amber/30 scale-105' : 'bg-ulin-sand text-ulin-muted border border-ulin-border')}">
                            ${done ? '<i class="fa-solid fa-check text-[9px]"></i>' : (i + 1)}
                        </span>
                        <span class="w-full truncate text-[9px] sm:text-[10px] font-semibold leading-tight ${done ? 'text-emerald-700 dark:text-emerald-300' : (now ? 'text-ulin-amber font-bold' : 'text-ulin-muted')}">${esc(lbl)}</span>
                    </button>`;
                }).join('');
                flowNodesEl.querySelectorAll('[data-ck-flow]').forEach((b) => {
                    b.addEventListener('click', () => {
                        sceneIdx = Number(b.getAttribute('data-ck-flow')) || 0;
                        renderPlayer();
                        startLoop();
                    });
                });
            }
        };

        const openModal = () => {
            isOpen = true;
            playing = true;
            sceneIdx = 0;
            renderTabs();
            renderPlayer();

            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.classList.add('overflow-hidden');

            requestAnimationFrame(() => {
                modal.classList.remove('opacity-0');
                modal.classList.add('opacity-100');
                panel.classList.remove('scale-95', 'opacity-0');
                panel.classList.add('scale-100', 'opacity-100');
            });

            startLoop();
        };

        const closeModal = () => {
            if (!isOpen) return;
            isOpen = false;
            stopLoop();

            modal.classList.remove('opacity-100');
            modal.classList.add('opacity-0');
            panel.classList.remove('scale-100', 'opacity-100');
            panel.classList.add('scale-95', 'opacity-0');

            setTimeout(() => {
                if (isOpen) return;
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                document.body.classList.remove('overflow-hidden');
            }, 300);
        };

        document.querySelectorAll('[data-open-cara-kerja]').forEach((btn) => {
            btn.addEventListener('click', openModal);
        });
        document.getElementById('close-cara-kerja-modal')?.addEventListener('click', closeModal);
        modal.addEventListener('click', (e) => {
            if (e.target === modal) closeModal();
        });

        playBtn?.addEventListener('click', () => {
            playing = !playing;
            renderPlayer();
            if (playing) startLoop();
            else stopLoop();
        });
        document.getElementById('ck-prev-btn')?.addEventListener('click', () => {
            const c = CASES[caseIdx] || CASES[0];
            sceneIdx = (sceneIdx - 1 + c.scenes.length) % c.scenes.length;
            renderPlayer();
            startLoop();
        });
        document.getElementById('ck-next-btn')?.addEventListener('click', () => {
            const c = CASES[caseIdx] || CASES[0];
            sceneIdx = (sceneIdx + 1) % c.scenes.length;
            renderPlayer();
            startLoop();
        });

        document.addEventListener('keydown', (e) => {
            if (!isOpen) return;
            if (e.key === 'Escape') closeModal();
            else if (e.key === 'ArrowRight') document.getElementById('ck-next-btn')?.click();
            else if (e.key === 'ArrowLeft') document.getElementById('ck-prev-btn')?.click();
        });
    })();
</script>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const drawer = document.getElementById('public-laporkan-modal');
    const backdrop = document.getElementById('public-laporkan-backdrop');
    const closeBtn = document.getElementById('public-laporkan-close');
    if (!drawer) return;

    const openDrawer = () => {
        backdrop?.classList.remove('hidden');
        drawer.classList.remove('translate-x-full');
        document.body.classList.add('overflow-hidden');
        window.dispatchEvent(new CustomEvent('ulin:laporkan-modal-opened'));
    };

    const closeDrawer = () => {
        backdrop?.classList.add('hidden');
        drawer.classList.add('translate-x-full');
        document.body.classList.remove('overflow-hidden');
    };

    document.querySelectorAll('[data-open-laporkan-modal]').forEach((btn) => {
        btn.addEventListener('click', openDrawer);
    });
    closeBtn?.addEventListener('click', closeDrawer);
    backdrop?.addEventListener('click', closeDrawer);
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !drawer.classList.contains('translate-x-full')) closeDrawer();
    });
});
</script>
@endpush
