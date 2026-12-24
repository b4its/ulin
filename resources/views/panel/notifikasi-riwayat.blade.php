@extends('layouts.panel')

@section('title', 'Riwayat Notifikasi · ULin')
@section('header_kicker', 'PUSAT PEMBERITAHUAN PRIBADI')
@section('header_title', 'Riwayat Notifikasi Anda')
@section('header_subtitle', 'Daftar pemberitahuan pribadi, unit kerja, dan siaran insiden dengan status baca dan tautan langsung.')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-ulin-border bg-ulin-card p-4">
        <form method="GET" action="{{ route('panel.notifikasi.riwayat') }}" class="flex flex-wrap items-center gap-2 text-xs">
            <select name="kategori" onchange="this.form.submit()" class="rounded-lg border border-ulin-border bg-ulin-cream px-3 py-2 font-semibold">
                <option value="ALL" @selected($selectedCategory === 'ALL')>Semua Kategori</option>
                <option value="STATUS_CHANGED" @selected($selectedCategory === 'STATUS_CHANGED')>Perubahan Status</option>
                <option value="APPROVAL_QUEUE" @selected($selectedCategory === 'APPROVAL_QUEUE')>Antrean Persetujuan</option>
                <option value="EXECUTOR_QUEUE" @selected($selectedCategory === 'EXECUTOR_QUEUE')>Penugasan Petugas</option>
                <option value="SLA_WARNING" @selected($selectedCategory === 'SLA_WARNING')>Peringatan Batas Waktu Layanan</option>
                <option value="ESCALATED" @selected($selectedCategory === 'ESCALATED')>Eskalasi Darurat</option>
                <option value="INCIDENT_BROADCAST" @selected($selectedCategory === 'INCIDENT_BROADCAST')>Siaran Insiden</option>
            </select>
            <select name="status" onchange="this.form.submit()" class="rounded-lg border border-ulin-border bg-ulin-cream px-3 py-2 font-semibold">
                <option value="all" @selected($selectedReadState === 'all')>Semua ({{ $unreadCount }} belum dibaca)</option>
                <option value="unread" @selected($selectedReadState === 'unread')>Belum Dibaca</option>
                <option value="read" @selected($selectedReadState === 'read')>Sudah Dibaca</option>
            </select>
        </form>

        <div class="flex items-center gap-2">
            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('panel.notifikasi.read-all') }}">
                    @csrf
                    <button type="submit" class="rounded-xl bg-ulin-amber px-4 py-2 text-xs font-semibold text-white hover:bg-ulin-amber-hover cursor-pointer">
                        <i class="fa-solid fa-check-double mr-1"></i> Tandai Semua Sudah Dibaca
                    </button>
                </form>
            @endif
            @if ($canBroadcast)
                <a href="{{ route('panel.notifikasi') }}" class="rounded-xl border border-ulin-border bg-ulin-sand px-4 py-2 text-xs font-semibold text-ulin-espresso hover:border-ulin-amber">
                    <i class="fa-solid fa-bullhorn mr-1"></i> Buat Siaran
                </a>
            @endif
        </div>
    </div>

    <div class="rounded-2xl border border-ulin-border bg-ulin-card divide-y divide-ulin-border overflow-hidden">
        @forelse ($notifications as $n)
            @php
                $isUnread = $n->read_at === null;
                $targetUrl = $n->action_url ?: ($n->ticket ? route('panel.pelacakan.detail', $n->ticket->ticket_code) : null);
            @endphp
            <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 {{ $isUnread ? 'bg-ulin-amber/5' : '' }}">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        @if ($isUnread)
                            <span class="w-2 h-2 rounded-full bg-ulin-amber shrink-0" title="Belum dibaca"></span>
                        @endif
                        <span class="rounded px-2 py-0.5 text-[10px] font-bold {{ \App\Support\UlinPrdService::urgencyBadgeClass($n->priority ?? 'MEDIUM') }}">{{ \App\Support\UlinPrdService::humanUrgency($n->priority ?? 'MEDIUM') }}</span>
                        <span class="rounded bg-ulin-sand px-2 py-0.5 text-[10px] font-semibold text-ulin-muted">{{ $n->scope ?? 'PERSONAL' }}</span>
                        <span class="text-[11px] tabular-nums text-ulin-muted">
                            {{ $n->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y · H:i') }} WIB ({{ $n->created_at?->diffForHumans() }})
                        </span>
                    </div>
                    <p class="text-sm font-bold text-ulin-espresso">{{ $n->title }}</p>
                    <p class="text-xs text-ulin-muted">{{ $n->message }}</p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    @if ($targetUrl)
                        <a href="{{ $targetUrl }}" class="rounded-lg border border-ulin-border bg-ulin-card px-3 py-1.5 text-xs font-semibold text-ulin-amber hover:border-ulin-amber">
                            Buka Objek →
                        </a>
                    @endif
                    @if ($isUnread)
                        <form method="POST" action="{{ route('panel.notifikasi.read', $n->id) }}">
                            @csrf
                            <button type="submit" class="rounded-lg bg-ulin-espresso dark:bg-ulin-amber px-3 py-1.5 text-xs font-semibold text-[#FAF6F0] hover:bg-ulin-amber dark:hover:bg-ulin-amber-hover cursor-pointer">
                                Tandai Dibaca
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="p-8 text-center text-xs text-ulin-muted">
                Belum ada riwayat notifikasi untuk filter ini.
            </div>
        @endforelse
    </div>

    <div>
        {{ $notifications->links() }}
    </div>
</div>
@endsection
