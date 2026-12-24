@extends('layouts.panel')

@section('title', 'Pengajuan Layanan Darurat')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-ulin-amber">Layanan Pemohon</p>
            <h1 class="mt-1 font-editorial text-2xl text-ulin-espresso dark:text-ulin-espresso sm:text-3xl">
                {{ $editTicket ? "Edit Permohonan {$editTicket->ticket_code}" : 'Ajukan Layanan Darurat' }}
            </h1>
            <p class="mt-1 text-sm text-ulin-muted dark:text-ulin-espresso/70">Pilih insiden aktif dan kategori layanan. Sistem otomatis mengarahkan permohonan ke unit terkait dan menghitung target batas waktu layanan.</p>
        </div>
        @if ($editTicket)
            <a href="{{ route('panel.pengajuan') }}" class="inline-flex items-center gap-2 rounded-xl border border-ulin-border px-3.5 py-2 text-xs font-semibold text-ulin-espresso hover:bg-ulin-cream dark:border-white/15 dark:text-ulin-espresso">
                <i class="fa-solid fa-plus"></i> Buat Pengajuan Baru
            </a>
        @endif
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
        <div class="xl:col-span-8">
            <div class="rounded-2xl border border-ulin-border bg-ulin-card p-5 shadow-sm dark:border-white/10 dark:bg-ulin-sand/60 sm:p-6">
                    <form method="POST"
                          id="pengajuan-wizard-form"
                          action="{{ $editTicket ? route('panel.pengajuan.update', $editTicket->ticket_code) : route('panel.pengajuan.store') }}"
                          enctype="multipart/form-data"
                          class="space-y-5">
                        @csrf
                        @if ($editTicket)
                            @method('PUT')
                        @endif

                        {{-- Step-by-Step Indicator --}}
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-3 border-b border-ulin-border pb-4 dark:border-white/10">
                            @foreach ([
                                1 => ['icon' => 'fa-shield-halved', 'title' => '1. Insiden & Layanan'],
                                2 => ['icon' => 'fa-file-lines', 'title' => '2. Rincian & Lokasi'],
                                3 => ['icon' => 'fa-paperclip', 'title' => '3. Lampiran & Kirim'],
                            ] as $stepNum => $stepMeta)
                                <button type="button"
                                        data-pengajuan-step="{{ $stepNum }}"
                                        class="pengajuan-step-btn flex items-center gap-2 rounded-xl border px-3 py-2 text-left text-xs font-semibold transition cursor-pointer {{ $stepNum === 1 ? 'border-ulin-amber bg-ulin-amber text-white' : 'border-ulin-border bg-ulin-cream/70 text-ulin-espresso hover:border-ulin-amber dark:border-white/10 dark:bg-ulin-sand/50' }}">
                                    <i class="fa-solid {{ $stepMeta['icon'] }}"></i>
                                    <span class="truncate">{{ $stepMeta['title'] }}</span>
                                </button>
                            @endforeach
                        </div>

                        {{-- Step 1: Insiden & Layanan --}}
                        <div data-pengajuan-pane="1" class="space-y-4">
                            @if (! $editTicket)
                                <div class="rounded-xl border border-ulin-border bg-ulin-cream/60 p-3.5 space-y-3 dark:border-white/10 dark:bg-ulin-sand/40">
                                    <div class="flex flex-wrap items-center gap-4 text-xs font-semibold text-ulin-espresso">
                                        <label class="inline-flex items-center gap-2 cursor-pointer">
                                            <input type="radio" name="incident_mode" value="existing" @checked($activeIncidents->isNotEmpty()) class="h-4 w-4">
                                            <span>Pilih Event Insiden Aktif</span>
                                        </label>
                                        <label class="inline-flex items-center gap-2 cursor-pointer">
                                            <input type="radio" name="incident_mode" value="new" @checked($activeIncidents->isEmpty()) class="h-4 w-4">
                                            <span>Laporkan Insiden Baru (Ditetapkan Operator Posko)</span>
                                        </label>
                                    </div>

                                    <div id="pengajuan-new-incident-fields" class="{{ $activeIncidents->isEmpty() ? '' : 'hidden' }} grid grid-cols-1 gap-3 sm:grid-cols-2">
                                        <div>
                                            <label class="mb-1 block text-xs font-semibold text-ulin-espresso">Nama Kejadian / Insiden Baru *</label>
                                            <input type="text" name="new_incident_title" id="new-incident-title-input"
                                                   placeholder="Contoh: Banjir Area Fakultas Teknik"
                                                   class="w-full rounded-xl border border-ulin-border bg-ulin-card px-3 py-2 text-xs text-ulin-espresso focus:border-ulin-amber focus:outline-none">
                                        </div>
                                        <div>
                                            <label class="mb-1 block text-xs font-semibold text-ulin-espresso">Jenis Darurat</label>
                                            <select name="new_incident_type" class="w-full rounded-xl border border-ulin-border bg-ulin-card px-3 py-2 text-xs text-ulin-espresso focus:border-ulin-amber focus:outline-none">
                                                @foreach (['Kabut Asap', 'Banjir', 'Gempa Bumi', 'Kebakaran', 'Gangguan Operasional'] as $it)
                                                    <option value="{{ $it }}">{{ $it }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div id="pengajuan-existing-incident-wrap" class="{{ $activeIncidents->isEmpty() && ! $editTicket ? 'hidden' : '' }}">
                                    <label class="mb-1 block text-xs font-semibold text-ulin-espresso dark:text-ulin-espresso">Event Insiden Aktif *</label>
                                    <select name="incident_id" @disabled((bool) $editTicket)
                                            class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2.5 text-sm text-ulin-espresso focus:border-ulin-amber focus:outline-none dark:border-white/15 dark:bg-ulin-sand dark:text-ulin-espresso">
                                        @foreach ($activeIncidents as $inc)
                                            <option value="{{ $inc->id }}" @selected(($editTicket?->incident_id ?? old('incident_id')) == $inc->id)>
                                                {{ $inc->title }} ({{ $inc->status === 'MONITORING' ? 'Usulan Pemohon · Menunggu Penetapan' : $inc->severity_level }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-ulin-espresso dark:text-ulin-espresso">Kategori Layanan (Auto-Route) *</label>
                                    <select name="service_category_id" required id="service-category-select"
                                            class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2.5 text-sm text-ulin-espresso focus:border-ulin-amber focus:outline-none dark:border-white/15 dark:bg-ulin-sand dark:text-ulin-espresso">
                                        @foreach ($categories as $cat)
                                            <option value="{{ $cat->id }}"
                                                    data-unit="{{ $cat->defaultUnit?->name }}"
                                                    @selected(($editTicket?->service_category_id ?? old('service_category_id')) == $cat->id)>
                                                {{ $cat->name }} · {{ $cat->defaultUnit?->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-semibold text-ulin-espresso dark:text-ulin-espresso">Tingkat Urgensi &amp; Target Batas Waktu Layanan *</label>
                                <select name="urgency_level" required
                                        class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2.5 text-sm text-ulin-espresso focus:border-ulin-amber focus:outline-none dark:border-white/15 dark:bg-ulin-sand dark:text-ulin-espresso">
                                    @foreach (['CRITICAL' => 'CRITICAL (Respon <= 2j, Selesai <= 6j)', 'HIGH' => 'HIGH (Respon <= 4j, Selesai <= 24j)', 'MEDIUM' => 'MEDIUM (Respon <= 12j, Selesai <= 48j)', 'LOW' => 'LOW (Respon <= 24j, Selesai <= 72j)'] as $key => $label)
                                        <option value="{{ $key }}" @selected(($editTicket?->urgency_level ?? old('urgency_level', 'HIGH')) === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="flex justify-end pt-2">
                                <button type="button" data-pengajuan-next="2"
                                        class="inline-flex items-center gap-2 rounded-xl bg-ulin-amber px-5 py-2.5 text-xs font-semibold text-white hover:bg-ulin-amber-hover cursor-pointer">
                                    <span>Lanjut ke Rincian</span>
                                    <i class="fa-solid fa-arrow-right"></i>
                                </button>
                            </div>
                        </div>

                        {{-- Step 2: Rincian & Lokasi --}}
                        <div data-pengajuan-pane="2" class="hidden space-y-4">
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-ulin-espresso dark:text-ulin-espresso">Judul Permohonan *</label>
                                    <input type="text" name="title" required
                                           value="{{ old('title', $editTicket?->title) }}"
                                           placeholder="Contoh: Dispensasi Kuliah Terdampak Kabut Asap"
                                           class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3.5 py-2.5 text-sm text-ulin-espresso focus:border-ulin-amber focus:outline-none dark:border-white/15 dark:bg-ulin-sand dark:text-ulin-espresso">
                                </div>

                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-ulin-espresso dark:text-ulin-espresso">Lokasi Kejadian / Unit Penerima *</label>
                                    <input type="text" name="location" required
                                           value="{{ old('location', $editTicket?->location) }}"
                                           placeholder="Contoh: Gedung Kuliah A, Lantai 2 / Fakultas Teknik"
                                           class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3.5 py-2.5 text-sm text-ulin-espresso focus:border-ulin-amber focus:outline-none dark:border-white/15 dark:bg-ulin-sand dark:text-ulin-espresso">
                                </div>
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-semibold text-ulin-espresso dark:text-ulin-espresso">Rincian Kebutuhan &amp; Kondisi Terdampak *</label>
                                <textarea name="description" rows="4" required
                                          placeholder="Jelaskan jumlah kebutuhan, dampak darurat, dan kontak penanggung jawab di lokasi..."
                                          class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3.5 py-2.5 text-sm text-ulin-espresso focus:border-ulin-amber focus:outline-none dark:border-white/15 dark:bg-ulin-sand dark:text-ulin-espresso">{{ old('description', $editTicket?->description) }}</textarea>
                            </div>

                            <div class="flex items-center justify-between gap-3 pt-2">
                                <button type="button" data-pengajuan-prev="1"
                                        class="inline-flex items-center gap-2 rounded-xl border border-ulin-border px-4 py-2.5 text-xs font-semibold text-ulin-espresso hover:bg-ulin-sand/60 cursor-pointer">
                                    <i class="fa-solid fa-arrow-left"></i>
                                    <span>Sebelumnya</span>
                                </button>
                                <button type="button" data-pengajuan-next="3"
                                        class="inline-flex items-center gap-2 rounded-xl bg-ulin-amber px-5 py-2.5 text-xs font-semibold text-white hover:bg-ulin-amber-hover cursor-pointer">
                                    <span>Lanjut ke Lampiran</span>
                                    <i class="fa-solid fa-arrow-right"></i>
                                </button>
                            </div>
                        </div>

                        {{-- Step 3: Lampiran & Kirim --}}
                        <div data-pengajuan-pane="3" class="hidden space-y-4">
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-ulin-espresso dark:text-ulin-espresso">Lampiran Kondisi Terdampak (Hanya Gambar JPG/PNG/WEBP atau Dokumen PDF, maks 5MB)</label>
                                <input type="file" name="supporting_attachment" id="pengajuan-file-input" accept=".jpg,.jpeg,.png,.webp,.pdf"
                                       class="w-full rounded-xl border border-dashed border-ulin-border bg-ulin-cream px-3.5 py-2 text-xs text-ulin-muted file:mr-3 file:rounded-lg file:border-0 file:bg-ulin-amber file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white dark:border-white/20 dark:bg-ulin-sand dark:text-ulin-espresso/75">
                                <div id="pengajuan-file-preview" class="hidden mt-2 flex items-center justify-between gap-2 rounded-xl border border-ulin-border bg-ulin-cream/70 px-3 py-2 text-xs dark:border-white/10 dark:bg-ulin-sand/50">
                                    <span id="pengajuan-file-name" class="truncate font-semibold text-ulin-espresso"></span>
                                    <button type="button" id="pengajuan-file-preview-btn" class="shrink-0 rounded-lg bg-ulin-espresso px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-ulin-amber cursor-pointer">
                                        <i class="fa-solid fa-eye mr-1"></i> Pratinjau
                                    </button>
                                </div>
                            </div>

                            <label class="flex items-center gap-2 text-xs text-ulin-muted dark:text-ulin-espresso/75">
                                <input type="checkbox" name="needs_triage" value="1" class="h-4 w-4 rounded border-ulin-border text-ulin-amber">
                                Minta validasi Dispatcher (Triase Posko) sebelum masuk antrean unit
                            </label>

                            <div class="flex flex-col gap-3 pt-2 sm:flex-row sm:items-center sm:justify-between">
                                <button type="button" data-pengajuan-prev="2"
                                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-ulin-border px-4 py-2.5 text-xs font-semibold text-ulin-espresso hover:bg-ulin-sand/60 cursor-pointer">
                                    <i class="fa-solid fa-arrow-left"></i>
                                    <span>Sebelumnya</span>
                                </button>
                                <button type="submit"
                                        class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-ulin-amber px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-ulin-amber-hover cursor-pointer">
                                    <i class="fa-solid fa-paper-plane"></i>
                                    {{ $editTicket ? 'Kirim Ulang Revisi (Step L' . $editTicket->approval_step . ')' : 'Kirim Permohonan Sekarang' }}
                                </button>
                            </div>
                        </div>
                    </form>
            </div>
        </div>

        {{-- Daftar Revisi In-Place Pemohon --}}
        <div class="xl:col-span-4 space-y-4">
            <div class="rounded-2xl border border-ulin-border bg-ulin-card p-5 shadow-sm dark:border-white/10 dark:bg-ulin-sand/60">
                <h2 class="flex items-center gap-2 text-sm font-bold text-ulin-espresso dark:text-ulin-espresso">
                    <i class="fa-solid fa-pen-to-square text-ulin-amber"></i>
                    Perlu Revisi ({{ $revisions->count() }})
                </h2>
                <p class="mt-1 text-xs text-ulin-muted dark:text-ulin-espresso/65">Tiket yang diminta revisi dapat diperbaiki in-place tanpa mengulang progres persetujuan.</p>

                <div class="mt-4 space-y-3">
                    @forelse ($revisions as $d)
                        <a href="{{ route('panel.pengajuan', ['edit' => $d->ticket_code]) }}"
                           class="block rounded-xl border border-ulin-border/80 bg-ulin-cream/60 p-3.5 transition hover:border-ulin-amber dark:border-white/10 dark:bg-ulin-sand/50">
                            <div class="flex items-center justify-between">
                                <span class="font-mono text-xs font-bold tabular-nums text-ulin-amber">{{ $d->ticket_code }}</span>
                                <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">REVISI L{{ $d->approval_step }}</span>
                            </div>
                            <p class="mt-1 text-sm font-semibold text-ulin-espresso dark:text-ulin-espresso">{{ $d->title }}</p>
                            <p class="mt-0.5 text-[11px] text-ulin-muted dark:text-ulin-espresso/65">{{ $d->revision_note }}</p>
                        </a>
                    @empty
                        <p class="rounded-xl bg-ulin-cream p-3 text-xs text-ulin-muted dark:bg-ulin-card/5 dark:text-ulin-espresso/60">Belum ada tiket yang memerlukan revisi.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const input = document.getElementById('pengajuan-file-input');
    const box = document.getElementById('pengajuan-file-preview');
    const nameEl = document.getElementById('pengajuan-file-name');
    const btn = document.getElementById('pengajuan-file-preview-btn');
    let objUrl = null;

    input?.addEventListener('change', () => {
        const file = input.files?.[0];
        if (!file) { box?.classList.add('hidden'); return; }
        if (objUrl) URL.revokeObjectURL(objUrl);
        objUrl = URL.createObjectURL(file);
        if (nameEl) nameEl.textContent = file.name;
        box?.classList.remove('hidden');
    });

    btn?.addEventListener('click', () => {
        if (objUrl) window.openUlinDocPreview(objUrl, nameEl?.textContent || '');
    });

    const stepBtns = document.querySelectorAll('.pengajuan-step-btn');
    const stepPanes = document.querySelectorAll('[data-pengajuan-pane]');
    function goToStep(step) {
        stepPanes.forEach((p) => p.classList.toggle('hidden', p.getAttribute('data-pengajuan-pane') !== String(step)));
        stepBtns.forEach((b) => {
            const active = b.getAttribute('data-pengajuan-step') === String(step);
            b.classList.toggle('border-ulin-amber', active);
            b.classList.toggle('bg-ulin-amber', active);
            b.classList.toggle('text-white', active);
            b.classList.toggle('border-ulin-border', !active);
            b.classList.toggle('bg-ulin-cream/70', !active);
            b.classList.toggle('text-ulin-espresso', !active);
        });
    }

    function validatePane(paneNum) {
        const pane = document.querySelector(`[data-pengajuan-pane="${paneNum}"]`);
        if (!pane) return true;
        const fields = pane.querySelectorAll('input[required], select[required], textarea[required]');
        for (const f of fields) {
            if (!f.disabled && !f.checkValidity()) {
                f.reportValidity();
                return false;
            }
        }
        return true;
    }

    stepBtns.forEach((b) => b.addEventListener('click', () => goToStep(b.getAttribute('data-pengajuan-step'))));
    document.querySelectorAll('[data-pengajuan-next]').forEach((b) => {
        b.addEventListener('click', () => {
            const target = Number(b.getAttribute('data-pengajuan-next'));
            if (validatePane(target - 1)) goToStep(target);
        });
    });
    document.querySelectorAll('[data-pengajuan-prev]').forEach((b) => {
        b.addEventListener('click', () => goToStep(b.getAttribute('data-pengajuan-prev')));
    });

    const newIncBox = document.getElementById('pengajuan-new-incident-fields');
    const existingIncWrap = document.getElementById('pengajuan-existing-incident-wrap');
    const newIncTitle = document.getElementById('new-incident-title-input');
    document.querySelectorAll('input[name="incident_mode"]').forEach((radio) => {
        radio.addEventListener('change', () => {
            const isNew = radio.value === 'new' && radio.checked;
            newIncBox?.classList.toggle('hidden', !isNew);
            existingIncWrap?.classList.toggle('hidden', isNew);
            if (newIncTitle) newIncTitle.required = isNew;
        });
    });
});
</script>
@endpush
