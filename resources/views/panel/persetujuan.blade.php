@extends('layouts.panel')

@section('title', 'Persetujuan · Ulin')
@section('header_kicker', 'ULIN / PERSETUJUAN')

@php
    $headerTitle = match (true) {
        $aksi === 'setujui' => 'Catatan persetujuan',
        $aksi === 'revisi' => 'Catatan revisi',
        $aksi === 'tolak' => 'Alasan penolakan',
        $tahap === 'verifikasi' => 'Verifikasi pengajuan',
        $tahap === 'tingkat1' => 'Persetujuan tingkat 1',
        default => 'Persetujuan',
    };

    $headerSubtitle = match (true) {
        in_array($aksi, ['setujui', 'revisi', 'tolak']) => "Tinjau catatan keputusan untuk {$item['code']} sebelum melanjutkan.",
        $tahap === 'verifikasi' => 'Periksa kebutuhan dan kelengkapan permohonan.',
        $tahap === 'tingkat1' => 'Kepala Unit menilai kesiapan sumber daya.',
        default => 'Tinjau permohonan darurat yang menunggu keputusan Anda.',
    };
@endphp

@section('header_title', $headerTitle)
@section('header_subtitle', $headerSubtitle)

@section('content')
    @php
        $roleKey = \App\Support\UlinAuthService::activeUser()['role_key'];
    @endphp
    {{-- Role-Aware Stage Switcher --}}
    <div class="flex flex-wrap items-center gap-2">
        @if (in_array($roleKey, ['verifikator', 'pimpinan'], true))
            <a href="{{ route('panel.persetujuan', ['kode' => $item['code'], 'tahap' => 'verifikasi']) }}"
               class="px-4 py-1.5 rounded-full text-xs font-semibold transition-colors {{ $tahap === 'verifikasi' && !$aksi ? 'bg-ulin-espresso text-ulin-cream' : 'bg-ulin-sand text-ulin-espresso hover:bg-ulin-sand-deep' }}">
                1. Verifikasi
            </a>
        @endif
        @if (in_array($roleKey, ['kepala_unit', 'pimpinan'], true))
            <a href="{{ route('panel.persetujuan', ['kode' => $item['code'], 'tahap' => 'tingkat1']) }}"
               class="px-4 py-1.5 rounded-full text-xs font-semibold transition-colors {{ $tahap === 'tingkat1' && !$aksi ? 'bg-ulin-espresso text-ulin-cream' : 'bg-ulin-sand text-ulin-espresso hover:bg-ulin-sand-deep' }}">
                2. Persetujuan Tingkat 1
            </a>
        @endif
        @if ($roleKey === 'pimpinan')
            <a href="{{ route('panel.persetujuan', ['kode' => $item['code'], 'tahap' => 'keputusan']) }}"
               class="px-4 py-1.5 rounded-full text-xs font-semibold transition-colors {{ $tahap === 'keputusan' && !$aksi ? 'bg-ulin-espresso text-ulin-cream' : 'bg-ulin-sand text-ulin-espresso hover:bg-ulin-sand-deep' }}">
                3. Keputusan Pimpinan
            </a>
        @endif
    </div>

    <div class="grid lg:grid-cols-12 gap-5 items-start">
        <div class="lg:col-span-8 space-y-5">
            {{-- Request Header Card --}}
            <div class="rounded-2xl bg-ulin-card border border-ulin-border p-6 space-y-2">
                <p class="text-xs text-ulin-muted">{{ $item['code'] }} / {{ $item['unit'] }} / {{ $item['location'] }}</p>
                <h2 class="font-editorial text-2xl sm:text-3xl text-ulin-espresso">{{ $item['title'] }}</h2>
                <p class="text-sm text-ulin-muted leading-relaxed">{{ $item['description'] }}</p>
            </div>

            {{-- Stage / Action Card --}}
            @if (in_array($aksi, ['setujui', 'revisi', 'tolak']))
                @php
                    $defaultNote = match ($aksi) {
                        'setujui' => 'Setujui 2 ruang aman dan distribusi 200 masker N95. Prioritaskan kelompok rentan.',
                        'revisi' => 'Perbarui denah ruang dan konfirmasi jadwal distribusi masker sebelum diajukan kembali.',
                        'tolak' => 'Permohonan ditolak karena ruang yang diusulkan belum lolos pemeriksaan kesiapan.',
                    };
                    $submitLabel = match ($aksi) {
                        'setujui' => 'Setujui dan teruskan',
                        'revisi' => 'Kirim permintaan revisi',
                        'tolak' => 'Konfirmasi penolakan',
                    };
                @endphp
                <form method="POST" action="{{ route('panel.persetujuan.decide') }}" class="rounded-2xl bg-ulin-card border border-ulin-border p-6 space-y-5">
                    @csrf
                    <input type="hidden" name="code" value="{{ $item['code'] }}">
                    <input type="hidden" name="decision" value="{{ $aksi }}">

                    <div class="rounded-xl bg-ulin-sand/70 border border-ulin-border p-4 space-y-2">
                        <label for="decision-note" class="block text-[11px] uppercase tracking-wider font-semibold text-ulin-muted">CATATAN CONTOH</label>
                        <textarea id="decision-note" name="note" rows="3" class="w-full bg-transparent text-sm text-ulin-espresso focus:outline-none resize-none">{{ $defaultNote }}</textarea>
                    </div>

                    <div class="flex flex-wrap items-center gap-5">
                        <button type="submit" class="px-6 py-2.5 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-ulin-cream text-xs font-semibold transition-colors cursor-pointer">
                            {{ $submitLabel }}
                        </button>
                        <a href="{{ route('panel.persetujuan', ['kode' => $item['code'], 'tahap' => 'keputusan']) }}" class="text-xs font-semibold text-ulin-espresso hover:text-ulin-amber">
                            Batalkan
                        </a>
                    </div>
                </form>
            @elseif ($tahap === 'verifikasi')
                <form method="POST" action="{{ route('panel.persetujuan.decide') }}" class="rounded-2xl bg-ulin-card border border-ulin-border p-6 space-y-5">
                    @csrf
                    <input type="hidden" name="code" value="{{ $item['code'] }}">
                    <input type="hidden" name="decision" value="verifikasi">

                    <div>
                        <h3 class="font-editorial text-2xl text-ulin-espresso">Daftar periksa verifikasi</h3>
                        <p class="text-xs text-ulin-muted mt-1">Cocokkan lokasi, jumlah penerima, dan kebutuhan dengan pengajuan unit.</p>
                    </div>

                    <ul class="space-y-2.5 text-sm text-ulin-espresso">
                        <li class="flex items-center gap-2.5"><span class="w-1.5 h-1.5 rounded-full bg-ulin-espresso"></span> Lokasi dan unit pemohon</li>
                        <li class="flex items-center gap-2.5"><span class="w-1.5 h-1.5 rounded-full bg-ulin-espresso"></span> Rincian kebutuhan dan penerima</li>
                        <li class="flex items-center gap-2.5"><span class="w-1.5 h-1.5 rounded-full bg-ulin-espresso"></span> Target operasional dan prioritas</li>
                    </ul>

                    <div class="space-y-3 pt-1">
                        <button type="submit" class="px-6 py-2.5 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-ulin-cream text-xs font-semibold transition-colors cursor-pointer">
                            Verifikasi dan teruskan
                        </button>
                        <div>
                            <a href="{{ route('panel.pelacakan.detail', $item['code']) }}" class="text-xs font-semibold text-ulin-espresso hover:text-ulin-amber">Lihat pelacakan</a>
                        </div>
                    </div>
                </form>
            @elseif ($tahap === 'tingkat1')
                <form method="POST" action="{{ route('panel.persetujuan.decide') }}" class="rounded-2xl bg-ulin-card border border-ulin-border p-6 space-y-5">
                    @csrf
                    <input type="hidden" name="code" value="{{ $item['code'] }}">
                    <input type="hidden" name="decision" value="tingkat1">

                    <div>
                        <h3 class="font-editorial text-2xl text-ulin-espresso">Pertimbangan Kepala Unit</h3>
                        <p class="text-xs text-ulin-muted mt-1">Pastikan ruang cadangan dan stok peralatan siap dialokasikan.</p>
                    </div>

                    <ul class="space-y-2.5 text-sm text-ulin-espresso">
                        <li class="flex items-center gap-2.5"><span class="w-1.5 h-1.5 rounded-full bg-ulin-espresso"></span> Ruang B-201 dan B-203 tersedia</li>
                        <li class="flex items-center gap-2.5"><span class="w-1.5 h-1.5 rounded-full bg-ulin-espresso"></span> 200 masker N95 tersedia di gudang</li>
                        <li class="flex items-center gap-2.5"><span class="w-1.5 h-1.5 rounded-full bg-ulin-espresso"></span> Petugas dan jadwal pelaksanaan dikonfirmasi</li>
                    </ul>

                    <div class="space-y-3 pt-1">
                        <button type="submit" class="px-6 py-2.5 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-ulin-cream text-xs font-semibold transition-colors cursor-pointer">
                            Setujui tingkat 1
                        </button>
                        <div>
                            <a href="{{ route('panel.pelacakan.detail', $item['code']) }}" class="text-xs font-semibold text-ulin-espresso hover:text-ulin-amber">Lihat pelacakan</a>
                        </div>
                    </div>
                </form>
            @else
                <div class="rounded-2xl bg-ulin-card border border-ulin-border p-6 space-y-5">
                    <div>
                        <h3 class="font-editorial text-2xl text-ulin-espresso">Keputusan pimpinan</h3>
                        <p class="text-xs text-ulin-muted mt-1">Verifikasi dan persetujuan Kepala Unit telah tercatat.</p>
                    </div>

                    <ul class="space-y-2.5 text-sm text-ulin-espresso">
                        <li class="flex items-center gap-2.5"><span class="w-1.5 h-1.5 rounded-full bg-ulin-espresso"></span> Diverifikasi oleh Rina Mahendra</li>
                        <li class="flex items-center gap-2.5"><span class="w-1.5 h-1.5 rounded-full bg-ulin-espresso"></span> Disetujui oleh Bapak Satria · Kepala Unit</li>
                        <li class="flex items-center gap-2.5"><span class="w-1.5 h-1.5 rounded-full bg-ulin-amber"></span> Menunggu keputusan Ibu Ratna · Pimpinan</li>
                    </ul>

                    <div class="flex flex-wrap items-center gap-3 pt-1">
                        <a href="{{ route('panel.persetujuan', ['kode' => $item['code'], 'tahap' => 'keputusan', 'aksi' => 'setujui']) }}"
                           class="px-7 py-2.5 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-ulin-cream text-xs font-semibold transition-colors">
                            Setujui
                        </a>
                        <a href="{{ route('panel.persetujuan', ['kode' => $item['code'], 'tahap' => 'keputusan', 'aksi' => 'revisi']) }}"
                           class="px-6 py-2.5 rounded-full bg-ulin-sand hover:bg-ulin-sand-deep text-ulin-espresso text-xs font-semibold transition-colors">
                            Minta revisi
                        </a>
                        <a href="{{ route('panel.persetujuan', ['kode' => $item['code'], 'tahap' => 'keputusan', 'aksi' => 'tolak']) }}"
                           class="px-4 py-2 text-xs font-semibold text-ulin-espresso hover:text-ulin-amber">
                            Tolak
                        </a>
                    </div>

                    <div>
                        <a href="{{ route('panel.pelacakan.detail', $item['code']) }}" class="text-xs font-semibold text-ulin-espresso hover:text-ulin-amber">Lihat pelacakan</a>
                    </div>
                </div>
            @endif
        </div>

        <div class="lg:col-span-4">
            @include('panel.partials.request-summary', ['item' => $item])
        </div>
    </div>
@endsection
