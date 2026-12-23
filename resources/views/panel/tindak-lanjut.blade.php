@extends('layouts.panel')

@section('title', 'Papan Eksekusi · Tindak Lanjut')
@section('header_kicker', 'RUANG KERJA / PAPAN EKSEKUSI')
@section('header_title', 'Papan Eksekusi Unit Pelaksana')
@section('header_subtitle', 'Klaim tiket unit Anda, pindah kartu ke Sedang Dikerjakan, dan unggah bukti penyelesaian wajib melalui panel bukti.')

@section('content')
<div class="space-y-6">
    {{-- 3-Column Execution Kanban Board --}}
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
        {{-- Column 1: Siap Dikerjakan (QUEUED) --}}
        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5 dark:border-slate-700 dark:bg-slate-800/50 space-y-3">
            <div class="flex items-center justify-between px-1">
                <h2 class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">
                    <span class="h-2 w-2 rounded-full bg-blue-600"></span> Siap Dikerjakan
                </h2>
                <span class="rounded bg-white px-2 py-0.5 text-[11px] font-bold tabular-nums text-slate-700 border border-slate-200 dark:bg-slate-900 dark:border-slate-700 dark:text-slate-200">{{ $queuedTickets->count() }}</span>
            </div>

            <div class="space-y-2.5">
                @forelse ($queuedTickets as $t)
                    @php $sla = \App\Support\UlinPrdService::slaMeta($t); @endphp
                    <div draggable="true" data-kanban-card data-code="{{ $t->ticket_code }}"
                         class="rounded-xl border border-slate-200 bg-white p-3.5 shadow-2xs transition hover:border-slate-400 dark:border-slate-700 dark:bg-slate-900 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <button type="button" onclick="window.openUlinDrawer('{{ $t->ticket_code }}')" class="font-mono text-xs font-bold tabular-nums text-slate-900 hover:underline dark:text-slate-100 cursor-pointer">
                                {{ $t->ticket_code }}
                            </button>
                            <span class="rounded px-1.5 py-0.5 text-[10px] font-bold {{ \App\Support\UlinPrdService::urgencyBadgeClass($t->urgency_level) }}">{{ \App\Support\UlinPrdService::humanUrgency($t->urgency_level) }}</span>
                        </div>
                        <p class="text-xs font-bold text-slate-900 dark:text-slate-100">{{ $t->title }}</p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400"><i class="fa-solid fa-location-dot mr-1"></i>{{ $t->location }}</p>
                        <div class="flex items-center justify-between pt-2 border-t border-slate-100 dark:border-slate-800">
                            <span class="text-[11px] font-semibold tabular-nums {{ $sla['breached'] ? 'text-rose-600' : 'text-emerald-600' }}">{{ $sla['label'] }}</span>
                            <button type="button" onclick="claimKanbanTicket('{{ $t->ticket_code }}')"
                                    class="inline-flex items-center gap-1 rounded-lg bg-blue-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-blue-700 cursor-pointer">
                                <i class="fa-solid fa-play"></i> Klaim
                            </button>
                        </div>
                    </div>
                @empty
                    <p class="rounded-lg border border-dashed border-slate-200 p-4 text-center text-xs text-slate-500 dark:border-slate-700">Kosong</p>
                @endforelse
            </div>
        </div>

        {{-- Column 2: Sedang Dikerjakan (IN_PROGRESS) --}}
        <div id="kanban-col-progress" class="rounded-xl border border-slate-200 bg-slate-50 p-3.5 dark:border-slate-700 dark:bg-slate-800/50 space-y-3">
            <div class="flex items-center justify-between px-1">
                <h2 class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">
                    <span class="h-2 w-2 rounded-full bg-amber-500"></span> Sedang Dikerjakan
                </h2>
                <span class="rounded bg-white px-2 py-0.5 text-[11px] font-bold tabular-nums text-slate-700 border border-slate-200 dark:bg-slate-900 dark:border-slate-700 dark:text-slate-200">{{ $inProgressTickets->count() }}</span>
            </div>

            <div class="space-y-2.5">
                @forelse ($inProgressTickets as $t)
                    @php $sla = \App\Support\UlinPrdService::slaMeta($t); @endphp
                    <div class="rounded-xl border border-slate-200 bg-white p-3.5 shadow-2xs transition hover:border-slate-400 dark:border-slate-700 dark:bg-slate-900 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <button type="button" onclick="window.openUlinDrawer('{{ $t->ticket_code }}')" class="font-mono text-xs font-bold tabular-nums text-slate-900 hover:underline dark:text-slate-100 cursor-pointer">
                                {{ $t->ticket_code }}
                            </button>
                            <span class="rounded px-1.5 py-0.5 text-[10px] font-bold {{ \App\Support\UlinPrdService::urgencyBadgeClass($t->urgency_level) }}">{{ \App\Support\UlinPrdService::humanUrgency($t->urgency_level) }}</span>
                        </div>
                        <p class="text-xs font-bold text-slate-900 dark:text-slate-100">{{ $t->title }}</p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400"><i class="fa-solid fa-user-check mr-1"></i>Penanggung Jawab: {{ $t->assignedExecutor?->name ?? 'Unit Terkait' }}</p>
                        <div class="flex items-center justify-between pt-2 border-t border-slate-100 dark:border-slate-800">
                            <span class="text-[11px] font-semibold tabular-nums {{ $sla['breached'] ? 'text-rose-600' : 'text-amber-600' }}">{{ $sla['label'] }}</span>
                            <button type="button" onclick="openProofGateModal('{{ $t->ticket_code }}', @js($t->title))"
                                    class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-emerald-700 cursor-pointer">
                                <i class="fa-solid fa-cloud-arrow-up"></i> Selesaikan
                            </button>
                        </div>
                    </div>
                @empty
                    <p class="rounded-lg border border-dashed border-slate-200 p-4 text-center text-xs text-slate-500 dark:border-slate-700">Kosong</p>
                @endforelse
            </div>
        </div>

        {{-- Column 3: Menunggu Konfirmasi (VERIFICATION) --}}
        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5 dark:border-slate-700 dark:bg-slate-800/50 space-y-3">
            <div class="flex items-center justify-between px-1">
                <h2 class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">
                    <span class="h-2 w-2 rounded-full bg-emerald-600"></span> Menunggu Konfirmasi
                </h2>
                <span class="rounded bg-white px-2 py-0.5 text-[11px] font-bold tabular-nums text-slate-700 border border-slate-200 dark:bg-slate-900 dark:border-slate-700 dark:text-slate-200">{{ $verificationTickets->count() }}</span>
            </div>

            <div class="space-y-2.5">
                @forelse ($verificationTickets as $t)
                    <div onclick="window.openUlinDrawer('{{ $t->ticket_code }}')"
                         class="cursor-pointer rounded-xl border border-slate-200 bg-white p-3.5 shadow-2xs transition hover:border-slate-400 dark:border-slate-700 dark:bg-slate-900 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono text-xs font-bold tabular-nums text-slate-900 dark:text-slate-100">{{ $t->ticket_code }}</span>
                            <span class="rounded bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">Menunggu Konfirmasi</span>
                        </div>
                        <p class="text-xs font-bold text-slate-900 dark:text-slate-100">{{ $t->title }}</p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $t->evidences->count() }} bukti terunggah · Menunggu Pemohon</p>
                    </div>
                @empty
                    <p class="rounded-lg border border-dashed border-slate-200 p-4 text-center text-xs text-slate-500 dark:border-slate-700">Kosong</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Interactive Proof Gate Modal / Dropzone --}}
    <div id="proof-gate-section" class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-700 dark:bg-slate-900 space-y-4">
        <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-slate-100">
                    <i class="fa-solid fa-shield-check text-emerald-600"></i>
                    Panel Unggah Bukti Penyelesaian
                </h2>
                <p id="proof-gate-subtitle" class="text-xs text-slate-500 dark:text-slate-400">
                    {{ $selected ? "Tiket aktif: {$selected->ticket_code} — {$selected->title}" : 'Pilih tiket pada kolom Sedang Dikerjakan untuk mengunggah bukti.' }}
                </p>
            </div>
        </div>

        <form method="POST" action="{{ route('panel.tindak-lanjut.complete') }}" enctype="multipart/form-data" id="proof-gate-form" class="space-y-4">
            @csrf
            <input type="hidden" name="ticket_code" id="proof-ticket-code" value="{{ $selected?->ticket_code }}">

            {{-- Drag & Drop Dropzone with Instant Thumbnail Preview --}}
            <label id="proof-dropzone"
                   class="flex flex-col items-center justify-center rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 p-6 text-center transition hover:border-slate-400 dark:border-slate-600 dark:bg-slate-800/50 cursor-pointer">
                <i class="fa-solid fa-cloud-arrow-up text-2xl text-slate-400"></i>
                <p class="mt-2 text-xs font-semibold text-slate-700 dark:text-slate-200">Seret &amp; lepas file ke sini, atau klik untuk memilih file</p>
                <p class="mt-0.5 text-[11px] text-slate-500">Hanya diperbolehkan: Gambar (JPG, PNG, WEBP) atau Dokumen PDF (Maks. 5MB)</p>
                <input type="file" name="proof_file" id="proof-file-input" accept=".jpg,.jpeg,.png,.webp,.pdf" class="sr-only">
                <p id="proof-type-error" class="hidden mt-2 text-xs font-semibold text-rose-600"></p>
                <div id="proof-preview-box" class="hidden mt-3 flex flex-wrap items-center gap-3 rounded-lg border border-slate-200 bg-white p-2.5 dark:border-slate-700 dark:bg-slate-900">
                    <img id="proof-thumb" src="" alt="Preview" class="hidden h-12 w-12 rounded object-cover">
                    <span id="proof-pdf-icon" class="hidden h-12 w-12 rounded bg-rose-50 text-rose-600 flex items-center justify-center dark:bg-rose-500/15"><i class="fa-solid fa-file-pdf text-xl"></i></span>
                    <div class="text-left">
                        <p id="proof-file-name" class="text-xs font-bold text-slate-900 dark:text-slate-100"></p>
                        <p class="text-[10px] text-emerald-600 font-semibold">File siap diunggah</p>
                    </div>
                    <button type="button" id="proof-instant-preview-btn" class="ml-auto rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100 cursor-pointer">
                        <i class="fa-solid fa-eye mr-1"></i> Pratinjau
                    </button>
                </div>
            </label>

            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">Catatan Realisasi Lapangan *</label>
                <textarea name="notes" id="proof-notes-input" rows="2" placeholder="Tuliskan detail realisasi penyelesaian di lapangan..."
                          class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2 text-xs text-slate-900 focus:border-slate-400 focus:outline-none dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100"></textarea>
            </div>

            <button type="submit" id="proof-submit-btn" disabled
                    class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-emerald-600 px-5 py-2.5 text-xs font-semibold text-white transition enabled:hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-45 cursor-pointer">
                <i class="fa-solid fa-check-double"></i>
                Kirim Bukti &amp; Ajukan Konfirmasi Pemohon
            </button>
        </form>
    </div>
