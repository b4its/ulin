@extends('layouts.panel')

@section('title', 'Tindak Lanjut & Bukti Penyelesaian')

@section('content')
<div class="space-y-6">
    <div>
        <p class="text-xs font-semibold uppercase tracking-widest text-ulin-amber">Antrean Executor (Priority Queue)</p>
        <h1 class="mt-1 font-editorial text-2xl text-ulin-espresso dark:text-ulin-espresso sm:text-3xl">Tindak Lanjut Lapangan</h1>
        <p class="mt-1 text-sm text-ulin-muted dark:text-ulin-espresso/70">Klaim tiket yang telah disetujui dan unggah bukti penyelesaian wajib (JPG/PNG/PDF + catatan realisasi) untuk menandai tiket sebagai RESOLVED.</p>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
        {{-- Priority Queue --}}
        <div class="xl:col-span-5 space-y-3">
            @forelse ($queue as $qItem)
                @php
                    $sla = \App\Support\UlinPrdService::slaMeta($qItem);
                    $isSelected = $selected && $selected->id === $qItem->id;
                @endphp
                <a href="{{ route('panel.tindak-lanjut', ['kode' => $qItem->ticket_code]) }}"
                   class="block rounded-2xl border p-4 transition {{ $isSelected ? 'border-ulin-amber bg-ulin-amber/5 ring-2 ring-ulin-amber/25 dark:bg-ulin-amber/10' : 'border-ulin-border bg-ulin-card hover:border-ulin-amber/50 dark:border-white/10 dark:bg-ulin-sand/60' }}">
                    <div class="flex items-center justify-between gap-2">
                        <span class="rounded-md bg-ulin-amber/15 px-2 py-0.5 text-[10px] font-bold text-ulin-amber">{{ $qItem->urgency_level }}</span>
                        <span class="text-xs font-bold text-ulin-espresso dark:text-ulin-espresso">{{ $qItem->ticket_code }}</span>
                    </div>
                    <h3 class="mt-2 text-sm font-bold text-ulin-espresso dark:text-ulin-espresso">{{ $qItem->title }}</h3>
                    <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-[11px] text-ulin-muted dark:text-ulin-espresso/65">
                        <span>{{ $qItem->location }}</span>
                        <span class="font-semibold {{ $sla['breached'] ? 'text-rose-600' : 'text-emerald-600' }}">{{ \App\Support\UlinPrdService::statusLabel($qItem->status) }}</span>
                    </div>
                </a>
            @empty
                <div class="rounded-2xl border border-ulin-border bg-ulin-card p-6 text-center text-sm text-ulin-muted dark:border-white/10 dark:bg-ulin-sand/60">
                    Belum ada tiket yang siap dieksekusi saat ini.
                </div>
            @endforelse
        </div>

        {{-- Detail & Proof Upload Guardrail --}}
        <div class="xl:col-span-7">
            @if ($selected)
                <div class="rounded-2xl border border-ulin-border bg-ulin-card p-5 shadow-sm dark:border-white/10 dark:bg-ulin-sand/60 sm:p-6 space-y-5">
                    <div class="flex flex-col gap-2 border-b border-ulin-border pb-4 dark:border-white/10 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <span class="text-xs font-bold text-ulin-amber">{{ $selected->ticket_code }} · {{ $selected->assignedUnit?->name }}</span>
                            <h2 class="mt-1 text-lg font-bold text-ulin-espresso dark:text-ulin-espresso">{{ $selected->title }}</h2>
                        </div>
                        <span class="inline-flex w-fit rounded-full bg-ulin-amber/15 px-3 py-1 text-xs font-bold text-ulin-amber">
                            {{ \App\Support\UlinPrdService::statusLabel($selected->status) }}
                        </span>
                    </div>

                    <p class="text-sm text-ulin-espresso dark:text-ulin-espresso/85">{{ $selected->description }}</p>

                    @if (in_array($selected->status, ['APPROVED', 'REOPENED'], true))
                        <form method="POST" action="{{ route('panel.tindak-lanjut.start') }}" class="rounded-xl border border-ulin-border bg-ulin-cream/60 p-4 dark:border-white/10 dark:bg-ulin-sand/40 space-y-3">
                            @csrf
                            <input type="hidden" name="ticket_code" value="{{ $selected->ticket_code }}">
                            <input type="text" name="note" placeholder="Catatan awal mulai pengerjaan (opsional)"
                                   class="w-full rounded-xl border border-ulin-border bg-ulin-card px-3.5 py-2 text-xs dark:border-white/15 dark:bg-ulin-sand dark:text-ulin-espresso">
                            <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-ulin-espresso px-4 py-2.5 text-xs font-semibold text-white hover:bg-ulin-amber-hover dark:bg-ulin-amber">
                                <i class="fa-solid fa-play"></i> Klaim &amp; Mulai Eksekusi (IN_PROGRESS)
                            </button>
                        </form>
                    @endif

                    @if (in_array($selected->status, ['APPROVED', 'IN_PROGRESS', 'REOPENED'], true))
                        <form method="POST" action="{{ route('panel.tindak-lanjut.complete') }}" enctype="multipart/form-data" class="space-y-4 border-t border-ulin-border pt-4 dark:border-white/10">
                            @csrf
                            <input type="hidden" name="ticket_code" value="{{ $selected->ticket_code }}">

                            <div>
                                <label class="mb-1 block text-xs font-semibold text-ulin-espresso dark:text-ulin-espresso">Unggah Bukti Penyelesaian (JPG, PNG, PDF) *</label>
                                <input type="file" name="proof_file" required accept=".jpg,.jpeg,.png,.pdf"
                                       class="w-full rounded-xl border border-dashed border-ulin-border bg-ulin-cream px-3.5 py-2.5 text-xs text-ulin-muted file:mr-3 file:rounded-lg file:border-0 file:bg-ulin-amber file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white dark:border-white/20 dark:bg-ulin-sand dark:text-ulin-espresso/75">
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-semibold text-ulin-espresso dark:text-ulin-espresso">Catatan Realisasi Lapangan *</label>
                                <textarea name="notes" rows="3" required placeholder="Contoh: 300 masker N95 dan 2 tabung oksigen telah diserahkan kepada koordinator lokasi..."
                                          class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3.5 py-2 text-sm text-ulin-espresso focus:border-ulin-amber focus:outline-none dark:border-white/15 dark:bg-ulin-sand dark:text-ulin-espresso"></textarea>
                            </div>

                            <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">
                                <i class="fa-solid fa-cloud-arrow-up"></i>
                                Unggah Bukti &amp; Tandai RESOLVED
                            </button>
                        </form>
                    @endif

                    @if ($selected->evidences->isNotEmpty())
                        <div class="border-t border-ulin-border pt-4 dark:border-white/10">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-ulin-muted dark:text-ulin-espresso/65">Riwayat Bukti Terunggah</h3>
                            <div class="mt-2 space-y-2">
                                @foreach ($selected->evidences as $ev)
                                    <div class="rounded-xl bg-ulin-cream/70 p-3 text-xs dark:bg-ulin-sand/50">
                                        <p class="font-semibold text-ulin-espresso dark:text-ulin-espresso">{{ basename($ev->file_path) }}</p>
                                        <p class="mt-0.5 text-ulin-muted dark:text-ulin-espresso/70">{{ $ev->notes }}</p>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
