@extends('layouts.panel')

@section('title', 'Dashboard · ULin')
@section('header_kicker', match($canonicalRole) {
    'requester' => 'LAYANAN PEMOHON',
    'dispatcher' => 'POSKO VERIFIKASI & TRIASE',
    'approver_l1' => 'KENDALI UNIT KERJA',
    'approver_l2' => 'EXECUTIVE INCIDENT COMMAND CENTER',
    'executor' => 'RUANG KERJA PETUGAS LAPANGAN',
    default => 'ADMINISTRASI SISTEM ULIN',
})
@section('header_title', match($canonicalRole) {
    'requester' => 'Selamat Datang, ' . $user['name'],
    'dispatcher' => 'Pusat Verifikasi & Triase Posko',
    'approver_l1' => 'Antrean & Kapasitas ' . ($user['unit'] ?? 'Unit'),
    'approver_l2' => 'Pusat Kendali Insiden Eksekutif',
    'executor' => 'Papan Tugas Lapangan',
    default => 'Pusat Tata Kelola & Konfigurasi Sistem',
})
@section('header_subtitle', match($canonicalRole) {
    'requester' => 'Ajukan kebutuhan layanan darurat dan pantau progres permohonan Anda secara transparan.',
    'dispatcher' => 'Verifikasi laporan kejadian baru, cegah duplikasi insiden, dan teruskan permohonan ke unit terkait.',
    'approver_l1' => 'Tinjau kelayakan layanan, kapasitas petugas, dan persetujuan tingkat pertama unit Anda.',
    'approver_l2' => 'Pantau kondisi lintas unit, tren respons, kepatuhan batas waktu layanan, dan eskalasi darurat organisasi.',
    'executor' => 'Ambil tugas unit yang tersedia, laporkan progres, dan unggah bukti penyelesaian.',
    default => 'Kelola pengguna, unit organisasi, hak akses, alur persetujuan, batas waktu layanan, dan penjadwal sistem.',
})

