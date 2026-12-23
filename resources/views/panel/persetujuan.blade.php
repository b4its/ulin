@extends('layouts.panel')

@section('title', 'Triase & Persetujuan Berjenjang')

@section('content')
<div class="space-y-6">
    <div>
        <p class="text-xs font-semibold uppercase tracking-widest text-ulin-amber">Priority Queue (Urgensi &amp; SLA Terdekat)</p>
        <h1 class="mt-1 font-editorial text-2xl text-ulin-espresso dark:text-ulin-espresso sm:text-3xl">Triase &amp; Persetujuan Berjenjang</h1>
        <p class="mt-1 text-sm text-ulin-muted dark:text-ulin-espresso/70">Antrean diurutkan otomatis berdasarkan prioritas tertinggi (CRITICAL) lalu tenggat SLA terdekat.</p>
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
                   class="block rounded-2xl border p-4 transition {{ $isSelected ? 'border-ulin-amber bg-ulin-amber/5 ring-2 ring-ulin-amber/25 dark:bg-ulin-amber/10' : 'border-ulin-border bg-ulin-card hover:border-ulin-amber/50 dark:border-white/10 dark:bg-ulin-sand/60' }}">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="rounded-md px-2 py-0.5 text-[10px] font-bold {{ $urgencyBadge }}">{{ $qItem->urgency_level }}</span>
                            <span class="text-xs font-bold text-ulin-espresso dark:text-ulin-espresso">{{ $qItem->ticket_code }}</span>
                        </div>
                        <span class="text-[11px] font-semibold {{ $sla['breached'] ? 'text-rose-600' : ($sla['warning'] ? 'text-amber-600' : 'text-emerald-600') }}">
                            {{ $sla['label'] }}
                        </span>
                    </div>
                    <h3 class="mt-2 text-sm font-bold text-ulin-espresso dark:text-ulin-espresso">{{ $qItem->title }}</h3>
                    <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-[11px] text-ulin-muted dark:text-ulin-espresso/65">
                        <span><i class="fa-solid fa-building mr-1"></i>{{ $qItem->assignedUnit?->name }}</span>
                        <span class="rounded-full bg-ulin-cream px-2 py-0.5 font-semibold text-ulin-espresso dark:bg-ulin-card/10 dark:text-ulin-espresso">{{ \App\Support\UlinPrdService::statusLabel($qItem->status) }}</span>
                    </div>
                </a>
            @empty
                <div class="rounded-2xl border border-ulin-border bg-ulin-card p-6 text-center text-sm text-ulin-muted dark:border-white/10 dark:bg-ulin-sand/60">
                    Tidak ada tiket pada antrean persetujuan saat ini.
                </div>
            @endforelse
        </div>

        {{-- Detail & Action Panel --}}
        <div class="xl:col-span-7">
            @if ($selected)
                @php $selectedSla = \App\Support\UlinPrdService::slaMeta($selected); @endphp
                <div class="rounded-2xl border border-ulin-border bg-ulin-card p-5 shadow-sm dark:border-white/10 dark:bg-ulin-sand/60 sm:p-6 space-y-5">
                    <div class="flex flex-col gap-2 border-b border-ulin-border pb-4 dark:border-white/10 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <span class="text-xs font-bold text-ulin-amber">{{ $selected->ticket_code }} · {{ $selected->incident?->title }}</span>
                            <h2 class="mt-1 text-lg font-bold text-ulin-espresso dark:text-ulin-espresso">{{ $selected->title }}</h2>
                        </div>
                        <span class="inline-flex w-fit items-center rounded-full bg-ulin-amber/15 px-3 py-1 text-xs font-bold text-ulin-amber">
                            {{ \App\Support\UlinPrdService::statusLabel($selected->status) }}
                        </span>
                    </div>

                    <div class="grid grid-cols-1 gap-3 text-xs sm:grid-cols-2">
                        <div class="rounded-xl bg-ulin-cream/70 p-3 dark:bg-ulin-sand/50">
                            <p class="text-ulin-muted dark:text-ulin-espresso/60">Pemohon &amp; Lokasi</p>
                            <p class="mt-0.5 font-semibold text-ulin-espresso dark:text-ulin-espresso">{{ $selected->requester?->name }} — {{ $selected->location }}</p>
                        </div>
                        <div class="rounded-xl bg-ulin-cream/70 p-3 dark:bg-ulin-sand/50">
                            <p class="text-ulin-muted dark:text-ulin-espresso/60">Unit Tujuan &amp; SLA</p>
                            <p class="mt-0.5 font-semibold text-ulin-espresso dark:text-ulin-espresso">{{ $selected->assignedUnit?->name }} ({{ $selectedSla['label'] }})</p>
                        </div>
                    </div>

                    <p class="text-sm leading-relaxed text-ulin-espresso dark:text-ulin-espresso/85">{{ $selected->description }}</p>

                    {{-- Dispatcher Triage Form --}}
                    @if (in_array($user['role_key'], ['verifikator', 'pimpinan'], true))
                        <div class="rounded-xl border border-ulin-border bg-ulin-cream/60 p-4 dark:border-white/10 dark:bg-ulin-sand/40">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-ulin-espresso dark:text-ulin-espresso">
                                <i class="fa-solid fa-route mr-1 text-ulin-amber"></i> Triase Dispatcher (Validasi Urgensi &amp; Re-Routing Unit)
                            </h3>
                            <form method="POST" action="{{ route('panel.persetujuan.triage') }}" class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-3">
                                @csrf
                                <input type="hidden" name="ticket_code" value="{{ $selected->ticket_code }}">
                                <select name="urgency_level" class="rounded-xl border border-ulin-border bg-ulin-card px-3 py-2 text-xs dark:border-white/15 dark:bg-ulin-sand dark:text-ulin-espresso">
                                    @foreach (['CRITICAL', 'HIGH', 'MEDIUM', 'LOW'] as $urg)
                                        <option value="{{ $urg }}" @selected($selected->urgency_level === $urg)>{{ $urg }}</option>
                                    @endforeach
                                </select>
                                <select name="assigned_unit_id" class="rounded-xl border border-ulin-border bg-ulin-card px-3 py-2 text-xs dark:border-white/15 dark:bg-ulin-sand dark:text-ulin-espresso">
                                    @foreach ($units as $unit)
                                        <option value="{{ $unit->id }}" @selected($selected->assigned_unit_id === $unit->id)>{{ $unit->name }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="rounded-xl bg-ulin-espresso px-3 py-2 text-xs font-semibold text-white hover:bg-ulin-amber-hover dark:bg-ulin-amber">
                                    Simpan Triase &amp; Teruskan
                                </button>
                                <input type="text" name="note" placeholder="Catatan triase (opsional)" class="rounded-xl border border-ulin-border bg-ulin-card px-3 py-2 text-xs sm:col-span-3 dark:border-white/15 dark:bg-ulin-sand dark:text-ulin-espresso">
                            </form>
                        </div>
                    @endif

                    {{-- Approval Decision Form --}}
                    @if (in_array($selected->status, ['PENDING_APPROVAL_L1', 'PENDING_APPROVAL_L2'], true) && in_array($user['role_key'], ['kepala_unit', 'pimpinan'], true))
                        <form method="POST" action="{{ route('panel.persetujuan.decide') }}" class="space-y-3 border-t border-ulin-border pt-4 dark:border-white/10">
                            @csrf
                            <input type="hidden" name="ticket_code" value="{{ $selected->ticket_code }}">
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-ulin-espresso dark:text-ulin-espresso">Catatan / Alasan Keputusan (Wajib diisi jika Revisi atau Tolak)</label>
                                <textarea name="note" rows="2" placeholder="Tuliskan catatan persetujuan, arahan revisi, atau alasan penolakan..."
                                          class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3.5 py-2 text-sm text-ulin-espresso focus:border-ulin-amber focus:outline-none dark:border-white/15 dark:bg-ulin-sand dark:text-ulin-espresso"></textarea>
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
