@extends('layouts.panel')

@section('title', 'Tindak Lanjut · Ulin')
@section('header_kicker', 'ULIN / TINDAK LANJUT')

@php
    $headerTitle = match ($tahap) {
        'unggah' => 'Unggah bukti pemenuhan',
        'tinjau' => 'Tinjau bukti pemenuhan',
        'tersimpan' => 'Bukti tersimpan',
        'selesai' => 'Pemenuhan selesai',
        'menunggu' => 'Status tindak lanjut',
        default => 'Tindak Lanjut',
    };

    $headerSubtitle = match ($tahap) {
        'unggah' => "Pilih dokumentasi kegiatan untuk {$item['code']}.",
        'tinjau' => 'Periksa berkas sebelum menyimpan bukti.',
        'tersimpan' => "Konfirmasi pemenuhan untuk menutup permohonan {$item['code']}.",
        'selesai' => 'Pelaksanaan dan dokumentasi telah dicatat.',
        'menunggu' => 'Pelaksanaan hanya tersedia setelah permohonan disetujui.',
        default => 'Catat pelaksanaan dan bukti pemenuhan di lapangan.',
    };
@endphp

@section('header_title', $headerTitle)
@section('header_subtitle', $headerSubtitle)

@section('content')
    {{-- Quick Stage Switcher for Demo --}}
    <div class="flex flex-wrap items-center gap-2">
        @foreach ([
            'pelaksanaan' => 'Pelaksanaan',
            'unggah' => 'Unggah Bukti',
            'tinjau' => 'Tinjau Bukti',
            'tersimpan' => 'Bukti Tersimpan',
            'selesai' => 'Selesai',
            'menunggu' => 'Menunggu Keputusan',
        ] as $key => $label)
            <a href="{{ route('panel.tindak-lanjut', ['kode' => $item['code'], 'tahap' => $key]) }}"
               class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition-colors {{ $tahap === $key ? 'bg-ulin-espresso text-ulin-cream' : 'bg-ulin-sand text-ulin-espresso hover:bg-ulin-sand-deep' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <div class="grid lg:grid-cols-12 gap-5 items-start">
        <div class="lg:col-span-8 space-y-5">
            <div class="rounded-2xl bg-ulin-card border border-ulin-border p-6 space-y-2">
                <p class="text-xs text-ulin-muted">{{ $item['code'] }} / {{ $item['unit'] }} / {{ $item['location'] }}</p>
                <h2 class="font-editorial text-2xl sm:text-3xl text-ulin-espresso">{{ $item['title'] }}</h2>
                <p class="text-sm text-ulin-muted leading-relaxed">{{ $item['description'] }}</p>
            </div>

            @if ($tahap === 'unggah')
                <div class="rounded-2xl bg-ulin-card border border-ulin-border p-6 space-y-5">
                    <h3 class="font-editorial text-2xl text-ulin-espresso">Dokumentasi pemenuhan</h3>
                    <label class="block rounded-xl border-2 border-dashed border-ulin-espresso/30 bg-ulin-cream/50 p-6 cursor-pointer hover:border-ulin-amber transition-colors">
                        <input type="file" class="hidden" accept=".pdf,.jpg,.jpeg,.png" onchange="window.location='{{ route('panel.tindak-lanjut', ['kode' => $item['code'], 'tahap' => 'tinjau']) }}'">
                        <p class="text-sm font-semibold text-ulin-espresso">Pilih berkas contoh</p>
                        <p class="text-xs text-ulin-muted mt-1">PDF, JPG, atau PNG · Maksimum 10 MB</p>
                    </label>
                    <div class="flex flex-wrap items-center gap-4">
                        <a href="{{ route('panel.tindak-lanjut', ['kode' => $item['code'], 'tahap' => 'tinjau']) }}"
                           class="px-6 py-2.5 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-ulin-cream text-xs font-semibold transition-colors">
                            Pilih berkas contoh
                        </a>
                        <a href="{{ route('panel.tindak-lanjut', ['kode' => $item['code'], 'tahap' => 'pelaksanaan']) }}"
                           class="text-xs font-semibold text-ulin-espresso hover:text-ulin-amber">
                            Batal
                        </a>
                    </div>
                </div>
            @elseif ($tahap === 'tinjau')
                <div class="rounded-2xl bg-ulin-card border border-ulin-border p-6 space-y-5">
                    <h3 class="font-editorial text-2xl text-ulin-espresso">Dokumentasi pemenuhan</h3>
                    <div class="rounded-xl border-2 border-dashed border-ulin-espresso/30 bg-ulin-cream/50 p-5">
                        <p class="text-sm font-semibold text-ulin-espresso">bukti-pemenuhan-{{ $item['code'] }}.pdf</p>
                        <p class="text-xs text-ulin-muted mt-1">PDF · 2,4 MB · Berita acara, foto ruang, dan daftar distribusi</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-4">
                        <a href="{{ route('panel.tindak-lanjut', ['kode' => $item['code'], 'tahap' => 'tersimpan']) }}"
                           class="px-6 py-2.5 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-ulin-cream text-xs font-semibold transition-colors">
                            Simpan bukti
                        </a>
                        <a href="{{ route('panel.tindak-lanjut', ['kode' => $item['code'], 'tahap' => 'pelaksanaan']) }}"
                           class="text-xs font-semibold text-ulin-espresso hover:text-ulin-amber">
                            Batal
                        </a>
                        <a href="{{ route('panel.tindak-lanjut', ['kode' => $item['code'], 'tahap' => 'unggah']) }}"
                           class="px-5 py-2 rounded-full bg-ulin-sand hover:bg-ulin-sand-deep text-ulin-espresso text-xs font-semibold transition-colors">
                            Ganti berkas
                        </a>
                    </div>
                </div>
            @elseif ($tahap === 'tersimpan')
                <div class="rounded-2xl bg-ulin-card border border-ulin-border p-6 space-y-5">
                    <div>
                        <p class="text-sm font-semibold text-ulin-espresso flex items-center gap-2">
                            <span class="w-1.5 h-1.5 rounded-full bg-ulin-espresso"></span>
                            bukti-pemenuhan-{{ $item['code'] }}.pdf
                        </p>
                        <p class="text-xs text-ulin-muted mt-1 pl-3.5">PDF · 2,4 MB · Berita acara, foto ruang, dan daftar distribusi</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-5">
                        <form method="POST" action="{{ route('panel.tindak-lanjut.complete') }}">
                            @csrf
                            <input type="hidden" name="code" value="{{ $item['code'] }}">
                            <input type="hidden" name="proof_file" value="bukti-pemenuhan-{{ $item['code'] }}.pdf">
                            <button type="submit"
                                    class="px-7 py-2.5 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-[#FAF6F0] text-xs font-semibold transition-colors cursor-pointer">
                                Tandai selesai
                            </button>
                        </form>
                        <a href="{{ route('panel.pelacakan.detail', $item['code']) }}"
                           class="text-xs font-semibold text-ulin-espresso hover:text-ulin-amber">
                            Lihat pelacakan
                        </a>
                    </div>
                </div>
            @elseif ($tahap === 'selesai')
                <div class="rounded-2xl bg-ulin-card border border-ulin-border p-6 space-y-5">
                    <h3 class="font-editorial text-2xl text-ulin-espresso">Pelaksanaan di lapangan</h3>
                    <ul class="space-y-2.5 text-sm text-ulin-espresso">
                        @foreach ($item['field_tasks'] as $task)
                            <li class="flex items-center gap-2.5"><span class="w-1.5 h-1.5 rounded-full bg-ulin-espresso"></span> {{ $task }}</li>
                        @endforeach
                        <li class="flex items-center gap-2.5 font-semibold"><span class="w-1.5 h-1.5 rounded-full bg-ulin-amber"></span> bukti-pemenuhan-{{ $item['code'] }}.pdf</li>
                    </ul>
                    <div>
                        <a href="{{ route('panel.audit-trail') }}"
                           class="inline-flex px-6 py-2.5 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-ulin-cream text-xs font-semibold transition-colors">
                            Lihat Audit Trail
                        </a>
                    </div>
                </div>
            @elseif ($tahap === 'menunggu')
                <div class="rounded-2xl bg-ulin-card border border-ulin-border p-6 space-y-4">
                    <h3 class="font-editorial text-2xl text-ulin-espresso">Permohonan belum dapat diproses</h3>
                    <div>
                        <span class="inline-block px-4 py-1.5 rounded-full bg-ulin-gold/55 text-xs font-semibold text-ulin-espresso">
                            {{ $item['status'] }}
                        </span>
                    </div>
                    <p class="text-xs text-ulin-muted">Periksa progres sebelum memulai pelaksanaan.</p>
                    <div>
                        <a href="{{ route('panel.pelacakan', ['q' => $item['code']]) }}"
                           class="inline-flex px-6 py-2.5 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-ulin-cream text-xs font-semibold transition-colors">
                            Lacak permohonan
                        </a>
                    </div>
                </div>
            @else
                <div class="rounded-2xl bg-ulin-card border border-ulin-border p-6 space-y-5">
                    <h3 class="font-editorial text-2xl text-ulin-espresso">Pelaksanaan di lapangan</h3>
                    <ul class="space-y-2.5 text-sm text-ulin-espresso">
                        @foreach ($item['field_tasks'] as $task)
                            <li class="flex items-center gap-2.5"><span class="w-1.5 h-1.5 rounded-full bg-ulin-espresso"></span> {{ $task }}</li>
                        @endforeach
                    </ul>
                    <div class="flex flex-wrap items-center gap-5 pt-1">
                        <a href="{{ route('panel.tindak-lanjut', ['kode' => $item['code'], 'tahap' => 'unggah']) }}"
                           class="px-7 py-2.5 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-ulin-cream text-xs font-semibold transition-colors">
                            Unggah bukti
                        </a>
                        <a href="{{ route('panel.pelacakan.detail', $item['code']) }}"
                           class="text-xs font-semibold text-ulin-espresso hover:text-ulin-amber">
                            Lacak permohonan
                        </a>
                    </div>
                </div>
            @endif
        </div>

        <div class="lg:col-span-4">
            @include('panel.partials.request-summary', ['item' => $item])
        </div>
    </div>
@endsection
