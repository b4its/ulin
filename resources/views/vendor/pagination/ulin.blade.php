@if ($paginator->hasPages())
    @php
        $fromItem = $paginator->firstItem() ?? 0;
        $toItem = $paginator->lastItem() ?? 0;
        $totalItems = method_exists($paginator, 'total') ? $paginator->total() : $toItem;
        $currentPage = $paginator->currentPage();
        $lastPage = method_exists($paginator, 'lastPage') ? $paginator->lastPage() : $currentPage;

        $pageTokens = [];
        if ($lastPage <= 5) {
            $pageTokens = range(1, $lastPage);
        } else {
            $pageTokens[] = 1;
            $startPage = max(2, $currentPage - 1);
            $endPage = min($lastPage - 1, $currentPage + 1);
            if ($startPage > 2) {
                $pageTokens[] = '…';
            }
            for ($p = $startPage; $p <= $endPage; $p++) {
                $pageTokens[] = $p;
            }
            if ($endPage < $lastPage - 1) {
                $pageTokens[] = '…';
            }
            $pageTokens[] = $lastPage;
        }
    @endphp

    <nav role="navigation" aria-label="Navigasi Halaman"
         class="ulin-pagination-bar mt-5 mb-1.5 w-full rounded-xl border border-ulin-border/80 bg-ulin-cream/65 px-3.5 py-3 sm:px-5 sm:py-3.5 text-xs shadow-2xs flex flex-col md:flex-row md:items-center md:justify-between gap-3">
        <div class="flex items-center justify-between gap-2 text-ulin-muted tabular-nums">
            <span>Menampilkan {{ $fromItem }}–{{ $toItem }} dari {{ $totalItems }} data</span>
            <span class="md:hidden font-semibold text-ulin-espresso/80 whitespace-nowrap">Hal. {{ $currentPage }} / {{ $lastPage }}</span>
        </div>

        <div class="flex flex-wrap items-center justify-between md:justify-end gap-1.5">
            @if ($paginator->onFirstPage())
                <span aria-disabled="true" aria-label="Halaman sebelumnya"
                      class="h-8 px-3 inline-flex items-center justify-center rounded-lg border border-ulin-border/60 text-[11px] font-medium text-ulin-muted/45 whitespace-nowrap shrink-0 cursor-not-allowed">
                    ‹ Sebelumnya
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya"
                   class="h-8 px-3 inline-flex items-center justify-center rounded-lg border border-ulin-border bg-ulin-card text-[11px] font-medium text-ulin-espresso hover:border-ulin-amber whitespace-nowrap shrink-0 transition-colors">
                    ‹ Sebelumnya
                </a>
            @endif

            <div class="flex items-center justify-center gap-1 flex-wrap">
                @foreach ($pageTokens as $token)
                    @if ($token === '…')
                        <span class="px-1.5 text-ulin-muted select-none">…</span>
                    @elseif ((int) $token === $currentPage)
                        <span aria-current="page"
                              class="min-w-[30px] h-8 px-2.5 inline-flex items-center justify-center rounded-lg bg-ulin-amber text-[#FAF6F0] text-[11px] font-bold whitespace-nowrap shrink-0">
                            {{ $token }}
                        </span>
                    @else
                        <a href="{{ $paginator->url((int) $token) }}" aria-label="Halaman {{ $token }}"
                           class="min-w-[30px] h-8 px-2.5 inline-flex items-center justify-center rounded-lg border border-ulin-border bg-ulin-card text-[11px] font-medium text-ulin-espresso hover:border-ulin-amber whitespace-nowrap shrink-0 transition-colors">
                            {{ $token }}
                        </a>
                    @endif
                @endforeach
            </div>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya"
                   class="h-8 px-3 inline-flex items-center justify-center rounded-lg border border-ulin-border bg-ulin-card text-[11px] font-medium text-ulin-espresso hover:border-ulin-amber whitespace-nowrap shrink-0 transition-colors">
                    Berikutnya ›
                </a>
            @else
                <span aria-disabled="true" aria-label="Halaman berikutnya"
                      class="h-8 px-3 inline-flex items-center justify-center rounded-lg border border-ulin-border/60 text-[11px] font-medium text-ulin-muted/45 whitespace-nowrap shrink-0 cursor-not-allowed">
                    Berikutnya ›
                </span>
            @endif
        </div>
    </nav>
@endif
