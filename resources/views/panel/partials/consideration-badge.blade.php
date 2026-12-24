@php
    $cMeta = \App\Support\UlinPrdService::considerationBadgeMeta(
        (bool) ($needsConsideration ?? false),
        $aiReviewStatus ?? null,
        $workflowStatus ?? null
    );
@endphp
@if ($cMeta)
    <span title="{{ $aiReviewNote ?? $cMeta['label'] }}"
          class="inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-[10px] font-bold {{ $cMeta['class'] }}">
        <i class="{{ $cMeta['icon'] }}"></i>
        <span>{{ $cMeta['label'] }}</span>
    </span>
@endif
