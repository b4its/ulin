@extends('layouts.panel')

@section('title', 'Manajemen Insiden')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-ulin-amber">Pusat Kendali Darurat</p>
            <h1 class="mt-1 font-editorial text-2xl text-ulin-espresso dark:text-ulin-espresso sm:text-3xl">Manajemen Event Insiden</h1>
            <p class="mt-1 text-sm text-ulin-muted dark:text-ulin-espresso/70">Kelola insiden aktif sebagai konteks utama seluruh permohonan layanan dan siaran notifikasi darurat.</p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
        {{-- Form Buat Insiden Baru --}}
        <div class="xl:col-span-5">
            <div class="rounded-2xl border border-ulin-border bg-ulin-card p-5 shadow-sm dark:border-white/10 dark:bg-ulin-sand/60 sm:p-6">
                <h2 class="flex items-center gap-2 text-base font-bold text-ulin-espresso dark:text-ulin-espresso">
                    <i class="fa-solid fa-triangle-exclamation text-ulin-amber"></i>
                    Buka / Aktifkan Insiden Baru
                </h2>

                <form method="POST" action="{{ route('panel.insiden.store') }}" class="mt-4 space-y-4">
                    @csrf
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-ulin-espresso dark:text-ulin-espresso">Judul Insiden *</label>
                        <input type="text" name="title" required placeholder="Contoh: Kabut Asap Pekat Kampus"
                               class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3.5 py-2.5 text-sm text-ulin-espresso focus:border-ulin-amber focus:outline-none dark:border-white/15 dark:bg-ulin-sand dark:text-ulin-espresso">
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-ulin-espresso dark:text-ulin-espresso">Jenis Darurat *</label>
                            <select name="type" required class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2.5 text-sm text-ulin-espresso focus:border-ulin-amber focus:outline-none dark:border-white/15 dark:bg-ulin-sand dark:text-ulin-espresso">
                                <option value="Kabut Asap">Kabut Asap</option>
                                <option value="Banjir">Banjir</option>
                                <option value="Gempa Bumi">Gempa Bumi</option>
                                <option value="Gangguan Operasional">Gangguan Operasional</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-ulin-espresso dark:text-ulin-espresso">Tingkat Siaga *</label>
                            <select name="severity_level" required class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2.5 text-sm text-ulin-espresso focus:border-ulin-amber focus:outline-none dark:border-white/15 dark:bg-ulin-sand dark:text-ulin-espresso">
                                <option value="CRITICAL">CRITICAL (Darurat Penuh)</option>
                                <option value="HIGH" selected>HIGH (Siaga Tinggi)</option>
                                <option value="MEDIUM">MEDIUM (Waspada)</option>
                                <option value="LOW">LOW (Pemantauan)</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-ulin-espresso dark:text-ulin-espresso">Status Awal *</label>
                        <select name="status" required class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2.5 text-sm text-ulin-espresso focus:border-ulin-amber focus:outline-none dark:border-white/15 dark:bg-ulin-sand dark:text-ulin-espresso">
                            <option value="ACTIVE" selected>ACTIVE (Terima Pengajuan Layanan)</option>
                            <option value="MONITORING">MONITORING (Pemantauan)</option>
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-ulin-espresso dark:text-ulin-espresso">Deskripsi & Arahan Posko *</label>
                        <textarea name="description" rows="3" required placeholder="Instruksi penanganan, area terdampak, dan panduan layanan..."
                                  class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3.5 py-2.5 text-sm text-ulin-espresso focus:border-ulin-amber focus:outline-none dark:border-white/15 dark:bg-ulin-sand dark:text-ulin-espresso"></textarea>
                    </div>

                    <label class="flex items-center gap-2.5 text-xs text-ulin-espresso dark:text-ulin-espresso/85">
                        <input type="checkbox" name="broadcast" value="1" checked class="h-4 w-4 rounded border-ulin-border text-ulin-amber focus:ring-ulin-amber">
                        Kirim notifikasi broadcast ke seluruh pengguna saat insiden diaktifkan
                    </label>

                    <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-ulin-amber px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-ulin-amber-hover">
                        <i class="fa-solid fa-bullhorn"></i>
                        Aktifkan Event Insiden
                    </button>
                </form>
            </div>
        </div>

        {{-- Daftar Insiden --}}
        <div class="xl:col-span-7 space-y-4">
            <div class="flex items-center justify-between gap-3">
                <div class="relative flex-1">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-xs text-ulin-muted"></i>
                    <input type="text" data-ulin-search="insiden-list" placeholder="Cari judul, jenis darurat, atau status insiden..."
                           class="w-full rounded-xl border border-ulin-border bg-ulin-card pl-8 pr-3 py-2 text-xs text-ulin-espresso focus:border-ulin-amber focus:outline-none">
                </div>
            </div>

            <div class="space-y-4" data-ulin-list="insiden-list" data-per-page="4">
            @foreach ($incidents as $incident)
                @php
                    $badgeClass = match ($incident->status) {
                        'ACTIVE' => 'bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300',
                        'MONITORING' => 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300',
                        default => 'bg-slate-100 text-slate-700 dark:bg-ulin-card/10 dark:text-slate-300',
                    };
                @endphp
                <div data-ulin-item class="rounded-2xl border border-ulin-border bg-ulin-card p-5 shadow-sm dark:border-white/10 dark:bg-ulin-sand/60 space-y-3">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $badgeClass }}">{{ $incident->status }}</span>
                                <span class="rounded-full bg-ulin-cream px-2.5 py-0.5 text-[11px] font-semibold text-ulin-espresso dark:bg-ulin-card/10 dark:text-ulin-espresso">{{ $incident->type }}</span>
                                <span class="rounded-full bg-ulin-amber/15 px-2.5 py-0.5 text-[11px] font-semibold text-ulin-amber">Siaga: {{ $incident->severity_level }}</span>
                            </div>
                            <h3 class="text-base font-bold text-ulin-espresso dark:text-ulin-espresso">{{ $incident->title }}</h3>
                            <p class="text-xs leading-relaxed text-ulin-muted dark:text-ulin-espresso/75">{{ $incident->description }}</p>
                            <div class="flex flex-wrap gap-4 pt-1 text-[11px] text-ulin-muted dark:text-ulin-espresso/60">
                                <span><i class="fa-regular fa-clock mr-1"></i> Mulai: {{ $incident->started_at?->format('d M Y H:i') ?? '-' }}</span>
                                <span><i class="fa-solid fa-ticket mr-1"></i> {{ $incident->tickets_count }} Tiket Terkait</span>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('panel.insiden.status', $incident->id) }}" class="flex shrink-0 flex-wrap items-center gap-2">
                            @csrf
                            <select name="status" class="rounded-lg border border-ulin-border bg-ulin-cream px-2.5 py-1.5 text-xs font-medium text-ulin-espresso dark:border-white/15 dark:bg-ulin-sand dark:text-ulin-espresso">
                                <option value="ACTIVE" @selected($incident->status === 'ACTIVE')>ACTIVE</option>
                                <option value="MONITORING" @selected($incident->status === 'MONITORING')>MONITORING</option>
                                <option value="CLOSED" @selected($incident->status === 'CLOSED')>CLOSED</option>
                            </select>
                            <button type="submit" class="rounded-lg bg-ulin-espresso px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-ulin-amber-hover dark:bg-ulin-amber dark:hover:bg-ulin-amber-hover">
                                Perbarui
                            </button>
                        </form>
                    </div>

                    @if ($isPimpinan ?? \App\Support\UlinAuthService::isPimpinan())
                        <details class="border-t border-ulin-border/60 pt-2 text-xs">
                            <summary class="cursor-pointer font-semibold text-ulin-amber hover:underline">Edit / Hapus Insiden (Pimpinan)</summary>
                            <form method="POST" action="{{ route('panel.insiden.update', $incident->id) }}" class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2">
                                @csrf
                                @method('PUT')
                                <input type="text" name="title" value="{{ $incident->title }}" required class="rounded-lg border border-ulin-border bg-ulin-cream px-2.5 py-1.5 text-xs text-ulin-espresso sm:col-span-2">
                                <input type="text" name="type" value="{{ $incident->type }}" required class="rounded-lg border border-ulin-border bg-ulin-cream px-2.5 py-1.5 text-xs text-ulin-espresso">
                                <select name="severity_level" class="rounded-lg border border-ulin-border bg-ulin-cream px-2.5 py-1.5 text-xs text-ulin-espresso">
                                    @foreach (['CRITICAL', 'HIGH', 'MEDIUM', 'LOW'] as $sev)
                                        <option value="{{ $sev }}" @selected($incident->severity_level === $sev)>{{ $sev }}</option>
                                    @endforeach
                                </select>
                                <input type="hidden" name="status" value="{{ $incident->status }}">
                                <textarea name="description" rows="2" required class="rounded-lg border border-ulin-border bg-ulin-cream px-2.5 py-1.5 text-xs text-ulin-espresso sm:col-span-2">{{ $incident->description }}</textarea>
                                <div class="sm:col-span-2 flex items-center gap-2">
                                    <button type="submit" class="rounded-lg bg-ulin-amber px-3 py-1.5 text-xs font-semibold text-white cursor-pointer">Simpan Perubahan</button>
                                </div>
                            </form>
                            <form method="POST" action="{{ route('panel.insiden.destroy', $incident->id) }}" class="mt-2" onsubmit="return confirm('Hapus insiden ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-lg border border-rose-300 px-3 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-50 cursor-pointer">Hapus Insiden</button>
                            </form>
                        </details>
                    @endif
                </div>
            @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
