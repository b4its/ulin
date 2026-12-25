@php
    $cMeta = \App\Support\UlinPrdService::considerationBadgeMeta(
        (bool) ($needsConsideration ?? false),
        $aiReviewStatus ?? null,
        $workflowStatus ?? null
    );
    $auditFetchKey = ! empty($entityType) && ! empty($entityCode) ? "{$entityType}:{$entityCode}" : null;
@endphp
@if ($cMeta)
    @if ($auditFetchKey)
        <button type="button"
                data-sari-audit-fetch="{{ $auditFetchKey }}"
                title="{{ ($aiReviewNote ?? $cMeta['label']) . ' · Klik untuk Pratinjau Audit AI Sari' }}"
                class="inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-[10px] font-bold hover:opacity-90 cursor-pointer {{ $cMeta['class'] }}">
            <i class="{{ $cMeta['icon'] }}"></i>
            <span>{{ $cMeta['label'] }}</span>
            <i class="fa-solid fa-magnifying-glass-chart text-[9px] opacity-80 ml-0.5"></i>
        </button>
    @else
        <span title="{{ $aiReviewNote ?? $cMeta['label'] }}"
              class="inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-[10px] font-bold {{ $cMeta['class'] }}">
            <i class="{{ $cMeta['icon'] }}"></i>
            <span>{{ $cMeta['label'] }}</span>
        </span>
    @endif
@endif
