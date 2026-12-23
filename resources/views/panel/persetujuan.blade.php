@extends('layouts.panel')

@section('title', 'Triase & Persetujuan Berjenjang')

@section('content')
<div class="space-y-6">
    <div>
        <p class="text-xs font-semibold uppercase tracking-widest text-ulin-gold">Priority Queue (Urgensi &amp; SLA Terdekat)</p>
        <h1 class="mt-1 font-display text-2xl text-ulin-ink dark:text-ulin-surface sm:text-3xl">Triase &amp; Persetujuan Berjenjang</h1>
        <p class="mt-1 text-sm text-ulin-muted dark:text-ulin-surface/70">Antrean diurutkan otomatis berdasarkan prioritas tertinggi (CRITICAL) lalu tenggat SLA terdekat.</p>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
        {{-- Priority Queue List --}}
        <div class="xl:col-span-5 space-y-3">
            @forelse ($queue as $qItem)
                @php
                    $sla = \App\Support\UlinPrdService::slaMeta($qItem);
                    $isSelected = $selected && $selected->id === $qItem->id;
                    $urgencyBadge = match ($qItem->urgency_level) {
                        'CRITICAL' => 'bg-rose-600 text-white',
                        'HIGH' => 'bg-orange-500 text-white',
                        'MEDIUM' => 'bg-amber-400 text-slate-900',
                        default => 'bg-slate-200 text-slate-800',
                    };
                @endphp
                <a href="{{ route('panel.persetujuan', ['kode' => $qItem->ticket_code]) }}"
                   class="block rounded-2xl border p-4 transition {{ $isSelected ? 'border-ulin-gold bg-ulin-gold/5 ring-2 ring-ulin-gold/25 dark:bg-ulin-gold/10' : 'border-ulin-line bg-white hover:border-ulin-gold/50 dark:border-white/10 dark:bg-ulin-ink/60' }}">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="rounded-md px-2 py-0.5 text-[10px] font-bold {{ $urgencyBadge }}">{{ $qItem->urgency_level }}</span>
                            <span class="text-xs font-bold text-ulin-ink dark:text-ulin-surface">{{ $qItem->ticket_code }}</span>
                        </div>
                        <span class="text-[11px] font-semibold {{ $sla['breached'] ? 'text-rose-600' : ($sla['warning'] ? 'text-amber-600' : 'text-emerald-600') }}">
                            {{ $sla['label'] }}
                        </span>
                    </div>
                    <h3 class="mt-2 text-sm font-bold text-ulin-ink dark:text-ulin-surface">{{ $qItem->title }}</h3>
                    <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-[11px] text-ulin-muted dark:text-ulin-surface/65">
                        <span><i class="fa-solid fa-building mr-1"></i>{{ $qItem->assignedUnit?->name }}</span>
                        <span class="rounded-full bg-ulin-canvas px-2 py-0.5 font-semibold text-ulin-ink dark:bg-white/10 dark:text-ulin-surface">{{ \App\Support\UlinPrdService::statusLabel($qItem->status) }}</span>
                    </div>
                </a>
            @empty
                <div class="rounded-2xl border border-ulin-line bg-white p-6 text-center text-sm text-ulin-muted dark:border-white/10 dark:bg-ulin-ink/60">
                    Tidak ada tiket pada antrean persetujuan saat ini.
                </div>
            @endforelse
        </div>

        {{-- Detail & Action Panel --}}
        <div class="xl:col-span-7">
            @if ($selected)
                @php $selectedSla = \App\Support\UlinPrdService::slaMeta($selected); @endphp
                <div class="rounded-2xl border border-ulin-line bg-white p-5 shadow-sm dark:border-white/10 dark:bg-ulin-ink/60 sm:p-6 space-y-5">
                    <div class="flex flex-col gap-2 border-b border-ulin-line pb-4 dark:border-white/10 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <span class="text-xs font-bold text-ulin-gold">{{ $selected->ticket_code }} · {{ $selected->incident?->title }}</span>
                            <h2 class="mt-1 text-lg font-bold text-ulin-ink dark:text-ulin-surface">{{ $selected->title }}</h2>
                        </div>
                        <span class="inline-flex w-fit items-center rounded-full bg-ulin-gold/15 px-3 py-1 text-xs font-bold text-ulin-gold">
                            {{ \App\Support\UlinPrdService::statusLabel($selected->status) }}
                        </span>
                    </div>

                    <div class="grid grid-cols-1 gap-3 text-xs sm:grid-cols-2">
                        <div class="rounded-xl bg-ulin-canvas/70 p-3 dark:bg-ulin-espresso/50">
                            <p class="text-ulin-muted dark:text-ulin-surface/60">Pemohon &amp; Lokasi</p>
                            <p class="mt-0.5 font-semibold text-ulin-ink dark:text-ulin-surface">{{ $selected->requester?->name }} — {{ $selected->location }}</p>
                        </div>
                        <div class="rounded-xl bg-ulin-canvas/70 p-3 dark:bg-ulin-espresso/50">
                            <p class="text-ulin-muted dark:text-ulin-surface/60">Unit Tujuan &amp; SLA</p>
                            <p class="mt-0.5 font-semibold text-ulin-ink dark:text-ulin-surface">{{ $selected->assignedUnit?->name }} ({{ $selectedSla['label'] }})</p>
                        </div>
                    </div>

                    <p class="text-sm leading-relaxed text-ulin-ink dark:text-ulin-surface/85">{{ $selected->description }}</p>

                    {{-- Dispatcher Triage Form --}}
                    @if (in_array($user['role_key'], ['verifikator', 'pimpinan'], true))
                        <div class="rounded-xl border border-ulin-line bg-ulin-canvas/60 p-4 dark:border-white/10 dark:bg-ulin-espresso/40">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-ulin-ink dark:text-ulin-surface">
                                <i class="fa-solid fa-route mr-1 text-ulin-gold"></i> Triase Dispatcher (Validasi Urgensi &amp; Re-Routing Unit)
                            </h3>
                            <form method="POST" action="{{ route('panel.persetujuan.triage') }}" class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-3">
                                @csrf
                                <input type="hidden" name="ticket_code" value="{{ $selected->ticket_code }}">
                                <select name="urgency_level" class="rounded-xl border border-ulin-line bg-white px-3 py-2 text-xs dark:border-white/15 dark:bg-ulin-ink dark:text-ulin-surface">
                                    @foreach (['CRITICAL', 'HIGH', 'MEDIUM', 'LOW'] as $urg)
                                        <option value="{{ $urg }}" @selected($selected->urgency_level === $urg)>{{ $urg }}</option>
                                    @endforeach
                                </select>
                                <select name="assigned_unit_id" class="rounded-xl border border-ulin-line bg-white px-3 py-2 text-xs dark:border-white/15 dark:bg-ulin-ink dark:text-ulin-surface">
                                    @foreach ($units as $unit)
                                        <option value="{{ $unit->id }}" @selected($selected->assigned_unit_id === $unit->id)>{{ $unit->name }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="rounded-xl bg-ulin-ink px-3 py-2 text-xs font-semibold text-white hover:bg-ulin-gold dark:bg-ulin-gold">
                                    Simpan Triase &amp; Teruskan
                                </button>
                                <input type="text" name="note" placeholder="Catatan triase (opsional)" class="rounded-xl border border-ulin-line bg-white px-3 py-2 text-xs sm:col-span-3 dark:border-white/15 dark:bg-ulin-ink dark:text-ulin-surface">
                            </form>
                        </div>
                    @endif

                    {{-- Approval Decision Form --}}
                    @if (in_array($selected->status, ['PENDING_APPROVAL_L1', 'PENDING_APPROVAL_L2'], true) && in_array($user['role_key'], ['kepala_unit', 'pimpinan'], true))
                        <form method="POST" action="{{ route('panel.persetujuan.decide') }}" class="space-y-3 border-t border-ulin-line pt-4 dark:border-white/10">
                            @csrf
                            <input type="hidden" name="ticket_code" value="{{ $selected->ticket_code }}">
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-ulin-ink dark:text-ulin-surface">Catatan / Alasan Keputusan (Wajib diisi jika Revisi atau Tolak)</label>
                                <textarea name="note" rows="2" placeholder="Tuliskan catatan persetujuan, arahan revisi, atau alasan penolakan..."
                                          class="w-full rounded-xl border border-ulin-line bg-ulin-canvas px-3.5 py-2 text-sm text-ulin-ink focus:border-ulin-gold focus:outline-none dark:border-white/15 dark:bg-ulin-espresso dark:text-ulin-surface"></textarea>
                            </div>
                            <div class="flex flex-col gap-2.5 sm:flex-row">
                                <button type="submit" name="action" value="APPROVE"
                                        class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-semibold text-white hover:bg-emerald-700">
                                    <i class="fa-solid fa-check"></i> Setujui ({{ $selected->status === 'PENDING_APPROVAL_L1' ? 'L1' : 'L2' }})
                                </button>
                                <button type="submit" name="action" value="REQUEST_REVISION"
                                        class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-amber-500 px-4 py-2.5 text-xs font-semibold text-white hover:bg-amber-600">
                                    <i class="fa-solid fa-rotate-left"></i> Minta Revisi
                                </button>
                                <button type="submit" name="action" value="REJECT"
                                        class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-rose-600 px-4 py-2.5 text-xs font-semibold text-white hover:bg-rose-700">
                                    <i class="fa-solid fa-xmark"></i> Tolak Final
                                </button>
                            </div>
                        </form>
                    @endif
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
