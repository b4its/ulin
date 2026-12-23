@extends('layouts.panel')

@section('title', 'Pengajuan · Ulin')
@section('header_kicker', 'ULIN / PENGAJUAN')
@section('header_title', $mode === 'tinjau' ? 'Tinjau pengajuan' : 'Pengajuan')
@section('header_subtitle', $mode === 'tinjau' ? 'Periksa data sebelum mengirim permohonan UL-0151.' : 'Siapkan permohonan darurat untuk unit Anda.')

@section('content')
    <div class="grid lg:grid-cols-12 gap-5 items-start">
        <div class="lg:col-span-8 rounded-2xl bg-ulin-card border border-ulin-border p-6 sm:p-7">
            <div class="mb-5">
                <h2 class="font-editorial text-2xl text-ulin-espresso">Permohonan darurat</h2>
                <p class="text-xs text-ulin-muted mt-0.5" id="pengajuan-helper-meta">
                    {{ $mode === 'tinjau' ? 'Data siap dikirim · 15 Desember 2026' : 'DATA CONTOH / Semua kolom wajib diisi' }}
                </p>
            </div>

            <form method="POST" action="{{ route('panel.pengajuan.store') }}" id="pengajuan-form" class="space-y-4">
                @csrf

                <div class="space-y-1.5">
                    <label for="title" class="block text-xs font-semibold text-ulin-espresso">Judul permohonan</label>
                    <input id="title" name="title" type="text" required
                           value="{{ old('title', $mode === 'tinjau' ? $demo['title'] : '') }}"
                           placeholder="Masukkan judul permohonan"
                           class="w-full rounded-xl border border-ulin-espresso/35 bg-ulin-cream/50 px-4 py-2.5 text-sm text-ulin-espresso placeholder:text-ulin-muted/65 focus:outline-none focus:ring-2 focus:ring-ulin-amber">
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label for="unit" class="block text-xs font-semibold text-ulin-espresso">Unit pemohon</label>
                        <select id="unit" name="unit" required
                                class="w-full rounded-xl border border-ulin-espresso/35 bg-ulin-cream/50 px-4 py-2.5 text-sm text-ulin-espresso focus:outline-none focus:ring-2 focus:ring-ulin-amber">
                            <option value="">Pilih unit pemohon</option>
                            @foreach (['Unit Sarana dan Prasarana', 'Unit Kesehatan Kampus', 'Fakultas Teknik & Sains', 'Unit Keamanan & Tanggap Darurat'] as $u)
                                <option value="{{ $u }}" @selected(old('unit', $mode === 'tinjau' ? $demo['unit'] : '') === $u)>{{ $u }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <label for="location" class="block text-xs font-semibold text-ulin-espresso">Lokasi</label>
                        <input id="location" name="location" type="text" required
                               value="{{ old('location', $mode === 'tinjau' ? $demo['location'] : '') }}"
                               placeholder="Masukkan lokasi"
                               class="w-full rounded-xl border border-ulin-espresso/35 bg-ulin-cream/50 px-4 py-2.5 text-sm text-ulin-espresso placeholder:text-ulin-muted/65 focus:outline-none focus:ring-2 focus:ring-ulin-amber">
                    </div>
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label for="priority" class="block text-xs font-semibold text-ulin-espresso">Prioritas</label>
                        <select id="priority" name="priority" required
                                class="w-full rounded-xl border border-ulin-espresso/35 bg-ulin-cream/50 px-4 py-2.5 text-sm text-ulin-espresso focus:outline-none focus:ring-2 focus:ring-ulin-amber">
                            <option value="">Pilih tingkat prioritas</option>
                            @foreach (['Kritis · Tanggap darurat', 'Tinggi · Prioritas utama', 'Sedang · Pemeliharaan darurat'] as $p)
                                <option value="{{ $p }}" @selected(old('priority', $mode === 'tinjau' ? $demo['priority_detail'] : '') === $p)>{{ $p }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <label for="deadline" class="block text-xs font-semibold text-ulin-espresso">Batas pemenuhan</label>
                        <input id="deadline" name="deadline" type="text" required
                               value="{{ old('deadline', $mode === 'tinjau' ? $demo['deadline'] : '') }}"
                               placeholder="Pilih tanggal dan waktu"
                               class="w-full rounded-xl border border-ulin-espresso/35 bg-ulin-cream/50 px-4 py-2.5 text-sm text-ulin-espresso placeholder:text-ulin-muted/65 focus:outline-none focus:ring-2 focus:ring-ulin-amber">
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label for="description" class="block text-xs font-semibold text-ulin-espresso">Rincian kebutuhan</label>
                    <textarea id="description" name="description" rows="4" required
                              placeholder="Jelaskan kebutuhan, jumlah, dan kondisi di lapangan."
                              class="w-full rounded-xl border border-ulin-espresso/35 bg-ulin-cream/50 px-4 py-3 text-sm text-ulin-espresso placeholder:text-ulin-muted/65 focus:outline-none focus:ring-2 focus:ring-ulin-amber">{{ old('description', $mode === 'tinjau' ? $demo['description'] : '') }}</textarea>
                </div>

                {{-- Form Actions --}}
                <div id="pengajuan-form-actions" class="pt-3 flex flex-wrap items-center gap-4 {{ $mode === 'tinjau' ? 'hidden' : '' }}">
                    <button type="button" id="fill-pengajuan-demo"
                            class="px-6 py-2.5 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-ulin-cream text-xs font-semibold transition-colors cursor-pointer">
                        Isi data contoh
                    </button>
                    <button type="button" id="to-review-btn"
                            class="px-6 py-2.5 rounded-full bg-ulin-espresso hover:bg-ulin-charcoal text-ulin-cream text-xs font-semibold transition-colors cursor-pointer">
                        Tinjau pengajuan
                    </button>
                    <span class="text-xs text-ulin-muted">Gunakan data skenario untuk mencoba alur pengajuan.</span>
                </div>

                <div id="pengajuan-review-actions" class="pt-3 flex flex-wrap items-center gap-5 {{ $mode === 'tinjau' ? '' : 'hidden' }}">
                    <button type="submit"
                            class="px-7 py-2.5 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-ulin-cream text-xs font-semibold transition-colors cursor-pointer">
                        Kirim permohonan
                    </button>
                    <button type="button" id="back-to-edit-btn"
                            class="text-xs font-semibold text-ulin-espresso hover:text-ulin-amber cursor-pointer">
                        Kembali
                    </button>
                </div>
            </form>
        </div>

        <aside class="lg:col-span-4 rounded-2xl bg-ulin-card border border-ulin-border p-6 space-y-4">
            <p class="text-[11px] uppercase tracking-widest text-ulin-muted font-semibold">ALUR PENANGANAN</p>
            <h2 class="font-editorial text-2xl text-ulin-espresso leading-snug">Satu permohonan, satu riwayat</h2>
            <p class="text-xs sm:text-sm text-ulin-muted leading-relaxed">
                Permohonan ini diteruskan ke verifikator, Kepala Unit, lalu pimpinan. Setelah disetujui, petugas mencatat pelaksanaan dan mengunggah bukti.
            </p>
            <div class="pt-1">
                <a href="{{ route('panel.pelacakan') }}"
                   class="inline-flex items-center justify-center px-5 py-2.5 rounded-full bg-ulin-sand hover:bg-ulin-sand-deep text-ulin-espresso text-xs font-semibold transition-colors">
                    Lacak permohonan
                </a>
            </div>
        </aside>
    </div>
@endsection

@push('scripts')
<script>
    const demoData = @json($demo);
    const formActions = document.getElementById('pengajuan-form-actions');
    const reviewActions = document.getElementById('pengajuan-review-actions');
    const helperMeta = document.getElementById('pengajuan-helper-meta');

    const fillDemo = () => {
        document.getElementById('title').value = demoData.title;
        document.getElementById('unit').value = demoData.unit;
        document.getElementById('location').value = demoData.location;
        document.getElementById('priority').value = demoData.priority_detail;
        document.getElementById('deadline').value = demoData.deadline;
        document.getElementById('description').value = demoData.description;
    };

    const toggleReviewMode = (isReview) => {
        formActions?.classList.toggle('hidden', isReview);
        reviewActions?.classList.toggle('hidden', !isReview);
        if (helperMeta) {
            helperMeta.textContent = isReview
                ? 'Data siap dikirim · 15 Desember 2026'
                : 'DATA CONTOH / Semua kolom wajib diisi';
        }
    };

    document.getElementById('fill-pengajuan-demo')?.addEventListener('click', () => {
        fillDemo();
        toggleReviewMode(true);
    });

    document.getElementById('to-review-btn')?.addEventListener('click', () => {
        const form = document.getElementById('pengajuan-form');
        if (form && !form.reportValidity()) return;
        toggleReviewMode(true);
    });

    document.getElementById('back-to-edit-btn')?.addEventListener('click', () => {
        toggleReviewMode(false);
    });
</script>
@endpush
