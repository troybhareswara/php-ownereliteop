@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination Navigation" class="flex items-center justify-between gap-4">
        {{-- Mobile Prev / Next --}}
        <div class="flex flex-1 justify-between sm:hidden">
            @if ($paginator->onFirstPage())
                <span class="relative inline-flex items-center rounded-lg border border-stone-200 bg-stone-50 px-3.5 py-2 text-xs font-medium text-stone-400 cursor-not-allowed">
                    Previous
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="relative inline-flex items-center rounded-lg border border-stone-200 bg-white px-3.5 py-2 text-xs font-medium text-stone-700 hover:bg-stone-50 transition-colors">
                    Previous
                </a>
            @endif

            <span class="inline-flex items-center text-xs text-stone-500 tabular-nums">
                Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}
            </span>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="relative inline-flex items-center rounded-lg border border-stone-200 bg-white px-3.5 py-2 text-xs font-medium text-stone-700 hover:bg-stone-50 transition-colors">
                    Next
                </a>
            @else
                <span class="relative inline-flex items-center rounded-lg border border-stone-200 bg-stone-50 px-3.5 py-2 text-xs font-medium text-stone-400 cursor-not-allowed">
                    Next
                </span>
            @endif
        </div>

        {{-- Desktop Pagination --}}
        <div class="hidden sm:flex sm:flex-1 sm:items-center sm:justify-between">
            <p class="text-xs text-stone-500 tabular-nums">
                Showing
                <span class="font-semibold text-stone-800">{{ $paginator->firstItem() ?? 0 }}</span>
                to
                <span class="font-semibold text-stone-800">{{ $paginator->lastItem() ?? 0 }}</span>
                of
                <span class="font-semibold text-stone-800">{{ $paginator->total() }}</span>
                results
            </p>

            <div class="inline-flex items-center gap-1" aria-label="Page numbers">
                {{-- Previous --}}
                @if ($paginator->onFirstPage())
                    <span aria-disabled="true" aria-label="Previous" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-stone-200 bg-stone-50 text-stone-300 cursor-not-allowed">
                        <i data-lucide="chevron-left" class="h-4 w-4" aria-hidden="true"></i>
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Previous" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-stone-200 bg-white text-stone-600 hover:bg-stone-100 hover:text-stone-900 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#8B4513]">
                        <i data-lucide="chevron-left" class="h-4 w-4" aria-hidden="true"></i>
                    </a>
                @endif

                {{-- Elements --}}
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="inline-flex h-8 px-2 items-center justify-center text-xs text-stone-400">{{ $element }}</span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="inline-flex h-8 min-w-[32px] px-2.5 items-center justify-center rounded-lg bg-[#8B4513] text-xs font-semibold text-white shadow-sm tabular-nums">
                                    {{ $page }}
                                </span>
                            @else
                                <a href="{{ $url }}" class="inline-flex h-8 min-w-[32px] px-2.5 items-center justify-center rounded-lg border border-stone-200 bg-white text-xs font-medium text-stone-700 hover:bg-stone-100 hover:text-stone-900 transition-colors tabular-nums focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#8B4513]">
                                    {{ $page }}
                                </a>
                            @endif
                        @endforeach
                    @endif
                @endforeach

                {{-- Next --}}
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Next" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-stone-200 bg-white text-stone-600 hover:bg-stone-100 hover:text-stone-900 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#8B4513]">
                        <i data-lucide="chevron-right" class="h-4 w-4" aria-hidden="true"></i>
                    </a>
                @else
                    <span aria-disabled="true" aria-label="Next" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-stone-200 bg-stone-50 text-stone-300 cursor-not-allowed">
                        <i data-lucide="chevron-right" class="h-4 w-4" aria-hidden="true"></i>
                    </span>
                @endif
            </div>
        </div>
    </nav>
@endif
