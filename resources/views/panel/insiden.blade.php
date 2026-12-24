@extends('layouts.panel')

@section('title', 'Manajemen Insiden · ULin')
@section('header_kicker', 'PUSAT KENDALI DARURAT')
@section('header_title', 'Manajemen Event Insiden')
@section('header_subtitle', 'Kelola insiden resmi terverifikasi, penanggung jawab, progres penyelesaian, dan penutupan aman.')

@section('content')
<div class="space-y-6">
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
        {{-- Form Buat Insiden Resmi --}}
        <div class="xl:col-span-5">
            <div class="rounded-2xl border border-ulin-border bg-ulin-card p-5 shadow-2xs sm:p-6">
                <h2 class="flex items-center gap-2 text-base font-bold text-ulin-espresso">
                    <i class="fa-solid fa-triangle-exclamation text-ulin-amber"></i>
                    Buka / Aktifkan Insiden Resmi
                </h2>

                <form method="POST" action="{{ route('panel.insiden.store') }}" class="mt-4 space-y-3.5">
                    @csrf
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-ulin-espresso">Judul Insiden *</label>
                        <input type="text" name="title" required placeholder="Contoh: Kabut Asap Pekat Kampus"
                               class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3.5 py-2.5 text-sm text-ulin-espresso focus:border-ulin-amber focus:outline-none">
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-ulin-espresso">Jenis Darurat *</label>
                            <select name="type" required class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2.5 text-sm text-ulin-espresso">
                                <option value="Kabut Asap">Kabut Asap</option>
                                <option value="Banjir">Banjir</option>
                                <option value="Gempa Bumi">Gempa Bumi</option>
                                <option value="Gangguan Operasional">Gangguan Operasional</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-ulin-espresso">Tingkat Keparahan *</label>
                            <select name="severity_level" required class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2.5 text-sm text-ulin-espresso">
                                <option value="CRITICAL">Kritis (Darurat Penuh)</option>
                                <option value="HIGH" selected>Tinggi (Siaga Tinggi)</option>
                                <option value="MEDIUM">Sedang (Waspada)</option>
                                <option value="LOW">Rendah (Pemantauan)</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-ulin-espresso">Status Awal *</label>
                            <select name="status" required class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2.5 text-sm text-ulin-espresso">
                                <option value="ACTIVE" selected>ACTIVE (Aktif)</option>
                                <option value="MONITORING">MONITORING (Pemantauan)</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-ulin-espresso">Wilayah Terdampak</label>
                            <input type="text" name="affected_area" placeholder="Mis. Seluruh Area Kampus"
                                   class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2.5 text-sm text-ulin-espresso">
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-ulin-espresso">Penanggung Jawab Insiden</label>
                        <select name="pic_user_id" class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2.5 text-sm text-ulin-espresso">
                            <option value="">Otomatis (Pembuat Insiden)</option>
                            @foreach ($pics as $pic)
                                <option value="{{ $pic->id }}">{{ $pic->name }} ({{ $pic->unit }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-ulin-espresso">Deskripsi &amp; Arahan Posko *</label>
                        <textarea name="description" rows="3" required placeholder="Instruksi penanganan, area terdampak, dan panduan layanan..."
                                  class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3.5 py-2.5 text-sm text-ulin-espresso"></textarea>
                    </div>

                    <label class="flex items-center gap-2.5 text-xs text-ulin-espresso">
                        <input type="checkbox" name="broadcast" value="1" checked class="h-4 w-4 rounded border-ulin-border text-ulin-amber">
                        Kirim notifikasi broadcast ke seluruh pengguna saat insiden diaktifkan
                    </label>

                    <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-ulin-amber px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-ulin-amber-hover cursor-pointer">
                        <i class="fa-solid fa-bullhorn"></i>
                        Aktifkan Event Insiden
                    </button>
                </form>
            </div>
        </div>

        {{-- Daftar Insiden --}}
        <div class="xl:col-span-7 space-y-4">
            <div class="relative">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-xs text-ulin-muted"></i>
                <input type="text" data-ulin-search="insiden-list" placeholder="Cari kode, judul, jenis darurat, atau status insiden..."
                       class="w-full rounded-xl border border-ulin-border bg-ulin-card pl-8 pr-3 py-2 text-xs text-ulin-espresso focus:border-ulin-amber focus:outline-none">
            </div>

            <div class="space-y-4" data-ulin-list="insiden-list" data-per-page="4">
                @foreach ($incidents as $incident)
                    @php
                        $badgeClass = match ($incident->status) {
                            'ACTIVE' => 'bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300',
                            'MONITORING' => 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300',
                            default => 'bg-slate-100 text-slate-700 dark:bg-ulin-card/10 dark:text-slate-300',
                        };
                        $progressPct = $incident->tickets_count > 0
                            ? (int) round(($incident->closed_tickets_count / $incident->tickets_count) * 100)
                            : 0;
                    @endphp
                    <div data-ulin-item class="rounded-2xl border border-ulin-border bg-ulin-card p-5 shadow-2xs space-y-3">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    @if ($incident->code)
                                        <span class="font-mono text-xs font-bold text-ulin-amber">{{ $incident->code }}</span>
                                    @endif
                                    <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $badgeClass }}">{{ $incident->status }}</span>
                                    <span class="rounded-full bg-ulin-cream px-2.5 py-0.5 text-[11px] font-semibold text-ulin-espresso">{{ $incident->type }}</span>
                                    <span class="rounded-full bg-ulin-amber/15 px-2.5 py-0.5 text-[11px] font-semibold text-ulin-amber">Siaga: {{ $incident->severity_level }}</span>
                                </div>
                                <h3 class="text-base font-bold text-ulin-espresso">{{ $incident->title }}</h3>
                                <p class="text-xs leading-relaxed text-ulin-muted">{{ $incident->description }}</p>
                                <div class="flex flex-wrap gap-3 pt-1 text-[11px] text-ulin-muted">
                                    <span><i class="fa-solid fa-location-dot mr-1"></i> {{ $incident->affected_area ?: 'Area Institusi' }}</span>
                                    <span><i class="fa-solid fa-user-shield mr-1"></i> PJ: {{ $incident->pic?->name ?? ($incident->creator?->name ?? '-') }}</span>
                                    <span><i class="fa-regular fa-clock mr-1"></i> Mulai: {{ $incident->started_at?->format('d M Y H:i') ?? '-' }}</span>
                                </div>
                            </div>

                            <form method="POST" action="{{ route('panel.insiden.status', $incident->id) }}" class="flex shrink-0 flex-wrap items-center gap-2">
                                @csrf
                                <select name="status" class="rounded-lg border border-ulin-border bg-ulin-cream px-2.5 py-1.5 text-xs font-medium text-ulin-espresso">
                                    <option value="ACTIVE" @selected($incident->status === 'ACTIVE')>ACTIVE</option>
                                    <option value="MONITORING" @selected($incident->status === 'MONITORING')>MONITORING</option>
                                </select>
                                <button type="submit" class="rounded-lg bg-ulin-espresso px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-ulin-amber-hover cursor-pointer">
                                    Ubah Status
                                </button>
                            </form>
                        </div>

                        {{-- Incident Operational Progress & Counts --}}
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-2 border-t border-ulin-border/70 text-[11px]">
                            <div class="rounded-lg bg-ulin-cream/70 px-2.5 py-1.5">Total Tiket: <strong class="tabular-nums">{{ $incident->tickets_count }}</strong></div>
                            <div class="rounded-lg bg-ulin-cream/70 px-2.5 py-1.5">Aktif: <strong class="tabular-nums text-[#175CD3]">{{ $incident->active_tickets_count }}</strong></div>
                            <div class="rounded-lg bg-ulin-cream/70 px-2.5 py-1.5">Kritis: <strong class="tabular-nums text-[#B42318]">{{ $incident->critical_tickets_count }}</strong></div>
                            <div class="rounded-lg bg-ulin-cream/70 px-2.5 py-1.5">Progres: <strong class="tabular-nums text-[#067647]">{{ $progressPct }}%</strong></div>
                        </div>

                        @if ($incident->status !== 'CLOSED')
                            <details class="border-t border-ulin-border/60 pt-2 text-xs">
                                <summary class="cursor-pointer font-semibold text-[#B42318] hover:underline">
                                    Tutup Insiden (Pemeriksaan Tiket Aktif)
                                </summary>
                                <form method="POST" action="{{ route('panel.insiden.status', $incident->id) }}" class="mt-2.5 space-y-2.5 rounded-xl border border-ulin-border bg-ulin-cream/70 p-3">
                                    @csrf
                                    <input type="hidden" name="status" value="CLOSED">
                                    @if ($incident->active_tickets_count > 0)
                                        <div class="rounded-lg border border-amber-300 bg-amber-50 p-2.5 text-amber-900">
                                            <p class="font-bold"><i class="fa-solid fa-triangle-exclamation mr-1"></i> Peringatan: Masih terdapat {{ $incident->active_tickets_count }} tiket belum selesai.</p>
                                            <p class="mt-0.5 text-[11px]">Penutupan insiden tidak otomatis menutup atau menghapus permohonan aktif.</p>
                                        </div>
                                        <div>
                                            <label class="mb-1 block font-semibold">Keputusan untuk Tiket yang Masih Aktif *</label>
                                            <select name="open_tickets_decision" required class="w-full rounded-lg border border-ulin-border bg-ulin-card px-2.5 py-1.5 text-xs">
                                                <option value="KEEP_RUNNING">Biarkan tiket aktif tetap berjalan sampai selesai</option>
                                                <option value="TRANSFER_TO_MONITORING">Pertahankan &amp; pantau hingga penutupan layanan</option>
                                            </select>
                                        </div>
                                    @endif
                                    <div>
                                        <label class="mb-1 block font-semibold">Alasan Penutupan Insiden *</label>
                                        <input type="text" name="closing_reason" required placeholder="Contoh: Kondisi udara kembali normal di bawah ambang aman."
                                               class="w-full rounded-lg border border-ulin-border bg-ulin-card px-2.5 py-1.5 text-xs">
                                    </div>
                                    <div>
                                        <label class="mb-1 block font-semibold">Ringkasan Evaluasi Penanganan</label>
                                        <textarea name="evaluation_summary" rows="2" placeholder="Catatan evaluasi respons, kendala, dan rekomendasi..."
                                                  class="w-full rounded-lg border border-ulin-border bg-ulin-card px-2.5 py-1.5 text-xs"></textarea>
                                    </div>
                                    <button type="submit" class="rounded-lg bg-[#B42318] px-3.5 py-1.5 text-xs font-semibold text-white cursor-pointer">
                                        Konfirmasi Tutup Insiden
                                    </button>
                                </form>
                            </details>
                        @elseif ($incident->evaluation_summary)
                            <div class="rounded-lg bg-ulin-cream/70 p-2.5 text-[11px] text-ulin-muted">
                                <strong>Evaluasi Penutupan:</strong> {{ $incident->closing_reason }} — {{ $incident->evaluation_summary }}
                            </div>
                        @endif

                        @if ($isPimpinan ?? \App\Support\UlinAuthService::isAdmin())
                            <details class="border-t border-ulin-border/60 pt-2 text-xs">
                                <summary class="cursor-pointer font-semibold text-ulin-amber hover:underline">Kelola Data Insiden (Admin Sistem)</summary>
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