</div>

@push('scripts')
<script>
const csrfTokenKanban = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

async function claimKanbanTicket(code) {
    const res = await fetch('{{ route('panel.tindak-lanjut.start') }}', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfTokenKanban },
        body: JSON.stringify({ ticket_code: code })
    });
    if (res.ok) window.location.href = '{{ route('panel.tindak-lanjut') }}?kode=' + encodeURIComponent(code);
}

function openProofGateModal(code, title) {
    document.getElementById('proof-ticket-code').value = code;
    document.getElementById('proof-gate-subtitle').textContent = `Tiket aktif: ${code} — ${title}`;
    document.getElementById('proof-gate-section').scrollIntoView({ behavior: 'smooth' });
}

document.addEventListener('DOMContentLoaded', () => {
    const fileInput = document.getElementById('proof-file-input');
    const notesInput = document.getElementById('proof-notes-input');
    const submitBtn = document.getElementById('proof-submit-btn');
    const previewBox = document.getElementById('proof-preview-box');
    const thumb = document.getElementById('proof-thumb');
    const pdfIcon = document.getElementById('proof-pdf-icon');
    const fileNameEl = document.getElementById('proof-file-name');
    const typeErrorEl = document.getElementById('proof-type-error');
    const instantPreviewBtn = document.getElementById('proof-instant-preview-btn');
    const dropzone = document.getElementById('proof-dropzone');
    let selectedObjectUrl = null;
    let selectedFileValid = false;

    function validateGate() {
        const hasNotes = notesInput.value.trim().length > 0;
        submitBtn.disabled = !(selectedFileValid && hasNotes && document.getElementById('proof-ticket-code').value);
    }

    function handleFileSelection(file) {
        if (!file) return;
        const allowed = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
        const ext = (file.name.split('.').pop() || '').toLowerCase();
        const isAllowed = allowed.includes(file.type) || ['jpg', 'jpeg', 'png', 'webp', 'pdf'].includes(ext);

        if (!isAllowed) {
            selectedFileValid = false;
            previewBox.classList.add('hidden');
            typeErrorEl.textContent = 'Format file ditolak. Hanya Gambar (JPG, PNG, WEBP) atau Dokumen PDF yang diperbolehkan.';
            typeErrorEl.classList.remove('hidden');
            fileInput.value = '';
            validateGate();
            return;
        }

        selectedFileValid = true;
        typeErrorEl.classList.add('hidden');
        previewBox.classList.remove('hidden');
        fileNameEl.textContent = file.name;
        if (selectedObjectUrl) URL.revokeObjectURL(selectedObjectUrl);
        selectedObjectUrl = URL.createObjectURL(file);

        if (file.type.startsWith('image/') || ['jpg', 'jpeg', 'png', 'webp'].includes(ext)) {
            thumb.src = selectedObjectUrl;
            thumb.classList.remove('hidden');
            pdfIcon?.classList.add('hidden');
        } else {
            thumb.classList.add('hidden');
            pdfIcon?.classList.remove('hidden');
        }
        validateGate();
    }

    instantPreviewBtn?.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        if (selectedObjectUrl) {
            window.openUlinDocPreview(selectedObjectUrl, fileNameEl.textContent);
        }
    });

    fileInput?.addEventListener('change', () => handleFileSelection(fileInput.files[0]));
    notesInput?.addEventListener('input', validateGate);

    dropzone?.addEventListener('dragover', (e) => { e.preventDefault(); dropzone.classList.add('border-blue-500'); });
    dropzone?.addEventListener('dragleave', () => dropzone.classList.remove('border-blue-500'));
    dropzone?.addEventListener('drop', (e) => {
        e.preventDefault();
        dropzone.classList.remove('border-blue-500');
        if (e.dataTransfer.files.length > 0) {
            fileInput.files = e.dataTransfer.files;
            handleFileSelection(e.dataTransfer.files[0]);
        }
    });

    // Kanban drag-and-drop from QUEUED -> Sedang Dikerjakan
    document.querySelectorAll('[data-kanban-card]').forEach((card) => {
        card.addEventListener('dragstart', (e) => e.dataTransfer.setData('text/plain', card.dataset.code));
    });
    const colProgress = document.getElementById('kanban-col-progress');
    colProgress?.addEventListener('dragover', (e) => e.preventDefault());
    colProgress?.addEventListener('drop', (e) => {
        e.preventDefault();
        const code = e.dataTransfer.getData('text/plain');
        if (code) claimKanbanTicket(code);
    });
});
</script>
@endpush
@endsection