@section('content')
<div class="space-y-5">
    {{-- ============================================================
         1. DASHBOARD PEMOHON
         ============================================================ --}}
    @if ($canonicalRole === 'requester')
        <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
            <a href="{{ route('panel.pengajuan') }}"
               class="flex items-center justify-between gap-4 rounded-2xl bg-ulin-amber p-5 text-[#FAF6F0] shadow-xs hover:bg-ulin-amber-hover transition-colors">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider opacity-85">Aksi Cepat</p>
                    <p class="mt-1 text-lg font-bold">+ Ajukan Permohonan</p>
                    <p class="mt-0.5 text-xs opacity-90">Pilih insiden aktif atau laporkan kejadian baru.</p>
                </div>
                <span class="w-11 h-11 rounded-xl bg-white/15 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-file-circle-plus text-lg"></i>
                </span>
            </a>

            <a href="{{ route('panel.pelacakan') }}"
               class="flex items-center justify-between gap-4 rounded-2xl border border-ulin-border bg-ulin-card p-5 text-ulin-espresso shadow-xs hover:border-ulin-amber transition-colors">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-ulin-amber">Transparansi</p>
                    <p class="mt-1 text-lg font-bold">Lacak Permohonan Saya</p>
                    <p class="mt-0.5 text-xs text-ulin-muted">Pantau tahapan, bukti hasil, dan konfirmasi selesai.</p>
                </div>
                <span class="w-11 h-11 rounded-xl bg-ulin-sand flex items-center justify-center shrink-0 text-ulin-espresso">
                    <i class="fa-solid fa-magnifying-glass-chart text-lg"></i>
                </span>
            </a>
        </div>

        <div class="grid grid-cols-2 gap-3 sm:grid-cols-5">
            <div class="rounded-xl border border-ulin-border bg-ulin-card p-4">
                <p class="text-[11px] font-bold uppercase tracking-wider text-ulin-muted">Menunggu Verifikasi</p>
                <p class="mt-1 text-2xl font-bold tabular-nums text-ulin-espresso">{{ $roleData['waiting_verification'] }}</p>
            </div>
            <div class="rounded-xl border border-ulin-border bg-ulin-card p-4">
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#B54708]">Butuh Revisi</p>
                <p class="mt-1 text-2xl font-bold tabular-nums text-[#B54708]">{{ $roleData['needs_revision'] }}</p>
            </div>
            <div class="rounded-xl border border-ulin-border bg-ulin-card p-4">
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#175CD3]">Sedang Diproses</p>
                <p class="mt-1 text-2xl font-bold tabular-nums text-[#175CD3]">{{ $roleData['in_process'] }}</p>
            </div>
            <div class="rounded-xl border border-ulin-border bg-ulin-card p-4">
                <p class="text-[11px] font-bold uppercase tracking-wider text-ulin-amber">Menunggu Konfirmasi Saya</p>
                <p class="mt-1 text-2xl font-bold tabular-nums text-ulin-amber">{{ $roleData['waiting_confirm'] }}</p>
            </div>
            <div class="rounded-xl border border-ulin-border bg-ulin-card p-4 col-span-2 sm:col-span-1">
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#067647]">Permohonan Selesai</p>
                <p class="mt-1 text-2xl font-bold tabular-nums text-[#067647]">{{ $roleData['completed'] }}</p>
            </div>
        </div>

        {{-- Pengumuman Insiden Aktif --}}
        <div class="rounded-2xl border border-ulin-border bg-ulin-card p-5 space-y-3">
            <h2 class="text-xs font-bold uppercase tracking-wider text-ulin-espresso flex items-center gap-2">
                <i class="fa-solid fa-bullhorn text-ulin-amber"></i> Pengumuman Insiden Aktif
            </h2>
            <div class="space-y-3" data-ulin-list="dashboard-active-incidents" data-per-page="4">
                @forelse ($activeIncidents as $inc)
                    <div data-ulin-item class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 rounded-xl border border-ulin-border bg-ulin-cream/70 p-4">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <span class="rounded-md px-2 py-0.5 text-[10px] font-bold {{ \App\Support\UlinPrdService::urgencyBadgeClass($inc->severity_level) }}">{{ \App\Support\UlinPrdService::humanUrgency($inc->severity_level) }}</span>
                            <span class="text-xs font-semibold text-ulin-muted">{{ $inc->type }}</span>
                        </div>
                        <p class="text-sm font-bold text-ulin-espresso">{{ $inc->title }}</p>
                        <p class="text-xs text-ulin-muted">{{ $inc->description }}</p>
                    </div>
                    <a href="{{ route('panel.pengajuan') }}" class="shrink-0 inline-flex items-center gap-1.5 rounded-xl bg-ulin-amber px-4 py-2 text-xs font-semibold text-[#FAF6F0] hover:bg-ulin-amber-hover">
                        Ajukan Layanan <i class="fa-solid fa-arrow-right"></i>
                    </a>
                </div>
            @empty
                <p class="text-xs text-ulin-muted">Belum ada insiden darurat aktif saat ini.</p>
            @endforelse
            </div>
        </div>

        {{-- Linimasa Permohonan Terbaru Saya --}}
        <div class="rounded-2xl border border-ulin-border bg-ulin-card p-5 space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-xs font-bold uppercase tracking-wider text-ulin-espresso">Permohonan Terbaru Saya</h2>
                <a href="{{ route('panel.pelacakan') }}" class="text-xs font-semibold text-ulin-amber hover:underline">Lihat Semua →</a>
            </div>
            <div class="space-y-3" data-ulin-list="dashboard-recent-tickets" data-per-page="4">
            @forelse ($roleData['recent_tickets'] as $t)
                <div data-ulin-item class="rounded-xl border border-ulin-border bg-ulin-cream/50 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono text-xs font-bold text-ulin-amber">{{ $t->ticket_code }}</span>
                            <span class="rounded-md px-2 py-0.5 text-[10px] font-bold {{ \App\Support\UlinPrdService::statusBadgeClass($t->status, (bool) $t->needs_revision) }}">
                                {{ \App\Support\UlinPrdService::humanStatus($t->status, (int) $t->approval_step, (bool) $t->needs_revision, $t->sub_status) }}
                            </span>
                        </div>
                        <p class="text-sm font-bold text-ulin-espresso">{{ $t->title }}</p>
                        <p class="text-xs text-ulin-muted">Unit: {{ $t->assignedUnit?->name ?? '-' }} · Terakhir diperbarui {{ $t->updated_at?->diffForHumans() }}</p>
                    </div>
                    <a href="{{ route('panel.pelacakan.detail', $t->ticket_code) }}" class="shrink-0 inline-flex items-center gap-1.5 rounded-xl border border-ulin-border bg-ulin-card px-3.5 py-2 text-xs font-semibold text-ulin-espresso hover:border-ulin-amber">
                        Lihat Detail <i class="fa-solid fa-arrow-right"></i>
                    </a>
                </div>
            @empty
                <p class="text-xs text-ulin-muted py-4 text-center">Belum ada data permohonan Anda.</p>
            @endforelse
            </div>
        </div>
    @else
        {{-- ============================================================
             OPERATIONAL & EXECUTIVE DASHBOARDS
             ============================================================ --}}
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-ulin-border bg-ulin-card p-3.5 shadow-2xs">
            <form method="GET" action="{{ route('panel.dashboard') }}" class="flex flex-wrap items-center gap-2">
                <label class="text-xs font-semibold text-ulin-muted"><i class="fa-solid fa-layer-group mr-1"></i>Insiden:</label>
                <select name="incident_id" onchange="this.form.submit()"
                        class="rounded-lg border border-ulin-border bg-ulin-cream/80 px-3 py-1.5 text-xs font-semibold text-ulin-espresso">
                    <option value="">Semua Insiden</option>
                    @foreach ($incidents as $inc)
                        <option value="{{ $inc->id }}"
                                data-bento-title="{{ $inc->title }}"
                                data-bento-label="{{ \App\Support\UlinPrdService::incidentStatusLabel($inc->status) }}"
                                data-bento-class="{{ \App\Support\UlinPrdService::incidentStatusBadgeClass($inc->status) }}"
                                @selected((string) $selectedIncidentId === (string) $inc->id)>
                            {{ $inc->title }} ({{ \App\Support\UlinPrdService::incidentStatusLabel($inc->status) }})
                        </option>
                    @endforeach
                </select>
            </form>

            <a href="{{ route('panel.dashboard.export', ['incident_id' => $selectedIncidentId]) }}"
               class="inline-flex items-center gap-2 rounded-lg bg-ulin-amber px-3.5 py-2 text-xs font-semibold text-[#FAF6F0] hover:bg-ulin-amber-hover transition-colors">
                <i class="fa-solid fa-file-csv"></i> Ekspor Laporan Tabel
            </a>
        </div>

        {{-- Role-Specific KPI Strip --}}
        @if ($canonicalRole === 'dispatcher')
            <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 xl:grid-cols-4">
                <a href="{{ route('panel.verifikasi-triase', ['tab' => 'laporan']) }}" class="rounded-xl border border-ulin-border bg-ulin-card p-4 hover:border-ulin-amber transition-colors">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#B54708]">Laporan Belum Diverifikasi</p>
                    <p class="mt-1.5 text-2xl font-bold tabular-nums text-[#B54708]">{{ $roleData['pending_reports'] }}</p>
                    <p class="mt-0.5 text-[11px] text-ulin-muted">{{ $roleData['needs_info_reports'] }} butuh info tambahan</p>
                </a>
                <a href="{{ route('panel.verifikasi-triase') }}" class="rounded-xl border border-ulin-border bg-ulin-card p-4 hover:border-ulin-amber transition-colors">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#175CD3]">Antrean Triase</p>
                    <p class="mt-1.5 text-2xl font-bold tabular-nums text-[#175CD3]">{{ $roleData['triage_queue'] }}</p>
                    <p class="mt-0.5 text-[11px] text-ulin-muted">{{ $roleData['reassignment_requests'] }} permintaan pengalihan</p>
                </a>
                <div class="rounded-xl border border-ulin-border bg-ulin-card p-4">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-ulin-muted">Insiden Aktif</p>
                    <p class="mt-1.5 text-2xl font-bold tabular-nums text-ulin-espresso">{{ $roleData['active_incidents'] }}</p>
                    <p class="mt-0.5 text-[11px] text-ulin-muted">Terverifikasi oleh Posko</p>
                </div>
                <div class="rounded-xl border border-ulin-border bg-ulin-card p-4">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#B42318]">Kritis &amp; Eskalasi</p>
                    <p class="mt-1.5 text-2xl font-bold tabular-nums text-[#B42318]">{{ $criticalActive }}</p>
                    <p class="mt-0.5 text-[11px] text-ulin-muted">{{ $roleData['escalated_count'] }} eskalasi darurat</p>
                </div>
            </div>
        @elseif ($canonicalRole === 'approver_l1')
            <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 xl:grid-cols-4">
                <a href="{{ route('panel.persetujuan') }}" class="rounded-xl border border-ulin-border bg-ulin-card p-4 hover:border-ulin-amber transition-colors">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-ulin-amber">Menunggu Persetujuan Saya</p>
                    <p class="mt-1.5 text-2xl font-bold tabular-nums text-ulin-amber">{{ $roleData['waiting_my_approval'] }}</p>
                    <p class="mt-0.5 text-[11px] text-ulin-muted">Persetujuan Tahap 1 Unit</p>
                </a>
                <div class="rounded-xl border border-ulin-border bg-ulin-card p-4">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#175CD3]">Antrean Pelaksanaan Unit</p>
                    <p class="mt-1.5 text-2xl font-bold tabular-nums text-[#175CD3]">{{ $roleData['unit_queue'] }}</p>
                    <p class="mt-0.5 text-[11px] text-ulin-muted">Siap &amp; sedang dikerjakan</p>
                </div>
                <div class="rounded-xl border border-ulin-border bg-ulin-card p-4">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#B42318]">Hambatan Pekerjaan</p>
                    <p class="mt-1.5 text-2xl font-bold tabular-nums text-[#B42318]">{{ $roleData['blocked_count'] }}</p>
                    <p class="mt-0.5 text-[11px] text-ulin-muted">Dilaporkan petugas unit</p>
                </div>
                <div class="rounded-xl border border-ulin-border bg-ulin-card p-4">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#067647]">Kepatuhan Batas Waktu Layanan Unit</p>
                    <p class="mt-1.5 text-2xl font-bold tabular-nums text-[#067647]">{{ $slaComplianceRate !== null ? $slaComplianceRate.'%' : 'Belum ada data' }}</p>
                    <p class="mt-0.5 text-[11px] text-ulin-muted">{{ $roleData['active_executors'] }} petugas aktif di unit</p>
                </div>
            </div>
        @elseif ($canonicalRole === 'executor')
            <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 xl:grid-cols-4">
                <a href="{{ route('panel.tindak-lanjut') }}" class="rounded-xl border border-ulin-border bg-ulin-card p-4 hover:border-ulin-amber transition-colors">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-ulin-amber">Tugas Saya Berjalan</p>
                    <p class="mt-1.5 text-2xl font-bold tabular-nums text-ulin-amber">{{ $roleData['my_tasks'] }}</p>
                    <p class="mt-0.5 text-[11px] text-ulin-muted">Sedang Anda kerjakan</p>
                </a>
                <a href="{{ route('panel.tindak-lanjut') }}" class="rounded-xl border border-ulin-border bg-ulin-card p-4 hover:border-ulin-amber transition-colors">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#175CD3]">Tugas Tersedia di Unit</p>
                    <p class="mt-1.5 text-2xl font-bold tabular-nums text-[#175CD3]">{{ $roleData['available_tasks'] }}</p>
                    <p class="mt-0.5 text-[11px] text-ulin-muted">Siap diambil &amp; diklaim</p>
                </a>
                <div class="rounded-xl border border-ulin-border bg-ulin-card p-4">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#B42318]">Tugas Mendesak</p>
                    <p class="mt-1.5 text-2xl font-bold tabular-nums text-[#B42318]">{{ $roleData['urgent_tasks'] }}</p>
                    <p class="mt-0.5 text-[11px] text-ulin-muted">Prioritas Kritis &amp; Tinggi</p>
                </div>
                <div class="rounded-xl border border-ulin-border bg-ulin-card p-4">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#B54708]">Permintaan Perbaikan</p>
                    <p class="mt-1.5 text-2xl font-bold tabular-nums text-[#B54708]">{{ $roleData['returned_for_fix'] }}</p>
                    <p class="mt-0.5 text-[11px] text-ulin-muted">Sanggahan hasil oleh pemohon</p>
                </div>
            </div>
        @elseif ($canonicalRole === 'super_admin')
            <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 xl:grid-cols-5">
                <a href="{{ route('panel.users') }}" class="rounded-xl border border-ulin-border bg-ulin-card p-4 hover:border-ulin-amber">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-ulin-muted">Pengguna Aktif</p>
                    <p class="mt-1.5 text-2xl font-bold tabular-nums text-ulin-espresso">{{ $roleData['active_users'] }}</p>
                </a>
                <a href="{{ route('panel.pengaturan', ['tab' => 'kategori']) }}" class="rounded-xl border border-ulin-border bg-ulin-card p-4 hover:border-ulin-amber">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-ulin-muted">Unit Organisasi</p>
                    <p class="mt-1.5 text-2xl font-bold tabular-nums text-ulin-espresso">{{ $roleData['active_units'] }}</p>
                </a>
                <a href="{{ route('panel.pengaturan', ['tab' => 'kategori']) }}" class="rounded-xl border border-ulin-border bg-ulin-card p-4 hover:border-ulin-amber">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-ulin-muted">Kategori Layanan</p>
                    <p class="mt-1.5 text-2xl font-bold tabular-nums text-ulin-espresso">{{ $roleData['service_categories'] }}</p>
                </a>
                <a href="{{ route('panel.pengaturan', ['tab' => 'operasional']) }}" class="rounded-xl border border-ulin-border bg-ulin-card p-4 hover:border-ulin-amber">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-ulin-amber">Alur Persetujuan &amp; Batas Waktu Layanan</p>
                    <p class="mt-1.5 text-2xl font-bold tabular-nums text-ulin-amber">{{ $roleData['approval_rules'] }}</p>
                </a>
                <a href="{{ route('panel.pengaturan', ['tab' => 'operasional']) }}" class="rounded-xl border border-ulin-border bg-ulin-card p-4 hover:border-ulin-amber transition-colors">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#067647] dark:text-emerald-300">Otomasi Batas Waktu Layanan</p>
                    <p class="mt-1.5 text-sm font-bold text-[#067647] dark:text-emerald-300">{{ $roleData['scheduler_command'] }}</p>
                    <p class="mt-0.5 text-[11px] text-ulin-muted">Pemantauan eskalasi darurat &amp; penutupan otomatis</p>
                </a>
            </div>
        @else
            {{-- Executive Incident Command Center (Pimpinan) --}}
            <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 xl:grid-cols-4">
                <div class="rounded-xl border border-ulin-border bg-ulin-card p-4 shadow-2xs">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-ulin-muted">Total Permohonan</p>
                    <p class="mt-1.5 text-2xl font-bold tabular-nums text-ulin-espresso">{{ $total }}</p>
                    <p class="mt-0.5 text-[11px] text-ulin-muted tabular-nums">{{ $inProgressCount }} aktif · {{ $closedTotal }} selesai</p>
                </div>

                <div class="rounded-xl border border-ulin-border bg-ulin-card p-4 shadow-2xs">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#B42318]">Permohonan Kritis Aktif</p>
                    <p class="mt-1.5 text-2xl font-bold tabular-nums text-[#B42318]">{{ $criticalActive }}</p>
                    <p class="mt-0.5 text-[11px] text-ulin-muted">{{ $roleData['escalated'] }} eskalasi darurat</p>
                </div>

                <div class="rounded-xl border border-ulin-border bg-ulin-card p-4 shadow-2xs">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#067647]">Kepatuhan Batas Waktu Layanan</p>
                    <p class="mt-1.5 text-2xl font-bold tabular-nums text-[#067647]">{{ $slaComplianceRate !== null ? $slaComplianceRate.'%' : 'Belum ada data' }}</p>
                    <p class="mt-0.5 text-[11px] text-ulin-muted">{{ $avgResolutionHours !== null ? "Rata-rata selesai {$avgResolutionHours} jam" : 'Belum ada tiket selesai' }}</p>
                </div>

                <div class="rounded-xl border border-ulin-border bg-ulin-card p-4 shadow-2xs">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-ulin-amber">Perlu Keputusan Pimpinan</p>
                    <p class="mt-1.5 text-2xl font-bold tabular-nums text-ulin-amber">{{ $roleData['waiting_l2'] }}</p>
                    <p class="mt-0.5 text-[11px] text-ulin-muted">{{ $roleData['breached'] }} melewati batas waktu layanan</p>
                </div>
            </div>

            {{-- Tren 7 Hari + Rekomendasi Tindakan --}}
            <div class="grid grid-cols-1 gap-5 xl:grid-cols-12">
                <div class="xl:col-span-7 rounded-xl border border-ulin-border bg-ulin-card p-4 shadow-2xs space-y-3">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-ulin-espresso flex items-center gap-2">
                        <i class="fa-solid fa-chart-line text-ulin-amber"></i> Tren Masuk &amp; Selesai (7 Hari Terakhir)
                    </h2>
                    @php
                        $maxTrend = max(1, collect($roleData['trend'])->max(fn ($d) => max($d['incoming'], $d['closed'])));
                    @endphp
                    <div class="grid grid-cols-7 gap-2 items-end h-32 pt-2">
                        @foreach ($roleData['trend'] as $day)
                            <div class="flex flex-col items-center gap-1 h-full justify-end">
                                <div class="flex items-end gap-1 h-20 w-full justify-center">
                                    <div title="Masuk: {{ $day['incoming'] }}" class="w-3 rounded-t bg-ulin-amber/85" style="height: {{ max(6, ($day['incoming'] / $maxTrend) * 100) }}%"></div>
                                    <div title="Selesai: {{ $day['closed'] }}" class="w-3 rounded-t bg-[#067647]/85" style="height: {{ max(6, ($day['closed'] / $maxTrend) * 100) }}%"></div>
                                </div>
                                <span class="text-[10px] tabular-nums text-ulin-muted">{{ $day['label'] }}</span>
                            </div>
                        @endforeach
                    </div>
                    <div class="flex items-center gap-4 text-[11px] text-ulin-muted">
                        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-xs bg-ulin-amber"></span> Masuk</span>
                        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-xs bg-[#067647]"></span> Ditutup Selesai</span>
                    </div>
                </div>

                <div class="xl:col-span-5 rounded-xl border border-ulin-border bg-ulin-card p-4 shadow-2xs space-y-3">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-ulin-espresso flex items-center gap-2">
                        <i class="fa-solid fa-compass text-ulin-amber"></i> Rekomendasi Tindakan Aktual
                    </h2>
                    @if (! empty($roleData['recommendations']))
                        <ul class="space-y-2 text-xs" data-ulin-list="dashboard-recommendations" data-per-page="4">
                            @foreach ($roleData['recommendations'] as $rec)
                                <li data-ulin-item class="rounded-lg border border-ulin-border bg-ulin-cream/70 px-3 py-2 text-ulin-espresso flex items-start gap-2">
                                    <i class="fa-solid fa-circle-info text-ulin-amber mt-0.5 shrink-0"></i>
                                    <span>{{ $rec }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="text-xs text-ulin-muted">Seluruh unit beroperasi normal tanpa eskalasi tertunda.</p>
                    @endif
                </div>
            </div>
        @endif

        {{-- Separated Outcome Breakdown (Selesai / Konfirmasi / Auto-close / Ditolak / Reopen) --}}
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5 text-xs">
            <div class="rounded-xl border border-ulin-border bg-ulin-card px-3.5 py-2.5">
                <p class="text-[10px] font-bold uppercase text-ulin-muted">Total Permohonan</p>
                <p class="mt-0.5 text-lg font-bold tabular-nums text-ulin-espresso">{{ $total }}</p>
            </div>
            <div class="rounded-xl border border-ulin-border bg-ulin-card px-3.5 py-2.5">
                <p class="text-[10px] font-bold uppercase text-ulin-muted">Menunggu Konfirmasi</p>
                <p class="mt-0.5 text-lg font-bold tabular-nums text-[#175CD3]">{{ $resolvedWaitingConfirm }}</p>
            </div>
            <div class="rounded-xl border border-ulin-border bg-ulin-card px-3.5 py-2.5">
                <p class="text-[10px] font-bold uppercase text-ulin-muted">Ditutup Pemohon</p>
                <p class="mt-0.5 text-lg font-bold tabular-nums text-[#067647]">{{ $closedUserConfirmed }}</p>
            </div>
            <div class="rounded-xl border border-ulin-border bg-ulin-card px-3.5 py-2.5">
                <p class="text-[10px] font-bold uppercase text-ulin-muted">Ditutup Otomatis</p>
                <p class="mt-0.5 text-lg font-bold tabular-nums text-ulin-espresso">{{ $closedAuto }}</p>
            </div>
            <div class="rounded-xl border border-ulin-border bg-ulin-card px-3.5 py-2.5">
                <p class="text-[10px] font-bold uppercase text-ulin-muted">Ditolak</p>
                <p class="mt-0.5 text-lg font-bold tabular-nums text-[#B42318]">{{ $rejectedCount }}</p>
            </div>
            <div class="rounded-xl border border-ulin-border bg-ulin-card px-3.5 py-2.5">
                <p class="text-[10px] font-bold uppercase text-ulin-muted">Pernah Disanggah</p>
                <p class="mt-0.5 text-lg font-bold tabular-nums text-[#B54708]">{{ $reopenedTotal }}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 xl:grid-cols-12">
            {{-- Unit Workload --}}
            <div class="xl:col-span-4 rounded-xl border border-ulin-border bg-ulin-card p-4 shadow-2xs">
                <h2 class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-ulin-espresso">
                    <i class="fa-solid fa-building-shield text-[#175CD3]"></i> Beban &amp; Hambatan Unit
                </h2>
                <div class="mt-3 divide-y divide-ulin-border/70" data-ulin-list="dashboard-unit-workload" data-per-page="4">
                    @foreach ($unitWorkload as $uw)
                        <div data-ulin-item class="py-2.5 flex items-center justify-between text-xs">
                            <div>
                                <p class="font-semibold text-ulin-espresso">{{ $uw['name'] }}</p>
                                @if ($uw['breached'] > 0)
                                    <p class="text-[11px] font-semibold text-[#B42318]">{{ $uw['breached'] }} melewati batas waktu layanan</p>
                                @endif
                                @if ($uw['blocked'] > 0)
                                    <p class="text-[11px] font-semibold text-[#B54708]">{{ $uw['blocked'] }} mengalami kendala</p>
                                @endif
                            </div>
                            <span class="rounded bg-ulin-sand/70 px-2 py-0.5 font-mono text-[11px] font-bold tabular-nums text-ulin-espresso">
                                {{ $uw['active'] }}/{{ $uw['total'] }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Priority Table Preview --}}
            <div class="xl:col-span-8 rounded-xl border border-ulin-border bg-ulin-card p-4 shadow-2xs">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between mb-3">
                    <h2 class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-ulin-espresso">
                        <i class="fa-solid fa-bolt text-ulin-amber"></i> Antrean Prioritas Teratas
                    </h2>
                    <div class="flex items-center gap-2">
                        <div class="relative">
                            <i class="fa-solid fa-magnifying-glass absolute left-2.5 top-1/2 -translate-y-1/2 text-[10px] text-ulin-muted"></i>
                            <input type="text" data-ulin-search="dashboard-pq" placeholder="Cari antrean..."
                                   class="w-40 sm:w-48 rounded-lg border border-ulin-border bg-ulin-cream/80 pl-7 pr-2.5 py-1 text-xs text-ulin-espresso focus:border-ulin-amber focus:outline-none">
                        </div>
                        <a href="{{ route('panel.pelacakan') }}" class="text-xs font-semibold text-ulin-amber hover:underline whitespace-nowrap">Lihat Semua</a>
                    </div>
                </div>
                <div class="w-full overflow-x-auto pb-2">
                    <table class="w-full divide-y divide-ulin-border text-left text-xs">
                        <thead class="bg-ulin-cream/80 text-[10px] font-bold uppercase tracking-wider text-ulin-muted">
                            <tr>
                                <th class="px-3 py-2.5 whitespace-nowrap">Kode</th>
                                <th class="px-3 py-2.5">Permohonan</th>
                                <th class="px-3 py-2.5 whitespace-nowrap">Urgensi</th>
                                <th class="px-3 py-2.5">Unit</th>
                                <th class="px-3 py-2.5">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-ulin-border/70" data-ulin-list="dashboard-pq" data-per-page="4">
                            @forelse ($priorityQueue as $pq)
                                <tr data-ulin-item onclick="window.openUlinDrawer('{{ $pq->ticket_code }}')" class="cursor-pointer transition-colors hover:bg-ulin-sand/50">
                                    <td class="px-3 py-3 font-mono font-bold tabular-nums text-ulin-espresso whitespace-nowrap">{{ $pq->ticket_code }}</td>
                                    <td class="px-3 py-3 font-medium text-ulin-espresso min-w-[180px]">{{ $pq->title }}</td>
                                    <td class="px-3 py-3 whitespace-nowrap">
                                        <div class="flex flex-wrap items-center gap-1">
                                            <span class="inline-flex items-center rounded px-2 py-0.5 text-[10px] font-bold whitespace-nowrap {{ \App\Support\UlinPrdService::urgencyBadgeClass($pq->urgency_level) }}">
                                                {{ \App\Support\UlinPrdService::humanUrgency($pq->urgency_level) }}
                                            </span>
                                            @include('panel.partials.consideration-badge', [
                                                'needsConsideration' => $pq->needs_consideration,
                                                'aiReviewStatus' => $pq->ai_review_status,
                                                'aiReviewNote' => $pq->ai_review_note,
                                                'workflowStatus' => $pq->status,
                                                'entityType' => 'ticket',
                                                'entityCode' => $pq->ticket_code,
                                            ])
                                        </div>
                                    </td>
                                    <td class="px-3 py-3 text-ulin-muted">{{ $pq->assignedUnit?->name ?? '-' }}</td>
                                    <td class="px-3 py-3">
                                        <span class="inline-flex items-center rounded-md px-2.5 py-0.5 text-[11px] font-semibold {{ \App\Support\UlinPrdService::statusBadgeClass($pq->status, (bool) $pq->needs_revision) }}">
                                            {{ \App\Support\UlinPrdService::humanStatus($pq->status, (int) $pq->approval_step, (bool) $pq->needs_revision, $pq->sub_status) }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-3 py-6 text-center text-ulin-muted">Belum ada data antrean prioritas.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
