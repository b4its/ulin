@props(['item'])

<aside class="rounded-2xl bg-ulin-card border border-ulin-border p-5 sm:p-6 space-y-4">
    <div class="border-b border-ulin-border pb-3">
        <p class="text-[11px] uppercase tracking-widest text-ulin-muted font-semibold">SIAGA KABUT ASAP</p>
        <h2 class="font-editorial text-2xl text-ulin-espresso mt-1">Ringkasan permohonan</h2>
    </div>

    <dl class="space-y-3 text-sm">
        <div>
            <dt class="text-xs text-ulin-muted">Unit pemohon</dt>
            <dd class="font-semibold text-ulin-espresso">{{ $item['unit'] }}</dd>
        </div>
        <div>
            <dt class="text-xs text-ulin-muted">Lokasi</dt>
            <dd class="font-semibold text-ulin-espresso">{{ $item['location'] }}</dd>
        </div>
        <div>
            <dt class="text-xs text-ulin-muted">Prioritas</dt>
            <dd class="font-semibold text-ulin-espresso">{{ $item['priority'] }}</dd>
        </div>
        <div>
            <dt class="text-xs text-ulin-muted">Kebutuhan</dt>
            <dd class="font-semibold text-ulin-espresso space-y-0.5">
                @foreach ($item['needs_short'] as $need)
                    <p>{{ $need }}</p>
                @endforeach
            </dd>
        </div>
        <div>
            <dt class="text-xs text-ulin-muted">Target operasional</dt>
            <dd class="font-semibold text-ulin-espresso">{{ $item['deadline'] }}</dd>
        </div>
    </dl>
</aside>
