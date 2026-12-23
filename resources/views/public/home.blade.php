@extends('layouts.public')

@section('title', 'Ulin · Platform Tata Kelola Darurat')

@section('content')
<div class="relative overflow-hidden bg-ulin-cream">
    {{-- Decorative warm geometric arcs matching reference --}}
    <div class="pointer-events-none absolute -top-24 right-0 w-[520px] h-[520px] rounded-full bg-ulin-amber/15 blur-2xl"></div>
    <div class="pointer-events-none absolute top-40 -right-24 w-[420px] h-[420px] rounded-full border-[36px] border-ulin-amber/20"></div>
    <div class="pointer-events-none absolute bottom-10 -right-20 w-[340px] h-[340px] rounded-full bg-ulin-espresso"></div>

    {{-- Top Navigation --}}
    <header class="relative z-10 max-w-7xl mx-auto px-6 sm:px-10 py-5 flex items-center justify-between border-b border-ulin-border/70">
        <a href="{{ route('home') }}" class="flex items-center gap-3">
            <img src="{{ asset('assets/logo/no_bg/primary_warna_no_bg.png') }}" alt="Logo Ulin" class="h-9 sm:h-10 w-auto object-contain">
        </a>

        <nav class="hidden md:flex items-center gap-8 text-sm font-medium text-ulin-espresso/85">
            <a href="#beranda" class="text-ulin-espresso border-b-2 border-ulin-amber pb-1">Beranda</a>
            <a href="#fitur" class="hover:text-ulin-amber transition-colors">Fitur</a>
            <a href="#tentang" class="hover:text-ulin-amber transition-colors">Tentang</a>
            <a href="#faq" class="hover:text-ulin-amber transition-colors">FAQ</a>
        </nav>

        <div class="flex items-center gap-3">
            <a href="{{ route('panel.login') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-ulin-espresso text-ulin-cream text-sm font-semibold hover:bg-ulin-charcoal transition-colors shadow-sm">
                <span>Get Started</span>
                <span aria-hidden="true">→</span>
            </a>
        </div>
    </header>

    {{-- Hero Section --}}
    <section id="beranda" class="relative z-10 max-w-7xl mx-auto px-6 sm:px-10 pt-12 pb-16 lg:pt-16 lg:pb-24">
        <div class="grid lg:grid-cols-12 gap-12 items-center">
            {{-- Left Editorial Copy --}}
            <div class="lg:col-span-5 space-y-6">
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-ulin-sand border border-ulin-border text-xs font-medium text-ulin-espresso">
                    <span class="w-2 h-2 rounded-full bg-ulin-amber"></span>
                    <span>Platform Tata Kelola Darurat</span>
                </div>

                <h1 class="font-editorial text-5xl sm:text-6xl leading-[1.03] tracking-tight text-ulin-espresso">
                    Siaga Saat<br>
                    <span class="italic text-ulin-amber">Dibutuhkan.</span>
                </h1>

                <p class="text-base sm:text-lg text-ulin-muted leading-relaxed max-w-md">
                    Ulin membantu organisasi mengelola permohonan, mengoordinasikan respons, dan melacak setiap tindakan secara transparan, juga saat situasi genting.
                </p>

                <div class="flex flex-wrap items-center gap-5 pt-2">
                    <a href="{{ route('panel.login') }}" class="inline-flex items-center gap-2.5 px-6 py-3.5 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-ulin-cream text-sm font-semibold transition-colors shadow-md">
                        <span>Jelajahi Platform</span>
                        <span aria-hidden="true">→</span>
                    </a>

                    <a href="{{ route('panel.dashboard') }}" class="inline-flex items-center gap-3 text-sm font-semibold text-ulin-espresso hover:text-ulin-amber transition-colors group">
                        <span>Lihat Demo</span>
                        <span class="w-9 h-9 rounded-full border border-ulin-espresso/30 group-hover:border-ulin-amber flex items-center justify-center transition-colors">
                            <svg class="w-3.5 h-3.5 ml-0.5 fill-current" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                        </span>
                    </a>
                </div>
            </div>

            {{-- Right Interactive Dashboard Preview Card --}}
            <div class="lg:col-span-7">
                <div class="relative rounded-3xl bg-ulin-card border border-ulin-border shadow-2xl overflow-hidden lg:transform lg:-rotate-1 hover:rotate-0 transition-transform duration-300">
                    <div class="grid grid-cols-12 min-h-[360px]">
                        {{-- Mini Sidebar --}}
                        <div class="col-span-4 sm:col-span-3 bg-ulin-espresso text-ulin-cream p-4 flex flex-col justify-between">
                            <div>
                                <div class="flex items-center gap-2 mb-5">
                                    <img src="{{ asset('assets/logo/no_bg/symbol_no_bg.png') }}" alt="Ulin" class="h-5 w-auto">
                                    <span class="text-xs font-bold tracking-tight">Ulin</span>
                                </div>
                                <div class="space-y-1.5 text-[11px]">
                                    <div class="px-2.5 py-1.5 rounded-full bg-ulin-amber text-ulin-cream font-medium">Dashboard</div>
                                    <div class="px-2.5 py-1.5 text-ulin-cream/75">Pengajuan</div>
                                    <div class="px-2.5 py-1.5 text-ulin-cream/75">Persetujuan</div>
                                    <div class="px-2.5 py-1.5 text-ulin-cream/75">Peta Respons</div>
                                    <div class="px-2.5 py-1.5 text-ulin-cream/75">Tindak Lanjut</div>
                                    <div class="px-2.5 py-1.5 text-ulin-cream/75">Pengaturan</div>
                                </div>
                            </div>
                        </div>

                        {{-- Mini Dashboard Body --}}
                        <div class="col-span-8 sm:col-span-9 p-4 sm:p-5 bg-ulin-cream/60 space-y-4">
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
                                {{-- Mini Map Preview --}}
                                <div class="sm:col-span-7 rounded-xl bg-ulin-espresso p-3.5 text-ulin-cream relative overflow-hidden min-h-[160px] flex flex-col justify-between">
                                    <div class="flex items-center justify-between">
                                        <span class="text-[10px] px-2 py-0.5 rounded-full border border-white/20">Peta Respons Kampus</span>
                                        <span class="w-2.5 h-2.5 rounded-full bg-ulin-amber ring-4 ring-ulin-amber/30"></span>
                                    </div>
                                    <div class="rounded-lg bg-ulin-charcoal/90 border border-white/10 p-2.5 mt-4">
                                        <p class="text-[11px] font-semibold">Kebutuhan Mendesak</p>
                                        <p class="text-[10px] text-ulin-gold">{{ $featuredRequest['title'] }} · {{ $featuredRequest['location'] }}</p>
                                    </div>
                                </div>

                                {{-- Mini Timeline --}}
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
        <div id="fitur" class="mt-16 pt-10 border-t border-ulin-border grid lg:grid-cols-12 gap-10 items-center">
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
                        <span class="w-10 h-10 rounded-full bg-ulin-espresso text-ulin-cream text-xs font-semibold flex items-center justify-center ring-2 ring-ulin-cream" title="Pemohon">Pm</span>
                        <span class="w-10 h-10 rounded-full bg-ulin-amber text-ulin-cream text-xs font-semibold flex items-center justify-center ring-2 ring-ulin-cream" title="Verifikator">Vr</span>
                        <span class="w-10 h-10 rounded-full bg-ulin-gold text-ulin-espresso text-xs font-semibold flex items-center justify-center ring-2 ring-ulin-cream" title="Pimpinan">Pp</span>
                        <span class="w-10 h-10 rounded-full bg-ulin-sand-deep text-ulin-espresso text-xs font-semibold flex items-center justify-center ring-2 ring-ulin-cream" title="Petugas Lapangan">Pt</span>
                    </div>
                </div>
                <p class="text-sm text-ulin-muted mt-2">Peran pengguna terhubung dalam satu riwayat audit.</p>
            </div>
        </div>
    </section>

    {{-- Tentang & FAQ Section --}}
    <section id="tentang" class="relative z-10 bg-ulin-card border-t border-ulin-border py-14 px-6 sm:px-10">
        <div class="max-w-7xl mx-auto grid md:grid-cols-2 gap-10">
            <div class="space-y-3">
                <p class="text-xs uppercase tracking-widest text-ulin-amber font-semibold">Tentang Ulin</p>
                <h2 class="font-editorial text-3xl text-ulin-espresso">Ketangguhan sistem di saat genting.</h2>
                <p class="text-sm text-ulin-muted leading-relaxed">
                    Terinspirasi dari kekuatan kayu ulin, sistem ini dirancang untuk menjaga alur koordinasi darurat tetap kokoh: mulai dari pengajuan unit, verifikasi kelengkapan, persetujuan berjenjang, pemetaan lokasi dengan Leaflet, hingga dokumentasi bukti lapangan.
                </p>
            </div>

            <div id="faq" class="space-y-3">
                <p class="text-xs uppercase tracking-widest text-ulin-amber font-semibold">FAQ</p>
                <div class="space-y-2.5">
                    <div class="rounded-xl bg-ulin-cream border border-ulin-border p-4">
                        <p class="text-sm font-semibold text-ulin-espresso">Bagaimana cara mencoba demo alur persetujuan?</p>
                        <p class="text-xs text-ulin-muted mt-1">Klik tombol Get Started atau Masuk ke Panel, lalu pilih "Isi akun demo" pada halaman Login.</p>
                    </div>
                    <div class="rounded-xl bg-ulin-cream border border-ulin-border p-4">
                        <p class="text-sm font-semibold text-ulin-espresso">Apakah setiap perubahan status tercatat?</p>
                        <p class="text-xs text-ulin-muted mt-1">Ya, seluruh pengajuan, verifikasi, keputusan pimpinan, dan bukti pemenuhan tercatat otomatis pada Audit Trail.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
