@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination" class="flex items-center justify-between gap-4">
        <p class="text-xs text-on-surface-variant font-label-md">
            Showing <span class="text-on-surface">{{ $paginator->firstItem() }}-{{ $paginator->lastItem() }}</span>
            of <span class="text-on-surface">{{ $paginator->total() }}</span> users
        </p>

        <div class="flex items-center gap-1">
            {{-- Previous Page Link --}}
            @if ($paginator->onFirstPage())
                <span
                    class="p-1.5 rounded-lg border border-outline-variant/20 text-on-surface-variant opacity-30 cursor-default">
                    <span class="material-symbols-outlined text-lg">chevron_left</span>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}"
                    class="p-1.5 rounded-lg border border-outline-variant/20 text-on-surface-variant hover:bg-surface-container-highest transition-colors"
                    rel="prev" aria-label="Previous">
                    <span class="material-symbols-outlined text-lg">chevron_left</span>
                </a>
            @endif

            {{-- Pagination Elements --}}
            @foreach ($elements as $element)
                {{-- "Three Dots" Separator --}}
                @if (is_string($element))
                    <span class="mx-1 text-on-surface-variant">...</span>
                @endif

                {{-- Array Of Links --}}
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page"
                                class="w-8 h-8 grid place-items-center rounded-lg bg-primary text-on-primary text-xs font-bold">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}"
                                class="w-8 h-8 grid place-items-center rounded-lg text-on-surface-variant hover:bg-surface-container-highest text-xs font-bold transition-colors"
                                aria-label="Go to page {{ $page }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Next Page Link --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}"
                    class="p-1.5 rounded-lg border border-outline-variant/20 text-on-surface-variant hover:bg-surface-container-highest transition-colors"
                    rel="next" aria-label="Next">
                    <span class="material-symbols-outlined text-lg">chevron_right</span>
                </a>
            @else
                <span
                    class="p-1.5 rounded-lg border border-outline-variant/20 text-on-surface-variant opacity-30 cursor-default">
                    <span class="material-symbols-outlined text-lg">chevron_right</span>
                </span>
            @endif
        </div>
    </nav>
@endif
