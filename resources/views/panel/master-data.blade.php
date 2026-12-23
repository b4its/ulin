@extends('layouts.panel')

@section('title', 'Master Data & Matriks Batas Waktu')

@section('content')
<div class="space-y-6">
    <div>
        <p class="text-xs font-semibold uppercase tracking-widest text-ulin-amber">Konfigurasi Admin Utama</p>
        <h1 class="mt-1 font-editorial text-2xl text-ulin-espresso dark:text-ulin-espresso sm:text-3xl">Master Unit Kerja, Kategori Layanan &amp; Matriks Batas Waktu</h1>
        <p class="mt-1 text-sm text-ulin-muted dark:text-ulin-espresso/70">Atur unit kerja tujuan, pengarahan otomatis kategori layanan, kewajiban persetujuan tahap 1 &amp; tahap 2, serta target batas waktu per tingkat urgensi.</p>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        {{-- Master Unit Kerja --}}
        <div class="rounded-2xl border border-ulin-border bg-ulin-card p-5 shadow-sm dark:border-white/10 dark:bg-ulin-sand/60">
            <h2 class="flex items-center gap-2 text-base font-bold text-ulin-espresso dark:text-ulin-espresso">
                <i class="fa-solid fa-building text-ulin-amber"></i>
                Master Unit Kerja ({{ $units->count() }})
            </h2>
            <div class="mt-3 space-y-2">
                @foreach ($units as $unit)
                    <div class="flex items-center justify-between rounded-xl border border-ulin-border/60 bg-ulin-cream/60 px-3.5 py-2.5 dark:border-white/10 dark:bg-ulin-sand/50">
                        <div>
                            <p class="text-sm font-semibold text-ulin-espresso dark:text-ulin-espresso">{{ $unit->name }}</p>
                            <p class="text-xs text-ulin-muted dark:text-ulin-espresso/65">{{ $unit->description }}</p>
                        </div>
                        <span class="rounded-md bg-ulin-amber/15 px-2 py-1 text-xs font-bold text-ulin-amber">{{ $unit->code }}</span>
                    </div>
                @endforeach
            </div>

            <form method="POST" action="{{ route('panel.master-data.units.store') }}" class="mt-4 grid grid-cols-1 gap-2.5 border-t border-ulin-border pt-4 dark:border-white/10 sm:grid-cols-3">
                @csrf
                <input type="text" name="code" required placeholder="Kode (mis. IT)" class="rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2 text-xs text-ulin-espresso dark:border-white/15 dark:bg-ulin-sand dark:text-ulin-espresso">
                <input type="text" name="name" required placeholder="Nama Unit Kerja" class="rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2 text-xs text-ulin-espresso dark:border-white/15 dark:bg-ulin-sand dark:text-ulin-espresso sm:col-span-2">
                <input type="text" name="description" placeholder="Deskripsi singkat tugas unit" class="rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2 text-xs text-ulin-espresso dark:border-white/15 dark:bg-ulin-sand dark:text-ulin-espresso sm:col-span-2">
                <button type="submit" class="rounded-xl bg-ulin-amber px-3 py-2 text-xs font-semibold text-white hover:bg-ulin-amber-hover">Tambah Unit</button>
            </form>
        </div>

        {{-- Master Kategori Layanan --}}
        <div class="rounded-2xl border border-ulin-border bg-ulin-card p-5 shadow-sm dark:border-white/10 dark:bg-ulin-sand/60">
            <h2 class="flex items-center gap-2 text-base font-bold text-ulin-espresso dark:text-ulin-espresso">
                <i class="fa-solid fa-layer-group text-ulin-amber"></i>
                Kategori Layanan &amp; Auto-Routing ({{ $categories->count() }})
            </h2>
            <div class="mt-3 space-y-2">
                @foreach ($categories as $cat)
                    <div class="flex flex-col gap-1 rounded-xl border border-ulin-border/60 bg-ulin-cream/60 px-3.5 py-2.5 dark:border-white/10 dark:bg-ulin-sand/50 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p class="text-sm font-semibold text-ulin-espresso dark:text-ulin-espresso">{{ $cat->name }}</p>
                            <p class="text-xs text-ulin-muted dark:text-ulin-espresso/65">{{ $cat->description }}</p>
                        </div>
                        <span class="inline-flex items-center gap-1.5 shrink-0 rounded-md bg-emerald-100 px-2.5 py-1 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">
                            <i class="fa-solid fa-arrow-right text-[10px]"></i>
                            <span>{{ $cat->defaultUnit?->name }}</span>
                        </span>
                    </div>
                @endforeach
            </div>

            <form method="POST" action="{{ route('panel.master-data.categories.store') }}" class="mt-4 grid grid-cols-1 gap-2.5 border-t border-ulin-border pt-4 dark:border-white/10 sm:grid-cols-2">
                @csrf
                <input type="text" name="name" required placeholder="Nama Kategori Layanan" class="rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2 text-xs text-ulin-espresso dark:border-white/15 dark:bg-ulin-sand dark:text-ulin-espresso">
                <select name="default_unit_id" required class="rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2 text-xs text-ulin-espresso dark:border-white/15 dark:bg-ulin-sand dark:text-ulin-espresso">
                    @foreach ($units as $unit)
                        <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                    @endforeach
                </select>
                <input type="text" name="description" placeholder="Deskripsi layanan" class="rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2 text-xs text-ulin-espresso dark:border-white/15 dark:bg-ulin-sand dark:text-ulin-espresso">
                <button type="submit" class="rounded-xl bg-ulin-amber px-3 py-2 text-xs font-semibold text-white hover:bg-ulin-amber-hover">Tambah Kategori</button>
            </form>
        </div>
    </div>

    {{-- Matriks Approval & Aturan SLA --}}
    <div class="rounded-2xl border border-ulin-border bg-ulin-card p-5 shadow-sm dark:border-white/10 dark:bg-ulin-sand/60">
        <h2 class="flex items-center gap-2 text-base font-bold text-ulin-espresso dark:text-ulin-espresso">
            <i class="fa-solid fa-sliders text-ulin-amber"></i>
            Matriks Persetujuan Berjenjang &amp; Target Batas Waktu Layanan per Urgensi
        </h2>
        <div class="mt-4 overflow-x-auto">
            <table class="min-w-full divide-y divide-ulin-border text-left text-xs dark:divide-white/10">
                <thead>
                    <tr class="text-[11px] uppercase tracking-wider text-ulin-muted dark:text-ulin-espresso/65">
                        <th class="py-2.5 pr-4">Kategori Layanan</th>
                        <th class="py-2.5 pr-4">Urgensi</th>
                        <th class="py-2.5 pr-4">Wajib Tahap 1</th>
                        <th class="py-2.5 pr-4">Wajib Tahap 2</th>
                        <th class="py-2.5 pr-4">Batas Respon (Jam)</th>
                        <th class="py-2.5 pr-4">Batas Selesai (Jam)</th>
                        <th class="py-2.5">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ulin-line/60 dark:divide-white/5">
                    @foreach ($matrices as $matrix)
                        <tr>
                            <td class="py-2.5 pr-4 font-semibold text-ulin-espresso dark:text-ulin-espresso">{{ $matrix->serviceCategory?->name }}</td>
                            <td class="py-2.5 pr-4">
                                <span class="rounded-full bg-ulin-amber/15 px-2.5 py-0.5 text-[11px] font-bold text-ulin-amber">{{ $matrix->urgency_level }}</span>
                            </td>
                            <td colspan="5" class="py-2">
                                <form method="POST" action="{{ route('panel.master-data.matrices.update', $matrix->id) }}" class="flex flex-wrap items-center gap-3">
                                    @csrf
                                    <label class="inline-flex items-center gap-1.5 text-ulin-espresso dark:text-ulin-espresso">
                                        <input type="checkbox" name="require_l1" value="1" @checked($matrix->require_l1) class="h-4 w-4 rounded text-ulin-amber">
                                        Tahap 1 (Kepala Unit)
                                    </label>
                                    <label class="inline-flex items-center gap-1.5 text-ulin-espresso dark:text-ulin-espresso">
                                        <input type="checkbox" name="require_l2" value="1" @checked($matrix->require_l2) class="h-4 w-4 rounded text-ulin-amber">
                                        Tahap 2 (Pimpinan)
                                    </label>
                                    <input type="number" name="sla_response_hours" min="1" max="168" value="{{ $matrix->sla_response_hours }}" class="w-20 rounded-lg border border-ulin-border bg-ulin-cream px-2 py-1 text-xs dark:border-white/15 dark:bg-ulin-sand dark:text-ulin-espresso">
                                    <input type="number" name="sla_resolution_hours" min="1" max="336" value="{{ $matrix->sla_resolution_hours }}" class="w-20 rounded-lg border border-ulin-border bg-ulin-cream px-2 py-1 text-xs dark:border-white/15 dark:bg-ulin-sand dark:text-ulin-espresso">
                                    <button type="submit" class="rounded-lg bg-ulin-espresso px-3 py-1 text-xs font-semibold text-white hover:bg-ulin-amber-hover dark:bg-ulin-amber dark:hover:bg-ulin-amber-hover">
                                        Simpan
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
