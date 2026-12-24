@extends('layouts.public')

@section('title', 'ULin · Unit Layanan Insiden dan Notifikasi')

@section('content')
@php
    $isAuthenticated = \App\Support\UlinAuthService::activeUser() !== null;
@endphp
<div class="relative bg-ulin-cream">
    {{-- Sticky / Following Top Navigation --}}
    <header class="sticky top-0 z-50 backdrop-blur-md bg-ulin-cream/90 border-b border-ulin-border/75 transition-colors">
        <div class="max-w-7xl mx-auto px-6 sm:px-10 py-4 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-3 shrink-0">
                <img src="{{ asset('assets/logo/no_bg/primary_warna_no_bg.png') }}" alt="Logo Ulin" class="h-9 sm:h-10 w-auto object-contain dark:hidden">
                <span class="hidden dark:inline-flex items-center gap-2.5">
                    <img src="{{ asset('assets/logo/no_bg/logo_no_bckg.png') }}" alt="Logo Ulin" class="h-8 w-auto object-contain">
                    <span class="font-editorial text-2xl text-ulin-espresso">Ulin</span>
                </span>
            </a>

            <nav class="hidden md:flex items-center gap-7 text-sm font-medium text-ulin-espresso/85">
                <a href="#beranda" class="text-ulin-espresso border-b-2 border-ulin-amber pb-1">Beranda</a>
                <a href="#fitur" class="hover:text-ulin-amber transition-colors">Fitur</a>
                <a href="#alur-kerja" class="hover:text-ulin-amber transition-colors">Alur Kerja</a>
                <a href="#tentang" class="hover:text-ulin-amber transition-colors">Tentang</a>
                <a href="#faq" class="hover:text-ulin-amber transition-colors">FAQ</a>
            </nav>

            <div class="flex items-center gap-3">
                <x-theme-toggle />
                @if ($isAuthenticated)
                    <a href="{{ route('panel.dashboard') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-[#2E1E16] dark:bg-ulin-amber text-[#FAF6F0] text-sm font-semibold hover:opacity-90 transition-opacity shadow-sm">
                        <span>Panel</span>
                        <i class="fa-solid fa-arrow-right text-xs"></i>
                    </a>
                @else
                    <a href="{{ route('panel.login') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-[#2E1E16] dark:bg-ulin-amber text-[#FAF6F0] text-sm font-semibold hover:opacity-90 transition-opacity shadow-sm">
                        <span>Get Started</span>
                        <i class="fa-solid fa-arrow-right text-xs"></i>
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

        <div class="relative z-10 max-w-7xl mx-auto px-6 sm:px-10 pt-12 pb-16 lg:pt-16 lg:pb-24">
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

                    <div class="flex flex-wrap items-center gap-5 pt-2">
                        <a href="{{ $isAuthenticated ? route('panel.dashboard') : route('panel.login') }}" class="inline-flex items-center gap-2.5 px-6 py-3.5 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-[#FAF6F0] text-sm font-semibold transition-colors shadow-md">
                            <span>{{ $isAuthenticated ? 'Buka Panel' : 'Jelajahi Platform' }}</span>
                            <i class="fa-solid fa-arrow-right text-xs"></i>
                        </a>

                        <a href="{{ route('panel.dashboard') }}" class="inline-flex items-center gap-3 text-sm font-semibold text-ulin-espresso hover:text-ulin-amber transition-colors group">
                            <span>Lihat Demo</span>
                            <span class="w-9 h-9 rounded-full border border-ulin-espresso/30 group-hover:border-ulin-amber flex items-center justify-center transition-colors">
                                <i class="fa-solid fa-play text-[11px] ml-0.5"></i>
                            </span>
                        </a>
                    </div>
                </div>

                {{-- Right Interactive Dashboard Preview Card --}}
                <div class="lg:col-span-7">
                    <div class="relative rounded-3xl bg-ulin-card border border-ulin-border shadow-2xl overflow-hidden lg:transform lg:-rotate-1 hover:rotate-0 transition-transform duration-300">
                        <div class="grid grid-cols-12 min-h-[360px]">
                            {{-- Mini Sidebar (uses light white symbol on dark espresso) --}}
                            <div class="col-span-4 sm:col-span-3 bg-[#2E1E16] text-[#F6EFE6] p-4 flex flex-col justify-between">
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
                            <div class="col-span-8 sm:col-span-9 p-4 sm:p-5 bg-ulin-cream/70 space-y-4">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="px-3 py-1.5 rounded-full bg-ulin-sand/80 text-[11px] text-ulin-muted flex-1 max-w-[200px]">
                                        Cari permohonan darurat...
                                    </div>
                                    <div class="flex items-center gap-2 text-[11px] font-medium text-ulin-espresso">
                                        <span class="w-2 h-2 rounded-full bg-ulin-amber"></span>
                                        <span>Siaga Aktif</span>
                                    </div>
                                </div>

                                <div class="grid grid-cols-3 gap-2.5">
                                    <div class="rounded-xl bg-ulin-card border border-ulin-border p-3">
                                        <div class="text-lg font-bold text-ulin-espresso">12</div>
                                        <div class="text-[10px] text-ulin-muted">Permohonan Mendesak</div>
                                    </div>
                                    <div class="rounded-xl bg-ulin-card border border-ulin-border p-3">
                                        <div class="text-lg font-bold text-ulin-espresso">48</div>
                                        <div class="text-[10px] text-ulin-muted">Total Pengajuan</div>
                                    </div>
                                    <div class="rounded-xl bg-ulin-card border border-ulin-border p-3">
                                        <div class="text-lg font-bold text-ulin-amber">94%</div>
                                        <div class="text-[10px] text-ulin-muted">Tingkat Penyelesaian</div>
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
            <div class="max-w-2xl space-y-2">
                <p class="text-xs uppercase tracking-widest text-ulin-amber font-semibold">Alur Kerja Terstruktur</p>
                <h2 class="font-editorial text-3xl sm:text-4xl text-ulin-espresso">Dari laporan darurat hingga bukti pemenuhan.</h2>
                <p class="text-sm text-ulin-muted leading-relaxed">
                    Setiap permohonan melewati empat tahapan jelas yang dapat dipantau secara real-time oleh pemohon, verifikator, pimpinan, dan petugas lapangan.
                </p>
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
        <div class="max-w-7xl mx-auto grid grid-cols-2 lg:grid-cols-4 gap-6">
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
                    <li><a href="#tentang" class="hover:text-[#D4AD7A] transition-colors">Tentang &amp; FAQ</a></li>
                </ul>
            </div>

            <div class="lg:col-span-4 space-y-3">
                <h3 class="text-xs uppercase tracking-widest text-[#D4AD7A] font-semibold">Akses Panel</h3>
                <ul class="space-y-2 text-xs sm:text-sm text-[#F6EFE6]/80">
                    <li><a href="{{ route('panel.dashboard') }}" class="hover:text-[#D4AD7A] transition-colors">Dashboard Pimpinan</a></li>
                    <li><a href="{{ route('panel.pengajuan') }}" class="hover:text-[#D4AD7A] transition-colors">Buat Pengajuan Darurat</a></li>
                    <li><a href="{{ route('panel.pelacakan') }}" class="hover:text-[#D4AD7A] transition-colors">Pelacakan Permohonan</a></li>
                    <li><a href="{{ route('panel.audit-trail') }}" class="hover:text-[#D4AD7A] transition-colors">Audit Trail</a></li>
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
</script>
@endpush
