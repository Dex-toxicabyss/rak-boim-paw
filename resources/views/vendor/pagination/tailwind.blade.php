@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        {{-- Mobile Previous / Next --}}
        <div class="flex items-center justify-between gap-2 sm:hidden">
            @if ($paginator->onFirstPage())
                <span class="liquid-pill inline-flex cursor-not-allowed items-center rounded-full px-4 py-1.5 text-xs font-semibold text-muted opacity-55">
                    {!! __('pagination.previous') !!}
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn-glass liquid-pill px-4 py-1.5 text-xs font-semibold">
                    {!! __('pagination.previous') !!}
                </a>
            @endif

            <span class="font-mono text-[11px] font-medium text-muted">
                {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}
            </span>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn-glass liquid-pill px-4 py-1.5 text-xs font-semibold">
                    {!! __('pagination.next') !!}
                </a>
            @else
                <span class="liquid-pill inline-flex cursor-not-allowed items-center rounded-full px-4 py-1.5 text-xs font-semibold text-muted opacity-55">
                    {!! __('pagination.next') !!}
                </span>
            @endif
        </div>

        {{-- Desktop Summary --}}
        <div class="hidden sm:block">
            <p class="text-xs text-muted">
                Showing
                @if ($paginator->firstItem())
                    <span class="font-mono font-semibold text-ink">{{ $paginator->firstItem() }}</span>
                    to
                    <span class="font-mono font-semibold text-ink">{{ $paginator->lastItem() }}</span>
                @else
                    <span class="font-mono font-semibold text-ink">{{ $paginator->count() }}</span>
                @endif
                of
                <span class="font-mono font-semibold text-ink">{{ $paginator->total() }}</span>
                results
            </p>
        </div>

        {{-- Desktop Liquid Glass Page Links --}}
        <div class="hidden items-center gap-1.5 sm:flex">
            @if ($paginator->onFirstPage())
                <span aria-disabled="true" aria-label="{{ __('pagination.previous') }}" class="liquid-pill inline-flex h-8 w-8 cursor-not-allowed items-center justify-center rounded-full text-muted opacity-50">
                    <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                        <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                    </svg>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="{{ __('pagination.previous') }}" class="btn-glass liquid-pill inline-flex h-8 w-8 items-center justify-center rounded-full p-0 text-ink">
                    <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                        <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                    </svg>
                </a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span aria-disabled="true" class="inline-flex h-8 min-w-8 items-center justify-center px-1.5 font-mono text-xs text-muted">
                        {{ $element }}
                    </span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="obsidian-pill inline-flex h-8 min-w-8 items-center justify-center rounded-full px-2.5 font-mono text-xs font-semibold text-white">
                                {{ $page }}
                            </span>
                        @else
                            <a href="{{ $url }}" aria-label="{{ __('Go to page :page', ['page' => $page]) }}" class="btn-glass liquid-pill inline-flex h-8 min-w-8 items-center justify-center rounded-full px-2.5 font-mono text-xs font-semibold text-ink">
                                {{ $page }}
                            </a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="{{ __('pagination.next') }}" class="btn-glass liquid-pill inline-flex h-8 w-8 items-center justify-center rounded-full p-0 text-ink">
                    <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                        <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                    </svg>
                </a>
            @else
                <span aria-disabled="true" aria-label="{{ __('pagination.next') }}" class="liquid-pill inline-flex h-8 w-8 cursor-not-allowed items-center justify-center rounded-full text-muted opacity-50">
                    <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                        <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                    </svg>
                </span>
            @endif
        </div>
    </nav>
@endif
